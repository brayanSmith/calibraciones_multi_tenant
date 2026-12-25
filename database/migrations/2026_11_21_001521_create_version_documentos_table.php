<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada PDF que se emite de un mantenimiento (informe) o de una calibración (certificado):
     * el original y las correcciones (-A, -B, ...), para poder consultar las anteriores.
     */
    public function up(): void
    {
        Schema::create('version_documentos', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->unsignedInteger('numero'); // 0 = original, 1 = -A, 2 = -B, ...
            $table->string('codigo', 30);
            $table->string('ruta');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Nombre corto: el automático pasa de los 64 caracteres que permite MySQL.
            $table->unique(['documentable_type', 'documentable_id', 'numero'], 'version_documentos_documento_numero_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('version_documentos');
    }
};
