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
 * @descripción Recupera las respuestas enviadas por QR personal y guarda los correos de las cuentas en minúsculas.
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
        // Las respuestas por QR personal solo se guardaban en `status`, que es el dato más reciente.
        DB::table('guests')->whereColumn('status', '!=', 'invitation_status')->update([
            'invitation_status' => DB::raw('status'),
        ]);

        DB::table('users')->orderBy('id')->each(function (object $user): void {
            $email = mb_strtolower(trim($user->email));

            if ($email !== $user->email && DB::table('users')->where('email', $email)->where('id', '!=', $user->id)->doesntExist()) {
                DB::table('users')->where('id', $user->id)->update(['email' => $email]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // La corrección de datos no se revierte.
    }
};
