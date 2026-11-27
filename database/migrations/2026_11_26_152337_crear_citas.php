<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Citas del taller. Una cita "terminada" es una visita del cliente (historial y puntos).
     */
    public function up(): void
    {
        Schema::create('citas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->restrictOnDelete();
            $table->foreignId('empleado_id')->nullable()->constrained('empleados')->nullOnDelete();
            $table->dateTime('inicio');
            $table->dateTime('fin');
            $table->string('estado', 20)->default('pendiente');
            $table->string('origen', 10)->default('panel'); // panel | app
            $table->decimal('precio', 10, 2)->default(0);     // precio del servicio al agendar
            $table->text('notas_cliente')->nullable();        // lo que escribe el cliente (ej. "rechinan los frenos")
            $table->text('notas_taller')->nullable();         // lo que anota el mecánico
            $table->unsignedInteger('puntos_otorgados')->default(0);
            $table->timestamp('confirmada_en')->nullable();
            $table->timestamp('iniciada_en')->nullable();
            $table->timestamp('terminada_en')->nullable();
            $table->timestamp('cancelada_en')->nullable();
            $table->string('motivo_cancelacion')->nullable();
            $table->timestamp('recordatorio_enviado_en')->nullable();
            $table->timestamps();

            $table->index(['negocio_id', 'inicio']);
            $table->index(['empleado_id', 'inicio']);
            $table->index(['cliente_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citas');
    }
};
