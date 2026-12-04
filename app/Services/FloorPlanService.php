<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Claude AI
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 02/diciembre/2026
 *
 * @descripción Evita que mesas y espacios se encimen en el plano y acomoda los que no tienen lugar.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\EventSpace;
use App\Models\Table;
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

    /** Franja superior reservada al escenario fijo. */
    public const TOP = 104;

    /** Espacio que ocupan las sillas alrededor de una mesa. */
    public const SEAT_MARGIN = 29;

    public const GAP = 2;

    /**
     * @throws ValidationException cuando el elemento chocaría con otro ya colocado.
     */
    public function assertFree(Event $event, Table|EventSpace $item): void
    {
        if (! $this->isPlaced($item)) {
            return;
        }

        $blocker = $this->blocker($this->box($item), $this->placedBoxes($event, $item));

        if ($blocker !== null) {
            throw ValidationException::withMessages([
                'position' => "No hay espacio: chocaría con {$blocker['label']}.",
            ]);
        }
    }

    /**
     * Coloca un elemento nuevo en el lugar pedido o, si está ocupado, en el primer hueco libre.
     */
    public function place(Event $event, Table|EventSpace $item): void
    {
        $others = $this->placedBoxes($event, $item);

        if ($this->isPlaced($item) && $this->blocker($this->box($item), $others) === null) {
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
                ...$event->tables()->with('guestCategory')->get()
                    ->sortBy([
                        fn (Table $first, Table $second): int => ($first->guestCategory?->priority ?? PHP_INT_MAX) <=> ($second->guestCategory?->priority ?? PHP_INT_MAX),
                        fn (Table $first, Table $second): int => $first->table_number <=> $second->table_number,
                    ])->all(),
            ];
            $accepted = [];
            $pending = [];

            foreach ($items as $item) {
                if ($this->isPlaced($item) && $this->fits($this->box($item), $accepted)) {
                    $accepted[] = $this->box($item);

                    continue;
                }

                $pending[] = $item;
            }

            $moved = 0;

            foreach ($pending as $item) {
                $spot = $this->findSpot($this->box($item), $accepted);

                if ($spot === null) {
                    continue;
                }

                $item->update(['position_x' => $spot[0], 'position_y' => $spot[1]]);
                $accepted[] = $this->box($item);
                $moved++;
            }

            return $moved;
        });
    }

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
        return collect([...$event->tables()->get()->all(), ...$event->eventSpaces()->get()->all()])
            ->reject(fn (Table|EventSpace $item): bool => $item::class === $except::class && $item->getKey() === $except->getKey())
            ->filter(fn (Table|EventSpace $item): bool => $this->isPlaced($item))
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
        return $box['x'] - $box['halfWidth'] >= 0
            && $box['x'] + $box['halfWidth'] <= self::CANVAS_WIDTH
            && $box['y'] - $box['halfHeight'] >= self::TOP
            && $box['y'] + $box['halfHeight'] <= self::MAX_HEIGHT
            && $this->blocker($box, $others) === null;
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
