<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLORES_ANTERIORES = [
        'azul' => '#1e40af',
        'verde' => '#166534',
        'morado' => '#6b21a8',
        'rosa' => '#9d174d',
        'turquesa' => '#115e59',
        'ambar' => '#854d0e',
    ];

    public function up(): void
    {
        foreach (self::COLORES_ANTERIORES as $nombre => $hex) {
            DB::table('grupos_pacientes')->where('color', $nombre)->update(['color' => $hex]);
        }

        Schema::table('grupos_pacientes', function (Blueprint $table) {
            $table->string('color', 12)->default('#1e40af')->change();
        });
    }

    public function down(): void
    {
        foreach (self::COLORES_ANTERIORES as $nombre => $hex) {
            DB::table('grupos_pacientes')->where('color', $hex)->update(['color' => $nombre]);
        }

        Schema::table('grupos_pacientes', function (Blueprint $table) {
            $table->string('color', 12)->default('azul')->change();
        });
    }
};
