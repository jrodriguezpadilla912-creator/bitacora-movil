<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Funciones de la plataforma que un plan habilita (agenda, membresías, push...).
        Schema::create('modulos', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('modulo_plan', function (Blueprint $table) {
            $table->foreignId('plan_id')->constrained('planes')->cascadeOnDelete();
            $table->foreignId('modulo_id')->constrained('modulos')->cascadeOnDelete();
            $table->primary(['plan_id', 'modulo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modulo_plan');
        Schema::dropIfExists('modulos');
    }
};
