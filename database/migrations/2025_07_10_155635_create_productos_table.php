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
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique(); // Código del producto
            $table->string('nombre'); // Nombre del producto
            $table->string('david'); // Nueva columna
            $table->string('categoria'); // Categoría del producto
            $table->string('laboratorio'); // Laboratorio
            $table->string('registro_sanitario'); // Registro sanitario
            $table->date('fecha_vencimiento'); // Fecha de vencimiento
            $table->string('estado_registro'); // Estado del registro
            $table->string('estado_producto'); // Estado del producto
            $table->decimal('precio_publico', 10, 2); // Precio público
            $table->decimal('precio_medico', 10, 2); // Precio médico
            $table->decimal('iva', 5, 2); // IVA en porcentaje
            $table->enum('formula_medica', ['RX', 'OTC']); // Formula Medica
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
