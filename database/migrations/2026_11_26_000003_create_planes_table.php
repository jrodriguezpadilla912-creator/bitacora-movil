<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Niveles del producto: Básico, Profesional, Empresarial...
        Schema::create('planes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->text('descripcion')->nullable();
            // Límites del plan en la plataforma (null = ilimitado).
            $table->unsignedInteger('max_empleados')->nullable();
            $table->unsignedInteger('max_clientes')->nullable();
            $table->unsignedInteger('max_servicios')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Precio de cada plan según el periodo contratado.
        Schema::create('plan_precios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('planes')->cascadeOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->cascadeOnDelete();
            $table->decimal('precio', 10, 2);
            $table->char('moneda', 3)->default('MXN');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['plan_id', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_precios');
        Schema::dropIfExists('planes');
    }
};
