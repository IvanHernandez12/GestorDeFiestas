<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Puebla la base de desarrollo con registros ficticios para revisar el sistema con volumen.
 */

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Models\Provider;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventLifecycle;
use App\Services\TableDistributionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    /** Todo lo que crea este seeder usa este dominio, para poder rehacerlo sin tocar datos reales. */
    public const DOMAIN = '@demo.bigbitbyte.test';

    public const ORGANIZER_EMAIL = 'organizador'.self::DOMAIN;

    private const FIRST_NAMES = ['Ana', 'Luis', 'María', 'Carlos', 'Sofía', 'Diego', 'Valeria', 'Javier', 'Camila', 'Andrés', 'Fernanda', 'Miguel', 'Regina', 'Héctor', 'Paola', 'Ricardo', 'Ximena', 'Óscar', 'Daniela', 'Emilio', 'Renata', 'Tomás', 'Julieta', 'Iván', 'Natalia', 'Rodrigo', 'Lucía', 'Mauricio', 'Elena', 'Santiago'];

    private const LAST_NAMES = ['García', 'Martínez', 'López', 'Hernández', 'Ramírez', 'Torres', 'Flores', 'Rivera', 'Gómez', 'Díaz', 'Cruz', 'Morales', 'Reyes', 'Ortiz', 'Gutiérrez', 'Chávez', 'Ramos', 'Mendoza', 'Vargas', 'Castillo', 'Navarro', 'Salinas', 'Pineda', 'Ibarra'];

    private const CATEGORIES = ['Familia', 'Amigos', 'Trabajo', 'Invitados especiales'];

    /**
     * Eventos del organizador principal: nombre, categoría, días respecto a hoy e invitados.
     * Los de -1 en adelante ocupan lugar en el plan (7 de 8); los anteriores son historial.
     */
    private const EVENTS = [
        ['Boda de Ana y Luis', 'Boda', 21, 250],
        ['XV años de Sofía', 'XV años', 34, 140],
        ['Cena anual de equipo', 'Evento corporativo', 48, 120],
        ['Graduación Generación 2027', 'Graduación', 75, 180],
        ['Cumpleaños 60 de Don Ernesto', 'Cumpleaños', 130, 64],
        ['Aniversario Familia Rivera', 'Otro', 0, 90],
        ['Brindis de lanzamiento', 'Evento corporativo', -1, 56],
        ['Boda civil de Paola y Diego', 'Boda', -4, 72],
        ['Fiesta de fin de cursos', 'Graduación', -8, 110],
        ['Cumpleaños de Camila', 'Cumpleaños', -12, 40],
        ['Posada vecinal', 'Otro', -15, 48],
    ];

    /**
     * Crea el conjunto de datos de demostración, reemplazando el anterior.
     */
    public function run(EventLifecycle $lifecycle, TableDistributionService $distribution): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder no se ejecuta en producción.');
        }

        $this->callOnce([PlanSeeder::class]);

        if (Venue::query()->doesntExist()) {
            $this->callOnce([VenueSeeder::class]);
        }

        if (Provider::query()->doesntExist()) {
            $this->callOnce([ProviderSeeder::class, PackageSeeder::class]);
        }

        mt_srand(2026);
        $password = config('business.demo_password') ?: Str::password(14, symbols: false);

        DB::transaction(function () use ($lifecycle, $distribution, $password): void {
            $this->removePrevious();

            $organizer = $this->account('Organizadora Demo', self::ORGANIZER_EMAIL, UserRole::Organizer, 'advanced', $password);

            foreach (self::EVENTS as $index => [$name, $category, $days, $guests]) {
                $event = $this->event($organizer, $name, $category, $lifecycle->today()->addDays($days)->toDateString(), $guests, 'advanced');
                $this->fill($event, $distribution, $days);

                if ($days <= 0) {
                    $this->photos($event, $index === 5 ? 18 : 8);
                }
            }

            $this->otherOrganizers($lifecycle, $distribution, $password);
            $this->providerAccounts($password);
            $this->venueOwnerAccounts($password);
            $this->demoProviderBookings($organizer, $lifecycle);
            $this->contactMessages();
        });

        $this->command?->info('Cuenta de demostración: '.self::ORGANIZER_EMAIL);
        $this->command?->info('Contraseña de las cuentas de demostración: '.$password);
    }

    /**
     * Borra únicamente lo que este seeder creó antes.
     */
    private function removePrevious(): void
    {
        $users = User::query()->where('email', 'like', '%'.self::DOMAIN);

        Event::query()->whereIn('user_id', (clone $users)->select('id'))->pluck('id')
            ->each(fn (int $id) => Storage::disk('local')->deleteDirectory("event-photos/{$id}"));
        Venue::query()->whereIn('user_id', (clone $users)->select('id'))->update(['user_id' => null]);

        $providerIds = Provider::query()->whereIn('user_id', (clone $users)->select('id'))->pluck('id');
        $providerIds->each(fn (int $id) => Storage::disk('local')->deleteDirectory("provider-images/{$id}"));
        Provider::query()->whereIn('id', $providerIds)->delete();

        $users->get()->each->delete();
        ContactMessage::query()->where('email', 'like', '%'.self::DOMAIN)->delete();
    }

    private function account(string $name, string $email, UserRole $role, string $plan, string $password, bool $isActive = true): User
    {
        return User::query()->create([
            'plan_id' => Plan::fromCatalog($plan)->id,
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function event(User $user, string $name, string $category, string $date, int $guests, string $planSlug): Event
    {
        $plan = Plan::fromCatalog($planSlug);
        $venue = Venue::query()->where('capacity', '>=', $guests)->orderBy('capacity')->first();

        $event = $user->events()->create([
            'plan_id' => $plan->id,
            'venue_id' => $venue?->id,
            'name' => $name,
            'category' => $category,
            'event_date' => $date,
            'date_confirmed_at' => now(),
            'guest_count' => $guests,
            'total_budget' => $planSlug === 'free' ? 0 : $guests * mt_rand(600, 1100),
            'rules' => "Confirma tu asistencia antes del evento.\nPresenta tu pase QR en la entrada.",
            'public_uuid' => (string) Str::uuid(),
        ]);

        if ($planSlug !== 'free') {
            PlanPurchase::query()->create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'from_plan_id' => Plan::free()->id,
                'to_plan_id' => $plan->id,
                'amount' => $plan->price,
                'status' => PlanPurchase::STATUS_PAID,
                'reference' => (string) Str::uuid(),
                'paid_at' => now(),
            ]);
        }

        return $event;
    }

    /**
     * Agrega categorías, mesas, invitados, paquete y bitácora a un evento.
     */
    private function fill(Event $event, TableDistributionService $distribution, int $days): void
    {
        $assigned = 0;

        foreach (array_slice(self::CATEGORIES, 0, mt_rand(3, 4)) as $position => $name) {
            $quota = (int) floor($event->guest_count * [0.35, 0.25, 0.2, 0.08][$position]);
            $assigned += $quota;
            $event->guestCategories()->create([
                'name' => $name,
                'guest_count' => max(1, $quota),
                'priority' => $position + 1,
                'color' => GuestCategory::COLORS[$position],
                'public_uuid' => (string) Str::uuid(),
            ]);
        }

        $distribution->distribute($event);
        $this->guests($event, $days);

        if ($event->total_budget > 0) {
            $this->package($event);
        }

        $this->activity($event);
    }

    /**
     * Registra invitados con respuestas variadas y sienta a la mayoría en su categoría.
     */
    private function guests(Event $event, int $days): void
    {
        $number = 0;

        foreach ($event->guestCategories()->get() as $category) {
            $seats = $event->tables()->where('guest_category_id', $category->id)->orderBy('table_number')->get()
                ->flatMap(fn ($table): array => array_map(fn (int $seat): array => [$table->id, $seat], range(1, $table->capacity)))
                ->values();
            $total = (int) floor($category->guest_count * mt_rand(75, 98) / 100);

            for ($index = 0; $index < $total; $index++) {
                $roll = mt_rand(1, 100);
                $status = match (true) {
                    $roll <= ($days <= 0 ? 82 : 58) => Guest::STATUS_CONFIRMED,
                    $roll <= ($days <= 0 ? 92 : 70) => Guest::STATUS_REJECTED,
                    default => Guest::STATUS_PENDING,
                };
                $seat = $status !== Guest::STATUS_REJECTED && mt_rand(1, 100) <= 85 ? $seats->shift() : null;
                $name = $this->personName();
                $attended = $days <= 0 && $status === Guest::STATUS_CONFIRMED && mt_rand(1, 100) <= ($days === 0 ? 45 : 90);

                $guest = new Guest([
                    'event_id' => $event->id,
                    'name' => $name,
                    'email' => Str::slug($name, '.').'.'.$event->id.'.'.(++$number).'@example.test',
                    'guest_category_id' => $category->id,
                    'qr_token' => (string) Str::uuid(),
                    'invitation_status' => $status,
                    'table_id' => $seat[0] ?? null,
                    'seat_number' => $seat[1] ?? null,
                    'attended_at' => $attended ? $event->event_date->copy()->setTime(19, mt_rand(0, 59)) : null,
                ]);
                $guest->status = $status;
                $guest->save();
            }
        }
    }

    /**
     * Contrata un paquete con proveedores sin cuenta de distintas categorías.
     */
    private function package(Event $event): void
    {
        $providers = Provider::query()->available()->orderBy('id')->get()
            ->shuffle(mt_rand())
            ->unique('category')
            ->take(4);

        if ($providers->isEmpty()) {
            return;
        }

        $package = $event->packages()->create([
            'category' => $event->category,
            'name' => 'Paquete de '.$event->name,
            'description' => 'Selección de proveedores para la demostración.',
            'estimated_price' => $providers->sum('price'),
        ]);
        $package->providers()->attach($providers->mapWithKeys(fn (Provider $provider): array => [$provider->id => ['price' => $provider->price]])->all());
    }

    private function activity(Event $event): void
    {
        $entries = [
            ['event_created', 'Se creó el evento.'],
            ['plan_upgraded', 'Se activó el plan Avanzado en modo de demostración.'],
            ['guests_added', 'Se registraron invitados.'],
            ['layout_updated', 'Se actualizó el plano del salón.'],
            ['package_selected', 'Se eligió un paquete de proveedores.'],
        ];

        foreach ($entries as [$action, $description]) {
            $event->activities()->create(['user_id' => $event->user_id, 'action' => $action, 'description' => $description]);
        }
    }

    /**
     * Genera imágenes PNG válidas de demostración y las vincula a invitados asistentes.
     */
    private function photos(Event $event, int $total): void
    {
        $attendedGuests = $event->guests()->whereNotNull('attended_at')->pluck('id')->all();

        for ($index = 1; $index <= $total; $index++) {
            [$contents, $ext] = $this->generatedImage($index);
            $path = "event-photos/{$event->id}/demo-{$index}.{$ext}";
            Storage::disk('local')->put($path, $contents);
            $guestId = $attendedGuests !== [] ? $attendedGuests[($index - 1) % count($attendedGuests)] : null;
            $event->photos()->create([
                'guest_id' => $guestId,
                'path' => $path,
                'original_name' => "demo-{$index}.{$ext}",
                'size' => strlen($contents),
            ]);
        }
    }

    /**
     * Genera una imagen binaria (JPEG con GD o PNG puro como respaldo).
     *
     * @return array{0: string, 1: string}
     */
    private function generatedImage(int $index): array
    {
        if (extension_loaded('gd')) {
            return [$this->gdJpegBytes($index), 'jpg'];
        }

        return [$this->purePngBytes($index), 'png'];
    }

    private function gdJpegBytes(int $index): string
    {
        $image = imagecreatetruecolor(960, 640);
        imagefill($image, 0, 0, imagecolorallocate($image, mt_rand(20, 90), mt_rand(40, 120), mt_rand(110, 220)));

        for ($circle = 0; $circle < 14; $circle++) {
            $color = imagecolorallocatealpha($image, mt_rand(120, 255), mt_rand(120, 255), mt_rand(150, 255), mt_rand(60, 100));
            $size = mt_rand(60, 340);
            imagefilledellipse($image, mt_rand(0, 960), mt_rand(0, 640), $size, $size, $color);
        }

        imagestring($image, 5, 24, 600, "Foto de demostracion {$index}", imagecolorallocate($image, 255, 255, 255));
        ob_start();
        imagejpeg($image, null, 80);

        return (string) ob_get_clean();
    }

    /**
     * Construye un PNG válido en color sin depender de la extensión GD.
     */
    private function purePngBytes(int $index): string
    {
        $width = 240;
        $height = 160;
        $rBase = ($index * 53) % 180 + 40;
        $gBase = ($index * 97) % 180 + 40;
        $bBase = ($index * 151) % 160 + 60;
        $raw = '';

        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00";

            for ($x = 0; $x < $width; $x++) {
                $accent = (($x - 120) * ($x - 120) + ($y - 80) * ($y - 80)) < 1600;
                $r = $accent ? 250 : min(255, $rBase + (int) ($x / 4));
                $g = $accent ? 204 : min(255, $gBase + (int) ($y / 3));
                $b = $accent ? 21 : $bBase;
                $raw .= chr($r).chr($g).chr($b);
            }
        }

        $chunk = function (string $type, string $data): string {
            return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        };

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', (string) gzcompress($raw, 6))
            .$chunk('IEND', '');
    }

    /**
     * Cuentas organizadoras adicionales para llenar la administración de usuarios.
     */
    private function otherOrganizers(EventLifecycle $lifecycle, TableDistributionService $distribution, string $password): void
    {
        for ($index = 1; $index <= 30; $index++) {
            $plan = ['free', 'free', 'basic', 'basic', 'intermediate'][mt_rand(0, 4)];
            $user = $this->account($this->personName(), "usuario{$index}".self::DOMAIN, UserRole::Organizer, $plan, $password, $index % 11 !== 0);
            $events = $plan === 'free' ? 1 : mt_rand(1, 3);

            for ($count = 0; $count < $events; $count++) {
                $days = mt_rand(16, 150);
                $category = ['Boda', 'Cumpleaños', 'XV años', 'Graduación', 'Evento corporativo'][mt_rand(0, 4)];
                $event = $this->event($user, "{$category} de {$this->personName()}", $category, $lifecycle->today()->addDays($days)->toDateString(), $plan === 'free' ? 10 : mt_rand(24, 50), $plan);
                $this->fill($event, $distribution, $days);
            }
        }
    }

    private function providerAccounts(string $password): void
    {
        $catalog = [['Banquete', 18000], ['Pastel', 2500], ['Sonido', 6000], ['Pista', 4500], ['Fotografía', 7000], ['Decoración', 5200]];

        for ($index = 1; $index <= 12; $index++) {
            [$category, $price] = $catalog[$index % count($catalog)];
            $user = $this->account($this->personName(), "proveedor{$index}".self::DOMAIN, UserRole::Provider, 'free', $password);
            $provider = Provider::query()->create([
                'user_id' => $user->id,
                'name' => "{$category} Demo {$index}",
                'category' => $category,
                'price' => $price + mt_rand(0, 40) * 100,
                'capacity' => mt_rand(50, 300),
                'contact_info' => "contacto{$index}@example.test",
                'description' => 'Proveedor ficticio para demostración.',
                'is_active' => $index % 5 !== 0,
            ]);

            if ($index <= 2) {
                [$contents, $ext] = $this->generatedImage($index + 100);
                $brandPath = "provider-images/{$provider->id}/marca-demo.{$ext}";
                Storage::disk('local')->put($brandPath, $contents);
                $provider->update(['image_path' => $brandPath]);
            }
            $provider->services()->createMany([
                [
                    'name' => "Paquete Base {$category}",
                    'category' => $category,
                    'description' => 'Servicio estándar incluido en cotización inicial.',
                    'price' => $provider->price,
                    'is_active' => true,
                ],
                [
                    'name' => "Paquete Premium {$category}",
                    'category' => $category,
                    'description' => 'Servicio extendido con cobertura completa.',
                    'price' => round((float) $provider->price * 1.4, 2),
                    'is_active' => true,
                ],
            ]);
        }
    }

    private function venueOwnerAccounts(string $password): void
    {
        $assignments = [
            'salon1'.self::DOMAIN => Venue::query()->whereNull('user_id')->orderByDesc('capacity')->orderBy('id')->first(),
            'salon2'.self::DOMAIN => Venue::query()->whereNull('user_id')->where('name', 'Salón Los Amates Metepec')->first(),
            'salon3'.self::DOMAIN => Venue::query()->whereNull('user_id')->where('name', 'Salones de fiestas Alvi Toluca')->first(),
        ];

        foreach ($assignments as $email => $venue) {
            if ($venue === null) {
                continue;
            }

            $owner = $this->account("Encargado {$venue->name}", $email, UserRole::VenueOwner, 'free', $password);
            $venue->update(['user_id' => $owner->id]);
        }
    }

    private function demoProviderBookings(User $organizer, EventLifecycle $lifecycle): void
    {
        $providers = collect([1, 2, 3])
            ->mapWithKeys(function (int $num): array {
                $provider = Provider::query()
                    ->with('services')
                    ->whereHas('user', fn ($query) => $query->where('email', "proveedor{$num}".self::DOMAIN))
                    ->first();

                return [$num => $provider];
            });

        $provider1 = $providers->get(1);
        $provider2 = $providers->get(2);
        $provider3 = $providers->get(3);

        $todayEvent = $organizer->events()->where('name', 'Aniversario Familia Rivera')->first();
        $today = $lifecycle->today();

        if ($todayEvent !== null) {
            if ($provider1 !== null && $provider1->services->isNotEmpty()) {
                $service1 = $provider1->services->first();
                $booking1 = EventProviderBooking::query()->create([
                    'event_id' => $todayEvent->id,
                    'provider_id' => $provider1->id,
                    'status' => EventProviderBooking::STATUS_PAID,
                    'delivery_date' => $today->toDateString(),
                    'delivery_time' => '14:00',
                    'delivery_notes' => 'Acceso por puerta de servicio.',
                    'confirmed_at' => now()->subDays(8),
                    'paid_at' => now()->subDays(2),
                    'qr_token' => (string) Str::uuid(),
                ]);
                $booking1->items()->create([
                    'provider_service_id' => $service1->id,
                    'name' => $service1->name,
                    'description' => $service1->description,
                    'unit_price' => $service1->price,
                    'quantity' => 1,
                    'added_by' => 'organizer',
                ]);
                $booking1->messages()->createMany([
                    [
                        'sender_user_id' => $organizer->id,
                        'sender_role' => 'organizer',
                        'body' => 'Hola, ¿pueden entregar hoy a las 14:00 hrs en Salón Los Amates?',
                    ],
                    [
                        'sender_user_id' => $provider1->user_id,
                        'sender_role' => 'provider',
                        'body' => 'Confirmado, llegamos a las 14:00 hrs con nuestro código QR.',
                    ],
                ]);
            }

            if ($provider2 !== null && $provider2->services->isNotEmpty()) {
                $service2 = $provider2->services->first();
                $booking2 = EventProviderBooking::query()->create([
                    'event_id' => $todayEvent->id,
                    'provider_id' => $provider2->id,
                    'status' => EventProviderBooking::STATUS_PAID,
                    'delivery_date' => $today->toDateString(),
                    'delivery_time' => '16:00',
                    'delivery_notes' => 'Requiere toma de corriente de 220V.',
                    'confirmed_at' => now()->subDays(7),
                    'paid_at' => now()->subDays(2),
                    'qr_token' => (string) Str::uuid(),
                ]);
                $booking2->items()->create([
                    'provider_service_id' => $service2->id,
                    'name' => $service2->name,
                    'description' => $service2->description,
                    'unit_price' => $service2->price,
                    'quantity' => 1,
                    'added_by' => 'organizer',
                ]);
            }

            if ($provider3 !== null && $provider3->services->isNotEmpty()) {
                $service3 = $provider3->services->first();
                $booking3 = EventProviderBooking::query()->create([
                    'event_id' => $todayEvent->id,
                    'provider_id' => $provider3->id,
                    'status' => EventProviderBooking::STATUS_DELIVERED,
                    'delivery_date' => $today->toDateString(),
                    'delivery_time' => '12:00',
                    'delivery_notes' => 'Montaje completado en el centro.',
                    'confirmed_at' => now()->subDays(9),
                    'paid_at' => now()->subDays(3),
                    'delivered_at' => now()->subHours(2),
                    'qr_token' => (string) Str::uuid(),
                ]);
                $booking3->items()->create([
                    'provider_service_id' => $service3->id,
                    'name' => $service3->name,
                    'description' => $service3->description,
                    'unit_price' => $service3->price,
                    'quantity' => 1,
                    'added_by' => 'organizer',
                ]);
            }
        }

        $upcomingEvent = $organizer->events()->where('name', 'Boda de Ana y Luis')->first();

        if ($upcomingEvent !== null) {
            if ($provider1 !== null && $provider1->services->isNotEmpty()) {
                $service1 = $provider1->services->first();
                $pendingBooking = EventProviderBooking::query()->create([
                    'event_id' => $upcomingEvent->id,
                    'provider_id' => $provider1->id,
                    'status' => EventProviderBooking::STATUS_REQUESTED,
                    'qr_token' => (string) Str::uuid(),
                ]);
                $pendingBooking->items()->create([
                    'provider_service_id' => $service1->id,
                    'name' => $service1->name,
                    'description' => $service1->description,
                    'unit_price' => $service1->price,
                    'quantity' => 1,
                    'added_by' => 'organizer',
                ]);
                $pendingBooking->messages()->create([
                    'sender_user_id' => $organizer->id,
                    'sender_role' => 'organizer',
                    'body' => '¡Hola! Nos gustaría cotizar mesa de postres adicional y acordar entrega.',
                ]);
            }

            if ($provider2 !== null && $provider2->services->isNotEmpty()) {
                $service2 = $provider2->services->first();
                $confirmedBooking = EventProviderBooking::query()->create([
                    'event_id' => $upcomingEvent->id,
                    'provider_id' => $provider2->id,
                    'status' => EventProviderBooking::STATUS_CONFIRMED,
                    'delivery_date' => $upcomingEvent->event_date->copy()->subDay()->toDateString(),
                    'delivery_time' => '15:00',
                    'delivery_notes' => 'Listo para pago previo y activación de QR.',
                    'confirmed_at' => now(),
                    'qr_token' => (string) Str::uuid(),
                ]);
                $confirmedBooking->items()->create([
                    'provider_service_id' => $service2->id,
                    'name' => $service2->name,
                    'description' => $service2->description,
                    'unit_price' => $service2->price,
                    'quantity' => 1,
                    'added_by' => 'organizer',
                ]);
            }
        }
    }

    private function contactMessages(): void
    {
        $questions = ['¿El plan Avanzado incluye el álbum de fotos?', 'Quiero organizar una boda de 180 personas, ¿qué plan me conviene?', '¿Mis invitados necesitan instalar algo?', '¿Puedo cambiar de plan después de crear el evento?', 'Soy proveedor de banquetes, ¿cómo aparezco en el catálogo?'];

        for ($index = 1; $index <= 36; $index++) {
            $message = ContactMessage::query()->create([
                'name' => $this->personName(),
                'email' => "consulta{$index}".self::DOMAIN,
                'message' => $questions[$index % count($questions)],
                'attended_at' => $index % 3 === 0 ? now() : null,
            ]);
            $message->forceFill(['created_at' => now()->subHours($index * 5)])->save();
        }
    }

    private function personName(): string
    {
        return self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)].' '
            .self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)].' '
            .self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)];
    }
}
