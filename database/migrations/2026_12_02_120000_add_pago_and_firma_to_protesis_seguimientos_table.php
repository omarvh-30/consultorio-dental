<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $etapas = [
            'preparacion', 'impresion', 'provisional', 'prueba', 'ajuste', 'cementacion',
            'control', 'rebase', 'reparacion',
        ];

        if (DB::getDriverName() === 'pgsql') {
            $valores = DB::getQueryGrammar()->quoteString($etapas);

            DB::statement("
                ALTER TABLE protesis_seguimientos
                DROP CONSTRAINT IF EXISTS protesis_seguimientos_tipo_evento_check,
                ADD CONSTRAINT protesis_seguimientos_tipo_evento_check
                CHECK (tipo_evento::text IN ({$valores}))
            ");
        } else {
            Schema::table('protesis_seguimientos', function (Blueprint $table) use ($etapas) {
                $table->enum('tipo_evento', $etapas)->change();
            });
        }

        Schema::table('protesis_seguimientos', function (Blueprint $table) {
            $table->decimal('pago', 10, 2)->default(0);
            $table->longText('firma')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('protesis_seguimientos', function (Blueprint $table) {
            $table->dropColumn(['pago', 'firma']);
        });

        // Conservar las etapas para no invalidar los seguimientos ya registrados.
    }
};
