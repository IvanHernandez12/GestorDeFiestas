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
 * @descripción Permite al superadministrador consultar y administrar usuarios y proveedores.
 */

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Models\Provider;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventLifecycle;
use App\Services\PlanLimitService;
use App\Services\ProviderCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    private const PAGE_SIZES = [10, 25, 50];

    /**
     * Lista las cuentas con sus filtros y totales por tipo.
     */
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $this->searchTerm($request, 'search'),
            'role' => $this->queryChoice($request, 'role', array_column(UserRole::cases(), 'value')),
            'status' => $this->queryChoice($request, 'status', ['active', 'inactive']),
            'events' => $this->queryChoice($request, 'events', ['with', 'without']),
        ];
        $sort = $this->queryChoice($request, 'sort', ['name', 'recent', 'events']) ?? 'name';
        $perPage = (int) ($this->queryChoice($request, 'per_page', array_map('strval', self::PAGE_SIZES)) ?? self::PAGE_SIZES[0]);

        $users = User::query()
            ->with(['provider', 'venue'])
            ->withCount('events')
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($inner) => $inner->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%"),
            ))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('is_active', $status === 'active'))
            ->when($filters['events'] ?? null, fn ($query, string $events) => $events === 'with' ? $query->has('events') : $query->doesntHave('events'))
            ->when($sort === 'recent', fn ($query) => $query->latest())
            ->when($sort === 'events', fn ($query) => $query->orderByDesc('events_count'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (User $user): array => [
                ...$user->only('id', 'name', 'email', 'is_active', 'events_count'),
                'role' => $user->role->value,
                'provider' => $user->provider,
                'venue' => $user->venue,
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
                'events' => $filters['events'] ?? '',
                'sort' => $sort,
                'per_page' => $perPage,
            ],
            'pageSizes' => self::PAGE_SIZES,
            'unlinkedProviders' => Provider::query()->whereNull('user_id')->orderBy('name')->get(),
            'venues' => Venue::query()->orderBy('name')->get(['id', 'name', 'capacity', 'user_id']),
            'totals' => User::query()->toBase()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    /**
     * Muestra los datos de una cuenta, su cobertura, sus compras y sus eventos.
     */
    public function show(User $user, EventLifecycle $lifecycle, PlanLimitService $planLimits): Response
    {
        $user->load(['provider', 'venue']);
        $timezone = config('business.timezone');

        $events = $user->events()
            ->with(['venue', 'plan'])
            ->withCount(['guests', 'guests as confirmed_count' => fn ($query) => $query->where('invitation_status', Guest::STATUS_CONFIRMED)])
            ->withSum(['packages as paid_total' => fn ($query) => $query->where('is_paid', true)], 'estimated_price')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (Event $event) use ($lifecycle): array {
                $phase = $lifecycle->phaseFor($event);

                return [
                    ...$event->only('id', 'name', 'category', 'guest_count', 'guests_count', 'confirmed_count'),
                    'event_date' => $event->event_date->toDateString(),
                    'phase' => $phase->value,
                    'phase_label' => $event->cancelled_at !== null ? 'Cancelado' : $phase->label(),
                    'plan' => $event->effectivePlan()->name,
                    'venue' => $event->venue?->name,
                    'total_budget' => (float) $event->total_budget,
                    'paid_total' => (float) $event->paid_total,
                ];
            });

        $purchases = PlanPurchase::query()
            ->with('event')
            ->where('user_id', $user->id)
            ->where('status', PlanPurchase::STATUS_PAID)
            ->latest('id')
            ->get()
            ->map(fn (PlanPurchase $purchase): array => [
                'id' => $purchase->id,
                'event' => $purchase->event?->name,
                'plan' => Plan::query()->find($purchase->to_plan_id)?->name,
                'amount' => (float) $purchase->amount,
                'date' => ($purchase->paid_at ?? $purchase->created_at)->timezone($timezone)->format('d/m/Y'),
            ]);

        return Inertia::render('Admin/UserDetail', [
            'account' => [
                ...$user->only('id', 'name', 'email', 'is_active'),
                'role' => $user->role->value,
                'created_at' => $user->created_at?->timezone($timezone)->format('d/m/Y'),
                'provider' => $user->provider,
                'venue' => $user->venue,
                'packages_count' => $user->provider?->packages()->count() ?? 0,
            ],
            'venues' => Venue::query()->orderBy('name')->get(['id', 'name', 'capacity', 'user_id']),
            'quota' => in_array($user->role, [UserRole::Provider, UserRole::VenueOwner], true) ? null : $planLimits->eventQuota($user),
            'events' => $events,
            'purchases' => $purchases,
            'totals' => [
                'events' => $events->count(),
                'guests' => (int) $events->sum('guests_count'),
                'confirmed' => (int) $events->sum('confirmed_count'),
                'providers_paid' => (float) $events->sum('paid_total'),
                'plans_paid' => (float) $purchases->sum('amount'),
            ],
        ]);
    }

    /**
     * Crea una cuenta y, si es de proveedor, su perfil.
     */
    public function store(Request $request, ProviderCatalog $catalog): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $catalog): void {
            $user = User::query()->create([
                'plan_id' => Plan::free()->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'is_active' => $data['is_active'],
            ]);

            if ($user->role === UserRole::Provider) {
                $provider = isset($data['provider_id'])
                    ? Provider::query()->whereNull('user_id')->lockForUpdate()->findOrFail($data['provider_id'])
                    : new Provider;
                $provider->user_id = $user->id;
                $catalog->save($provider, $data);
            } elseif ($user->role === UserRole::VenueOwner) {
                $venue = Venue::query()->whereNull('user_id')->lockForUpdate()->findOrFail($data['venue_id']);
                $venue->update(['user_id' => $user->id]);
            }
        });

        return back();
    }

    /**
     * Actualiza una cuenta sin permitir que el administrador se quite el acceso.
     */
    public function update(Request $request, User $user, ProviderCatalog $catalog): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $role = UserRole::from($data['role']);

        if ($user->is($request->user()) && ($role !== UserRole::SuperAdmin || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'No puedes quitarte el acceso de superadministrador.']);
        }

        if (in_array($role, [UserRole::Provider, UserRole::VenueOwner], true) && $user->role !== $role && $user->events()->exists()) {
            throw ValidationException::withMessages(['role' => 'Esta cuenta tiene eventos como organizador; crea una cuenta aparte.']);
        }

        DB::transaction(function () use ($user, $data, $role, $catalog): void {
            $hasNewPassword = filled($data['password'] ?? null);
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $role,
                'is_active' => $data['is_active'],
                ...($hasNewPassword ? ['password' => $data['password']] : []),
            ])->save();

            if (! $user->is_active || $hasNewPassword) {
                $user->tokens()->delete();
            }

            if ($role === UserRole::Provider) {
                $user->venue?->update(['user_id' => null]);
                $catalog->save($user->provider ?? new Provider(['user_id' => $user->id]), $data);

                return;
            }

            if ($role === UserRole::VenueOwner) {
                $user->provider?->update(['user_id' => null, 'is_active' => false]);
                Venue::query()->where('user_id', $user->id)->where('id', '!=', (int) $data['venue_id'])->update(['user_id' => null]);
                $venue = Venue::query()
                    ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $user->id))
                    ->lockForUpdate()
                    ->findOrFail($data['venue_id']);
                $venue->update(['user_id' => $user->id]);

                return;
            }

            $user->provider?->update(['user_id' => null, 'is_active' => false]);
            $user->venue?->update(['user_id' => null]);
        });

        return back();
    }

    /** Edita una ficha del catálogo que todavía no tiene cuenta. */
    public function updateProvider(Request $request, Provider $provider, ProviderCatalog $catalog): RedirectResponse
    {
        abort_if($provider->user_id !== null, 404);
        $catalog->save($provider, $request->validate(ProviderCatalog::rules()));

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user = null): array
    {
        $this->lowercaseEmail($request);

        $isProvider = $request->input('role') === UserRole::Provider->value;
        $isVenueOwner = $request->input('role') === UserRole::VenueOwner->value;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user === null ? 'required' : 'nullable', 'string', 'max:255', Password::min(8)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],
            ...($isProvider ? [
                ...ProviderCatalog::rules(),
                'provider_id' => ['nullable', 'integer', Rule::exists('providers', 'id')->whereNull('user_id')],
            ] : []),
            ...($isVenueOwner ? [
                'venue_id' => [
                    'required',
                    'integer',
                    Rule::exists('venues', 'id')->where(function ($query) use ($user): void {
                        $query->whereNull('user_id');

                        if ($user !== null) {
                            $query->orWhere('user_id', $user->id);
                        }
                    }),
                ],
            ] : []),
        ]);
    }
}
