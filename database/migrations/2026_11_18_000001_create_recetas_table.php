<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Receta de cada tipo de prenda: qué insumos lleva y cuánto por unidad.
     * Se usa para descontar el stock al pasar un pedido a producción.
     */
    public function up(): void
    {
        Schema::create('recetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_prenda_id')->constrained('tipos_prenda')->cascadeOnDelete();
            $table->foreignId('insumo_id')->constrained('insumos')->cascadeOnDelete();
            $table->decimal('cantidad', 10, 2); // por unidad de prenda, en la unidad del insumo
            $table->timestamps();

            $table->unique(['tipo_prenda_id', 'insumo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recetas');
    }
};
