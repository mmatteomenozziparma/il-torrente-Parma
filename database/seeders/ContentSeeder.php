<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\Node;
use App\Models\Term;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Importa i contenuti esportati dal sito WordPress (database/content/*.json).
 * È idempotente: si può rilanciare senza creare duplicati.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $dir = database_path('content');
        $read = fn (string $f) => json_decode(file_get_contents("$dir/$f"), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($dir, $read) {
            $terms = [];
            foreach ($read('categories.json') as $c) {
                $terms['category:'.$c['slug']] = Term::updateOrCreate(
                    ['vocabulary' => Term::VOCAB_CATEGORY, 'langcode' => 'it', 'slug' => $c['slug']],
                    ['name' => $c['name'], 'description' => $c['description'], 'weight' => $c['weight'], 'legacy_wp_id' => $c['wp']],
                );
            }
            foreach ($read('tags.json') as $t) {
                $terms['tags:'.$t['slug']] = Term::updateOrCreate(
                    ['vocabulary' => Term::VOCAB_TAGS, 'langcode' => 'it', 'slug' => $t['slug']],
                    ['name' => $t['name'], 'legacy_wp_id' => $t['wp']],
                );
            }

            $media = [];
            foreach ($read('media.json') as $m) {
                $key = $m['key'] ?? 'wp:'.$m['wp'];
                $match = isset($m['wp']) ? ['legacy_wp_id' => $m['wp']] : ['path' => $m['path']];
                $media[$key] = Media::updateOrCreate($match, [
                    'bundle' => $m['bundle'],
                    'name' => $m['name'],
                    'path' => $m['path'] ?? null,
                    'remote_url' => $m['remote_url'] ?? null,
                    'alt' => $m['alt'] ?? null,
                    'mime' => $m['mime'] ?? null,
                ]);
            }
            // Se le miniature sono già state scaricate in locale, non perdere il path.
            Media::whereNotNull('legacy_wp_id')->get()->each(function (Media $m) {
                $local = 'wp/'.basename((string) $m->remote_url);
                if (! $m->path && Storage::disk('public')->exists($local)) {
                    $m->update(['path' => $local]);
                }
            });

            foreach ($read('articles.json') as $a) {
                $image = isset($a['image']) ? $media['wp:'.$a['image']] ?? null : null;
                // Miniatura generata in locale (public/media/thumbs): ha la precedenza su quella WordPress.
                $thumb = "media/thumbs/{$a['slug']}.jpg";
                if (is_file(public_path($thumb))) {
                    $image = Media::updateOrCreate(['path' => $thumb], [
                        'bundle' => Media::BUNDLE_IMAGE,
                        'name' => basename($thumb),
                        'remote_url' => null,
                        'alt' => $image?->alt ?: 'Miniatura: '.$a['title'],
                        'mime' => 'image/jpeg',
                    ]);
                }
                $node = Node::updateOrCreate(
                    ['type' => Node::TYPE_ARTICLE, 'langcode' => 'it', 'slug' => $a['slug']],
                    [
                        'title' => $a['title'],
                        'summary' => $a['summary'],
                        'body' => $a['body'],
                        'byline' => $a['byline'],
                        'status' => true,
                        'promote' => ! ($a['sample'] ?? false),
                        'image_id' => $image?->id,
                        'document_id' => isset($a['document']) ? $media[$a['document']]?->id : null,
                        'video_url' => $a['video_url'],
                        'source_name' => $a['source_name'],
                        'source_url' => $a['source_url'],
                        'comment_status' => 'open',
                        'published_at' => Carbon::parse($a['published_at'], 'Europe/Rome'),
                        'legacy_wp_id' => $a['wp'],
                        'legacy_path' => null,
                    ],
                );
                $sync = [];
                foreach ($a['categories'] as $i => $slug) {
                    $sync[$terms['category:'.$slug]->id] = ['field' => 'field_category', 'delta' => $i];
                }
                foreach ($a['tags'] as $i => $slug) {
                    $sync[$terms['tags:'.$slug]->id] = ['field' => 'field_tags', 'delta' => $i];
                }
                $node->terms()->sync($sync);
            }

            foreach ($read('pages.json') as $p) {
                Node::updateOrCreate(
                    ['type' => Node::TYPE_PAGE, 'langcode' => 'it', 'slug' => $p['slug']],
                    [
                        'title' => $p['title'],
                        'summary' => $p['summary'],
                        'body' => file_get_contents("$dir/pages/{$p['slug']}.html"),
                        'status' => true,
                        'comment_status' => 'closed',
                        'published_at' => now(),
                        'legacy_wp_id' => $p['wp'],
                        'legacy_path' => $p['path'],
                    ],
                );
            }
        });
    }
}
