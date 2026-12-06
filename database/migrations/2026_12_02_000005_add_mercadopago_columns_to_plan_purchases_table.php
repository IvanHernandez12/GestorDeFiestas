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
 * @descripción Permite conciliar con MercadoPago las compras de plan.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table): void {
            $table->string('mercadopago_preference_id')->nullable();
            $table->string('mercadopago_payment_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table): void {
            $table->dropUnique(['mercadopago_payment_id']);
            $table->dropColumn(['mercadopago_preference_id', 'mercadopago_payment_id']);
        });
    }
};
