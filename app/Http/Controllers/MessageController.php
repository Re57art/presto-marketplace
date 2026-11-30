<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = $this->inbox($user)->paginate(20);

        return view('messages.index', compact('conversations', 'user'));
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();
        $conversation->markAsReadFor($user);
        $conversations = $this->inbox($user)->limit(30)->get();

        return view('messages.show', compact('conversation', 'conversations', 'user'));
    }

    private function inbox(User $user): Builder
    {
        // il venditore vede la conversazione solo quando l'acquirente ha scritto qualcosa
        return Conversation::forUser($user)
            ->where(fn ($query) => $query->where('buyer_id', $user->id)->orWhereHas('messages'))
            ->with(['article.images', 'buyer', 'seller', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($query) => $query
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')])
            ->latest('updated_at');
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
