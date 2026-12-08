<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imagenes_clinicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tipo', 16);
            $table->date('fecha')->nullable();
            $table->string('diente', 2)->nullable();
            $table->string('descripcion', 250)->nullable();
            $table->string('ruta', 120)->unique();
            $table->string('original', 128)->nullable();
            $table->unsignedInteger('bytes');
            $table->timestamps();
        });

        Schema::create('imagen_clinica_tratamientos', function (Blueprint $table) {
            $table->foreignId('imagen_clinica_id')->constrained('imagenes_clinicas')->cascadeOnDelete();
            $table->string('tratamiento', 32);
            $table->string('etapa', 12)->nullable();
            $table->primary(['imagen_clinica_id', 'tratamiento'], 'imagen_tratamiento_pk');
            $table->index('tratamiento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imagen_clinica_tratamientos');
        Schema::dropIfExists('imagenes_clinicas');
    }
};
