<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Asigna sillas libres a los invitados sin lugar, respetando su categoría.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Table;
use Illuminate\Support\Facades\DB;

class SeatingAssistant
{
    /**
     * @return array{assigned: int, unassigned: int}
     */
    public function assign(Event $event): array
    {
        return DB::transaction(function () use ($event): array {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $tables = $lockedEvent->tables()->with('guests')->orderBy('table_number')->get();
            $pending = $lockedEvent->guests()
                ->whereNull('table_id')
                ->where('invitation_status', '!=', Guest::STATUS_REJECTED)
                ->orderBy('name')
                ->get();
            $occupied = $tables->mapWithKeys(
                fn (Table $table): array => [$table->id => $table->guests->pluck('seat_number')->filter()->all()],
            )->all();
            $assigned = 0;

            foreach ($pending as $guest) {
                foreach ($tables->where('guest_category_id', $guest->category_id) as $table) {
                    $freeSeat = collect(range(1, $table->capacity))
                        ->first(fn (int $seat): bool => ! in_array($seat, $occupied[$table->id], true));

                    if ($freeSeat !== null) {
                        $guest->update(['table_id' => $table->id, 'seat_number' => $freeSeat]);
                        $occupied[$table->id][] = $freeSeat;
                        $assigned++;

                        break;
                    }
                }
            }

            return ['assigned' => $assigned, 'unassigned' => $pending->count() - $assigned];
        });
    }
}
