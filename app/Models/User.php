<?php

namespace App\Models;

use App\Notifications\VerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_revisor' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    /*
        Aggiungere articoli tra i preferiti di un utente
    */

    /**
     * Il token in chiaro va solo nella mail; nel database ne resta l'hash, così chi legge il database non può costruire il link.
     */
    public function createRevisorRequestToken(): string
    {
        $token = Str::random(40);

        $this->forceFill([
            'revisor_requested_at' => now(),
            'revisor_request_token' => hash('sha256', $token),
        ])->save();

        return $token;
    }

    public static function findByRevisorRequestToken(string $token): ?self
    {
        return static::where('revisor_request_token', hash('sha256', $token))->first();
    }

    public static function isDemoEmail(?string $email): bool
    {
        return $email !== null && collect(config('demo.accounts'))->pluck('email')->contains(mb_strtolower($email));
    }

    public function isDemoAccount(): bool
    {
        return config('demo.enabled') && static::isDemoEmail($this->email);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_user')
            ->withTimestamps();
    }

    public function buyingConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'buyer_id');
    }

    public function sellingConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'seller_id');
    }

    public function unreadMessagesCount(): int
    {
        return Message::query()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $this->id)
            ->whereHas('conversation', fn ($conversation) => $conversation->forUser($this))
            ->count();
    }
}
