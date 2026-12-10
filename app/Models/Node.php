<?php

namespace App\Models;

use App\Models\Concerns\HasDrupalUuid;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Contenuto (Drupal: node). Bundle: article (articolo del giornale), page (pagina statica).
 */
class Node extends Model
{
    use HasDrupalUuid;

    public const TYPE_ARTICLE = 'article';

    public const TYPE_PAGE = 'page';

    protected $fillable = [
        'type', 'langcode', 'translation_of', 'title', 'slug', 'summary', 'body', 'body_format',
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
        // Il corpo viene ripulito a ogni salvataggio: niente script, iframe o attributi on*.
        static::saving(function (Node $node) {
            if ($node->isDirty('body') && $node->body !== null) {
                $node->body = HtmlSanitizer::clean($node->body);
            }
        });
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
        return $q->where('type', self::TYPE_ARTICLE);
    }

    public function scopePages(Builder $q): Builder
    {
        return $q->where('type', self::TYPE_PAGE);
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
