<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumenes_clinicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained()->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('solicitud');
            $table->string('destinatario', 180);
            $table->mediumText('resumen');
            $table->string('odontologo');
            $table->timestamp('emitido_en');
            $table->longText('pdf_base64');
            $table->unique(['paciente_id', 'usuario_id', 'solicitud']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumenes_clinicos');
    }
};
