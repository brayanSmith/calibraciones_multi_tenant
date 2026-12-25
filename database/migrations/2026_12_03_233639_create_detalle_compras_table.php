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
        Schema::create('detalle_compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras')->onDelete('cascade');
            $table->integer('indice');
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->decimal('cantidad_solicitada', 10, 2);
            // Cada ítem de la Solped puede quedar en una OC distinta, liberada en su fecha.
            $table->string('numero_oc')->nullable();
            $table->date('fecha_liberacion_oc')->nullable();
            $table->decimal('cantidad_recibida', 10, 2)->nullable();
            // Con entregas parciales, cada ítem puede llegar con su propia nota de ingreso.
            $table->string('nota_ingreso')->nullable();
            $table->date('fecha_estimada_entrega')->nullable();
            $table->date('fecha_recepcion')->nullable();
            $table->string('estado_item');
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
        Schema::dropIfExists('detalle_compras');
    }
};
