<?php

namespace App\Http\Controllers;

use App\Http\Requests\becomeMailRequest;
use App\Mail\BecomeRevisor;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ReviewLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class RevisorController extends Controller
{
    public function index(Request $request)
    {
        $pending = Article::whereNull('is_accepted')
            ->when($this->restrictionsEnabled(), fn ($query) => $query->where('user_id', '!=', auth()->id()));

        $article_to_check = ($request->integer('articolo') ? (clone $pending)->find($request->integer('articolo')) : null)
            ?? $pending->oldest('id')->first();

        /* Prima si smaltiscono i nuovi annunci, poi le modifiche a quelli già online. */
        $revision_to_check = $article_to_check
            ? null
            : ArticleRevision::with(['article.user', 'category'])
                ->when($this->restrictionsEnabled(), fn ($query) => $query->whereHas(
                    'article',
                    fn ($article) => $article->where('user_id', '!=', auth()->id()),
                ))
                ->oldest('id')
                ->first();

        $pendingArticles = Article::whereNull('is_accepted')
            ->when($this->restrictionsEnabled(), fn ($query) => $query->where('user_id', '!=', auth()->id()))
            ->count();

        $pendingRevisions = ArticleRevision::when($this->restrictionsEnabled(), fn ($query) => $query->whereHas(
            'article',
            fn ($article) => $article->where('user_id', '!=', auth()->id()),
        ))->count();

        $undoable = ReviewLog::undoableFor(auth()->user())?->load('article');

        return view('revisor.index', compact('article_to_check', 'revision_to_check', 'pendingArticles', 'pendingRevisions', 'undoable'));
    }

    public function accept(Article $article)
    {
        if ($this->isOwnArticle($article)) {
            return redirect()->back()->with('error', __('ui.cannotAcceptOwn', ['title' => $article->title]));
        }

        if ($article->is_accepted !== null) {
            return redirect()->back()->with('error', __('ui.alreadyReviewed'));
        }

        $article->setAccepted(true);
        ReviewLog::record($article, ReviewLog::ACCEPTED, auth()->user());

        return redirect()->route('revisor.index');
    }

    public function reject(Article $article)
    {
        if ($this->isOwnArticle($article)) {
            return redirect()->back()->with('error', __('ui.cannotRejectOwn', ['title' => $article->title]));
        }

        if ($article->is_accepted !== null) {
            return redirect()->back()->with('error', __('ui.alreadyReviewed'));
        }

        $article->setAccepted(false);
        ReviewLog::record($article, ReviewLog::REJECTED, auth()->user());

        return redirect()->route('revisor.index');
    }

    public function acceptRevision(Request $request, ArticleRevision $revision)
    {
        if ($this->isOwnRevision($revision)) {
            return redirect()->back()->with('error', __('ui.cannotAcceptOwnRevision', ['title' => $revision->article->title]));
        }

        if (! $this->tokenMatches($request, $revision)) {
            return redirect()->back()->with('error', __('ui.revisionChanged'));
        }

        $title = $revision->article->title;
        $article = $revision->article;

        $revision->approve();
        ReviewLog::record($article, ReviewLog::REVISION_ACCEPTED, auth()->user());

        return redirect()->back()->with('message', __('ui.revisionAccepted', ['title' => $title]));
    }

    public function rejectRevision(Request $request, ArticleRevision $revision)
    {
        if ($this->isOwnRevision($revision)) {
            return redirect()->back()->with('error', __('ui.cannotRejectOwnRevision', ['title' => $revision->article->title]));
        }

        if (! $this->tokenMatches($request, $revision)) {
            return redirect()->back()->with('error', __('ui.revisionChanged'));
        }

        $title = $revision->article->title;
        $article = $revision->article;

        $revision->reject();
        ReviewLog::record($article, ReviewLog::REVISION_REJECTED, auth()->user());

        return redirect()->back()->with('message', __('ui.revisionRejected', ['title' => $title]));
    }

    public function undo()
    {
        $log = ReviewLog::undoableFor(auth()->user());

        if (! $log) {
            return redirect()->route('revisor.index')->with('error', __('ui.nothingToUndo'));
        }

        $log->article->setAccepted(null);
        ReviewLog::record($log->article, ReviewLog::UNDONE, auth()->user(), ['undid' => $log->action]);

        return redirect()->route('revisor.index', ['articolo' => $log->article_id])
            ->with('message', __('ui.decisionUndone', ['title' => $log->article->title]));
    }

    private function restrictionsEnabled(): bool
    {
        return (bool) config('app.revisor_restrictions');
    }

    private function isOwnArticle(Article $article): bool
    {
        return $this->restrictionsEnabled() && (int) $article->user_id === (int) auth()->id();
    }

    private function isOwnRevision(ArticleRevision $revision): bool
    {
        return $this->restrictionsEnabled() && (int) $revision->article->user_id === (int) auth()->id();
    }

    /*
    L'autore può sostituire la revisione mentre il revisore la sta guardando: senza
    questo controllo il click approverebbe un contenuto mai visto da chi lo approva.
    */
    private function tokenMatches(Request $request, ArticleRevision $revision): bool
    {
        $token = $request->input('token');

        return is_string($token) && hash_equals($revision->token, $token);
    }

    public function become()
    {
        return view('revisor.become');
    }

    public function becomeMail(becomeMailRequest $request)
    {
        $key = 'revisor-request:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return redirect()->back()->with('error', __('ui.revisorRequestTooMany'));
        }

        RateLimiter::hit($key, 3600);

        $token = Auth::user()->createRevisorRequestToken();

        $file = $request->file('curriculum');
        $admins = User::where('is_admin', true)->pluck('email');

        foreach ($admins->isNotEmpty() ? $admins : [config('mail.admin_address')] as $email) {
            Mail::to($email)->queue(new BecomeRevisor(
                Auth::user(),
                $request->validated('why'),
                $request->validated('pastExperience'),
                $file->get(),
                $file->getClientOriginalName(),
                $token,
            ));
        }

        return redirect()->route('homepage')->with('message', __('ui.revisorRequestSent'));
    }
}
