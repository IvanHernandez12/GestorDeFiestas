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
 * @descripción Mueve el plan al evento y registra la confirmación de fecha y la cancelación.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('date_confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });

        DB::table('events')->update(['date_confirmed_at' => DB::raw('created_at')]);

        $plans = DB::table('plans')->orderBy('max_guests')->get();

        if ($plans->isEmpty()) {
            return;
        }

        foreach (DB::table('events')->orderBy('id')->get() as $event) {
            $ownerPlanId = DB::table('users')->where('id', $event->user_id)->value('plan_id');
            $ownerPlan = $plans->firstWhere('id', $ownerPlanId);

            $plan = $ownerPlan !== null && $ownerPlan->max_guests >= $event->guest_count
                ? $ownerPlan
                : ($plans->first(fn (object $plan): bool => $plan->max_guests >= $event->guest_count) ?? $plans->last());

            DB::table('events')->where('id', $event->id)->update(['plan_id' => $plan->id]);
        }
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['date_confirmed_at', 'cancelled_at']);
        });
    }
};
