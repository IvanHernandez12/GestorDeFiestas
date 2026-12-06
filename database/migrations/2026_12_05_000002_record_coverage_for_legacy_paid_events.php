<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Claude AI
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Registra con monto cero la cobertura de los eventos de paga anteriores al historial de compras.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $events = DB::table('events')
            ->join('plans', 'plans.id', '=', 'events.plan_id')
            ->where('plans.is_free', false)
            ->whereNotExists(fn ($query) => $query->from('plan_purchases')
                ->whereColumn('plan_purchases.event_id', 'events.id')
                ->where('status', 'paid'))
            ->get(['events.id', 'events.user_id', 'events.plan_id']);

        foreach ($events as $event) {
            DB::table('plan_purchases')->insert([
                'event_id' => $event->id,
                'user_id' => $event->user_id,
                'to_plan_id' => $event->plan_id,
                'amount' => 0,
                'status' => 'paid',
                'reference' => (string) Str::uuid(),
                'paid_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * No se eliminan registros: no pueden distinguirse con certeza de compras posteriores.
     */
    public function down(): void {}
};
