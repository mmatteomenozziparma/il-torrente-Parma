<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Node;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $article = Node::articles()->published()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        abort_unless($article->isOpenForComments(), 403);
        abort_if($user->blocked, 403);
        if (config('torrente.require_verified_email') && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            // Campo trappola per i bot: deve restare vuoto (è nascosto agli umani).
            'website' => ['prohibited'],
        ]);

        $comment = new Comment([
            // Testo semplice: l'HTML viene escapato in fase di visualizzazione.
            'body' => trim(strip_tags($data['body'])),
            'langcode' => app()->getLocale(),
        ]);
        $comment->user()->associate($user);
        $comment->node()->associate($article);

        $needsModeration = config('torrente.moderate_first_comment')
            && ! $user->isStaff()
            && ! $user->comments()->where('status', Comment::STATUS_PUBLISHED)->exists();
        $comment->status = $needsModeration ? Comment::STATUS_PENDING : Comment::STATUS_PUBLISHED;
        $comment->save();

        return redirect()->to($article->url().'#commenti')
            ->with('status', $needsModeration ? __('Grazie! Il tuo commento sarà visibile dopo la moderazione.') : __('Commento pubblicato.'));
    }
}
