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
 * @descripción Permite al superadministrador atender y eliminar mensajes de contacto.
 */

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminContactController extends Controller
{
    /**
     * Lista los mensajes, primero los pendientes.
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Messages', [
            'messages' => ContactMessage::query()
                ->orderByRaw('attended_at is not null')
                ->latest()
                ->latest('id')
                ->paginate(20)
                ->through(fn (ContactMessage $message): array => [
                    ...$message->only('id', 'name', 'email', 'message'),
                    'received_at' => $message->created_at->timezone(config('business.timezone'))->format('d/m/Y H:i'),
                    'is_attended' => $message->attended_at !== null,
                ]),
            'pending' => ContactMessage::query()->whereNull('attended_at')->count(),
        ]);
    }

    /**
     * Alterna el mensaje entre pendiente y atendido.
     */
    public function update(ContactMessage $message): RedirectResponse
    {
        $message->update(['attended_at' => $message->attended_at ? null : now()]);

        return back();
    }

    /**
     * Elimina el mensaje, por ejemplo ante una solicitud de cancelación de datos.
     */
    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back();
    }
}
