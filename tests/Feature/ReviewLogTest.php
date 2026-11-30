<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\ReviewLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    config()->set('app.revisor_restrictions', true);
    $this->revisor = User::factory()->create(['is_revisor' => true]);
});

function articleWithImage(array $state = []): Article
{
    $article = Article::factory()->create($state);
    $article->images()->create(['path' => "articles/{$article->id}/photo.jpg"]);

    return $article;
}

test('accepting and rejecting are logged with the revisor', function () {
    $accepted = Article::factory()->create();
    $rejected = Article::factory()->create();

    $this->actingAs($this->revisor)->patch(route('revisor.accept', $accepted));
    $this->actingAs($this->revisor)->patch(route('revisor.reject', $rejected));

    expect($accepted->reviewLogs()->first())->action->toBe(ReviewLog::ACCEPTED)->user_id->toBe($this->revisor->id)
        ->and($rejected->reviewLogs()->first())->action->toBe(ReviewLog::REJECTED);
});

test('a listing that is no longer pending cannot be decided again', function () {
    $article = Article::factory()->accepted()->create();

    $this->actingAs($this->revisor)->patch(route('revisor.reject', $article))->assertSessionHas('error', __('ui.alreadyReviewed'));

    expect($article->fresh()->is_accepted)->toBeTrue()
        ->and($article->reviewLogs()->count())->toBe(0);
});

test('a new listing is logged as submitted', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test('article.create')
        ->set('form.title', 'Lampada vintage')
        ->set('form.description', 'Lampada da tavolo anni settanta funzionante')
        ->set('form.city', 'Roma')
        ->set('form.price', '40')
        ->set('form.category', (string) Category::factory()->create()->id)
        ->set('images', [UploadedFile::fake()->image('lampada.jpg')])
        ->call('store');

    expect(Article::firstOrFail()->reviewLogs()->first()->action)->toBe(ReviewLog::SUBMITTED);
});

test('editing a rejected listing sends it back to the queue and logs it', function () {
    $article = articleWithImage(['is_accepted' => false]);

    Livewire::actingAs($article->user)->test('article.update', ['article' => $article])
        ->set('form.title', 'Titolo corretto')
        ->call('update');

    expect($article->fresh()->is_accepted)->toBeNull()
        ->and($article->reviewLogs()->first()->action)->toBe(ReviewLog::RESUBMITTED);

    $this->actingAs($this->revisor)->get(route('revisor.index'))->assertViewHas('article_to_check', fn ($a) => $a->is($article));
});

test('editing a live listing creates a logged revision and keeps it online', function () {
    $article = articleWithImage(['is_accepted' => true]);

    Livewire::actingAs($article->user)->test('article.update', ['article' => $article])
        ->set('form.price', '10')
        ->call('update');

    expect($article->fresh()->is_accepted)->toBeTrue()
        ->and($article->fresh()->revision)->not->toBeNull()
        ->and($article->reviewLogs()->first()->action)->toBe(ReviewLog::REVISION_SUBMITTED);

    $revision = $article->fresh()->revision;
    $this->actingAs($this->revisor)->patch(route('revisor.acceptRevision', $revision), ['token' => $revision->token]);

    expect($article->reviewLogs()->first()->action)->toBe(ReviewLog::REVISION_ACCEPTED)
        ->and((float) $article->fresh()->price)->toBe(10.0);
});

test('a revisor can undo the last decision and review that listing again', function () {
    $article = Article::factory()->create();
    $this->actingAs($this->revisor)->patch(route('revisor.accept', $article));

    $this->actingAs($this->revisor)->get(route('revisor.index'))->assertSee(route('revisor.undo'), false);

    $this->actingAs($this->revisor)->patch(route('revisor.undo'))
        ->assertRedirect(route('revisor.index', ['articolo' => $article->id]));

    expect($article->fresh()->is_accepted)->toBeNull()
        ->and($article->reviewLogs()->first())->action->toBe(ReviewLog::UNDONE)->meta->toBe(['undid' => ReviewLog::ACCEPTED]);

    $this->actingAs($this->revisor)->get(route('revisor.index', ['articolo' => $article->id]))
        ->assertViewHas('article_to_check', fn ($a) => $a->is($article))
        ->assertViewHas('undoable', null);
});

test('undo is not offered once the listing changed after the decision', function () {
    $article = articleWithImage();
    $this->actingAs($this->revisor)->patch(route('revisor.reject', $article));

    Livewire::actingAs($article->user)->test('article.update', ['article' => $article->fresh()])
        ->set('form.title', 'Titolo nuovo e migliore')
        ->call('update');

    expect(ReviewLog::undoableFor($this->revisor))->toBeNull();
    $this->actingAs($this->revisor)->patch(route('revisor.undo'))->assertSessionHas('error', __('ui.nothingToUndo'));
});

test('revision decisions cannot be undone', function () {
    $article = Article::factory()->accepted()->create();
    $revision = $article->revision()->create([
        'title' => 'Nuovo titolo', 'city' => 'Roma', 'description' => 'Descrizione aggiornata',
        'price' => 5, 'category_id' => $article->category_id, 'delivery_shipping' => false, 'token' => 'tok',
    ]);

    $this->actingAs($this->revisor)->patch(route('revisor.rejectRevision', $revision), ['token' => 'tok']);

    expect(ReviewLog::undoableFor($this->revisor))->toBeNull();
});

test('only admins see the review history on the listing page', function () {
    $article = Article::factory()->create();
    $this->actingAs($this->revisor)->patch(route('revisor.accept', $article));

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('article.show', $article))
        ->assertSee(__('ui.reviewHistory'))->assertSee(__('ui.log_accepted'))->assertSee($this->revisor->name);

    $this->actingAs(User::factory()->create())->get(route('article.show', $article))->assertDontSee(__('ui.reviewHistory'));
});
