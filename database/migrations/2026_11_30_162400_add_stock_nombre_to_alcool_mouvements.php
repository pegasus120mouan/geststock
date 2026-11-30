<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alcool_mouvements', function (Blueprint $table) {
            $table->integer('stock_avant_nombre')->nullable()->after('stock_apres');
            $table->integer('stock_apres_nombre')->nullable()->after('stock_avant_nombre');
        });

        $parFormat = [];
        $lignes = DB::table('alcool_mouvements')->orderBy('id')->get();

        foreach ($lignes as $ligne) {
            if (! $ligne->alcool_format_id || ! $ligne->nombre) {
                continue;
            }

            $formatId = (int) $ligne->alcool_format_id;
            $avant = $parFormat[$formatId] ?? 0;
            $delta = $ligne->type === 'entree' ? (int) $ligne->nombre : -(int) $ligne->nombre;
            $apres = $avant + $delta;
            $parFormat[$formatId] = $apres;

            DB::table('alcool_mouvements')->where('id', $ligne->id)->update([
                'stock_avant_nombre' => $avant,
                'stock_apres_nombre' => $apres,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('alcool_mouvements', function (Blueprint $table) {
            $table->dropColumn(['stock_avant_nombre', 'stock_apres_nombre']);
        });
    }
};
