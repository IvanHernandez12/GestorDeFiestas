<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Evita que mesas y espacios se encimen en el plano y acomoda los que no tienen lugar.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\EventSpace;
use App\Models\Guest;
use App\Models\Table;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Las posiciones son el centro de cada elemento. La posición (0, 0) significa "sin colocar".
 * Estas medidas deben coincidir con resources/js/composables/useFloorPlan.js.
 */
class FloorPlanService
{
    public const CANVAS_WIDTH = 900;

    public const MAX_HEIGHT = 3000;

    /** Altura desde la que se acomoda automáticamente: debajo del escenario inicial. */
    public const TOP = 104;

    /** Ubicación inicial del escenario principal, que después puede moverse. */
    public const MAIN_STAGE = ['name' => 'ESCENARIO', 'type' => 'main_stage', 'position_x' => 450, 'position_y' => 51, 'width' => 300, 'height' => 54];

    /** Espacio que ocupan las sillas alrededor de una mesa. */
    public const SEAT_MARGIN = 29;

    public const GAP = 2;

    /** @var list<string> */
    public const TEMPLATES = ['banquet', 'aisle', 'horseshoe', 'dance_floor'];

    /**
     * Inicializa los espacios del evento según el preset del salón (o escenario estándar)
     * mientras el usuario no haya eliminado explícitamente el escenario principal.
     */
    public function ensureStage(Event $event): void
    {
        DB::transaction(function () use ($event): void {
            Event::query()->whereKey($event->id)->lockForUpdate()->first();

            if ($event->stage_removed || $event->eventSpaces()->exists()) {
                return;
            }

            $preset = $event->venue?->layout_preset ?? 'classic';

            foreach ($this->presetSpaces($preset) as $spaceData) {
                $space = $event->eventSpaces()->make($spaceData);
                $this->place($event, $space);
                $space->save();
            }

            if ($preset === 'two_floors') {
                $this->splitTablesAcrossFloors($event);
            }
        });
    }

    /**
     * Reinicia los espacios y distribución cuando el usuario elige un salón desde el croquis.
     */
    public function applyVenuePreset(Event $event): void
    {
        DB::transaction(function () use ($event): void {
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $locked->eventSpaces()->delete();
            $locked->update(['stage_removed' => false, 'custom_width_m' => null, 'custom_height_m' => null]);
            $locked->tables()->update(['floor' => 1, 'position_x' => 0, 'position_y' => 0]);

            $preset = $locked->venue?->layout_preset ?? 'classic';

            foreach ($this->presetSpaces($preset) as $spaceData) {
                $space = $locked->eventSpaces()->make($spaceData);
                $this->place($locked, $space);
                $space->save();
            }

            if ($preset === 'two_floors') {
                $this->splitTablesAcrossFloors($locked);
            }

            $this->arrange($locked);
        });
    }

    /**
     * @throws ValidationException cuando el elemento saldría del plano o chocaría con otro ya colocado.
     */
    public function assertFree(Event $event, Table|EventSpace $item): void
    {
        if (! $this->isPlaced($item)) {
            return;
        }

        $box = $this->box($item);

        if (! $this->isInside($box)) {
            throw ValidationException::withMessages([
                'position' => "No cabe: {$box['label']} saldría del plano. Si ya estaba fuera, usa «Acomodar automáticamente».",
            ]);
        }

        $blocker = $this->blocker($box, $this->placedBoxes($event, $item));

        if ($blocker !== null) {
            throw ValidationException::withMessages([
                'position' => "No hay espacio: chocaría con {$blocker['label']}.",
            ]);
        }
    }

    /**
     * Impide agregar sillas que no caben en el salón. Reducirlas siempre se permite, y un evento
     * que ya tenía contratados más invitados que el cupo conserva ese total como tope.
     *
     * @throws ValidationException
     */
    public function assertSeatsFit(Event $event, int $previousSeats): void
    {
        $venue = $event->venue()->first();

        if ($venue === null || ! $venue->capacity) {
            return;
        }

        $seats = (int) $event->tables()->sum('capacity');
        $limit = max((int) $venue->capacity, (int) $event->guest_count);

        if ($seats > $previousSeats && $seats > $limit) {
            throw ValidationException::withMessages([
                'capacity' => "El salón «{$venue->name}» admite máximo {$venue->capacity} personas: con este cambio habría {$seats} sillas.",
            ]);
        }
    }

    /**
     * Coloca un elemento nuevo en el lugar pedido o, si está ocupado, en el primer hueco libre.
     */
    public function place(Event $event, Table|EventSpace $item): void
    {
        $others = $this->placedBoxes($event, $item);

        if ($this->isPlaced($item) && $this->fits($this->box($item), $others)) {
            return;
        }

        $spot = $this->findSpot($this->box($item), $others);

        if ($spot === null) {
            throw ValidationException::withMessages(['position' => 'El plano ya no tiene espacio libre para este elemento.']);
        }

        $item->fill(['position_x' => $spot[0], 'position_y' => $spot[1]]);
    }

    /**
     * Reubica los elementos sin colocar, encimados o fuera del plano. Respeta los demás.
     *
     * @return int Elementos movidos.
     */
    public function arrange(Event $event): int
    {
        return DB::transaction(function () use ($event): int {
            Event::query()->whereKey($event->id)->lockForUpdate()->first();

            $items = [
                ...$event->eventSpaces()->orderBy('id')->get()->all(),
                ...$this->byPriority($event),
            ];
            $acceptedByFloor = [1 => [], 2 => []];
            $pending = [];

            foreach ($items as $item) {
                $floor = (int) ($item->floor ?: 1);

                if ($this->isPlaced($item) && $this->fits($this->box($item), $acceptedByFloor[$floor] ?? [])) {
                    $acceptedByFloor[$floor][] = $this->box($item);

                    continue;
                }

                $pending[] = $item;
            }

            $moved = 0;

            foreach ($pending as $item) {
                $floor = (int) ($item->floor ?: 1);
                $spot = $this->findSpot($this->box($item), $acceptedByFloor[$floor] ?? []);

                if ($spot === null) {
                    continue;
                }

                $item->update(['position_x' => $spot[0], 'position_y' => $spot[1]]);
                $acceptedByFloor[$floor][] = $this->box($item);
                $moved++;
            }

            return $moved;
        });
    }

    /**
     * Deja el plano exactamente como se recibe: sirve para mover en grupo, deshacer y rehacer.
     * Solo los elementos que cambian deben quedar libres de choques.
     *
     * @param  list<array<string, mixed>>  $tables
     * @param  list<array<string, mixed>>  $spaces
     * @param  list<array<string, mixed>>  $guests
     *
     * @throws ValidationException
     */
    public function replace(Event $event, array $tables, array $spaces, array $guests): void
    {
        DB::transaction(function () use ($event, $tables, $spaces, $guests): void {
            Event::query()->whereKey($event->id)->lockForUpdate()->first();
            $hasMainStage = collect($spaces)->contains(fn (array $space): bool => ($space['type'] ?? '') === 'main_stage');
            $event->update(['stage_removed' => ! $hasMainStage]);
            $previousSeats = (int) $event->tables()->sum('capacity');

            $changed = [
                ...$this->syncItems($event->tables()->get(), $tables, fn (): Table => $event->tables()->make(), 'table_number'),
                ...$this->syncItems($event->eventSpaces()->get(), $spaces, fn (): EventSpace => $event->eventSpaces()->make(), null),
            ];

            foreach ($changed as $item) {
                $this->assertFree($event, $item);
            }

            $this->assertSeatsFit($event, $previousSeats);
            $this->seat($event, $guests);
        });
    }

    /**
     * Reacomoda todas las mesas según una plantilla. Los espacios se respetan.
     *
     * @throws ValidationException
     */
    public function applyTemplate(Event $event, string $template): void
    {
        DB::transaction(function () use ($event, $template): void {
            Event::query()->whereKey($event->id)->lockForUpdate()->first();

            $tables = $this->byPriority($event);

            if ($tables === []) {
                throw ValidationException::withMessages(['template' => 'Agrega mesas antes de aplicar una plantilla.']);
            }

            $halfWidth = max(array_map(fn (Table $table): float => $this->box($table)['halfWidth'], $tables));
            $halfHeight = max(array_map(fn (Table $table): float => $this->box($table)['halfHeight'], $tables));

            if ($template === 'dance_floor') {
                $this->centerDanceFloor($event, $halfHeight);
            }

            $obstaclesByFloor = [1 => [], 2 => []];

            foreach ($event->eventSpaces()->get() as $space) {
                if ($this->isPlaced($space)) {
                    $f = (int) ($space->floor ?: 1);
                    $obstaclesByFloor[$f][] = $this->box($space);
                }
            }

            $slots = $this->slots($template, count($tables), $halfWidth, $halfHeight);

            foreach ($tables as $table) {
                $floor = (int) ($table->floor ?: 1);
                $box = $this->box($table);
                $spot = null;

                while ($spot === null && $slots !== []) {
                    [$x, $y] = array_shift($slots);

                    if ($this->fits([...$box, 'x' => $x, 'y' => $y], $obstaclesByFloor[$floor] ?? [])) {
                        $spot = [$x, $y];
                    }
                }

                $spot ??= $this->findSpot($box, $obstaclesByFloor[$floor] ?? []);

                if ($spot === null) {
                    throw ValidationException::withMessages(['template' => 'La plantilla no cabe en el plano con los espacios actuales.']);
                }

                $table->update(['position_x' => $spot[0], 'position_y' => $spot[1]]);
                $obstaclesByFloor[$floor][] = $this->box($table);
            }
        });
    }

    /**
     * Espacios iniciales según el preset arquitectónico de cada salón.
     *
     * @return list<array<string, mixed>>
     */
    private function presetSpaces(string $preset): array
    {
        return match ($preset) {
            'two_floors' => [
                ['name' => 'ESCENARIO', 'type' => 'main_stage', 'position_x' => 450, 'position_y' => 51, 'floor' => 1, 'width' => 300, 'height' => 54],
                ['name' => 'Pista de baile', 'type' => 'dance_floor', 'position_x' => 450, 'position_y' => 270, 'floor' => 1, 'width' => 180, 'height' => 110],
                ['name' => 'Barra Planta Alta', 'type' => 'bar', 'position_x' => 450, 'position_y' => 56, 'floor' => 2, 'width' => 240, 'height' => 56],
            ],
            'two_plazas' => [
                ['name' => 'ESCENARIO CENTRAL', 'type' => 'main_stage', 'position_x' => 450, 'position_y' => 250, 'floor' => 1, 'width' => 170, 'height' => 130],
                ['name' => 'Barra Plaza Norte', 'type' => 'bar', 'position_x' => 140, 'position_y' => 56, 'floor' => 1, 'width' => 160, 'height' => 54],
                ['name' => 'Mesa Regalos Sur', 'type' => 'gift_table', 'position_x' => 760, 'position_y' => 56, 'floor' => 1, 'width' => 160, 'height' => 54],
            ],
            'center_stage' => [
                ['name' => 'ESCENARIO CENTRAL', 'type' => 'main_stage', 'position_x' => 450, 'position_y' => 260, 'floor' => 1, 'width' => 200, 'height' => 110],
            ],
            'garden_terrace' => [
                ['name' => 'ESCENARIO JARDÍN', 'type' => 'main_stage', 'position_x' => 450, 'position_y' => 51, 'floor' => 1, 'width' => 280, 'height' => 54],
                ['name' => 'Barra Terraza', 'type' => 'bar', 'position_x' => 110, 'position_y' => 200, 'floor' => 1, 'width' => 140, 'height' => 90],
                ['name' => 'Pista Jardín', 'type' => 'dance_floor', 'position_x' => 450, 'position_y' => 270, 'floor' => 1, 'width' => 170, 'height' => 110],
            ],
            'garden_l' => [
                ['name' => 'ESCENARIO', 'type' => 'main_stage', 'position_x' => 220, 'position_y' => 54, 'floor' => 1, 'width' => 240, 'height' => 54],
                ['name' => 'Zona de Fotos', 'type' => 'photo_zone', 'position_x' => 760, 'position_y' => 140, 'floor' => 1, 'width' => 150, 'height' => 80],
            ],
            'intimate' => [
                ['name' => 'ESCENARIO ÍNTIMO', 'type' => 'main_stage', 'position_x' => 450, 'position_y' => 51, 'floor' => 1, 'width' => 220, 'height' => 50],
            ],
            default => [self::MAIN_STAGE + ['floor' => 1]],
        };
    }

    /**
     * Reparte inicialmente las mesas entre Piso 1 (alta prioridad) y Piso 2 en salones de dos pisos.
     */
    private function splitTablesAcrossFloors(Event $event): void
    {
        $tables = $this->byPriority($event);
        $total = count($tables);

        if ($total < 2) {
            return;
        }

        $firstFloorCount = (int) ceil($total * 0.6);

        foreach ($tables as $index => $table) {
            $table->update([
                'floor' => $index < $firstFloorCount ? 1 : 2,
                'position_x' => 0,
                'position_y' => 0,
            ]);
        }
    }

    /**
     * Posiciones candidatas de una plantilla, ordenadas de mayor a menor prioridad.
     *
     * @return list<array{0: float, 1: float}>
     */
    private function slots(string $template, int $count, float $halfWidth, float $halfHeight): array
    {
        $pitchX = 2 * $halfWidth + 12;
        $pitchY = 2 * $halfHeight + 12;
        $center = self::CANVAS_WIDTH / 2;
        $maxRows = max(1, (int) floor((self::MAX_HEIGHT - self::TOP) / $pitchY));
        $rowY = fn (int $row): float => self::TOP + $halfHeight + 4 + $row * $pitchY;
        $spread = function (float $from, float $to) use ($pitchX): array {
            $columns = max(1, (int) floor(($to - $from + 12) / $pitchX));
            $start = ($from + $to) / 2 - ($columns - 1) * $pitchX / 2;

            return array_map(fn (int $column): float => round($start + $column * $pitchX, 2), range(0, $columns - 1));
        };
        $slots = [];

        if ($template === 'horseshoe') {
            $depth = max(3, (int) ceil($count / 4));

            for ($ring = 0; $ring < 2; $ring++) {
                $left = round(8 + $halfWidth + $ring * $pitchX, 2);
                $right = self::CANVAS_WIDTH - $left;
                $bottom = max(1, min($maxRows - 1, $depth - $ring));

                for ($row = 0; $row < $bottom; $row++) {
                    array_push($slots, [$left, $rowY($row)], [$right, $rowY($row)]);
                }

                foreach ($spread($left - $halfWidth, $right + $halfWidth) as $x) {
                    $slots[] = [$x, $rowY($bottom)];
                }
            }

            return $slots;
        }

        $columns = $template === 'aisle'
            ? [...$spread(8, $center - 60), ...$spread($center + 60, self::CANVAS_WIDTH - 8)]
            : $spread(8, self::CANVAS_WIDTH - 8);
        usort($columns, fn (float $first, float $second): int => abs($first - $center) <=> abs($second - $center));

        for ($row = 0; $row < $maxRows; $row++) {
            foreach ($columns as $x) {
                $slots[] = [$x, $rowY($row)];
            }
        }

        return $slots;
    }

    /** Coloca la pista al centro, dejando una fila de mesas entre ella y el escenario. */
    private function centerDanceFloor(Event $event, float $tableHalfHeight): void
    {
        $floor = $event->eventSpaces()->where('type', 'dance_floor')->orderBy('id')->first()
            ?? $event->eventSpaces()->make(['name' => 'Pista de baile', 'type' => 'dance_floor', 'width' => 260, 'height' => 180]);
        $floor->fill([
            'position_x' => self::CANVAS_WIDTH / 2,
            'position_y' => self::TOP + 2 * $tableHalfHeight + 20 + $floor->height / 2,
        ]);

        $blocker = $this->blocker($this->box($floor), $event->eventSpaces()->get()
            ->reject(fn (EventSpace $space): bool => $space->id === $floor->id || ! $this->isPlaced($space))
            ->map(fn (EventSpace $space): array => $this->box($space))
            ->values()
            ->all());

        if ($blocker !== null) {
            throw ValidationException::withMessages(['template' => "Mueve {$blocker['label']}: ocupa el centro de la pista."]);
        }

        $floor->save();
    }

    /**
     * @param  Collection<int, covariant Table|EventSpace>  $current
     * @param  list<array<string, mixed>>  $wanted
     * @return list<Table|EventSpace> Elementos nuevos o con geometría distinta.
     */
    private function syncItems(Collection $current, array $wanted, Closure $make, ?string $naturalKey): array
    {
        $remaining = $current->keyBy('id');
        $matches = [];

        foreach ($wanted as $index => $data) {
            $match = $remaining->get($data['id'] ?? 0)
                ?? ($naturalKey === null ? null : $remaining->firstWhere($naturalKey, $data[$naturalKey]));

            if ($match !== null) {
                $remaining->forget($match->id);
                $matches[$index] = $match;
            }
        }

        foreach ($remaining as $obsolete) {
            if ($obsolete instanceof Table) {
                $obsolete->guests()->update(['table_id' => null, 'seat_number' => null]);
            }

            $obsolete->delete();
        }

        $changed = [];

        foreach ($wanted as $index => $data) {
            $item = $matches[$index] ?? $make();
            unset($data['id']);
            $item->fill($data);

            if (! $item->exists || $item->isDirty(['position_x', 'position_y', 'width', 'height', 'floor'])) {
                $changed[] = $item;
            }

            $item->save();
        }

        return $changed;
    }

    /**
     * @param  list<array<string, mixed>>  $assignments
     */
    private function seat(Event $event, array $assignments): void
    {
        $tables = $event->tables()->get()->keyBy('table_number');
        $tables->each(fn (Table $table) => $table->guests()
            ->where('seat_number', '>', $table->capacity)
            ->update(['table_id' => null, 'seat_number' => null]));

        if ($assignments === []) {
            return;
        }

        $event->guests()->whereKey(array_column($assignments, 'id'))->update(['table_id' => null, 'seat_number' => null]);

        $declined = $event->guests()->where('invitation_status', Guest::STATUS_REJECTED)->pluck('id')->all();

        foreach ($assignments as $assignment) {
            // Deshacer un cambio no devuelve la silla a quien ya rechazó.
            if (in_array((int) $assignment['id'], $declined, true)) {
                continue;
            }

            $table = $tables->get($assignment['table_number'] ?? 0);
            $seat = $assignment['seat_number'] ?? null;

            if ($table === null || $seat === null) {
                continue;
            }

            if ($seat > $table->capacity || $table->guests()->where('seat_number', $seat)->exists()) {
                throw ValidationException::withMessages(['guests' => "La silla {$seat} de la mesa {$table->table_number} no está disponible."]);
            }

            $event->guests()->whereKey($assignment['id'])->update(['table_id' => $table->id, 'seat_number' => $seat]);
        }
    }

    /** @return list<Table> */
    private function byPriority(Event $event): array
    {
        return $event->tables()->with('guestCategory')->get()
            ->sortBy([
                fn (Table $first, Table $second): int => ($first->guestCategory?->priority ?? PHP_INT_MAX) <=> ($second->guestCategory?->priority ?? PHP_INT_MAX),
                fn (Table $first, Table $second): int => $first->table_number <=> $second->table_number,
            ])
            ->values()
            ->all();
    }

    /**
     * Indica si el elemento ya tiene posición; (0, 0) significa sin colocar.
     */
    private function isPlaced(Table|EventSpace $item): bool
    {
        return (float) $item->position_x !== 0.0 || (float) $item->position_y !== 0.0;
    }

    /**
     * @return array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}
     */
    private function box(Table|EventSpace $item): array
    {
        $isTable = $item instanceof Table;
        $margin = $isTable ? self::SEAT_MARGIN : 0;

        return [
            'x' => (float) $item->position_x,
            'y' => (float) $item->position_y,
            'halfWidth' => (int) ($item->width ?: ($isTable ? 76 : 160)) / 2 + $margin,
            'halfHeight' => (int) ($item->height ?: ($isTable ? 76 : 100)) / 2 + $margin,
            'label' => $isTable ? "la mesa {$item->table_number}" : "«{$item->name}»",
        ];
    }

    /**
     * @return list<array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}>
     */
    private function placedBoxes(Event $event, Table|EventSpace $except): array
    {
        $floor = (int) ($except->floor ?: 1);

        return collect([...$event->tables()->get()->all(), ...$event->eventSpaces()->get()->all()])
            ->reject(fn (Table|EventSpace $item): bool => $item::class === $except::class && $item->getKey() === $except->getKey())
            ->filter(fn (Table|EventSpace $item): bool => (int) ($item->floor ?: 1) === $floor && $this->isPlaced($item))
            ->map(fn (Table|EventSpace $item): array => $this->box($item))
            ->values()
            ->all();
    }

    /**
     * @param  array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}  $box
     * @param  list<array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}>  $others
     * @return array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}|null
     */
    private function blocker(array $box, array $others): ?array
    {
        foreach ($others as $other) {
            if (abs($box['x'] - $other['x']) < $box['halfWidth'] + $other['halfWidth'] + self::GAP
                && abs($box['y'] - $other['y']) < $box['halfHeight'] + $other['halfHeight'] + self::GAP) {
                return $other;
            }
        }

        return null;
    }

    /**
     * @param  array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}  $box
     * @param  list<array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}>  $others
     */
    private function fits(array $box, array $others): bool
    {
        return $this->isInside($box) && $this->blocker($box, $others) === null;
    }

    /**
     * @param  array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}  $box
     */
    private function isInside(array $box): bool
    {
        return $box['x'] - $box['halfWidth'] >= 0
            && $box['x'] + $box['halfWidth'] <= self::CANVAS_WIDTH
            && $box['y'] - $box['halfHeight'] >= 0
            && $box['y'] + $box['halfHeight'] <= self::MAX_HEIGHT;
    }

    /**
     * Recorre el plano por filas buscando el primer hueco libre.
     *
     * @param  array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}  $box
     * @param  list<array{x: float, y: float, halfWidth: float, halfHeight: float, label: string}>  $others
     * @return array{0: float, 1: float}|null
     */
    private function findSpot(array $box, array $others): ?array
    {
        $firstY = (int) ceil(self::TOP + $box['halfHeight'] + 4);
        $lastY = (int) floor(self::MAX_HEIGHT - $box['halfHeight']);
        $lastX = self::CANVAS_WIDTH - $box['halfWidth'];

        for ($y = $firstY; $y <= $lastY; $y += 6) {
            $x = (float) ceil($box['halfWidth'] + 8);

            while ($x <= $lastX) {
                $blocker = $this->blocker([...$box, 'x' => $x, 'y' => (float) $y], $others);

                if ($blocker === null) {
                    return [$x, (float) $y];
                }

                $x = (float) ceil($blocker['x'] + $blocker['halfWidth'] + $box['halfWidth'] + self::GAP + 6);
            }
        }

        return null;
    }
}
