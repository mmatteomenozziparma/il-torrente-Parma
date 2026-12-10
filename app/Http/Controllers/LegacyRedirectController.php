<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;

/** Redirect permanenti dai vecchi permalink WordPress. */
class LegacyRedirectController extends Controller
{
    public function post(string $year, string $month, string $day, string $slug): RedirectResponse
    {
        $node = Node::articles()->published()->where('slug', $slug)->firstOrFail();

        return redirect()->to($node->url(), 301);
    }

    public function category(string $slug): RedirectResponse
    {
        $term = Term::categories()->where('slug', $slug)->firstOrFail();

        return redirect()->to($term->url(), 301);
    }
}
