<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imagenes_clinicas', function (Blueprint $table) {
            $table->string('tipo_radiografia', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('imagenes_clinicas', function (Blueprint $table) {
            $table->dropColumn('tipo_radiografia');
        });
    }
};
