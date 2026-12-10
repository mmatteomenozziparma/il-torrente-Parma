<?php

namespace App\Models;

use App\Models\Concerns\HasDrupalUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Media (Drupal: media entity). */
class Media extends Model
{
    use HasDrupalUuid;

    public const BUNDLE_IMAGE = 'image';

    public const BUNDLE_DOCUMENT = 'document';

    public const BUNDLE_VIDEO_FILE = 'video_file';

    protected $table = 'media';

    protected $fillable = ['bundle', 'name', 'path', 'remote_url', 'alt', 'mime', 'size', 'legacy_wp_id'];

    /**
     * URL pubblico. `path` che inizia con "media/" è un file statico in public/,
     * altrimenti è un file caricato sul disco "public". Se il file locale non c'è
     * si usa l'URL remoto (es. immagine ancora su WordPress).
     */
    public function url(): ?string
    {
        if ($this->path) {
            if (str_starts_with($this->path, 'media/')) {
                return asset($this->path);
            }

            return Storage::disk('public')->url($this->path);
        }

        return $this->remote_url;
    }
}
