<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('guardas', 'nombre_aparato')) {
            Schema::table('guardas', function (Blueprint $table) {
                $table->string('nombre_aparato', 100)->default('Guarda gnatológica');
            });
        }

        // Conserva los nombres elegidos en la vista previa local del catálogo.
        if (Schema::hasColumn('guardas', 'tipo_aparato_id')) {
            DB::table('guardas')
                ->whereNotNull('tipo_aparato_id')
                ->update([
                    'nombre_aparato' => DB::table('tipos_aparato')
                        ->select('nombre')
                        ->whereColumn('tipos_aparato.id', 'guardas.tipo_aparato_id'),
                ]);
        }

        foreach (['variante_aparato_id', 'tipo_aparato_id'] as $columna) {
            if (Schema::hasColumn('guardas', $columna)) {
                Schema::table('guardas', function (Blueprint $table) use ($columna) {
                    $table->dropConstrainedForeignId($columna);
                });
            }
        }

        Schema::dropIfExists('variantes_aparato');
        Schema::dropIfExists('tipos_aparato');
        DB::table('migrations')->where('migration', '2026_12_07_010000_add_catalogo_aparatos_to_guardas')->delete();
    }

    public function down(): void
    {
        Schema::table('guardas', function (Blueprint $table) {
            $table->dropColumn('nombre_aparato');
        });
    }
};
