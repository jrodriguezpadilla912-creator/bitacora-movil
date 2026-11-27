<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Branding del negocio y catálogo del taller: servicios, horario de atención y mecánicos.
     */
    public function up(): void
    {
        Schema::table('negocios', function (Blueprint $table) {
            $table->text('descripcion')->nullable()->after('slug');
            $table->string('logo_path')->nullable()->after('descripcion');
            $table->char('color_primario', 7)->default('#F59E0B')->after('logo_path');
            $table->char('color_secundario', 7)->default('#1C1917')->after('color_primario');
        });

        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('duracion_minutos')->default(60);
            $table->decimal('precio', 10, 2)->default(0);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana'); // 0 = domingo ... 6 = sábado
            $table->boolean('abierto')->default(true);
            $table->time('abre')->nullable();
            $table->time('cierra')->nullable();
            $table->timestamps();

            $table->unique(['negocio_id', 'dia_semana']);
        });

        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('puesto')->default('Mecánico');
            $table->string('telefono', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('foto_path')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('empleado_servicio', function (Blueprint $table) {
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->cascadeOnDelete();
            $table->primary(['empleado_id', 'servicio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_servicio');
        Schema::dropIfExists('empleados');
        Schema::dropIfExists('horarios');
        Schema::dropIfExists('servicios');
        Schema::table('negocios', function (Blueprint $table) {
            $table->dropColumn(['descripcion', 'logo_path', 'color_primario', 'color_secundario']);
        });
    }
};
