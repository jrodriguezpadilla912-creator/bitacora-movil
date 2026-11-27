<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Negocios (refaccionarias) registrados en la plataforma: cada uno es un "tenant".
        Schema::create('negocios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_negocio');
            // Código público del negocio: aparece en la URL del panel y lo usa la app móvil para entrar.
            $table->string('slug', 60)->unique();
            $table->string('razon_social')->nullable();
            $table->string('rfc', 13)->nullable();
            $table->string('contacto_nombre');
            $table->string('email')->unique();
            $table->string('telefono', 20)->nullable();
            $table->string('direccion')->nullable();
            $table->string('ciudad')->nullable();
            $table->string('estado')->nullable();
            $table->string('codigo_postal', 10)->nullable();
            $table->boolean('activo')->default(true);
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('negocios');
    }
};
