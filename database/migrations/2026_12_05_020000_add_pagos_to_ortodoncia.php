<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ortodoncias', function (Blueprint $table) {
            $table->decimal('costo_inicial', 10, 2)->nullable();
        });

        Schema::create('ortodoncia_abonos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ortodoncia_id')->constrained('ortodoncias')->cascadeOnDelete();
            $table->decimal('importe', 10, 2);
            $table->uuid('operacion')->unique();
            $table->timestamps();
        });

        Schema::table('ortodoncia_citas', function (Blueprint $table) {
            $table->date('fecha')->nullable();
            $table->decimal('pago', 10, 2)->nullable();
            $table->mediumText('firma')->nullable();
            $table->uuid('operacion')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('ortodoncia_citas', function (Blueprint $table) {
            $table->dropUnique(['operacion']);
            $table->dropColumn(['fecha', 'pago', 'firma', 'operacion']);
        });

        Schema::dropIfExists('ortodoncia_abonos');

        Schema::table('ortodoncias', function (Blueprint $table) {
            $table->dropColumn('costo_inicial');
        });
    }
};
