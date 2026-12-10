<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(array_keys(config('torrente.locales')))],
        ]);

        $request->session()->put('locale', $data['locale']);

        // Torna alla pagina di provenienza solo se è su questo sito (niente open redirect).
        $back = url()->previous();
        $sameHost = parse_url($back, PHP_URL_HOST) === $request->getHost();

        return redirect()->to($sameHost ? $back : route('home'));
    }
}
