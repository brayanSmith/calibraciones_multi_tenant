<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('servicio_terceros', function (Blueprint $table) {
            $table->id();
            // Nulo en el certificado inicial de un patrón de referencia: se registra sin orden de
            // trabajo, ligado directamente al equipo (equipo_id).
            $table->foreignId('orden_trabajo_id')->nullable()->constrained('orden_trabajos')->onDelete('cascade');
            $table->foreignId('equipo_id')->nullable()->constrained('equipos')->cascadeOnDelete();
            $table->date('fecha_programada')->nullable();
            $table->date('fecha_realizacion')->nullable();
            $table->enum('tipo_servicio', ['MANTENIMIENTO', 'CALIBRACION']);
            $table->foreignId('empresa_tercero_id')->constrained('empresa_terceros')->onDelete('cascade');
            $table->string('pdf_servicio')->nullable();
            // Solo en servicios de mantenimiento; ambos opcionales.
            $table->string('codigo_compra', 50)->nullable();
            $table->string('codigo_despacho', 50)->nullable();
            // El número del certificado (o informe) que entregó el tercero y la fecha en que
            // realmente hizo el servicio.
            $table->string('numero_certificado', 100)->nullable();
            $table->date('fecha_servicio')->nullable();
            $table->enum('estado_servicio', ['PENDIENTE', 'EN_PROCESO', 'FINALIZADO'])->default('PENDIENTE');
            $table->enum('estado_final_equipo', ['APROBADO', 'FUERA_DE_SERVICIO'])->nullable();
            $table->boolean('re_agendar')->default(false);
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servicio_terceros');
    }
};
