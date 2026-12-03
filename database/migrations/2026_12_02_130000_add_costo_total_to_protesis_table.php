<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('protesis', function (Blueprint $table) {
            $table->decimal('costo_total', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('protesis', function (Blueprint $table) {
            $table->dropColumn('costo_total');
        });
    }
};
