<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alcool_mouvements', function (Blueprint $table) {
            $table->foreignId('alcool_format_id')->nullable()->after('user_id')->constrained('alcool_formats')->nullOnDelete();
            $table->unsignedInteger('nombre')->nullable()->after('alcool_format_id');
            $table->decimal('prix_unitaire', 14, 2)->nullable()->after('nombre');
            $table->decimal('montant', 14, 2)->nullable()->after('prix_unitaire');
        });
    }

    public function down(): void
    {
        Schema::table('alcool_mouvements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('alcool_format_id');
            $table->dropColumn(['nombre', 'prix_unitaire', 'montant']);
        });
    }
};
