<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Traduzioni dei contenuti (come le "content translation" di Drupal: un nodo per lingua
 * collegato all'originale da translation_of). translated_by indica una traduzione automatica,
 * source_hash l'impronta dell'originale tradotto, per accorgersi quando va rifatta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->string('translated_by', 32)->nullable()->after('translation_of');
            $table->string('source_hash', 40)->nullable()->after('translated_by');
            $table->index(['translation_of', 'langcode']);
        });
    }

    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropIndex(['translation_of', 'langcode']);
            $table->dropColumn(['translated_by', 'source_hash']);
        });
    }
};
