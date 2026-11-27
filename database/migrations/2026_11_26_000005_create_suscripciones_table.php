<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suscripciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('planes')->restrictOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            // Precio congelado al momento de contratar.
            $table->decimal('precio', 10, 2);
            $table->char('moneda', 3)->default('MXN');
            $table->string('estado', 20)->default('pendiente')->index();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable()->index();
            $table->boolean('renovacion_automatica')->default(false);
            $table->timestamp('cancelada_en')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripciones');
    }
};
