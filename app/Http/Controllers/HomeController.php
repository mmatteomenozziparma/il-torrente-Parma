<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Term;
use App\Support\Translation\Localizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function landing(): View
    {
        return view('landing');
    }

    public function newspaper(Localizer $localizer): View
    {
        $base = fn (): Builder => Node::articles()->published()->localized()->latestFirst()->with(['image', 'categories']);

        $hero = $base()->where('promote', true)->take(5)->get();
        $latest = $base()->whereNotIn('id', $hero->pluck('id'))->take(8)->get();

        $sections = [];
        foreach (['street-tutor' => 4, 'sicurezza' => 4, 'eventi' => 3, 'territorio' => 3, 'lavoro' => 3] as $slug => $n) {
            $sections[$slug] = [
                'term' => Term::categories()->where('slug', $slug)->first(),
                'items' => $base()->inCategory($slug)->take($n)->get(),
            ];
        }

        $breaking = $base()->take(6)->get();
        $videos = $base()->whereNotNull('video_url')->take(4)->get();
        // In apertura si traducono subito le notizie mancanti; le altre restano in italiano finché non ci sono.
        $localizer->ensure($hero->concat($latest));

        return view('newspaper.home', [
            'hero' => $hero,
            'latest' => $latest,
            'breaking' => $breaking,
            'sections' => $sections,
            'videos' => $videos,
            'tags' => Term::tags()->get(),
        ]);
    }
}
