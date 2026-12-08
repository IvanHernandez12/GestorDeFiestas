<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Crea servicios por proveedor, contrataciones con chat/QR por evento y vínculo de dueños de salón.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->string('event_time', 5)->default('18:00');
        });

        Schema::create('provider_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 100);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('event_provider_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('providers')->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('status', 30)->default('requested')->index();
            $table->date('delivery_date')->nullable();
            $table->string('delivery_time', 5)->nullable();
            $table->text('delivery_notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->uuid('qr_token')->unique();
            $table->foreignId('scanned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['event_id', 'provider_id']);
        });

        Schema::create('event_provider_booking_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_provider_booking_id')->constrained('event_provider_bookings')->cascadeOnDelete();
            $table->foreignId('provider_service_id')->nullable()->constrained('provider_services')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('added_by', 20)->default('organizer');
            $table->timestamps();
        });

        Schema::create('event_provider_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_provider_booking_id')->constrained('event_provider_bookings')->cascadeOnDelete();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_role', 20);
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        $providers = DB::table('providers')->whereNotNull('price')->get();

        foreach ($providers as $provider) {
            DB::table('provider_services')->insert([
                'provider_id' => $provider->id,
                'name' => $provider->name,
                'category' => $provider->category ?: 'Servicio general',
                'description' => $provider->description,
                'price' => $provider->price,
                'is_active' => (bool) $provider->is_active,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_provider_messages');
        Schema::dropIfExists('event_provider_booking_items');
        Schema::dropIfExists('event_provider_bookings');
        Schema::dropIfExists('provider_services');

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('event_time');
        });

        Schema::table('venues', function (Blueprint $table): void {
            $table->dropUnique(['user_id']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
