<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ReviewLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReviewQueueSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRevision();

        $this->command?->info('Coda di revisione: 1 modifica in attesa.');
    }

    protected function seedRevision(): void
    {
        $article = Article::where('is_accepted', true)
            ->whereHas('user', fn ($user) => $user->where('email', config('demo.accounts.seller.email')))
            ->doesntHave('revision')
            ->orderBy('id')
            ->first();

        if (! $article) {
            return;
        }

        ReviewLog::record($article, ReviewLog::REVISION_SUBMITTED, $article->user, at: now()->subHours(2));

        $article->revision()->create([
            'title' => $article->title.' - prezzo ribassato',
            'city' => $article->city,
            'description' => $article->description.' Prezzo trattabile per ritiro rapido.',
            'price' => round($article->price * 0.85, 2),
            'category_id' => $article->category_id,
            'delivery_shipping' => $article->delivery_shipping,
            'images_to_delete' => [],
            'token' => Str::random(40),
        ]);
    }
}
