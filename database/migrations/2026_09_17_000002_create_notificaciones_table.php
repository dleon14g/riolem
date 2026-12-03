<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro de notificaciones enviadas por mensajería (RQ08, CU-28).
     * Conserva también los intentos fallidos para poder diagnosticar.
     */
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alerta_id')->nullable()->constrained('alertas')->nullOnDelete();
            $table->string('canal', 20)->default('telegram');
            $table->string('destino', 100)->nullable();
            $table->text('mensaje');
            $table->string('estado', 10)->default('enviada')->index(); // enviada | error
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
