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
 * @descripción Coloca en el plano las mesas y espacios que estaban sin posición o encimados.
 */

use App\Models\Event;
use App\Services\FloorPlanService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $floorPlan = app(FloorPlanService::class);

        Event::query()->each(function (Event $event) use ($floorPlan): void {
            $floorPlan->arrange($event);
        });
    }

    /**
     * Las posiciones anteriores estaban encimadas: no hay nada que restaurar.
     */
    public function down(): void {}
};
