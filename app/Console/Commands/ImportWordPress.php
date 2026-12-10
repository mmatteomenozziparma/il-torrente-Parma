<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\Node;
use App\Models\Term;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Importa (o aggiorna) articoli, sezioni e hashtag dal sito WordPress.com
 * tramite la REST API pubblica. Per un sito privato serve WORDPRESS_TOKEN.
 * Utile per sincronizzare gli articoli scritti su WordPress dopo questo export.
 */
class ImportWordPress extends Command
{
    protected $signature = 'torrente:import-wordpress {--site=} {--dry-run}';

    protected $description = 'Importa gli articoli dal sito WordPress.com (REST API v2)';

    public function handle(): int
    {
        $site = $this->option('site') ?: config('torrente.wordpress.site');
        $base = "https://public-api.wordpress.com/wp/v2/sites/{$site}";
        $http = Http::timeout(30)->retry(2, 1000)->acceptJson()
            ->when(config('torrente.wordpress.token'), fn ($h, $t) => $h->withToken($t));

        $fetchAll = function (string $endpoint, array $query = []) use ($http, $base) {
            $all = [];
            for ($page = 1; $page < 50; $page++) {
                $res = $http->get("$base/$endpoint", $query + ['per_page' => 100, 'page' => $page]);
                if ($res->status() === 400 || ($res->successful() && $res->json() === [])) {
                    break;
                }
                $res->throw();
                $all = array_merge($all, $res->json());
                if ($page >= (int) $res->header('X-WP-TotalPages')) {
                    break;
                }
            }

            return $all;
        };

        $termMap = [];
        foreach (['categories' => Term::VOCAB_CATEGORY, 'tags' => Term::VOCAB_TAGS] as $endpoint => $vocab) {
            foreach ($fetchAll($endpoint) as $t) {
                if ($t['slug'] === 'senza-categoria' || $t['slug'] === 'uncategorized') {
                    continue;
                }
                $termMap[$t['id']] = $this->option('dry-run') ? null : Term::updateOrCreate(
                    ['vocabulary' => $vocab, 'langcode' => 'it', 'slug' => $t['slug']],
                    ['name' => html_entity_decode($t['name']), 'description' => $t['description'] ?? null, 'legacy_wp_id' => $t['id']],
                );
            }
        }

        $posts = $fetchAll('posts', ['status' => 'publish', '_embed' => 'wp:featuredmedia']);
        $this->info(count($posts).' articoli trovati su '.$site);
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        foreach ($posts as $p) {
            $imageId = null;
            if ($fm = $p['_embedded']['wp:featuredmedia'][0] ?? null) {
                $imageId = Media::updateOrCreate(['legacy_wp_id' => $fm['id']], [
                    'bundle' => 'image', 'name' => basename($fm['source_url']), 'remote_url' => $fm['source_url'],
                    'alt' => $fm['alt_text'] ?? null, 'mime' => $fm['mime_type'] ?? null,
                ])->id;
            }
            $body = (string) ($p['content']['rendered'] ?? '');
            $video = preg_match('~https://www\.youtube\.com/(?:watch\?v=|embed/)[A-Za-z0-9_-]{11}~', $body, $m) ? $m[0] : null;

            $node = Node::where('legacy_wp_id', $p['id'])->first()
                ?? Node::firstOrNew(['type' => Node::TYPE_ARTICLE, 'langcode' => 'it', 'slug' => $p['slug']]);
            $node->fill([
                'type' => Node::TYPE_ARTICLE, 'langcode' => 'it', 'slug' => $p['slug'],
                'title' => html_entity_decode(strip_tags($p['title']['rendered']), ENT_QUOTES | ENT_HTML5),
                'summary' => trim(html_entity_decode(strip_tags($p['excerpt']['rendered'] ?? ''), ENT_QUOTES | ENT_HTML5)),
                'body' => $body,
                'status' => true,
                'image_id' => $imageId ?? $node->image_id,
                'video_url' => $node->video_url ?: $video,
                'published_at' => Carbon::parse($p['date'], 'Europe/Rome'),
                'legacy_wp_id' => $p['id'],
            ])->save();

            $sync = [];
            foreach (['categories' => 'field_category', 'tags' => 'field_tags'] as $key => $field) {
                foreach ($p[$key] ?? [] as $i => $wpId) {
                    if ($t = $termMap[$wpId] ?? null) {
                        $sync[$t->id] = ['field' => $field, 'delta' => $i];
                    }
                }
            }
            $node->terms()->sync($sync);
        }
        $this->info('Importazione completata.');

        return self::SUCCESS;
    }
}
