<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alcool_formats', function (Blueprint $table) {
            $table->id();
            $table->decimal('quantite', 14, 2);
            $table->string('unite', 10);
            $table->decimal('prix', 14, 2)->default(0);
            $table->string('statut', 20)->default('actif');
            $table->timestamps();

            $table->unique(['quantite', 'unite']);
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alcool_formats');
    }
};
