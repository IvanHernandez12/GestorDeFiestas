<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 03/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Convierte una cuenta existente en superadministradora.
 */

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class MakeSuperAdmin extends Command
{
    protected $signature = 'users:make-superadmin {email : Correo de la cuenta existente}';

    protected $description = 'Otorga acceso de superadministrador a una cuenta';

    /**
     * Convierte en superadministradora la cuenta del correo indicado.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        $user->update(['role' => UserRole::SuperAdmin, 'is_active' => true]);
        $this->info("{$user->email} ahora es superadministrador.");

        return self::SUCCESS;
    }
}
