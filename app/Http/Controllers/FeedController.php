<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Term;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    public function rss(): Response
    {
        $items = Node::articles()->published()->latestFirst()->with('categories')->take(20)->get();

        return response()->view('feeds.rss', compact('items'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        $nodes = Node::originals()->published()->latestFirst()->get();
        $terms = Term::all();

        return response()->view('feeds.sitemap', compact('nodes', 'terms'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
