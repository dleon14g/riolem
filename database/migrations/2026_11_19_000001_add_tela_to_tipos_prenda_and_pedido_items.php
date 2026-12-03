<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La tela se elige en cada línea del pedido: el tipo de prenda indica
     * cuántos metros lleva por unidad y la línea, qué tela se usa (o si la
     * trae el cliente). El resto de la receta (avíos) sigue en 'recetas'.
     */
    public function up(): void
    {
        Schema::table('tipos_prenda', function (Blueprint $table) {
            $table->decimal('metros_tela', 10, 2)->nullable()->after('nombre'); // null = no lleva tela
        });

        Schema::table('pedido_items', function (Blueprint $table) {
            $table->foreignId('tela_id')->nullable()->after('tipo_prenda_id')->constrained('insumos')->nullOnDelete();
            $table->boolean('tela_cliente')->default(false)->after('tela_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedido_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tela_id');
            $table->dropColumn('tela_cliente');
        });

        Schema::table('tipos_prenda', function (Blueprint $table) {
            $table->dropColumn('metros_tela');
        });
    }
};
