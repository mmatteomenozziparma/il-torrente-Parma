<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modello dati "alla Drupal".
 *
 * - nodes          ~ entità node (bundle: article, page)
 * - taxonomy_terms ~ entità taxonomy_term (vocabolari: category, tags)
 * - media          ~ entità media (bundle: image, document, video_file, remote_video)
 * - node_terms     ~ campi entity_reference field_category / field_tags
 * - comments       ~ entità comment (comment_type: comment)
 *
 * Ogni entità ha un UUID stabile, un langcode e (per i nodi) un riferimento
 * alla traduzione sorgente: è quello che serve a Drupal Migrate per
 * importare i contenuti senza perdere relazioni e traduzioni.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxonomy_terms', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('vocabulary', 32)->index();
            $table->string('langcode', 12)->default('it');
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->integer('weight')->default(0);
            $table->unsignedBigInteger('legacy_wp_id')->nullable();
            $table->timestamps();
            $table->unique(['vocabulary', 'langcode', 'slug']);
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('bundle', 32)->index();
            $table->string('name');
            $table->string('path', 500)->nullable();
            $table->string('remote_url', 1000)->nullable();
            $table->string('alt', 500)->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('nodes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 32)->index();
            $table->string('langcode', 12)->default('it');
            $table->foreignId('translation_of')->nullable()->constrained('nodes')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('body_format', 32)->default('basic_html');
            $table->boolean('status')->default(false)->index();
            $table->boolean('promote')->default(false);
            $table->boolean('sticky')->default(false);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('byline')->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('video_url', 500)->nullable();
            $table->string('source_name')->nullable();
            $table->string('source_url', 1000)->nullable();
            $table->string('comment_status', 10)->default('open');
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->index();
            $table->string('legacy_path', 500)->nullable();
            $table->timestamps();
            $table->unique(['type', 'langcode', 'slug']);
        });

        Schema::create('node_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('node_id')->constrained('nodes')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('taxonomy_terms')->cascadeOnDelete();
            $table->string('field', 32);
            $table->unsignedSmallInteger('delta')->default(0);
            $table->unique(['node_id', 'term_id', 'field']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('node_id')->constrained('nodes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->text('body');
            // published | pending | hidden
            $table->string('status', 12)->default('published')->index();
            $table->string('langcode', 12)->default('it');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
        Schema::dropIfExists('node_terms');
        Schema::dropIfExists('nodes');
        Schema::dropIfExists('media');
        Schema::dropIfExists('taxonomy_terms');
    }
};
