<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pedidos del taller (RQ03).
     * Estados: pendiente, en_produccion, pausado, finalizado, entregado, cancelado.
     */
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('user_id')->nullable()->constrained('users'); // Usuario que registró el pedido.
            $table->date('fecha_estimada_entrega');
            $table->date('fecha_entrega')->nullable();
            $table->string('estado', 20)->default('pendiente')->index();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
