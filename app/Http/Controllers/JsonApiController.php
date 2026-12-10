<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Node;
use App\Models\Term;
use App\Support\Drupal\JsonApiSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API in sola lettura, solo contenuti pubblicati, con la forma del JSON:API di Drupal. */
class JsonApiController extends Controller
{
    private const HEADERS = ['Content-Type' => 'application/vnd.api+json'];

    public function index(): JsonResponse
    {
        $links = ['self' => ['href' => route('jsonapi.index')]];
        foreach (['article', 'page'] as $b) {
            $links["node--$b"] = ['href' => route('jsonapi.nodes', $b)];
        }
        foreach (['category', 'tags'] as $v) {
            $links["taxonomy_term--$v"] = ['href' => route('jsonapi.terms', $v)];
        }
        foreach (['image', 'document', 'video_file'] as $b) {
            $links["media--$b"] = ['href' => route('jsonapi.media', $b)];
        }

        return response()->json(['jsonapi' => ['version' => '1.0'], 'data' => [], 'links' => $links], 200, self::HEADERS);
    }

    public function nodes(Request $request, string $bundle): JsonResponse
    {
        $limit = min(50, max(1, (int) $request->input('page.limit', 50)));
        $offset = max(0, (int) $request->input('page.offset', 0));

        $query = Node::where('type', $bundle)->originals()->published()->orderBy('id')
            ->with(['categories', 'tags', 'image', 'document', 'source']);
        $total = (clone $query)->count();
        $items = $query->skip($offset)->take($limit)->get();

        $links = ['self' => ['href' => $request->fullUrl()]];
        if ($offset + $limit < $total) {
            $links['next'] = ['href' => route('jsonapi.nodes', $bundle).'?'.http_build_query(['page' => ['offset' => $offset + $limit, 'limit' => $limit]])];
        }

        return response()->json([
            'jsonapi' => ['version' => '1.0'],
            'data' => $items->map(fn (Node $n) => JsonApiSerializer::node($n))->all(),
            'meta' => ['count' => $total],
            'links' => $links,
        ], 200, self::HEADERS);
    }

    public function node(string $bundle, string $uuid): JsonResponse
    {
        $node = Node::where('type', $bundle)->originals()->published()->where('uuid', $uuid)
            ->with(['categories', 'tags', 'image', 'document', 'source'])->firstOrFail();

        return response()->json(['jsonapi' => ['version' => '1.0'], 'data' => JsonApiSerializer::node($node)], 200, self::HEADERS);
    }

    public function terms(string $vocabulary): JsonResponse
    {
        $terms = Term::where('vocabulary', $vocabulary)->orderBy('weight')->orderBy('id')->get();

        return response()->json(['jsonapi' => ['version' => '1.0'], 'data' => $terms->map(fn ($t) => JsonApiSerializer::term($t))->all()], 200, self::HEADERS);
    }

    public function media(string $bundle): JsonResponse
    {
        $media = Media::where('bundle', $bundle)->orderBy('id')->get();

        return response()->json(['jsonapi' => ['version' => '1.0'], 'data' => $media->map(fn ($m) => JsonApiSerializer::media($m))->all()], 200, self::HEADERS);
    }
}
