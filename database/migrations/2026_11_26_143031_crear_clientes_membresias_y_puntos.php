<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clientes finales de cada refaccionaria (transportistas / flotillas), sus membresías y sus puntos.
     */
    public function up(): void
    {
        Schema::table('negocios', function (Blueprint $table) {
            $table->unsignedInteger('puntos_por_visita')->default(10)->after('color_secundario');
        });

        // Clientes finales. Entran a la app móvil del negocio (paso 5), por eso tienen contraseña.
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('email');
            $table->string('telefono', 20)->nullable();
            $table->string('empresa')->nullable(); // flotilla o transportista al que pertenece
            $table->string('unidad')->nullable();  // ej. "Kenworth T680 2019 · placas 12-AB-3C"
            $table->string('password')->nullable();
            $table->boolean('activo')->default(true);
            $table->text('notas')->nullable();
            $table->rememberToken();
            $table->timestamps();

            // El mismo correo puede ser cliente de varias refaccionarias, pero una sola vez en cada una.
            $table->unique(['negocio_id', 'email']);
        });

        // Planes de membresía que cada refaccionaria ofrece a sus clientes.
        Schema::create('planes_membresia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->decimal('precio', 10, 2);
            $table->unsignedSmallInteger('duracion_meses')->default(1);
            $table->unsignedTinyInteger('descuento_refacciones')->default(0); // %
            $table->unsignedTinyInteger('descuento_servicios')->default(0);   // %
            $table->decimal('multiplicador_puntos', 3, 1)->default(1.0);      // x2 = doble de puntos
            $table->json('beneficios')->nullable();                           // lista libre de beneficios
            $table->char('color', 7)->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('membresias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('plan_membresia_id')->constrained('planes_membresia')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->index();
            $table->string('estado', 20)->default('activa')->index();
            $table->decimal('precio', 10, 2);
            $table->string('metodo_pago', 20)->nullable();
            $table->string('referencia')->nullable();
            $table->foreignId('renovacion_de_id')->nullable()->constrained('membresias')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        // Bitácora de puntos: cada suma o canje queda registrado; el saldo es la suma.
        Schema::create('movimientos_puntos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->integer('puntos'); // positivo = gana, negativo = canjea
            $table->string('concepto');
            $table->nullableMorphs('origen'); // cita, membresía o ajuste manual
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cliente_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_puntos');
        Schema::dropIfExists('membresias');
        Schema::dropIfExists('planes_membresia');
        Schema::dropIfExists('clientes');
        Schema::table('negocios', fn (Blueprint $table) => $table->dropColumn('puntos_por_visita'));
    }
};
