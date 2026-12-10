<?php

namespace App\Models;

use App\Models\Concerns\HasDrupalUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Termine di tassonomia (Drupal: taxonomy_term). */
class Term extends Model
{
    use HasDrupalUuid;

    public const VOCAB_CATEGORY = 'category';

    public const VOCAB_TAGS = 'tags';

    protected $table = 'taxonomy_terms';

    protected $fillable = ['vocabulary', 'langcode', 'name', 'slug', 'description', 'weight', 'legacy_wp_id'];

    public function nodes(): BelongsToMany
    {
        return $this->belongsToMany(Node::class, 'node_terms', 'term_id', 'node_id')->withPivot('field', 'delta');
    }

    public function scopeCategories(Builder $q): Builder
    {
        return $q->where('vocabulary', self::VOCAB_CATEGORY)->orderBy('weight')->orderBy('name');
    }

    public function scopeTags(Builder $q): Builder
    {
        return $q->where('vocabulary', self::VOCAB_TAGS)->orderBy('name');
    }

    public function url(): string
    {
        return $this->vocabulary === self::VOCAB_TAGS
            ? route('tag.show', $this->slug)
            : route('category.show', $this->slug);
    }
}
