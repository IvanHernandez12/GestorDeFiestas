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
 * @descripción Permite al superadministrador administrar usuarios y proveedores.
 */

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Provider;
use App\Models\User;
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
    /**
     * Lista las cuentas con sus filtros y totales por tipo.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ]);

        $users = User::query()
            ->with('provider')
            ->withCount('events')
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($inner) => $inner->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%"),
            ))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => [
                ...$user->only('id', 'name', 'email', 'is_active', 'events_count'),
                'role' => $user->role->value,
                'provider' => $user->provider,
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => ['search' => $filters['search'] ?? '', 'role' => $filters['role'] ?? ''],
            'unlinkedProviders' => Provider::query()->whereNull('user_id')->orderBy('name')->get(),
            'totals' => User::query()->toBase()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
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

        if ($role === UserRole::Provider && $user->role !== UserRole::Provider && $user->events()->exists()) {
            throw ValidationException::withMessages(['role' => 'Esta cuenta tiene eventos; crea una cuenta aparte para el proveedor.']);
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
                $catalog->save($user->provider ?? new Provider(['user_id' => $user->id]), $data);

                return;
            }

            $user->provider?->update(['user_id' => null, 'is_active' => false]);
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
        $isProvider = $request->input('role') === UserRole::Provider->value;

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
        ]);
    }
}
