<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Define las rutas web de autenticación y administración de eventos.
 */

use App\Http\Controllers\AdminContactController;
use App\Http\Controllers\AdminEventController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventInsightController;
use App\Http\Controllers\EventLayoutController;
use App\Http\Controllers\EventPhotoController;
use App\Http\Controllers\EventSpaceController;
use App\Http\Controllers\EventWebController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PaymentSimulationController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProviderProfileController;
use App\Http\Controllers\PublicGuestController;
use App\Http\Controllers\VenueWebController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::controller(LandingController::class)->group(function (): void {
    Route::get('/', 'index')->name('home');
    Route::get('/demo', 'demo')->name('public.demo');
    Route::get('/ayuda', 'help')->name('public.help');
    Route::get('/novedades', 'news')->name('public.news');
    Route::get('/sitemap.xml', 'sitemap')->name('public.sitemap');
    Route::get('/robots.txt', 'robots')->name('public.robots');
});

Route::post('/contacto', [ContactController::class, 'store'])
    ->middleware('throttle:3,1')
    ->name('public.contact.store');

Route::get('/{document}', [LegalController::class, 'show'])
    ->whereIn('document', ['privacidad', 'terminos', 'nivel-de-servicio', 'seguridad'])
    ->name('legal.show');

Route::get('/invitacion/{qr_token}', [PublicGuestController::class, 'invitation'])
    ->whereUuid('qr_token')
    ->name('public.invitations.show');
Route::get('/invitacion/categoria/{public_uuid}', [PublicGuestController::class, 'categoryInvitation'])
    ->whereUuid('public_uuid')
    ->name('public.invitations.category');

Route::get('/providers/{provider}/image', [ProviderProfileController::class, 'image'])
    ->whereNumber('provider')
    ->name('providers.image');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'create'])->name('login');
    Route::get('/register', [WebAuthController::class, 'createRegistration'])->name('register');
    Route::post('/login', [WebAuthController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::post('/logout', [WebAuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:superadmin'])->prefix('admin')->controller(AdminUserController::class)->group(function (): void {
    Route::get('/users', 'index')->name('admin.users.index');
    Route::get('/users/{user}', 'show')->whereNumber('user')->name('admin.users.show');
    Route::post('/users', 'store')->name('admin.users.store');
    Route::patch('/users/{user}', 'update')->whereNumber('user')->name('admin.users.update');
    Route::patch('/providers/{provider}', 'updateProvider')->whereNumber('provider')->name('admin.providers.update');
});

Route::middleware(['auth', 'role:superadmin'])->get('/admin/users/{user}/events/{event}', [AdminEventController::class, 'show'])
    ->whereNumber(['user', 'event'])
    ->scopeBindings()
    ->name('admin.users.events.show');

Route::middleware(['auth', 'role:superadmin'])->prefix('admin/messages')->controller(AdminContactController::class)->group(function (): void {
    Route::get('/', 'index')->name('admin.messages.index');
    Route::patch('/{message}', 'update')->whereNumber('message')->name('admin.messages.update');
    Route::delete('/{message}', 'destroy')->whereNumber('message')->name('admin.messages.destroy');
});

Route::middleware(['auth', 'role:provider'])->controller(ProviderProfileController::class)->group(function (): void {
    Route::get('/provider/profile', 'edit')->name('provider.profile.edit');
    Route::patch('/provider/profile', 'update')->name('provider.profile.update');
    Route::post('/provider/profile/image', 'updateImage')->name('provider.profile.image.update');
    Route::delete('/provider/profile/image', 'destroyImage')->name('provider.profile.image.destroy');
    Route::get('/provider/bookings', 'bookings')->name('provider.bookings.index');
});

Route::middleware(['auth', 'role:venue_owner'])->controller(VenueWebController::class)->group(function (): void {
    Route::get('/venue/events', 'index')->name('venue.events.index');
    Route::get('/venue/events/{event}', 'show')->whereNumber('event')->name('venue.events.show');
});

Route::middleware(['auth', 'role:organizer,superadmin'])->group(function (): void {
    Route::get('/events', [EventWebController::class, 'index'])->name('web.events.index');
    Route::get('/events/create', [EventWebController::class, 'create'])->name('web.events.create');
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('/plans/{plan}/subscribe', [PlanController::class, 'subscribe'])
        ->whereNumber('plan')
        ->name('plans.subscribe');
    Route::get('/simulate-payment', [PaymentSimulationController::class, 'show'])
        ->name('payments.simulate');
    Route::post('/simulate-payment/confirm', [PaymentSimulationController::class, 'confirm'])
        ->name('payments.simulate.confirm');
    Route::patch('/events/{eventId}', [EventWebController::class, 'update'])
        ->whereNumber('eventId')
        ->name('web.events.update');
    Route::controller(EventInsightController::class)->whereNumber('event')->group(function (): void {
        Route::get('/events/{event}/report', 'report')->name('web.events.report');
        Route::get('/events/{event}/report.csv', 'export')->name('web.events.report.export');
    });
    Route::controller(EventPhotoController::class)->whereNumber(['event', 'photo'])->group(function (): void {
        Route::get('/events/{event}/photos.zip', 'archive')->name('web.events.photos.archive');
        Route::get('/events/{event}/photos/{photo}', 'show')->name('web.events.photos.show');
    });
    Route::get('/events/{eventId}', [EventWebController::class, 'show'])
        ->whereNumber('eventId')
        ->name('web.events.show');
    Route::get('/events/{eventId}/packages', [EventWebController::class, 'selectPackage'])
        ->whereNumber('eventId')
        ->name('web.events.packages.select');
    Route::patch('/events/{eventId}/tables/{tableId}/position', [EventWebController::class, 'updateTablePosition'])
        ->whereNumber(['eventId', 'tableId'])
        ->name('web.events.tables.position');
    Route::post('/events/{eventId}/tables', [EventWebController::class, 'storeTable'])
        ->whereNumber('eventId')
        ->name('web.events.tables.store');
    Route::put('/events/{eventId}/layout', [EventLayoutController::class, 'update'])
        ->whereNumber('eventId')
        ->name('web.events.layout.update');
    Route::post('/events/{eventId}/layout/template', [EventLayoutController::class, 'applyTemplate'])
        ->whereNumber('eventId')
        ->name('web.events.layout.template');
    Route::post('/events/{eventId}/layout/arrange', [EventWebController::class, 'arrangeLayout'])
        ->whereNumber('eventId')
        ->name('web.events.layout.arrange');
    Route::patch('/events/{eventId}/tables/{tableId}', [EventWebController::class, 'updateTable'])
        ->whereNumber(['eventId', 'tableId'])
        ->name('web.events.tables.update');
    Route::delete('/events/{eventId}/tables/{tableId}', [EventWebController::class, 'destroyTable'])
        ->whereNumber(['eventId', 'tableId'])
        ->name('web.events.tables.destroy');
    Route::post('/events/{eventId}/spaces', [EventSpaceController::class, 'store'])
        ->whereNumber('eventId')
        ->name('web.events.spaces.store');
    Route::patch('/events/{eventId}/spaces/{spaceId}', [EventSpaceController::class, 'update'])
        ->whereNumber(['eventId', 'spaceId'])
        ->name('web.events.spaces.update');
    Route::delete('/events/{eventId}/spaces/{spaceId}', [EventSpaceController::class, 'destroy'])
        ->whereNumber(['eventId', 'spaceId'])
        ->name('web.events.spaces.destroy');
});
