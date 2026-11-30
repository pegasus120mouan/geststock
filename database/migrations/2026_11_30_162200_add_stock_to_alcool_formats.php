<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alcool_formats', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0)->after('prix');
        });

        $totaux = DB::table('alcool_mouvements')
            ->selectRaw("alcool_format_id, COALESCE(SUM(CASE WHEN type = 'entree' THEN nombre ELSE -COALESCE(nombre, 0) END), 0) as stock")
            ->whereNotNull('alcool_format_id')
            ->groupBy('alcool_format_id')
            ->get();

        foreach ($totaux as $ligne) {
            DB::table('alcool_formats')->where('id', $ligne->alcool_format_id)->update([
                'stock' => max(0, (int) $ligne->stock),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('alcool_formats', function (Blueprint $table) {
            $table->dropColumn('stock');
        });
    }
};
