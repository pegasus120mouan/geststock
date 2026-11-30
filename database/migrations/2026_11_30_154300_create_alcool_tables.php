<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alcool_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->default('Alcool éthylique');
            $table->decimal('stock_ml', 14, 2)->default(0);
            $table->decimal('seuil_alerte_ml', 14, 2)->default(100);
            $table->timestamps();
        });

        Schema::create('alcool_mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alcool_stock_id')->constrained('alcool_stocks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->decimal('quantite_ml', 14, 2);
            $table->decimal('stock_avant', 14, 2);
            $table->decimal('stock_apres', 14, 2);
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->index(['type', 'created_at']);
        });

        $now = now();
        DB::table('alcool_stocks')->insert([
            'nom' => 'Alcool éthylique',
            'stock_ml' => 0,
            'seuil_alerte_ml' => 100,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('alcool_mouvements');
        Schema::dropIfExists('alcool_stocks');
    }
};
