<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Libera las sillas que conservaban los invitados que rechazaron.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('guests')->where('invitation_status', 'rejected')->whereNotNull('table_id')->update([
            'table_id' => null,
            'seat_number' => null,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // La corrección de datos no se revierte.
    }
};
