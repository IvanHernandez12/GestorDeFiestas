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
 * @descripción Crea cobros de prueba de un peso en MercadoPago Sandbox.
 */

namespace App\Services;

use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\MercadoPagoConfig;
use RuntimeException;

class MercadoPagoSandbox
{
    public const CONFIGURATION_MESSAGE = 'Configura credenciales TEST, la clave de firma y una URL HTTPS pública para el webhook de MercadoPago.';

    /**
     * Indica si hay credenciales de prueba y URL de notificación.
     */
    public function isConfigured(): bool
    {
        $notificationUrl = (string) config('services.mercadopago.webhook_url');

        return str_starts_with((string) config('services.mercadopago.access_token'), 'TEST-')
            && str_starts_with((string) config('services.mercadopago.public_key'), 'TEST-')
            && (string) config('services.mercadopago.webhook_secret') !== ''
            && parse_url($notificationUrl, PHP_URL_SCHEME) === 'https'
            && filter_var($notificationUrl, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @param  array<string, int|string>  $metadata
     * @return array{id: string, url: string}
     *
     * @throws RuntimeException cuando MercadoPago no entrega un enlace de pago válido.
     */
    public function checkout(string $reference, string $itemId, string $title, string $description, array $metadata): array
    {
        MercadoPagoConfig::setAccessToken((string) config('services.mercadopago.access_token'));

        $preference = (new PreferenceClient)->create([
            'items' => [[
                'id' => $itemId,
                'title' => $title,
                'description' => $description,
                'quantity' => 1,
                'currency_id' => 'MXN',
                'unit_price' => 1.00,
            ]],
            'external_reference' => $reference,
            'notification_url' => (string) config('services.mercadopago.webhook_url'),
            'metadata' => $metadata,
        ]);

        $url = $preference->sandbox_init_point;

        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('MercadoPago no devolvió una URL de checkout Sandbox.');
        }

        return ['id' => (string) $preference->id, 'url' => $url];
    }
}
