<?php

namespace App\Models;

use App\Models\Concerns\HasDrupalUuid;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;

/**
 * Contenuto (Drupal: node). Bundle: article (articolo del giornale), page (pagina statica).
 */
class Node extends Model
{
    use HasDrupalUuid;

    public const TYPE_ARTICLE = 'article';

    public const TYPE_PAGE = 'page';

    protected $fillable = [
        'type', 'langcode', 'translation_of', 'translated_by', 'source_hash', 'title', 'slug', 'summary', 'body', 'body_format',
        'status', 'promote', 'sticky', 'author_id', 'byline', 'image_id', 'document_id', 'video_url',
        'source_name', 'source_url', 'comment_status', 'published_at', 'legacy_wp_id', 'legacy_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'promote' => 'boolean',
            'sticky' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Il corpo (e la versione facile) viene ripulito a ogni salvataggio: niente script, iframe o attributi on*.
        static::saving(function (Node $node) {
            foreach (['body', 'easy_body'] as $field) {
                $html = $node->getAttributes()[$field] ?? null;
                if ($node->isDirty($field) && $html !== null) {
                    $node->{$field} = HtmlSanitizer::clean($html);
                }
            }
        });

        // Eliminando un originale spariscono anche le sue traduzioni.
        static::deleting(function (Node $node) {
            if ($node->translation_of === null) {
                $node->translations()->get()->each->delete();
            }
        });
    }

    /** Campi che cambiano da una lingua all'altra; il resto (immagini, categorie, commenti) è dell'originale. */
    public const TRANSLATABLE = ['title', 'summary', 'body', 'easy_body'];

    /**
     * Se è stata caricata la traduzione nella lingua corrente (scope localized), titolo,
     * sommario e testo arrivano da lì: le viste non devono sapere nulla delle lingue.
     */
    public function getAttribute($key)
    {
        if (in_array($key, self::TRANSLATABLE, true) && ($translation = $this->currentTranslation())) {
            return $translation->getAttribute($key);
        }

        return parent::getAttribute($key);
    }

    public function currentTranslation(): ?self
    {
        if (! $this->relationLoaded('translations') || parent::getAttribute('translation_of') !== null) {
            return null;
        }
        $locale = app()->getLocale();
        if ($locale === parent::getAttribute('langcode')) {
            return null;
        }

        // Una traduzione automatica fatta su una versione precedente dell'originale non
        // si mostra più: meglio il testo italiano aggiornato (tradotto dal browser).
        // Le traduzioni fatte a mano (translated_by vuoto) restano valide.
        return $this->getRelation('translations')->first(fn (self $t) => $t->langcode === $locale && $t->status
            && ($t->translated_by === null || $t->source_hash === $this->sourceHash()));
    }

    /** Lingua in cui il contenuto viene mostrato adesso (quella dell'originale se manca la traduzione). */
    public function displayLangcode(): string
    {
        return $this->currentTranslation()?->langcode ?? (string) parent::getAttribute('langcode');
    }

    /**
     * Attributi HTML per i testi ancora in italiano quando il lettore ha scelto un'altra lingua:
     * public/js/torrente.js li traduce al volo con il traduttore integrato nel browser.
     */
    public function liveTranslate(): HtmlString
    {
        $lang = $this->displayLangcode();

        return new HtmlString($lang !== app()->getLocale() ? 'lang="'.e($lang).'" data-live-translate' : '');
    }

    public function isMachineTranslated(): bool
    {
        return $this->currentTranslation()?->translated_by !== null;
    }

    /** Impronta dei campi traducibili dell'originale: se cambia, la traduzione automatica va rifatta. */
    public function sourceHash(): string
    {
        $raw = $this->getAttributes();

        return sha1(implode("\0", array_map(fn ($f) => (string) ($raw[$f] ?? ''), self::TRANSLATABLE)));
    }

    /** Carica insieme ai nodi la loro traduzione nella lingua corrente. */
    public function scopeLocalized(Builder $q): Builder
    {
        $locale = app()->getLocale();

        return $q->with(['translations' => fn ($t) => $t->where('langcode', $locale)->where('status', true)]);
    }

    /** Solo i contenuti originali, non le loro traduzioni. */
    public function scopeOriginals(Builder $q): Builder
    {
        return $q->whereNull('translation_of');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'document_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'translation_of');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(Node::class, 'translation_of');
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Term::class, 'node_terms', 'node_id', 'term_id')
            ->withPivot('field', 'delta')->orderByPivot('delta');
    }

    public function categories(): BelongsToMany
    {
        return $this->terms()->withPivotValue('field', 'field_category');
    }

    public function tags(): BelongsToMany
    {
        return $this->terms()->withPivotValue('field', 'field_tags');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function scopeArticles(Builder $q): Builder
    {
        return $q->where('type', self::TYPE_ARTICLE)->whereNull('translation_of');
    }

    public function scopePages(Builder $q): Builder
    {
        return $q->where('type', self::TYPE_PAGE)->whereNull('translation_of');
    }

    /** Pubblicato e con data di pubblicazione già passata. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', true)->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('sticky')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function scopeInCategory(Builder $q, string $slug): Builder
    {
        return $q->whereHas('categories', fn ($t) => $t->where('slug', $slug));
    }

    public function url(): string
    {
        return $this->type === self::TYPE_ARTICLE
            ? route('article.show', $this->slug)
            : url($this->legacy_path ?: '/'.$this->slug);
    }

    public function youtubeId(): ?string
    {
        if (! $this->video_url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $this->video_url, $m)) {
            return $m[1];
        }

        return null;
    }

    public function isOpenForComments(): bool
    {
        return $this->type === self::TYPE_ARTICLE && $this->comment_status === 'open';
    }
}
