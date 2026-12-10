<?php

namespace App\Models;

use App\Models\Concerns\HasDrupalUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    use HasDrupalUuid;

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_PENDING = 'pending';

    public const STATUS_HIDDEN = 'hidden';

    protected $fillable = ['body', 'parent_id', 'langcode'];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PUBLISHED);
    }
}
