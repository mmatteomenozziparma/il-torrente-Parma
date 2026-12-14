<?php

namespace App\Support\Drupal;

use App\Models\Media;
use App\Models\Node;
use App\Models\Term;

/**
 * Serializza le entità con la stessa forma del modulo JSON:API di Drupal 10/11
 * (type "node--article", attributes, relationships con UUID).
 * Così una migrazione Drupal (migrate_plus + source "url"/json) può leggere
 * direttamente questo sito, oppure i file prodotti da `torrente:export-drupal`.
 */
class JsonApiSerializer
{
    public static function node(Node $n): array
    {
        $ref = fn ($items, string $type) => $items->map(fn (Term $t) => ['type' => "taxonomy_term--{$t->vocabulary}", 'id' => $t->uuid])->values()->all();

        return [
            'type' => "node--{$n->type}",
            'id' => $n->uuid,
            'attributes' => [
                'drupal_internal__nid' => $n->id,
                'langcode' => $n->langcode,
                'status' => $n->status,
                'title' => $n->title,
                'created' => optional($n->published_at ?? $n->created_at)->toAtomString(),
                'changed' => optional($n->updated_at)->toAtomString(),
                'promote' => $n->promote,
                'sticky' => $n->sticky,
                'path' => ['alias' => parse_url($n->url(), PHP_URL_PATH), 'langcode' => $n->langcode],
                'body' => ['value' => $n->body, 'format' => $n->body_format, 'summary' => $n->summary],
                'field_easy_body' => $n->easy_body ? ['value' => $n->easy_body, 'format' => $n->body_format] : null,
                'field_byline' => $n->byline,
                'field_video' => $n->video_url ? ['uri' => $n->video_url] : null,
                'field_source' => $n->source_url ? ['uri' => $n->source_url, 'title' => $n->source_name] : null,
                'comment' => ['status' => $n->comment_status === 'open' ? 2 : 1],
                'field_legacy_wp_id' => $n->legacy_wp_id,
            ],
            'relationships' => [
                'field_category' => ['data' => $ref($n->categories, 'category')],
                'field_tags' => ['data' => $ref($n->tags, 'tags')],
                'field_image' => ['data' => $n->image ? ['type' => 'media--image', 'id' => $n->image->uuid] : null],
                'field_document' => ['data' => $n->document ? ['type' => 'media--document', 'id' => $n->document->uuid] : null],
                'translation_of' => ['data' => $n->source ? ['type' => "node--{$n->type}", 'id' => $n->source->uuid] : null],
            ],
            'links' => ['self' => ['href' => route('jsonapi.node', [$n->type, $n->uuid])]],
        ];
    }

    public static function term(Term $t): array
    {
        return [
            'type' => "taxonomy_term--{$t->vocabulary}",
            'id' => $t->uuid,
            'attributes' => [
                'drupal_internal__tid' => $t->id,
                'langcode' => $t->langcode,
                'name' => $t->name,
                'description' => ['value' => $t->description, 'format' => 'plain_text'],
                'weight' => $t->weight,
                'path' => ['alias' => parse_url($t->url(), PHP_URL_PATH)],
            ],
        ];
    }

    public static function media(Media $m): array
    {
        return [
            'type' => "media--{$m->bundle}",
            'id' => $m->uuid,
            'attributes' => [
                'drupal_internal__mid' => $m->id,
                'name' => $m->name,
                'field_media_url' => $m->url(),
                'field_media_alt' => $m->alt,
                'field_media_mime' => $m->mime,
            ],
        ];
    }
}
