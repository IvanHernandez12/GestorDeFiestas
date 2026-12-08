<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 03/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Define los tipos de cuenta del sistema.
 */

namespace App\Enums;

enum UserRole: string
{
    case Organizer = 'organizer';
    case Provider = 'provider';
    case VenueOwner = 'venue_owner';
    case SuperAdmin = 'superadmin';

    /** Ruta de inicio de cada tipo de cuenta. */
    public function homePath(): string
    {
        return match ($this) {
            self::Organizer => '/events',
            self::Provider => '/provider/profile',
            self::VenueOwner => '/venue/events',
            self::SuperAdmin => '/admin/users',
        };
    }
}
