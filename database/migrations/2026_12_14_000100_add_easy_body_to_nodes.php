<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versione "facile da leggere" (easy to read) di un contenuto: frasi brevi, parole comuni,
 * un'idea per frase. Si traduce come titolo, sommario e testo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->longText('easy_body')->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn('easy_body');
        });
    }
};
