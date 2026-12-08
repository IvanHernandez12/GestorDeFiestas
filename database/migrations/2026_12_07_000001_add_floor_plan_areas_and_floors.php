<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 07/diciembre/2026
 *
 * @descripción Agrega soporte de pisos en mesas/espacios, presets por salón, área propia en metros y escenario eliminable.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table): void {
            $table->string('layout_preset', 40)->default('classic')->after('capacity');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->decimal('custom_width_m', 6, 2)->nullable()->after('venue_id');
            $table->decimal('custom_height_m', 6, 2)->nullable()->after('custom_width_m');
            $table->boolean('stage_removed')->default(false)->after('custom_height_m');
        });

        Schema::table('tables', function (Blueprint $table): void {
            $table->unsignedTinyInteger('floor')->default(1)->after('position_y');
        });

        Schema::table('event_spaces', function (Blueprint $table): void {
            $table->unsignedTinyInteger('floor')->default(1)->after('position_y');
        });
    }

    public function down(): void
    {
        Schema::table('event_spaces', function (Blueprint $table): void {
            $table->dropColumn('floor');
        });

        Schema::table('tables', function (Blueprint $table): void {
            $table->dropColumn('floor');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['custom_width_m', 'custom_height_m', 'stage_removed']);
        });

        Schema::table('venues', function (Blueprint $table): void {
            $table->dropColumn('layout_preset');
        });
    }
};
