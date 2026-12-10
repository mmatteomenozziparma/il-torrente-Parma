<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\Node;
use App\Models\Term;
use App\Support\Drupal\JsonApiSerializer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Esporta tutti i contenuti in file JSON con la forma del JSON:API di Drupal,
 * pronti per le migrazioni in drupal/migrations (modulo migrate_plus).
 */
class ExportDrupal extends Command
{
    protected $signature = 'torrente:export-drupal {--dir= : cartella di destinazione (default storage/app/drupal-export)} {--with-unpublished}';

    protected $description = 'Esporta articoli, pagine, tassonomie e media per l\'importazione in Drupal';

    public function handle(): int
    {
        $dir = $this->option('dir') ?: storage_path('app/drupal-export');
        File::ensureDirectoryExists($dir);

        $nodes = fn (string $type) => Node::where('type', $type)->originals()
            ->when(! $this->option('with-unpublished'), fn ($q) => $q->where('status', true))
            ->with(['categories', 'tags', 'image', 'document', 'source'])->orderBy('id')->get()
            ->map(fn ($n) => JsonApiSerializer::node($n))->all();

        $files = [
            'taxonomy_term--category.json' => Term::where('vocabulary', 'category')->orderBy('weight')->get()->map(fn ($t) => JsonApiSerializer::term($t))->all(),
            'taxonomy_term--tags.json' => Term::where('vocabulary', 'tags')->orderBy('id')->get()->map(fn ($t) => JsonApiSerializer::term($t))->all(),
            'media--image.json' => Media::where('bundle', 'image')->orderBy('id')->get()->map(fn ($m) => JsonApiSerializer::media($m))->all(),
            'media--document.json' => Media::where('bundle', 'document')->orderBy('id')->get()->map(fn ($m) => JsonApiSerializer::media($m))->all(),
            'node--article.json' => $nodes('article'),
            'node--page.json' => $nodes('page'),
        ];

        foreach ($files as $name => $data) {
            File::put("$dir/$name", json_encode(['jsonapi' => ['version' => '1.0'], 'data' => $data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->line(sprintf('  %-32s %3d elementi', $name, count($data)));
        }
        $this->info("Esportazione completata in {$dir}");

        return self::SUCCESS;
    }
}
