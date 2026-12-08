<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Gestiona solicitudes a proveedores, chat, plazos de entrega, pagos previos y validación QR en salón.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\EventProviderBookingItem;
use App\Models\EventProviderMessage;
use App\Models\Package;
use App\Models\Provider;
use App\Models\ProviderService;
use App\Models\User;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProviderBookingService
{
    public function __construct(
        private EventLifecycle $lifecycle,
        private BudgetService $budget,
        private EventActivityLogger $logger,
    ) {}

    /**
     * Descuento porcentual aplicable a proveedores según el plan del evento.
     */
    public function discountFactor(Event $event): float
    {
        $percent = $event->effectivePlan()->hasModule('discounts')
            ? (int) config('business.provider_discount_percent')
            : 0;

        return (100 - $percent) / 100;
    }

    /**
     * Crea o actualiza solicitudes del organizador hacia proveedores (desde un paquete sugerido o servicios individuales) sin cobrar aún.
     *
     * @param  array{package_id?: int|null, provider_ids?: list<int>, provider_service_ids?: list<int>}  $payload
     * @return Collection<int, EventProviderBooking>
     */
    public function requestFromOrganizer(Event $event, array $payload, User $actor): Collection
    {
        $factor = $this->discountFactor($event);

        return DB::transaction(function () use ($event, $payload, $actor, $factor): Collection {
            $touchedIds = [];

            if (! empty($payload['package_id']) && ! empty($payload['provider_ids'])) {
                $catalogPackage = Package::query()
                    ->whereNull('event_id')
                    ->with(['providers' => fn ($query) => $query->available()])
                    ->findOrFail((int) $payload['package_id']);
                $availableById = $catalogPackage->providers->keyBy('id');

                foreach (array_map('intval', $payload['provider_ids']) as $providerId) {
                    $provider = $availableById->get($providerId);

                    if (! $provider instanceof Provider) {
                        throw ValidationException::withMessages([
                            'provider_ids' => 'Selecciona únicamente proveedores activos incluidos en el paquete.',
                        ]);
                    }

                    $booking = $this->findOrCreateBooking($event, $provider);
                    $this->assertEditable($booking);

                    $unitPrice = round((float) $provider->pivot->price * $factor, 2);
                    $itemName = "{$catalogPackage->name} · {$provider->category}";

                    if (! $booking->items()->where('name', $itemName)->exists()) {
                        $booking->items()->create([
                            'name' => $itemName,
                            'description' => $provider->description ?: $catalogPackage->description,
                            'unit_price' => $unitPrice,
                            'quantity' => 1,
                            'added_by' => 'organizer',
                        ]);
                    }

                    $this->resetConfirmationIfNeeded($booking);
                    $this->syncUnpaidPackageAmount($booking);
                    $touchedIds[] = $booking->id;
                }
            }

            if (! empty($payload['provider_service_ids'])) {
                $services = ProviderService::query()
                    ->with('provider')
                    ->whereIn('id', array_map('intval', $payload['provider_service_ids']))
                    ->where('is_active', true)
                    ->get();

                if ($services->isEmpty()) {
                    throw ValidationException::withMessages([
                        'provider_service_ids' => 'Selecciona al menos un servicio activo de proveedor.',
                    ]);
                }

                foreach ($services as $service) {
                    $provider = $service->provider;

                    if (! $provider instanceof Provider || ! $provider->is_active) {
                        throw ValidationException::withMessages([
                            'provider_service_ids' => 'Uno de los proveedores seleccionados no está disponible.',
                        ]);
                    }

                    $booking = $this->findOrCreateBooking($event, $provider);
                    $this->assertEditable($booking);

                    $unitPrice = round((float) $service->price * $factor, 2);
                    $existing = $booking->items()->where('provider_service_id', $service->id)->first();

                    if ($existing instanceof EventProviderBookingItem) {
                        $existing->update(['quantity' => $existing->quantity + 1]);
                    } else {
                        $booking->items()->create([
                            'provider_service_id' => $service->id,
                            'name' => $service->name,
                            'description' => $service->description,
                            'unit_price' => $unitPrice,
                            'quantity' => 1,
                            'added_by' => 'organizer',
                        ]);
                    }

                    $this->resetConfirmationIfNeeded($booking);
                    $this->syncUnpaidPackageAmount($booking);
                    $touchedIds[] = $booking->id;
                }
            }

            $this->logger->log($event, 'provider_requested', 'Se enviaron solicitudes de servicio a proveedores.', $actor);

            return EventProviderBooking::query()
                ->with(['provider.services', 'items', 'messages.sender', 'event.venue', 'event.user'])
                ->whereIn('id', array_unique($touchedIds))
                ->get();
        });
    }

    /**
     * Agrega un servicio del catálogo del proveedor o un concepto cotizado por chat a una contratación no pagada.
     *
     * @param  array{provider_service_id?: int|null, name?: string|null, description?: string|null, unit_price?: float|int|string|null, quantity?: int|null}  $data
     */
    public function addItem(EventProviderBooking $booking, array $data, string $addedBy): EventProviderBookingItem
    {
        return DB::transaction(function () use ($booking, $data, $addedBy): EventProviderBookingItem {
            $locked = EventProviderBooking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);

            if (! empty($data['provider_service_id'])) {
                $service = ProviderService::query()
                    ->where('provider_id', $locked->provider_id)
                    ->findOrFail((int) $data['provider_service_id']);
                $factor = $this->discountFactor($locked->event);

                $item = $locked->items()->create([
                    'provider_service_id' => $service->id,
                    'name' => $service->name,
                    'description' => $service->description,
                    'unit_price' => round((float) $service->price * $factor, 2),
                    'quantity' => max(1, (int) ($data['quantity'] ?? 1)),
                    'added_by' => $addedBy,
                ]);
            } else {
                $item = $locked->items()->create([
                    'name' => trim((string) ($data['name'] ?? '')),
                    'description' => isset($data['description']) ? trim((string) $data['description']) ?: null : null,
                    'unit_price' => round((float) ($data['unit_price'] ?? 0), 2),
                    'quantity' => max(1, (int) ($data['quantity'] ?? 1)),
                    'added_by' => $addedBy,
                ]);
            }

            if ($addedBy === 'organizer') {
                $this->resetConfirmationIfNeeded($locked);
            }

            $this->syncUnpaidPackageAmount($locked);

            return $item;
        });
    }

    /**
     * Elimina un concepto de una contratación que aún no se ha pagado.
     */
    public function removeItem(EventProviderBooking $booking, EventProviderBookingItem $item): void
    {
        DB::transaction(function () use ($booking, $item): void {
            $locked = EventProviderBooking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);

            if ((int) $item->event_provider_booking_id !== (int) $locked->id) {
                abort(404);
            }

            if ($locked->items()->count() <= 1) {
                throw ValidationException::withMessages([
                    'item' => 'La contratación debe conservar al menos un servicio.',
                ]);
            }

            $item->delete();
            $this->syncUnpaidPackageAmount($locked);
        });
    }

    /**
     * Registra la fecha y hora acordada de entrega y confirma el paquete por parte del proveedor.
     */
    public function confirmScheduleAndPackage(
        EventProviderBooking $booking,
        string $deliveryDate,
        string $deliveryTime,
        ?string $deliveryNotes = null,
    ): EventProviderBooking {
        return DB::transaction(function () use ($booking, $deliveryDate, $deliveryTime, $deliveryNotes): EventProviderBooking {
            $locked = EventProviderBooking::query()
                ->with(['event', 'items'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, [EventProviderBooking::STATUS_DELIVERED, EventProviderBooking::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Esta contratación ya no admite cambios en su programación.',
                ]);
            }

            if ($locked->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Agrega al menos un servicio o paquete antes de confirmar.',
                ]);
            }

            $today = $this->lifecycle->today();
            $eventDate = CarbonImmutable::parse($locked->event->event_date->toDateString(), 'UTC');
            $delivery = CarbonImmutable::parse($deliveryDate, 'UTC');
            $earliestWindow = $eventDate->subDays(7);
            $noticeDeadline = $eventDate->subDays(7);
            $createdDate = CarbonImmutable::parse(
                $locked->created_at->timezone(config('business.timezone'))->toDateString(),
                'UTC',
            );

            // Si la solicitud se hizo con >= 7 días de anticipación, debe avisarse a más tardar 7 días antes del evento.
            if ($createdDate->lte($noticeDeadline) && $today->gt($noticeDeadline) && $locked->confirmed_at === null) {
                throw ValidationException::withMessages([
                    'delivery_date' => 'El plazo para avisar la entrega venció: debía confirmarse al menos 7 días antes del evento.',
                ]);
            }

            if ($delivery->lt($earliestWindow) || $delivery->gt($eventDate)) {
                throw ValidationException::withMessages([
                    'delivery_date' => sprintf(
                        'La entrega debe programarse entre una semana antes (%s) y el día del evento (%s).',
                        $earliestWindow->format('d/m/Y'),
                        $eventDate->format('d/m/Y'),
                    ),
                ]);
            }

            if ($delivery->lt($today)) {
                throw ValidationException::withMessages([
                    'delivery_date' => 'La fecha de entrega no puede ser anterior a hoy.',
                ]);
            }

            if ($locked->status !== EventProviderBooking::STATUS_PAID && $delivery->lte($today)) {
                throw ValidationException::withMessages([
                    'delivery_date' => 'La fecha de entrega debe ser al menos mañana para permitir el pago previo un día antes.',
                ]);
            }

            $locked->update([
                'delivery_date' => $delivery->toDateString(),
                'delivery_time' => $deliveryTime,
                'delivery_notes' => $deliveryNotes,
                'confirmed_at' => $locked->confirmed_at ?? now(),
                'status' => $locked->status === EventProviderBooking::STATUS_PAID
                    ? EventProviderBooking::STATUS_PAID
                    : EventProviderBooking::STATUS_CONFIRMED,
            ]);

            $this->syncUnpaidPackageAmount($locked);

            return $locked->fresh(['provider.services', 'items', 'messages.sender', 'event.venue', 'event.user']);
        });
    }

    /**
     * Registra un mensaje en el chat de la contratación y marca como leídos los de la contraparte.
     */
    public function sendMessage(EventProviderBooking $booking, User $sender, string $senderRole, string $body): EventProviderMessage
    {
        return DB::transaction(function () use ($booking, $sender, $senderRole, $body): EventProviderMessage {
            $booking->messages()
                ->where('sender_role', '!=', $senderRole)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return $booking->messages()->create([
                'sender_user_id' => $sender->id,
                'sender_role' => $senderRole,
                'body' => trim($body),
            ])->load('sender');
        });
    }

    /**
     * Marca como leídos los mensajes enviados por la contraparte.
     */
    public function markMessagesRead(EventProviderBooking $booking, string $viewerRole): void
    {
        $booking->messages()
            ->where('sender_role', '!=', $viewerRole)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Verifica que el organizador pueda pagar la contratación (confirmada, >= 1 día antes de entrega y dentro del presupuesto).
     */
    public function assertCanPay(EventProviderBooking $booking): void
    {
        $booking->loadMissing(['event.venue', 'items', 'provider']);

        if ($booking->status === EventProviderBooking::STATUS_PAID || $booking->status === EventProviderBooking::STATUS_DELIVERED) {
            throw ValidationException::withMessages([
                'booking' => 'Este servicio ya fue pagado.',
            ]);
        }

        if ($booking->status !== EventProviderBooking::STATUS_CONFIRMED || $booking->delivery_date === null || $booking->delivery_time === null) {
            throw ValidationException::withMessages([
                'booking' => 'El proveedor debe confirmar el paquete y la fecha de entrega antes de realizar el pago.',
            ]);
        }

        $today = $this->lifecycle->today();
        $delivery = CarbonImmutable::parse($booking->delivery_date->toDateString(), 'UTC');

        if ($today->gt($delivery->subDay())) {
            throw ValidationException::withMessages([
                'booking' => 'El pago debe realizarse al menos un día antes de la fecha de entrega acordada ('.$delivery->format('d/m/Y').').',
            ]);
        }

        $total = $booking->totalAmount();

        if ($total <= 0) {
            throw ValidationException::withMessages([
                'booking' => 'El monto a pagar debe ser mayor a cero.',
            ]);
        }

        if ((float) $booking->event->total_budget > 0 && $total > $this->budget->calculateAvailableBudget($booking->event)) {
            throw ValidationException::withMessages([
                'booking' => 'El total acordado con el proveedor ($'.number_format($total, 2).') supera tu presupuesto disponible.',
            ]);
        }
    }

    /**
     * Crea o actualiza el Package asociado a la contratación para procesarlo por la pasarela de pago.
     */
    public function preparePaymentPackage(EventProviderBooking $booking): Package
    {
        return DB::transaction(function () use ($booking): Package {
            $locked = EventProviderBooking::query()
                ->with(['event.venue', 'items', 'provider', 'package'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertCanPay($locked);

            $total = $locked->totalAmount();
            $package = $locked->package;

            if (! $package instanceof Package || $package->is_paid) {
                $package = $locked->event->packages()->make([
                    'is_paid' => false,
                    'payment_reference' => (string) Str::uuid(),
                ]);
            }

            $itemNames = $locked->items->pluck('name')->implode(', ');
            $package->fill([
                'category' => $locked->event->category,
                'name' => "Servicio: {$locked->provider->name}",
                'description' => Str::limit($itemNames, 240),
                'estimated_price' => $total,
            ])->save();

            $package->providers()->sync([
                $locked->provider_id => ['price' => $total],
            ]);

            if ((int) $locked->package_id !== (int) $package->id) {
                $locked->update(['package_id' => $package->id]);
            }

            return $package;
        });
    }

    /**
     * Sincroniza la contratación como pagada cuando se confirma el pago de su Package asociado.
     */
    public function markPackageBookingsPaid(Package $package): void
    {
        EventProviderBooking::query()
            ->where('package_id', $package->id)
            ->whereNotIn('status', [EventProviderBooking::STATUS_PAID, EventProviderBooking::STATUS_DELIVERED])
            ->update([
                'status' => EventProviderBooking::STATUS_PAID,
                'paid_at' => now(),
            ]);
    }

    /**
     * Evalúa si el QR de entrega está habilitado para mostrarse al proveedor.
     *
     * @return array{qr_enabled: bool, qr_token: string|null, reason: string}
     */
    public function qrState(EventProviderBooking $booking): array
    {
        if ($booking->confirmed_at === null || $booking->delivery_date === null || $booking->delivery_time === null) {
            return [
                'qr_enabled' => false,
                'qr_token' => null,
                'reason' => 'Confirma primero los servicios y la fecha/hora de entrega.',
            ];
        }

        if (! in_array($booking->status, [EventProviderBooking::STATUS_PAID, EventProviderBooking::STATUS_DELIVERED], true) || $booking->paid_at === null) {
            return [
                'qr_enabled' => false,
                'qr_token' => null,
                'reason' => 'Se habilitará cuando el organizador realice el pago (mínimo 1 día antes de la entrega).',
            ];
        }

        $paidDate = CarbonImmutable::parse(
            $booking->paid_at->timezone(config('business.timezone'))->toDateString(),
            'UTC',
        );
        $deliveryDate = CarbonImmutable::parse($booking->delivery_date->toDateString(), 'UTC');

        if ($paidDate->gt($deliveryDate->subDay())) {
            return [
                'qr_enabled' => false,
                'qr_token' => null,
                'reason' => 'El pago no se registró con al menos un día de anticipación a la entrega.',
            ];
        }

        return [
            'qr_enabled' => true,
            'qr_token' => $booking->qr_token,
            'reason' => $booking->status === EventProviderBooking::STATUS_DELIVERED
                ? 'Entrega validada en el salón.'
                : 'QR activo para presentar en el salón el día de la entrega.',
        ];
    }

    /**
     * Fecha desde la que el dueño del salón puede consultar proveedores, escáner QR y acomodo 2D (7 días antes).
     */
    public function venueAvailableFrom(Event $event): CarbonImmutable
    {
        return CarbonImmutable::parse($event->event_date->toDateString(), 'UTC')->subDays(7);
    }

    /**
     * Indica si el dueño del salón ya tiene habilitado el detalle operativo del evento (desde 7 días antes).
     */
    public function isVenueDetailAvailable(Event $event): bool
    {
        if ($event->cancelled_at !== null) {
            return false;
        }

        $today = $this->lifecycle->today();
        $eventDate = CarbonImmutable::parse($event->event_date->toDateString(), 'UTC');

        return $today->gte($eventDate->subDays(7)) && $today->lte($eventDate->addDays(1 + (int) config('business.history_days')));
    }

    /**
     * Escanea y valida el QR de un proveedor que llega a entregar al salón.
     */
    public function scanProviderQr(Venue $venue, Event $event, string $qrToken, User $scanner): EventProviderBooking
    {
        if ((int) $event->venue_id !== (int) $venue->id) {
            abort(403, 'Este evento no pertenece a tu salón.');
        }

        if (! $this->isVenueDetailAvailable($event)) {
            throw ValidationException::withMessages([
                'qr_token' => 'El escaneo de proveedores solo está disponible desde una semana antes del evento.',
            ]);
        }

        return DB::transaction(function () use ($event, $qrToken, $scanner): EventProviderBooking {
            $booking = EventProviderBooking::query()
                ->with(['provider', 'items'])
                ->where('event_id', $event->id)
                ->where('qr_token', trim($qrToken))
                ->lockForUpdate()
                ->first();

            if (! $booking instanceof EventProviderBooking) {
                throw ValidationException::withMessages([
                    'qr_token' => 'El código QR no corresponde a ningún proveedor registrado para este evento.',
                ]);
            }

            if ($booking->status === EventProviderBooking::STATUS_DELIVERED) {
                throw ValidationException::withMessages([
                    'qr_token' => "La entrega de {$booking->provider->name} ya fue registrada anteriormente.",
                ]);
            }

            $qrState = $this->qrState($booking);

            if (! $qrState['qr_enabled']) {
                throw ValidationException::withMessages([
                    'qr_token' => "Este proveedor no tiene entrega habilitada: {$qrState['reason']}",
                ]);
            }

            $today = $this->lifecycle->today();
            $deliveryDate = CarbonImmutable::parse($booking->delivery_date->toDateString(), 'UTC');

            if (! $today->equalTo($deliveryDate)) {
                throw ValidationException::withMessages([
                    'qr_token' => sprintf(
                        'La entrega de %s está programada para el %s, no para hoy (%s).',
                        $booking->provider->name,
                        $deliveryDate->format('d/m/Y'),
                        $today->format('d/m/Y'),
                    ),
                ]);
            }

            $booking->update([
                'status' => EventProviderBooking::STATUS_DELIVERED,
                'delivered_at' => now(),
                'scanned_by_user_id' => $scanner->id,
            ]);

            $this->logger->log(
                $event,
                'provider_delivered',
                "Llegada y entrega validada por QR para el proveedor {$booking->provider->name}.",
                $scanner,
            );

            return $booking->fresh(['provider', 'items']);
        });
    }

    /**
     * Formato uniforme de contratación para respuestas Inertia y JSON móvil.
     *
     * @return array<string, mixed>
     */
    public function serializeBooking(EventProviderBooking $booking, string $viewerRole): array
    {
        $booking->loadMissing(['provider.services', 'items', 'event.venue', 'event.user']);
        $timezone = config('business.timezone');
        $today = $this->lifecycle->today();
        $eventDate = CarbonImmutable::parse($booking->event->event_date->toDateString(), 'UTC');
        $earliestDelivery = $eventDate->subDays(7);
        $minConfirmableDelivery = $today->addDay()->gt($earliestDelivery) ? $today->addDay() : $earliestDelivery;
        $noticeDeadline = $eventDate->subDays(7);
        $createdDate = CarbonImmutable::parse(
            $booking->created_at->timezone($timezone)->toDateString(),
            'UTC',
        );
        $requiresSevenDayNotice = $createdDate->lte($noticeDeadline);
        $noticeExpired = $requiresSevenDayNotice && $today->gt($noticeDeadline) && $booking->confirmed_at === null;

        $deliveryDateObj = $booking->delivery_date
            ? CarbonImmutable::parse($booking->delivery_date->toDateString(), 'UTC')
            : null;
        $canPayNow = $booking->status === EventProviderBooking::STATUS_CONFIRMED
            && $deliveryDateObj !== null
            && $today->lte($deliveryDateObj->subDay());

        $qr = $this->qrState($booking);
        $unreadCount = $booking->messages()
            ->where('sender_role', '!=', $viewerRole)
            ->whereNull('read_at')
            ->count();

        return [
            'id' => $booking->id,
            'event_id' => $booking->event_id,
            'provider_id' => $booking->provider_id,
            'package_id' => $booking->package_id,
            'status' => $booking->status,
            'status_label' => match ($booking->status) {
                EventProviderBooking::STATUS_REQUESTED => 'Solicitado (pendiente de confirmar)',
                EventProviderBooking::STATUS_CONFIRMED => 'Confirmado por proveedor (listo para pago)',
                EventProviderBooking::STATUS_PAID => 'Pagado · Entrega programada',
                EventProviderBooking::STATUS_DELIVERED => 'Entregado en salón',
                EventProviderBooking::STATUS_CANCELLED => 'Cancelado',
                default => $booking->status,
            },
            'total_amount' => $booking->totalAmount(),
            'delivery_date' => $booking->delivery_date?->toDateString(),
            'delivery_time' => $booking->delivery_time,
            'delivery_notes' => $booking->delivery_notes,
            'confirmed_at' => $booking->confirmed_at?->timezone($timezone)->format('Y-m-d H:i'),
            'paid_at' => $booking->paid_at?->timezone($timezone)->format('Y-m-d H:i'),
            'delivered_at' => $booking->delivered_at?->timezone($timezone)->format('Y-m-d H:i'),
            'min_delivery_date' => $minConfirmableDelivery->lte($eventDate) ? $minConfirmableDelivery->toDateString() : $eventDate->toDateString(),
            'max_delivery_date' => $eventDate->toDateString(),
            'notice_deadline' => $requiresSevenDayNotice ? $noticeDeadline->toDateString() : $eventDate->subDay()->toDateString(),
            'notice_expired' => $noticeExpired,
            'can_edit_items' => ! in_array($booking->status, [EventProviderBooking::STATUS_PAID, EventProviderBooking::STATUS_DELIVERED, EventProviderBooking::STATUS_CANCELLED], true),
            'can_pay' => $canPayNow,
            'payment_deadline' => $deliveryDateObj?->subDay()->toDateString(),
            'qr_enabled' => $qr['qr_enabled'],
            'qr_token' => $viewerRole === 'provider' ? $qr['qr_token'] : null,
            'qr_reason' => $qr['reason'],
            'unread_count' => $unreadCount,
            'provider' => [
                'id' => $booking->provider->id,
                'name' => $booking->provider->name,
                'category' => $booking->provider->category,
                'contact_info' => $booking->provider->contact_info,
                'image_url' => $booking->provider->image_url,
                'services' => $booking->provider->services
                    ->where('is_active', true)
                    ->values()
                    ->map(fn (ProviderService $service): array => [
                        'id' => $service->id,
                        'name' => $service->name,
                        'category' => $service->category,
                        'description' => $service->description,
                        'price' => (float) $service->price,
                    ])
                    ->all(),
            ],
            'event' => [
                'id' => $booking->event->id,
                'name' => $booking->event->name,
                'category' => $booking->event->category,
                'event_date' => $booking->event->event_date->toDateString(),
                'event_time' => $booking->event->event_time ?? '18:00',
                'guest_count' => $booking->event->guest_count,
                'organizer_name' => $booking->event->user?->name,
                'organizer_email' => $booking->event->user?->email,
                'venue_name' => $booking->event->venue?->name ?? 'Espacio propio del organizador',
                'venue_address' => $booking->event->venue?->address ?? 'Dirección acordada por chat',
            ],
            'items' => $booking->items->map(fn (EventProviderBookingItem $item): array => [
                'id' => $item->id,
                'provider_service_id' => $item->provider_service_id,
                'name' => $item->name,
                'description' => $item->description,
                'unit_price' => (float) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'subtotal' => round((float) $item->unit_price * max(1, (int) $item->quantity), 2),
                'added_by' => $item->added_by,
            ])->values()->all(),
        ];
    }

    private function findOrCreateBooking(Event $event, Provider $provider): EventProviderBooking
    {
        return EventProviderBooking::query()->firstOrCreate(
            ['event_id' => $event->id, 'provider_id' => $provider->id],
            [
                'status' => EventProviderBooking::STATUS_REQUESTED,
                'qr_token' => (string) Str::uuid(),
            ],
        );
    }

    private function assertEditable(EventProviderBooking $booking): void
    {
        if (in_array($booking->status, [EventProviderBooking::STATUS_PAID, EventProviderBooking::STATUS_DELIVERED], true)) {
            throw ValidationException::withMessages([
                'booking' => 'Esta contratación ya fue pagada y no admite cambios en sus paquetes.',
            ]);
        }
    }

    private function resetConfirmationIfNeeded(EventProviderBooking $booking): void
    {
        if ($booking->status === EventProviderBooking::STATUS_CONFIRMED) {
            $booking->update([
                'status' => EventProviderBooking::STATUS_REQUESTED,
                'confirmed_at' => null,
            ]);
        }
    }

    private function syncUnpaidPackageAmount(EventProviderBooking $booking): void
    {
        if ($booking->package_id === null) {
            return;
        }

        $package = Package::query()->find($booking->package_id);

        if ($package instanceof Package && ! $package->is_paid) {
            $total = $booking->fresh('items')->totalAmount();
            $package->update(['estimated_price' => $total]);
            $package->providers()->sync([$booking->provider_id => ['price' => $total]]);
        }
    }
}
