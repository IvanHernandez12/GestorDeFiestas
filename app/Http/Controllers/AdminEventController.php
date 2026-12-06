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
 * @descripción Permite al superadministrador consultar, sin modificar, el detalle de un evento.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\Package;
use App\Models\PlanPurchase;
use App\Models\Provider;
use App\Models\User;
use App\Services\EventLifecycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminEventController extends Controller
{
    /**
     * Muestra el detalle de un evento. De los invitados no se envían correos ni enlaces personales.
     */
    public function show(Request $request, User $user, Event $event, EventLifecycle $lifecycle): Response
    {
        $filters = $request->validate([
            'guest_search' => ['nullable', 'string', 'max:100'],
            'guest_status' => ['nullable', Rule::in(Guest::statuses())],
        ]);

        $event->load(['venue', 'plan']);
        $phase = $lifecycle->phaseFor($event);
        $responses = $event->guests()->toBase()->selectRaw('invitation_status, count(*) as total')->groupBy('invitation_status')->pluck('total', 'invitation_status');

        $guests = $event->guests()
            ->with(['category', 'table'])
            ->when($filters['guest_status'] ?? null, fn ($query, string $status) => $query->where('invitation_status', $status))
            ->when($filters['guest_search'] ?? null, fn ($query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15, pageName: 'guest_page')
            ->withQueryString()
            ->through(fn (Guest $guest): array => [
                'id' => $guest->id,
                'name' => $guest->name,
                'category' => $guest->category?->name,
                'status' => $guest->invitation_status,
                'table' => $guest->table?->table_number,
                'seat' => $guest->seat_number,
                'attended' => $guest->attended_at !== null,
            ]);

        return Inertia::render('Admin/EventDetail', [
            'owner' => $user->only('id', 'name', 'email'),
            'event' => [
                ...$event->only('id', 'name', 'category', 'guest_count', 'rules'),
                'folio' => sprintf('EVT-%06d', $event->id),
                'event_date' => $event->event_date->toDateString(),
                'created_at' => $event->created_at->timezone(config('business.timezone'))->format('d/m/Y'),
                'phase' => $phase->value,
                'phase_label' => $event->cancelled_at !== null ? 'Cancelado' : $phase->label(),
                'plan' => $event->effectivePlan()->name,
                'venue' => $event->venue?->only('name', 'address', 'capacity', 'contact_info'),
                'total_budget' => (float) $event->total_budget,
                'paid_total' => (float) $event->packages()->where('is_paid', true)->sum('estimated_price'),
            ],
            'summary' => [
                'registered' => (int) $responses->sum(),
                'confirmed' => (int) ($responses[Guest::STATUS_CONFIRMED] ?? 0),
                'pending' => (int) ($responses[Guest::STATUS_PENDING] ?? 0),
                'rejected' => (int) ($responses[Guest::STATUS_REJECTED] ?? 0),
                'attended' => $event->guests()->whereNotNull('attended_at')->count(),
                'seated' => $event->guests()->whereNotNull('table_id')->count(),
                'tables' => $event->tables()->count(),
                'seats' => (int) $event->tables()->sum('capacity'),
                'photos' => $event->photos()->count(),
            ],
            'categories' => $event->guestCategories()
                ->withCount(['guests', 'guests as confirmed_count' => fn ($query) => $query->where('invitation_status', Guest::STATUS_CONFIRMED)])
                ->orderBy('priority')
                ->get()
                ->map(fn (GuestCategory $category): array => $category->only('id', 'name', 'color', 'guest_count', 'guests_count', 'confirmed_count')),
            'packages' => $event->packages()
                ->with('providers')
                ->orderByDesc('is_paid')
                ->latest('id')
                ->get()
                ->map(fn (Package $package): array => [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => (float) $package->estimated_price,
                    'is_paid' => (bool) $package->is_paid,
                    'providers' => $package->providers->map(fn (Provider $provider): array => $provider->only('id', 'name', 'category'))->all(),
                ]),
            'purchases' => $event->planPurchases()
                ->latest('id')
                ->get()
                ->map(fn (PlanPurchase $purchase): array => [
                    'id' => $purchase->id,
                    'amount' => (float) $purchase->amount,
                    'is_paid' => $purchase->status === PlanPurchase::STATUS_PAID,
                    'date' => ($purchase->paid_at ?? $purchase->created_at)->timezone(config('business.timezone'))->format('d/m/Y H:i'),
                ]),
            'activities' => $event->activities()
                ->latest()
                ->latest('id')
                ->limit(15)
                ->get()
                ->map(fn ($activity): array => [
                    'id' => $activity->id,
                    'description' => $activity->description,
                    'date' => $activity->created_at->timezone(config('business.timezone'))->format('d/m/Y H:i'),
                ]),
            'guests' => $guests,
            'filters' => ['guest_search' => $filters['guest_search'] ?? '', 'guest_status' => $filters['guest_status'] ?? ''],
        ]);
    }
}
