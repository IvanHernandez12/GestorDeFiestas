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
 * @descripción Entrega el reporte de asistencia y mesas, la bitácora y el asistente de acomodo.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Services\EventActivityLogger;
use App\Services\SeatingAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventInsightController extends Controller
{
    /**
     * Muestra el reporte imprimible del evento.
     */
    public function report(Event $event): Response
    {
        Gate::authorize('downloadReport', $event);

        return Inertia::render('Events/Report', [
            'event' => [...$event->only('id', 'name', 'category', 'guest_count'), 'event_date' => $event->event_date->toDateString()],
            'rows' => $this->rows($event),
        ]);
    }

    /**
     * Descarga el reporte en formato CSV.
     */
    public function export(Event $event): StreamedResponse
    {
        Gate::authorize('downloadReport', $event);
        $rows = $this->rows($event);

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Invitado', 'Correo', 'Categoría', 'Respuesta', 'Asistió', 'Mesa', 'Silla'], escape: '');

            foreach ($rows as $row) {
                fputcsv($output, array_map($this->spreadsheetSafe(...), array_values($row)), escape: '');
            }

            fclose($output);
        }, "evento-{$event->id}-asistencia.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Entrega la bitácora y el folio del evento.
     */
    public function activity(Event $event): JsonResponse
    {
        Gate::authorize('viewActivityLog', $event);

        return response()->json([
            'folio' => sprintf('EVT-%06d', $event->id),
            'activities' => $event->activities()->latest()->latest('id')->limit(100)->get(['id', 'action', 'description', 'created_at']),
        ]);
    }

    /**
     * Sienta a los invitados sin lugar y registra el resultado.
     */
    public function assignSeats(Request $request, Event $event, SeatingAssistant $assistant, EventActivityLogger $logger): JsonResponse
    {
        Gate::authorize('useSeatingAssistant', $event);
        $result = $assistant->assign($event);
        $logger->log($event, 'seating_assistant', "Asistente de acomodo: {$result['assigned']} invitados ubicados.", $request->user());

        return response()->json($result);
    }

    /**
     * @return list<array<string, string|int>>
     */
    private function rows(Event $event): array
    {
        return $event->guests()
            ->with(['category', 'table'])
            ->orderBy('name')
            ->get()
            ->map(fn (Guest $guest): array => [
                'name' => $guest->name,
                'email' => $guest->email ?? '',
                'category' => $guest->category?->name ?? '',
                'response' => Guest::statusLabel($guest->invitation_status),
                'attended' => $guest->attended_at === null ? 'No' : 'Sí',
                'table' => $guest->table?->table_number ?? '',
                'seat' => $guest->seat_number ?? '',
            ])
            ->all();
    }

    /**
     * Evita que una hoja de cálculo interprete texto capturado como fórmula.
     */
    private function spreadsheetSafe(string|int $value): string
    {
        $text = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }
}
