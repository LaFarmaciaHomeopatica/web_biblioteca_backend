<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('trazabilidades', function (Blueprint $table) {
            $table->id();

            // Usuario (si hay auth); puede ser null si registras acciones públicas
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('nombre_usuario', 150)->nullable();
            $table->string('user_email', 150)->nullable();

            // Qué pasó
            $table->string('modulo', 100)->nullable();         // p. ej. "Laboratorios", "Productos"
            $table->string('accion', 500);                     // p. ej. "Creó laboratorio BOIRON"
            $table->json('meta')->nullable();                  // info extra en JSON

            // Contexto
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();

            $table->timestamps();

            // Si existen users.id, puedes activar FK:
            // $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trazabilidades');
    }
};
