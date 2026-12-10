<?php

namespace App\Http\Controllers;

use App\Models\Node;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Node::pages()->published()->where('slug', $slug)->firstOrFail();

        return view('newspaper.page', compact('page'));
    }
}
