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
 * @descripción Puebla la base de desarrollo con registros ficticios para revisar el sistema con volumen.
 */

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ContactMessage;
use App\Models\Event;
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
        Provider::query()->whereIn('user_id', (clone $users)->select('id'))->delete();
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
     * Genera imágenes de color para el álbum. Sin la extensión GD el álbum queda vacío.
     */
    private function photos(Event $event, int $total): void
    {
        if (! extension_loaded('gd')) {
            return;
        }

        for ($index = 1; $index <= $total; $index++) {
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
            $contents = (string) ob_get_clean();
            $path = "event-photos/{$event->id}/demo-{$index}.jpg";
            Storage::disk('local')->put($path, $contents);
            $event->photos()->create(['path' => $path, 'original_name' => "demo-{$index}.jpg", 'size' => strlen($contents)]);
        }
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
            Provider::query()->create([
                'user_id' => $user->id,
                'name' => "{$category} Demo {$index}",
                'category' => $category,
                'price' => $price + mt_rand(0, 40) * 100,
                'capacity' => mt_rand(50, 300),
                'contact_info' => "contacto{$index}@example.test",
                'description' => 'Proveedor ficticio para demostración.',
                'is_active' => $index % 5 !== 0,
            ]);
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
