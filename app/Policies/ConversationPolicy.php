<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): Response
    {
        return $conversation->isParticipant($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function reply(User $user, Conversation $conversation): Response
    {
        if (! $conversation->isParticipant($user)) {
            return Response::denyAsNotFound();
        }

        return $user->hasVerifiedEmail() ? Response::allow() : Response::deny();
    }

    public function create(User $user, Article $article): Response
    {
        if ($article->is_accepted !== true) {
            return Response::denyAsNotFound();
        }

        return $user->hasVerifiedEmail() && $user->id !== $article->user_id
            ? Response::allow()
            : Response::deny();
    }
}
