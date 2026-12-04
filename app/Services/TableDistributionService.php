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
    private const GENERAL_CATEGORY = 'Categoría General';

    private const TABLE_CAPACITY = 8;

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

            if ($generalCount > 0 || $general->exists) {
                $general->guest_count = $generalCount;
                $general->priority ??= ((int) $event->guestCategories()->max('priority')) + 1;
                $general->save();
            }

            if ($generalCount > $previousCount) {
                $this->addTables($event, $general, $generalCount - $previousCount);
                $this->floorPlan->arrange($event);
            }

            $event->update(['guest_count' => $guestCount]);
        });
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
