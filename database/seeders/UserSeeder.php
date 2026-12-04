<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 03/diciembre/2026
 *
 * @descripción Crea el usuario de prueba vinculado al plan gratuito.
 */

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Crea o actualiza la cuenta administrativa. La contraseña se toma de SUPERADMIN_PASSWORD;
     * sin ella, una cuenta existente conserva la suya y una nueva recibe una aleatoria.
     */
    public function run(): void
    {
        $freePlan = Plan::free();

        $user = User::query()->firstOrNew(['email' => 'ivanhernandezhinojosa@gmail.com']);
        $user->fill([
            'plan_id' => $freePlan->id,
            'name' => 'Administrador Bigbitbyte',
            'role' => UserRole::SuperAdmin,
        ]);
        $password = config('business.superadmin_password');

        if (filled($password)) {
            $user->password = $password;
        } elseif (! $user->exists) {
            $user->password = Str::password(32);
            $this->command?->warn('Define SUPERADMIN_PASSWORD en .env y vuelve a ejecutar el seeder para poder iniciar sesión.');
        }

        $user->save();
    }
}
