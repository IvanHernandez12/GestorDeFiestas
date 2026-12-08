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
     * Lista las fotos del álbum y su límite.
     */
    public function index(Event $event): JsonResponse
    {
        Gate::authorize('viewPhotos', $event);

        return response()->json([
            'limit' => (int) config('business.photos.limit'),
            'photos' => $event->photos()->latest('id')->get()->map(fn (EventPhoto $photo): array => [
                'id' => $photo->id,
                'name' => $photo->original_name,
                'url' => route('web.events.photos.show', [$event, $photo], false),
            ]),
        ]);
    }

    /**
     * Guarda una foto subida por el organizador.
     */
    public function store(Request $request, Event $event, EventPhotoStore $photos): JsonResponse
    {
        Gate::authorize('uploadPhotos', $event);
        $validated = $request->validate(EventPhotoStore::rules());

        return response()->json($photos->store($event, $validated['photo']), 201);
    }

    /**
     * Recibe una fotografía de un invitado identificado por su token QR.
     */
    public function storeFromGuest(Request $request, string $qrToken, EventPhotoStore $photos, EventAccess $access): JsonResponse
    {
        $guest = Guest::query()->with('event')->whereRaw('lower(qr_token) = ?', [strtolower($qrToken)])->firstOrFail();
        $message = $access->denialMessage($guest->event, 'uploadPhotos');

        abort_if($message !== null, 403, (string) $message);

        $validated = $request->validate(EventPhotoStore::rules());
        $photos->store($guest->event, $validated['photo'], $guest);

        return response()->json(['message' => 'Foto recibida.'], 201);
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
