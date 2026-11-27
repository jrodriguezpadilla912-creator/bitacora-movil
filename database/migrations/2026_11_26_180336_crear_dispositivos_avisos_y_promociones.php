<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notificaciones a los clientes de la app:
     *  - dispositivos: tokens de push (Expo) de cada celular.
     *  - avisos: bandeja dentro de la app (también se mandan por push si hay dispositivo).
     *  - promociones: mensajes masivos que manda la refaccionaria desde su panel.
     */
    public function up(): void
    {
        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('token')->unique();      // ExponentPushToken[...]
            $table->string('plataforma', 10)->nullable(); // android | ios
            $table->timestamp('ultimo_uso')->nullable();
            $table->timestamps();
        });

        Schema::create('promociones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->string('titulo', 80);
            $table->string('mensaje', 300);
            $table->string('segmento', 30)->default('todos'); // todos | con_membresia | sin_membresia | plan:{id}
            $table->unsignedInteger('destinatarios')->default(0);
            $table->unsignedInteger('enviados_push')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('avisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('tipo', 30); // cita_confirmada, recordatorio, promocion...
            $table->string('titulo');
            $table->string('mensaje', 500);
            $table->json('datos')->nullable(); // { "cita_id": 9 } para abrir la pantalla correcta
            $table->foreignId('promocion_id')->nullable()->constrained('promociones')->cascadeOnDelete();
            $table->timestamp('leido_en')->nullable();
            $table->timestamps();

            $table->index(['cliente_id', 'leido_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos');
        Schema::dropIfExists('promociones');
        Schema::dropIfExists('dispositivos');
    }
};
