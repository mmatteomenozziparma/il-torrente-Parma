<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Term;
use App\Support\Translation\Localizer;
use Illuminate\View\View;

class TaxonomyController extends Controller
{
    public function category(string $slug): View
    {
        return $this->listing(Term::VOCAB_CATEGORY, $slug, 'categories');
    }

    public function tag(string $slug): View
    {
        return $this->listing(Term::VOCAB_TAGS, $slug, 'tags');
    }

    private function listing(string $vocabulary, string $slug, string $relation): View
    {
        $term = Term::where('vocabulary', $vocabulary)->where('slug', $slug)->firstOrFail();

        $articles = Node::articles()->published()->localized()->latestFirst()->with(['image', 'categories'])
            ->whereHas($relation, fn ($q) => $q->where('taxonomy_terms.id', $term->id))
            ->paginate(12);
        app(Localizer::class)->ensure($articles->getCollection());

        return view('newspaper.listing', compact('term', 'articles'));
    }
}
