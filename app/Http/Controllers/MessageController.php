<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Conversation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    public function index(): View
    {
        return view('messages.index');
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $conversation->markAsReadFor($request->user());

        return view('messages.show', compact('conversation'));
    }

    public function start(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('create', [Conversation::class, $article]);

        $conversation = Conversation::firstOrCreate(
            ['article_id' => $article->id, 'buyer_id' => $request->user()->id],
            ['seller_id' => $article->user_id],
        );

        return redirect()->route('messages.show', $conversation);
    }
}
