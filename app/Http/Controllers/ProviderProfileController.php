<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Claude AI
 *
 * @creado 03/diciembre/2026
 *
 * @modificado 03/diciembre/2026
 *
 * @descripción Permite a un proveedor consultar y editar su propia ficha.
 */

namespace App\Http\Controllers;

use App\Models\Provider;
use App\Models\User;
use App\Services\ProviderCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProviderProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $provider = $this->provider($request);

        return Inertia::render('Provider/Profile', [
            'provider' => $provider,
            'packages' => $provider->packages()
                ->whereNull('packages.event_id')
                ->orderBy('name')
                ->get(['packages.id', 'name', 'category']),
        ]);
    }

    public function update(Request $request, ProviderCatalog $catalog): RedirectResponse
    {
        $catalog->save($this->provider($request), $request->validate(ProviderCatalog::rules()));

        return back();
    }

    private function provider(Request $request): Provider
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user->provider()->firstOrFail();
    }
}
