<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Support\Translation\Localizer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function show(string $slug, Localizer $localizer): View
    {
        $article = Node::articles()->published()->localized()->where('slug', $slug)
            ->with(['image', 'document', 'categories', 'tags'])->firstOrFail();
        $localizer->ensure($article, 1);

        $comments = $article->comments()->published()->with('user')->oldest()->get();

        $related = Node::articles()->published()->localized()->latestFirst()
            ->where('id', '!=', $article->id)
            ->whereHas('categories', fn ($q) => $q->whereIn('taxonomy_terms.id', $article->categories->pluck('id')))
            ->with(['image', 'categories'])->take(3)->get();
        $localizer->ensure($related, 0);

        return view('newspaper.article', compact('article', 'comments', 'related'));
    }

    public function search(Request $request): View
    {
        $q = trim((string) $request->string('q'));
        $q = mb_substr($q, 0, 100);
        $results = null;

        if (mb_strlen($q) >= 2) {
            // I caratteri jolly di LIKE vengono neutralizzati: la ricerca è sempre letterale.
            $like = '%'.addcslashes($q, '%_\\').'%';
            $results = Node::articles()->published()->localized()->latestFirst()->with(['image', 'categories'])
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like)->orWhere('body', 'like', $like))
                ->paginate(12)->withQueryString();
        }

        return view('newspaper.search', ['q' => $q, 'results' => $results]);
    }
}
