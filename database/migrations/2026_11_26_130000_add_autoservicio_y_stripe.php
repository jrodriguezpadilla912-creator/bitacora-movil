<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un usuario es administrador del gestor o pertenece a un negocio (refaccionaria).
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('es_admin')->default(false)->after('password');
            $table->foreignId('negocio_id')->nullable()->after('es_admin')->constrained('negocios')->nullOnDelete();
        });

        Schema::table('planes', function (Blueprint $table) {
            $table->string('stripe_product_id')->nullable()->unique()->after('activo');
        });

        Schema::table('plan_precios', function (Blueprint $table) {
            $table->string('stripe_price_id')->nullable()->unique()->after('activo');
        });

        Schema::table('suscripciones', function (Blueprint $table) {
            $table->string('stripe_subscription_id')->nullable()->unique()->after('cancelada_en');
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->string('stripe_invoice_id')->nullable()->unique()->after('referencia');
        });
    }

    public function down(): void
    {
        Schema::table('pagos', fn (Blueprint $t) => $t->dropColumn('stripe_invoice_id'));
        Schema::table('suscripciones', fn (Blueprint $t) => $t->dropColumn('stripe_subscription_id'));
        Schema::table('plan_precios', fn (Blueprint $t) => $t->dropColumn('stripe_price_id'));
        Schema::table('planes', fn (Blueprint $t) => $t->dropColumn('stripe_product_id'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('negocio_id');
            $table->dropColumn('es_admin');
        });
    }
};
