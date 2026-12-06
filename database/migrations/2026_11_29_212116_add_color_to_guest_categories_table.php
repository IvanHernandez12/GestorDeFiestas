<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Jorge Darien Cabrera Bastidas
 *
 * @asistencia Antigravity (IA)
 *
 * @creado 29/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Agrega el campo color a las categorías de invitados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('guest_categories', function (Blueprint $table): void {
            $table->string('color', 7)->nullable()->after('priority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_categories', function (Blueprint $table): void {
            $table->dropColumn('color');
        });
    }
};
