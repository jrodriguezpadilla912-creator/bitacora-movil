<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo de refacciones de la tienda, las piezas que lleva cada servicio (su "kit")
     * y las piezas que se apartan para cada cita.
     */
    public function up(): void
    {
        Schema::create('refacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('numero_parte', 100)->nullable();
            $table->string('marca', 100)->nullable();
            $table->string('categoria', 100)->nullable();
            $table->text('descripcion')->nullable();
            $table->decimal('precio', 10, 2)->default(0);
            $table->unsignedInteger('existencia')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['negocio_id', 'activo']);
        });

        Schema::create('servicio_refacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('servicio_id')->constrained('servicios')->cascadeOnDelete();
            $table->foreignId('refaccion_id')->constrained('refacciones')->cascadeOnDelete();
            $table->unsignedSmallInteger('cantidad')->default(1);

            $table->unique(['servicio_id', 'refaccion_id']);
        });

        Schema::create('cita_refacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cita_id')->constrained('citas')->cascadeOnDelete();
            $table->foreignId('refaccion_id')->nullable()->constrained('refacciones')->nullOnDelete();
            // Copia de los datos al agendar, para que la cita no cambie si luego se edita el catálogo.
            $table->string('nombre');
            $table->string('numero_parte', 100)->nullable();
            $table->unsignedSmallInteger('cantidad')->default(1);
            $table->decimal('precio_unitario', 10, 2)->default(0);
            $table->string('estado', 20)->default('por_apartar');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cita_refacciones');
        Schema::dropIfExists('servicio_refacciones');
        Schema::dropIfExists('refacciones');
    }
};
