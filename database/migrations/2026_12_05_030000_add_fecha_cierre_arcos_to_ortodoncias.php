<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ortodoncias', function (Blueprint $table) {
            $table->date('fecha_cierre_arcos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ortodoncias', function (Blueprint $table) {
            $table->dropColumn('fecha_cierre_arcos');
        });
    }
};
