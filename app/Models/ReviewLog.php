<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewLog extends Model
{
    public const SUBMITTED = 'submitted';

    public const RESUBMITTED = 'resubmitted';

    public const REVISION_SUBMITTED = 'revision_submitted';

    public const ACCEPTED = 'accepted';

    public const REJECTED = 'rejected';

    public const REVISION_ACCEPTED = 'revision_accepted';

    public const REVISION_REJECTED = 'revision_rejected';

    public const UNDONE = 'undone';

    public const UPDATED_AT = null;

    protected $fillable = ['article_id', 'user_id', 'action', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public static function record(Article $article, string $action, ?User $actor = null, array $meta = [], ?\DateTimeInterface $at = null): self
    {
        $log = new static([
            'article_id' => $article->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'meta' => $meta ?: null,
        ]);
        $log->created_at = $at ?? now();
        $log->save();

        return $log;
    }

    /**
     * Si può annullare solo l'ultima decisione del revisore su un annuncio nuovo e solo se
     * nel frattempo l'annuncio non è cambiato: le modifiche approvate cancellano dati.
     */
    public static function undoableFor(User $revisor): ?self
    {
        $last = static::where('user_id', $revisor->id)
            ->whereIn('action', [self::ACCEPTED, self::REJECTED, self::REVISION_ACCEPTED, self::REVISION_REJECTED, self::UNDONE])
            ->latest('id')
            ->first();

        if (! $last || ! in_array($last->action, [self::ACCEPTED, self::REJECTED], true)) {
            return null;
        }

        $latestForArticle = static::where('article_id', $last->article_id)->latest('id')->value('id');

        return $latestForArticle === $last->id ? $last : null;
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
