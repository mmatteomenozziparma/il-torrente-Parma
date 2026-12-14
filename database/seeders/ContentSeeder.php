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

        foreach ($this->easyTexts($dir, 'it') as $slug => $html) {
            Node::query()->originals()->where('type', Node::TYPE_ARTICLE)->where('slug', $slug)->first()
                ?->forceFill(['easy_body' => $html])->save();
        }

        $this->importTranslations($dir);
    }

    /**
     * Versioni "facili da leggere" in database/content/easy/<lingua>.html: una <section id="a-<slug>">
     * per articolo con il testo semplificato.
     *
     * @return array<string,string> slug => HTML
     */
    private function easyTexts(string $dir, string $locale): array
    {
        $file = "$dir/easy/$locale.html";
        if (! is_file($file)) {
            return [];
        }
        preg_match_all('~<section id="a-([a-z0-9-]+)">(.*?)</section>~s', (string) file_get_contents($file), $m, PREG_SET_ORDER);

        return collect($m)->mapWithKeys(fn ($s) => [$s[1] => trim($s[2])])->all();
    }

    /**
     * Traduzioni già pronte in database/content/translations/<lingua>.html: una <section> per
     * contenuto (id "a-<slug>" per gli articoli, "p-<slug>" per le pagine) con titolo, sommario e testo.
     * Vengono salvate come traduzioni automatiche dell'originale (stile Drupal content translation).
     */
    private function importTranslations(string $dir): void
    {
        foreach (glob("$dir/translations/*.html") ?: [] as $file) {
            $locale = basename($file, '.html');
            if ($locale === 'it' || ! array_key_exists($locale, config('torrente.locales'))) {
                continue;
            }
            $easy = $this->easyTexts($dir, $locale);
            preg_match_all('~<section id="([ap])-([a-z0-9-]+)">\s*<h1>(.*?)</h1>\s*<p class="summary">(.*?)</p>\s*<div class="body">(.*?)</div>\s*</section>~s',
                (string) file_get_contents($file), $sections, PREG_SET_ORDER);

            foreach ($sections as [, $kind, $slug, $title, $summary, $body]) {
                $source = Node::query()->originals()->where('type', $kind === 'a' ? Node::TYPE_ARTICLE : Node::TYPE_PAGE)
                    ->where('slug', $slug)->first();
                if (! $source) {
                    continue;
                }
                $translation = Node::firstOrNew(['translation_of' => $source->id, 'langcode' => $locale]);
                // Una traduzione corretta a mano in redazione non viene sovrascritta.
                if ($translation->exists && $translation->translated_by === null) {
                    continue;
                }
                $translation->forceFill([
                    'type' => $source->type,
                    'slug' => $source->slug,
                    'title' => html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'summary' => html_entity_decode(strip_tags($summary), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: null,
                    'body' => trim($body),
                    'easy_body' => $kind === 'a' ? ($easy[$slug] ?? null) : null,
                    'body_format' => 'basic_html',
                    'status' => $source->status,
                    'comment_status' => 'closed',
                    'published_at' => $source->published_at,
                    'translated_by' => 'machine',
                    'source_hash' => $source->sourceHash(),
                ])->save();
            }
        }
    }
}
