<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commande_lignes', function (Blueprint $table) {
            $table->dropForeign(['produit_id']);
            $table->dropForeign(['flacon_id']);
        });

        Schema::table('commande_lignes', function (Blueprint $table) {
            $table->unsignedBigInteger('produit_id')->nullable()->change();
            $table->unsignedBigInteger('flacon_id')->nullable()->change();
            $table->foreign('produit_id')->references('id')->on('produits')->restrictOnDelete();
            $table->foreign('flacon_id')->references('id')->on('flacons')->restrictOnDelete();
            $table->foreignId('alcool_format_id')->nullable()->after('flacon_id')->constrained('alcool_formats')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('commande_lignes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('alcool_format_id');
            $table->dropForeign(['produit_id']);
            $table->dropForeign(['flacon_id']);
        });

        Schema::table('commande_lignes', function (Blueprint $table) {
            $table->unsignedBigInteger('produit_id')->nullable(false)->change();
            $table->unsignedBigInteger('flacon_id')->nullable(false)->change();
            $table->foreign('produit_id')->references('id')->on('produits')->restrictOnDelete();
            $table->foreign('flacon_id')->references('id')->on('flacons')->restrictOnDelete();
        });
    }
};
