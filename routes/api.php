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
 * @descripción Define rutas de autenticación y acceso a la API.
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventInsightController;
use App\Http\Controllers\EventPackageController;
use App\Http\Controllers\EventPhotoController;
use App\Http\Controllers\EventProviderBookingController;
use App\Http\Controllers\GuestCategoryController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProviderApiController;
use App\Http\Controllers\PublicGuestController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\VenueOwnerApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
    Route::post('/register', 'register')->middleware('throttle:6,1')->name('auth.register');
    Route::post('/login', 'login')->middleware('throttle:6,1')->name('auth.login');
    Route::post('/logout', 'logout')->middleware('auth:sanctum')->name('auth.logout');
});

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:6,1')
    ->name('api.register');

Route::post('/payments/webhook', [PaymentController::class, 'webhook'])
    ->name('payments.webhook');
Route::post('/payments/create-preference', [PaymentController::class, 'createPreference'])
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('payments.create-preference');

Route::get('/venues/search', [VenueController::class, 'search'])->name('venues.search');
Route::get('/public/guest/{qr_token}', [PublicGuestController::class, 'show'])
    ->whereUuid('qr_token')
    ->name('public.guests.show');
Route::patch('/public/guest/{qr_token}/status', [PublicGuestController::class, 'updateStatus'])
    ->whereUuid('qr_token')
    ->middleware('throttle:30,1')
    ->name('public.guests.status');
Route::get('/public/categories/{public_uuid}', [PublicGuestController::class, 'showCategory'])
    ->whereUuid('public_uuid')
    ->name('public.categories.show');
Route::get('/public/category/{public_uuid}', [PublicGuestController::class, 'showCategory'])
    ->whereUuid('public_uuid')
    ->name('public.category.show');
Route::post('/public/category/{public_uuid}/register', [PublicGuestController::class, 'registerGuestInCategory'])
    ->whereUuid('public_uuid')
    ->middleware('throttle:10,1')
    ->name('public.category.register');
Route::post('/public/categories/{public_uuid}/responses', [PublicGuestController::class, 'respondToCategoryInvitation'])
    ->whereUuid('public_uuid')
    ->middleware('throttle:30,1')
    ->name('public.categories.responses.store');
Route::get('/public/events/{public_uuid}', [PublicGuestController::class, 'showEvent'])
    ->whereUuid('public_uuid')
    ->name('public.events.show');
Route::get('/events', [EventController::class, 'index'])->middleware(['auth:sanctum', 'role:organizer,superadmin'])->name('events.index');
Route::post('/events', [EventController::class, 'store'])
    ->middleware(['auth:sanctum', 'role:organizer,superadmin', 'check.plan.limits'])
    ->name('events.store');
Route::get('/events/{eventId}/guests', [GuestController::class, 'index'])
    ->whereNumber('eventId')
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.guests.index');
Route::post('/events/{eventId}/guests', [GuestController::class, 'store'])
    ->whereNumber('eventId')
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.guests.store');
Route::patch('/events/{eventId}/guests/{guestId}', [GuestController::class, 'update'])
    ->whereNumber(['eventId', 'guestId'])
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.guests.update');
Route::delete('/events/{eventId}/guests/{guestId}', [GuestController::class, 'destroy'])
    ->whereNumber(['eventId', 'guestId'])
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.guests.destroy');
Route::patch('/events/{eventId}/guests/{guestId}/seat', [GuestController::class, 'assignSeat'])
    ->whereNumber(['eventId', 'guestId'])
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.guests.seat');
Route::post('/events/{eventId}/guests/{guestId}/invitation', [GuestController::class, 'sendInvitation'])
    ->whereNumber(['eventId', 'guestId'])
    ->middleware(['auth:sanctum', 'role:organizer,superadmin', 'throttle:6,1'])
    ->name('events.guests.invitation');
Route::get('/events/{id}', [EventController::class, 'show'])
    ->whereNumber('id')
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.show');
Route::get('/events/{eventId}/packages', [EventPackageController::class, 'index'])
    ->whereNumber('eventId')
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.packages.index');
Route::patch('/events/{eventId}/guests/{guestId}/attendance', [GuestController::class, 'attendance'])
    ->whereNumber(['eventId', 'guestId'])
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.guests.attendance');
Route::post('/events/{eventId}/check-in-qr', [GuestController::class, 'checkInByQr'])
    ->whereNumber('eventId')
    ->middleware(['auth:sanctum', 'role:organizer,superadmin'])
    ->name('events.check-in-qr');
Route::middleware(['auth:sanctum', 'role:organizer,superadmin'])->group(function (): void {
    Route::post('/events/{eventId}/categories', [GuestCategoryController::class, 'store'])->whereNumber('eventId')->name('events.categories.store');
    Route::patch('/events/{eventId}/categories/{categoryId}', [GuestCategoryController::class, 'update'])->whereNumber(['eventId', 'categoryId'])->name('events.categories.update');
    Route::delete('/events/{eventId}/categories/{categoryId}', [GuestCategoryController::class, 'destroy'])->whereNumber(['eventId', 'categoryId'])->name('events.categories.destroy');
    Route::get('/events/{event}/activity', [EventInsightController::class, 'activity'])->whereNumber('event')->name('events.activity');
    Route::post('/events/{event}/seating-assistant', [EventInsightController::class, 'assignSeats'])->whereNumber('event')->name('events.seating-assistant');
    Route::get('/events/{event}/photos', [EventPhotoController::class, 'index'])->whereNumber('event')->name('events.photos.index');
    Route::get('/events/{event}/photos/{photo}', [EventPhotoController::class, 'show'])->whereNumber(['event', 'photo'])->name('events.photos.show');
    Route::post('/events/{event}/photos', [EventPhotoController::class, 'store'])->whereNumber('event')->name('events.photos.store');

    Route::get('/events/{event}/bookings', [EventProviderBookingController::class, 'index'])->whereNumber('event')->name('events.bookings.index');
    Route::post('/events/{event}/bookings', [EventProviderBookingController::class, 'store'])->whereNumber('event')->name('events.bookings.store');
    Route::get('/events/{event}/bookings/{booking}/messages', [EventProviderBookingController::class, 'messages'])->whereNumber(['event', 'booking'])->name('events.bookings.messages.index');
    Route::post('/events/{event}/bookings/{booking}/messages', [EventProviderBookingController::class, 'sendMessage'])->whereNumber(['event', 'booking'])->name('events.bookings.messages.store');
    Route::post('/events/{event}/bookings/{booking}/pay', [EventProviderBookingController::class, 'pay'])->whereNumber(['event', 'booking'])->name('events.bookings.pay');
});

Route::middleware(['auth:sanctum', 'role:provider'])->prefix('provider')->controller(ProviderApiController::class)->group(function (): void {
    Route::get('/profile', 'profile')->name('api.provider.profile');
    Route::patch('/profile', 'updateProfile')->name('api.provider.profile.update');
    Route::post('/profile/image', 'updateImage')->name('api.provider.profile.image.update');
    Route::delete('/profile/image', 'destroyImage')->name('api.provider.profile.image.destroy');
    Route::get('/services', 'services')->name('api.provider.services.index');
    Route::post('/services', 'storeService')->name('api.provider.services.store');
    Route::patch('/services/{service}', 'updateService')->whereNumber('service')->name('api.provider.services.update');
    Route::delete('/services/{service}', 'destroyService')->whereNumber('service')->name('api.provider.services.destroy');

    Route::get('/bookings', 'bookings')->name('api.provider.bookings.index');
    Route::get('/bookings/{booking}', 'showBooking')->whereNumber('booking')->name('api.provider.bookings.show');
    Route::post('/bookings/{booking}/items', 'addBookingItem')->whereNumber('booking')->name('api.provider.bookings.items.store');
    Route::delete('/bookings/{booking}/items/{item}', 'removeBookingItem')->whereNumber(['booking', 'item'])->name('api.provider.bookings.items.destroy');
    Route::patch('/bookings/{booking}/confirm', 'confirmBooking')->whereNumber('booking')->name('api.provider.bookings.confirm');
    Route::get('/bookings/{booking}/messages', 'messages')->whereNumber('booking')->name('api.provider.bookings.messages.index');
    Route::post('/bookings/{booking}/messages', 'sendMessage')->whereNumber('booking')->name('api.provider.bookings.messages.store');
});

Route::middleware(['auth:sanctum', 'role:venue_owner'])->prefix('venue')->controller(VenueOwnerApiController::class)->group(function (): void {
    Route::get('/events', 'events')->name('api.venue.events.index');
    Route::get('/events/{event}', 'showEvent')->whereNumber('event')->name('api.venue.events.show');
    Route::post('/events/{event}/scan-provider-qr', 'scanProviderQr')->whereNumber('event')->name('api.venue.events.scan-provider-qr');
});
Route::post('/public/guest/{qr_token}/photos', [EventPhotoController::class, 'storeFromGuest'])
    ->whereUuid('qr_token')
    ->middleware('throttle:20,1')
    ->name('public.guests.photos.store');
Route::get('/public/guest/{qr_token}/photos', [EventPhotoController::class, 'guestIndex'])
    ->whereUuid('qr_token')
    ->middleware('throttle:30,1')
    ->name('public.guests.photos.index');
Route::get('/public/guest/{qr_token}/photos/{photo}', [EventPhotoController::class, 'guestShow'])
    ->whereUuid('qr_token')
    ->whereNumber('photo')
    ->name('public.guests.photos.show');

Route::get('/user', function (Request $request): JsonResponse {
    return response()->json($request->user()?->load(['provider', 'venue']));
})->middleware('auth:sanctum');
