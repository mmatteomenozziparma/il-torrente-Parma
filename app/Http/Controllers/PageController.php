<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Support\Translation\Localizer;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Node::pages()->published()->localized()->where('slug', $slug)->firstOrFail();
        app(Localizer::class)->ensure($page, 1);

        return view('newspaper.page', compact('page'));
    }
}
