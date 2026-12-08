<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 08/diciembre/2026
 *
 * @descripción Administra la subida y descarga de fotografías del evento.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Guest;
use App\Services\EventAccess;
use App\Services\EventPhotoStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class EventPhotoController extends Controller
{
    /**
     * Lista las fotos del álbum con metadatos privados para el administrador.
     */
    public function index(Event $event, EventPhotoStore $photoStore): JsonResponse
    {
        Gate::authorize('viewPhotos', $event);
        $timezone = (string) config('business.timezone');

        return response()->json([
            'limit' => (int) config('business.photos.limit'),
            'quota' => $photoStore->quotaFor($event),
            'photos' => $event->photos()
                ->with(['guest.category'])
                ->latest('id')
                ->get()
                ->map(fn (EventPhoto $photo): array => [
                    'id' => $photo->id,
                    'name' => $photo->original_name,
                    'url' => route('web.events.photos.show', [$event, $photo], false),
                    'api_url' => route('events.photos.show', [$event, $photo], false),
                    'guest_name' => $photo->guest?->name ?? 'Invitado',
                    'category_name' => $photo->guest?->category?->name ?? 'General',
                    'category_color' => $photo->guest?->category?->color,
                    'taken_at' => $photo->created_at?->timezone($timezone)->toIso8601String(),
                ]),
        ]);
    }

    /**
     * Guarda una foto subida por el organizador (bloqueado por política de negocio).
     */
    public function store(Request $request, Event $event, EventPhotoStore $photos): JsonResponse
    {
        Gate::authorize('uploadPhotos', $event);
        $validated = $request->validate(EventPhotoStore::rules());

        return response()->json($photos->store($event, $validated['photo']), 201);
    }

    /**
     * Recibe una fotografía de un invitado con asistencia escaneada por QR.
     */
    public function storeFromGuest(Request $request, string $qrToken, EventPhotoStore $photos, EventAccess $access): JsonResponse
    {
        $guest = Guest::query()->with('event')->whereRaw('lower(qr_token) = ?', [strtolower($qrToken)])->firstOrFail();
        $message = $access->denialMessage($guest->event, 'uploadPhotos');

        abort_if($message !== null, 403, (string) $message);
        abort_if($guest->attended_at === null, 403, 'Tu acceso a la cámara se habilita cuando escanean tu QR en la entrada.');

        $validated = $request->validate(EventPhotoStore::rules());
        $photos->store($guest->event, $validated['photo'], $guest);

        return response()->json([
            'message' => 'Foto recibida.',
            'quota' => $photos->quotaFor($guest->event, $guest),
        ], 201);
    }

    /**
     * Lista las fotografías del álbum para invitados con asistencia escaneada (sin metadatos de autor).
     */
    public function guestIndex(string $qrToken, EventAccess $access): JsonResponse
    {
        $guest = Guest::query()->with('event')->whereRaw('lower(qr_token) = ?', [strtolower($qrToken)])->firstOrFail();
        $message = $access->denialMessage($guest->event, 'viewPhotos');

        abort_if($message !== null, 403, (string) $message);
        abort_if($guest->attended_at === null, 403, 'Solo los invitados con asistencia escaneada pueden ver el álbum.');

        return response()->json([
            'photos' => $guest->event->photos()
                ->latest('id')
                ->get()
                ->map(fn (EventPhoto $photo): array => [
                    'id' => $photo->id,
                    'url' => route('public.guests.photos.show', ['qr_token' => $qrToken, 'photo' => $photo], false),
                ]),
        ]);
    }

    /**
     * Entrega la imagen a un invitado con asistencia escaneada, ocultando metadatos privados.
     */
    public function guestShow(string $qrToken, EventPhoto $photo, EventAccess $access): StreamedResponse
    {
        $guest = Guest::query()->with('event')->whereRaw('lower(qr_token) = ?', [strtolower($qrToken)])->firstOrFail();
        $message = $access->denialMessage($guest->event, 'viewPhotos');

        abort_if($message !== null, 403, (string) $message);
        abort_if($guest->attended_at === null, 403, 'Solo los invitados con asistencia escaneada pueden ver el álbum.');
        abort_unless($photo->event_id === $guest->event_id, 404);

        return Storage::disk('local')->response($photo->path, "foto-{$photo->id}");
    }

    /**
     * Entrega el archivo de una foto del evento.
     */
    public function show(Event $event, EventPhoto $photo): StreamedResponse
    {
        Gate::authorize('viewPhotos', $event);
        abort_unless($photo->event_id === $event->id, 404);

        return Storage::disk('local')->response($photo->path, $photo->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    /**
     * Descarga todo el álbum en un archivo ZIP temporal.
     */
    public function archive(Event $event): BinaryFileResponse
    {
        Gate::authorize('viewPhotos', $event);
        $photos = $event->photos()->orderBy('id')->get();
        abort_if($photos->isEmpty(), 404, 'El álbum está vacío.');

        $path = tempnam(sys_get_temp_dir(), 'album');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($photos as $photo) {
            $contents = Storage::disk('local')->get($photo->path);

            if ($contents !== null) {
                $zip->addFromString($photo->id.'-'.basename($photo->original_name), $contents);
            }
        }

        $added = $zip->numFiles;
        $zip->close();

        abort_if($added === 0, 404, 'Los archivos del álbum ya no están disponibles.');

        return response()->download($path, "evento-{$event->id}-fotos.zip")->deleteFileAfterSend();
    }
}
