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
 * @descripción Cambia los planes a capacidad por invitados y módulos.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->json('modules')->nullable();
            $table->dropColumn('max_events');
        });

        if (DB::table('plans')->doesntExist()) {
            return;
        }

        DB::table('plans')->where('slug', 'premium')->update(['slug' => 'advanced']);

        foreach (config('business.plans') as $slug => $definition) {
            unset($definition['features'], $definition['max_events']);
            $definition['modules'] = json_encode($definition['modules']);

            DB::table('plans')->updateOrInsert(['slug' => $slug], [...$definition, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('modules');
            $table->unsignedInteger('max_events')->nullable();
        });
    }
};
