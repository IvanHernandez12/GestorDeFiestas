<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Distribuye invitados en mesas y amplía el acomodo sin destruirlo.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TableDistributionService
{
    public const GENERAL_CATEGORY = 'Categoría General';

    private const TABLE_CAPACITY = 8;

    /**
     * Recibe el servicio del plano.
     */
    public function __construct(private FloorPlanService $floorPlan) {}

    /**
     * Crea desde cero las mesas de un evento nuevo, ordenadas por prioridad.
     *
     * @return Collection<int, Table>
     */
    public function distribute(Event $event): Collection
    {
        return DB::transaction(function () use ($event): Collection {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $event->guests()->update(['table_id' => null, 'seat_number' => null]);
            $event->tables()->delete();

            $tables = new Collection;
            $categories = $event->guestCategories()
                ->orderBy('priority')
                ->orderBy('id')
                ->get();
            $assignedGuestCount = (int) $categories->sum('guest_count');

            if ($assignedGuestCount > $event->guest_count) {
                throw new InvalidArgumentException('La suma de invitados por categoría no puede exceder el total del evento.');
            }

            $remainingGuestCount = $event->guest_count - $assignedGuestCount;

            if ($remainingGuestCount > 0) {
                $generalCategory = $this->generalCategory($event);
                $generalCategory->fill([
                    'guest_count' => $remainingGuestCount,
                    'priority' => ((int) $categories->max('priority')) + 1,
                ]);
                $generalCategory->save();

                $categories->push($generalCategory);
            }

            foreach ($categories as $category) {
                foreach ($this->addTables($event, $category, $category->guest_count) as $table) {
                    $tables->push($table);
                }
            }

            $this->floorPlan->arrange($event);

            return $tables->map->refresh();
        });
    }

    /**
     * Cambia el total de invitados ajustando la categoría general. Solo agrega mesas:
     * las existentes y sus asientos se conservan.
     */
    public function resize(Event $event, int $guestCount): void
    {
        DB::transaction(function () use ($event, $guestCount): void {
            $general = $this->generalCategory($event);
            $others = (int) $event->guestCategories()
                ->where('name', '!=', self::GENERAL_CATEGORY)
                ->sum('guest_count');
            $generalCount = $guestCount - $others;
            $registeredInGeneral = $general->exists ? $general->guests()->count() : 0;

            if ($generalCount < $registeredInGeneral) {
                throw new InvalidArgumentException('El total de invitados no puede ser menor que los lugares ya ocupados o reservados por categoría.');
            }

            $previousCount = $general->exists ? (int) $general->guest_count : 0;
            $generalSeats = $general->exists ? (int) $general->tables()->sum('capacity') : 0;

            if ($generalCount > 0 || $general->exists) {
                $general->guest_count = $generalCount;
                $general->priority ??= ((int) $event->guestCategories()->max('priority')) + 1;
                $general->save();
            }

            // Tras reducir y volver a ampliar, las sillas que sobraron se reutilizan.
            $missingSeats = min($generalCount - $previousCount, $generalCount - $generalSeats);

            $venueCapacity = (int) $event->venue?->capacity;

            if ($venueCapacity > 0) {
                $missingSeats = min($missingSeats, $venueCapacity - (int) $event->tables()->sum('capacity'));
            }

            if ($missingSeats > 0) {
                $this->addTables($event, $general, $missingSeats);
                $this->floorPlan->arrange($event);
            }

            $event->update(['guest_count' => $guestCount]);
        });
    }

    /**
     * Lugares que todavía pueden pasar a una categoría nueva: los sin asignar
     * más los de la categoría general que nadie ocupa.
     */
    public function freeQuota(Event $event): int
    {
        $assigned = (int) $event->guestCategories()->sum('guest_count');
        $general = $this->generalCategory($event);
        $generalFree = $general->exists ? max(0, (int) $general->guest_count - $general->guests()->count()) : 0;

        return max(0, (int) $event->guest_count - $assigned) + $generalFree;
    }

    /**
     * Entrega cupo y mesas a una categoría recién creada sin cambiar el total del evento.
     * Primero usa lugares sin asignar y el resto sale de la categoría general.
     */
    public function allocate(Event $event, GuestCategory $category, ?int $seats = null): void
    {
        DB::transaction(function () use ($event, $category, $seats): void {
            $quota = $seats ?? (int) $category->guest_count;
            // Lugares que nadie tenía asignados antes de sumar estos a la categoría.
            $unassigned = max(0, (int) $event->guest_count - ((int) $event->guestCategories()->sum('guest_count') - $quota));
            $fromGeneral = max(0, $quota - $unassigned);
            $general = $this->generalCategory($event);
            $remaining = $quota;

            if ($general->exists && $fromGeneral > 0) {
                $general->update(['guest_count' => (int) $general->guest_count - $fromGeneral]);
                $emptyTables = $general->tables()->whereDoesntHave('guests')->orderByDesc('table_number')->get();

                foreach ($emptyTables as $table) {
                    if ($remaining === 0) {
                        break;
                    }

                    if ($table->capacity <= $remaining) {
                        $table->update(['guest_category_id' => $category->id]);
                        $remaining -= $table->capacity;

                        continue;
                    }

                    $table->update(['capacity' => $table->capacity - $remaining]);

                    break;
                }
            }

            $remaining = $this->growPartialTables($category, $remaining);

            if ($remaining > 0) {
                $this->addTables($event, $category, $remaining);
                $this->floorPlan->arrange($event);
            }
        });
    }

    /**
     * Agrega sillas a las mesas incompletas de la categoría y devuelve las que aún faltan.
     */
    private function growPartialTables(GuestCategory $category, int $seats): int
    {
        foreach ($category->tables()->where('capacity', '<', self::TABLE_CAPACITY)->orderBy('table_number')->get() as $table) {
            if ($seats === 0) {
                break;
            }

            $added = min(self::TABLE_CAPACITY - (int) $table->capacity, $seats);
            $table->update(['capacity' => (int) $table->capacity + $added]);
            $seats -= $added;
        }

        return $seats;
    }

    /**
     * Obtiene o prepara la categoría general del evento.
     */
    /**
     * Devuelve a la categoría general los lugares que una categoría deja de usar.
     */
    public function release(Event $event, GuestCategory $category, int $seats): void
    {
        DB::transaction(function () use ($event, $category, $seats): void {
            $general = $this->generalCategory($event);
            $general->guest_count = (int) $general->guest_count + $seats;
            $general->priority ??= ((int) $event->guestCategories()->max('priority')) + 1;
            $general->save();

            $remaining = $seats;

            foreach ($category->tables()->whereDoesntHave('guests')->orderByDesc('table_number')->get() as $table) {
                if ($remaining === 0) {
                    break;
                }

                if ($table->capacity <= $remaining) {
                    $table->update(['guest_category_id' => $general->id]);
                    $remaining -= $table->capacity;

                    continue;
                }

                $table->update(['capacity' => $table->capacity - $remaining]);

                break;
            }

            $this->topUp($event, $general);
        });
    }

    /**
     * Elimina una categoría: sus invitados, mesas y cupo pasan a la general.
     */
    public function dissolve(Event $event, GuestCategory $category): void
    {
        DB::transaction(function () use ($event, $category): void {
            $general = $this->generalCategory($event);
            $general->guest_count = (int) $general->guest_count + (int) $category->guest_count;
            $general->priority ??= ((int) $event->guestCategories()->max('priority')) + 1;
            $general->save();

            $category->guests()->update(['guest_category_id' => $general->id]);
            $category->tables()->update(['guest_category_id' => $general->id]);
            $category->delete();
        });
    }

    /**
     * Agrega las sillas que le falten a una categoría sin pasar del cupo del salón.
     */
    private function topUp(Event $event, GuestCategory $category): void
    {
        $missing = (int) $category->guest_count - (int) $category->tables()->sum('capacity');
        $venueCapacity = (int) $event->venue?->capacity;

        if ($venueCapacity > 0) {
            $missing = min($missing, $venueCapacity - (int) $event->tables()->sum('capacity'));
        }

        if ($missing > 0) {
            $missing = $this->growPartialTables($category, $missing);
        }

        if ($missing > 0) {
            $this->addTables($event, $category, $missing);
            $this->floorPlan->arrange($event);
        }
    }

    private function generalCategory(Event $event): GuestCategory
    {
        $category = $event->guestCategories()->firstOrNew(['name' => self::GENERAL_CATEGORY]);
        $category->public_uuid ??= (string) Str::uuid();

        return $category;
    }

    /**
     * @return list<Table>
     */
    private function addTables(Event $event, GuestCategory $category, int $guests): array
    {
        $tables = [];
        $tableNumber = (int) ($event->tables()->max('table_number') ?? 0) + 1;

        while ($guests > 0) {
            $capacity = min(self::TABLE_CAPACITY, $guests);
            $tables[] = $event->tables()->create([
                'guest_category_id' => $category->id,
                'table_number' => $tableNumber++,
                'capacity' => $capacity,
            ]);
            $guests -= $capacity;
        }

        return $tables;
    }
}
