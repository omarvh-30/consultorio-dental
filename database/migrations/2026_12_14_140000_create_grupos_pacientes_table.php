<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos_pacientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
        });

        Schema::table('pacientes', function (Blueprint $table) {
            $table->foreignId('grupo_paciente_id')->nullable()->constrained('grupos_pacientes');
        });
    }

    public function down(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grupo_paciente_id');
        });

        Schema::dropIfExists('grupos_pacientes');
    }
};
