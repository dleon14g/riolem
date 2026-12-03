<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alertas automáticas del sistema (RQ07): stock bajo y pedidos demorados.
     */
    public function up(): void
    {
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30)->index(); // stock_bajo | pedido_demorado
            $table->foreignId('insumo_id')->nullable()->constrained('insumos')->cascadeOnDelete();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->cascadeOnDelete();
            $table->string('detalle');
            $table->string('estado', 10)->default('activa')->index(); // activa | resuelta
            $table->foreignId('resuelta_por')->nullable()->constrained('users');
            $table->timestamp('resuelta_en')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alertas');
    }
};
