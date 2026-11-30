<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    public const OFFER_PENDING = 'pending';

    public const OFFER_ACCEPTED = 'accepted';

    public const OFFER_DECLINED = 'declined';

    public const OFFER_COUNTERED = 'countered';

    protected $fillable = [
        'sender_id',
        'body',
        'offer_amount',
        'offer_status',
        'read_at',
    ];

    protected $touches = ['conversation'];

    protected function casts(): array
    {
        return [
            'offer_amount' => 'decimal:2',
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function isOffer(): bool
    {
        return $this->offer_amount !== null;
    }

    public function isPendingOffer(): bool
    {
        return $this->offer_status === self::OFFER_PENDING;
    }
}
