<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->boolean('es_guardas')->default(false);
        });

        Schema::create('guardas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->string('tipo', 12);
            $table->date('fecha_inicio');
            $table->decimal('costo_total', 10, 2);
            $table->text('observaciones')->nullable();
            $table->date('proxima_revision')->nullable();
            $table->date('fecha_termino')->nullable();
            $table->timestamps();
        });

        Schema::create('guarda_seguimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guarda_id')->constrained('guardas')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->uuid('operacion');
            $table->unique(['guarda_id', 'operacion']);
            $table->date('fecha');
            $table->date('fecha_programada')->nullable();
            $table->text('observaciones')->nullable();
            $table->decimal('importe', 10, 2);
            $table->mediumText('firma');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guarda_seguimientos');
        Schema::dropIfExists('guardas');

        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropColumn('es_guardas');
        });
    }
};
