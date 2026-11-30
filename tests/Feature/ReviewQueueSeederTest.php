<?php

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\User;
use Database\Seeders\ReviewQueueSeeder;

test('the review queue seeder fills the queue and can be run twice', function () {
    $demo = User::factory()->create(['email' => 'demo@presto.it']);
    Article::factory()->accepted()->for($demo)->create();

    $this->seed(ReviewQueueSeeder::class);
    $this->seed(ReviewQueueSeeder::class);

    expect(Article::whereNull('is_accepted')->count())->toBe(3)
        ->and(ArticleRevision::count())->toBe(1);

    $revisor = User::factory()->create(['is_revisor' => true]);
    $this->actingAs($revisor)->get('/')->assertSee('review-count', false);
});
