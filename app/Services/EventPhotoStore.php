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
 * @descripción Guarda las fotografías de un evento respetando el límite del paquete.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Guest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventPhotoStore
{
    /**
     * Reglas de validación para una fotografía subida.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('business.photos.max_kilobytes')],
        ];
    }

    /**
     * Guarda una foto respetando el límite del álbum.
     */
    public function store(Event $event, UploadedFile $photo, ?Guest $guest = null): EventPhoto
    {
        return DB::transaction(function () use ($event, $photo, $guest): EventPhoto {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $limit = (int) config('business.photos.limit');

            if ($lockedEvent->photos()->count() >= $limit) {
                throw ValidationException::withMessages([
                    'photo' => "El álbum ya alcanzó el límite de {$limit} fotos.",
                ]);
            }

            return $lockedEvent->photos()->create([
                'guest_id' => $guest?->id,
                'path' => $photo->store("event-photos/{$lockedEvent->id}", 'local'),
                'original_name' => mb_substr($photo->getClientOriginalName(), 0, 255),
                'size' => $photo->getSize(),
            ]);
        });
    }
}
