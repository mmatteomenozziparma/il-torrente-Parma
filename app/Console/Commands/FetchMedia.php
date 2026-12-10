<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Scarica in locale le immagini ancora ospitate su WordPress (miniature degli articoli). */
class FetchMedia extends Command
{
    protected $signature = 'torrente:fetch-media {--force : riscarica anche i file già presenti}';

    protected $description = 'Scarica le immagini remote (WordPress) nel disco public e aggiorna i media';

    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function handle(): int
    {
        $media = Media::whereNotNull('remote_url')->when(! $this->option('force'), fn ($q) => $q->whereNull('path'))->get();
        $ok = 0;

        foreach ($media as $m) {
            if (! str_starts_with($m->remote_url, 'https://')) {
                continue;
            }
            $res = Http::timeout(20)->retry(2, 500)->get($m->remote_url);
            $mime = strtolower(trim(explode(';', (string) $res->header('Content-Type'))[0]));
            if (! $res->successful() || ! isset(self::ALLOWED[$mime]) || strlen($res->body()) > 10 * 1024 * 1024) {
                $this->warn("Saltato: {$m->remote_url} ({$res->status()} {$mime})");

                continue;
            }
            $name = pathinfo(parse_url($m->remote_url, PHP_URL_PATH), PATHINFO_FILENAME);
            $path = 'wp/'.preg_replace('/[^a-z0-9._-]/i', '-', $name).'.'.self::ALLOWED[$mime];
            Storage::disk('public')->put($path, $res->body());
            $m->update(['path' => $path, 'mime' => $mime, 'size' => strlen($res->body())]);
            $ok++;
        }

        $this->info("Scaricati {$ok} file su {$media->count()}. Ricorda: php artisan storage:link");

        return self::SUCCESS;
    }
}
