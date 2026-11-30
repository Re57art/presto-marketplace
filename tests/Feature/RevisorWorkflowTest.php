<?php

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Category;
use App\Models\Image;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Queue::fake();
    Storage::fake('public');
    config()->set('app.revisor_restrictions', true);

    $this->revisor = User::factory()->create(['is_revisor' => true]);
});

function pendingRevision(Article $article, array $attributes = []): ArticleRevision
{
    return $article->revision()->create(array_merge([
        'title' => 'Revised title',
        'city' => 'Revised city',
        'description' => 'Revised description',
        'price' => 99.5,
        'category_id' => Category::factory()->create()->id,
        'delivery_shipping' => true,
        'images_to_delete' => [],
        'token' => 'secret-token',
    ], $attributes));
}

function storedImage(Article $article, ?ArticleRevision $revision = null): Image
{
    $path = 'articles/'.$article->id.'/'.uniqid().'.jpg';

    Storage::disk('public')->put($path, 'image');
    Storage::disk('public')->put(dirname($path).'/crop_400x300_'.basename($path), 'crop');

    $image = $article->allImages()->create(['path' => $path]);
    $image->forceFill(['revision_id' => $revision?->id])->save();

    return $image;
}

test('non revisors get a 404 on revisor actions', function () {
    $user = User::factory()->create();
    $article = Article::factory()->create();

    $this->actingAs($user)->patch(route('revisor.accept', $article))->assertNotFound();

    expect($article->fresh()->is_accepted)->toBeNull();
});

test('the dashboard shows the oldest pending article first', function () {
    Article::factory()->accepted()->create(['title' => 'Already online']);
    $oldest = Article::factory()->create(['title' => 'Oldest pending', 'created_at' => now()->subDays(2)]);
    Article::factory()->create(['title' => 'Newest pending', 'created_at' => now()]);

    $response = $this->actingAs($this->revisor)->get(route('revisor.index'))->assertOk();

    expect($response->viewData('article_to_check')->is($oldest))->toBeTrue()
        ->and($response->viewData('revision_to_check'))->toBeNull();
    $response->assertSee('Oldest pending')->assertDontSee('Newest pending');
});

test('the dashboard shows a pending revision when no article is pending', function () {
    $article = Article::factory()->accepted()->create();
    $revision = pendingRevision($article);

    $response = $this->actingAs($this->revisor)->get(route('revisor.index'))->assertOk();

    expect($response->viewData('article_to_check'))->toBeNull()
        ->and($response->viewData('revision_to_check')->is($revision))->toBeTrue();
    $response->assertSee('Revised title');
});

test('with restrictions on a revisor never sees their own article or revision', function () {
    Article::factory()->create(['user_id' => $this->revisor->id, 'title' => 'My pending listing']);
    pendingRevision(Article::factory()->accepted()->create(['user_id' => $this->revisor->id]));

    $response = $this->actingAs($this->revisor)->get(route('revisor.index'))->assertOk();

    expect($response->viewData('article_to_check'))->toBeNull()
        ->and($response->viewData('revision_to_check'))->toBeNull();
});

test('with restrictions off a revisor sees their own article', function () {
    config()->set('app.revisor_restrictions', false);
    $own = Article::factory()->create(['user_id' => $this->revisor->id]);

    $response = $this->actingAs($this->revisor)->get(route('revisor.index'))->assertOk();

    expect($response->viewData('article_to_check')->is($own))->toBeTrue();
});

test('a revisor can accept and reject an article', function (string $route, bool $expected, string $key) {
    $article = Article::factory()->create();

    $this->actingAs($this->revisor)
        ->from(route('revisor.index'))
        ->patch(route($route, $article))
        ->assertRedirect(route('revisor.index'))
        ->assertSessionMissing('message');

    expect($article->fresh()->is_accepted)->toBe($expected);

    $this->actingAs($this->revisor)->get(route('revisor.index'))
        ->assertSee(__($key, ['title' => $article->title]), false);
})->with([
    'accept' => ['revisor.accept', true, 'ui.lastAccepted'],
    'reject' => ['revisor.reject', false, 'ui.lastRejected'],
]);

test('with restrictions on a revisor cannot accept or reject their own article', function (string $route, string $key) {
    $article = Article::factory()->create(['user_id' => $this->revisor->id]);

    $this->actingAs($this->revisor)
        ->from(route('revisor.index'))
        ->patch(route($route, $article))
        ->assertRedirect(route('revisor.index'))
        ->assertSessionHas('error', __($key, ['title' => $article->title]));

    expect($article->fresh()->is_accepted)->toBeNull();
})->with([
    'accept' => ['revisor.accept', 'ui.cannotAcceptOwn'],
    'reject' => ['revisor.reject', 'ui.cannotRejectOwn'],
]);

test('with restrictions off a revisor can accept or reject their own article', function (string $route, bool $expected) {
    config()->set('app.revisor_restrictions', false);
    $article = Article::factory()->create(['user_id' => $this->revisor->id]);

    $this->actingAs($this->revisor)->patch(route($route, $article))->assertRedirect(route('revisor.index'))->assertSessionMissing('error');

    expect($article->fresh()->is_accepted)->toBe($expected);
})->with([
    'accept' => ['revisor.accept', true],
    'reject' => ['revisor.reject', false],
]);

test('accepting a revision applies it to the article', function () {
    $article = Article::factory()->accepted()->create(['title' => 'Original title']);
    $kept = storedImage($article);
    $removed = storedImage($article);
    $revision = pendingRevision($article, ['images_to_delete' => [$removed->id]]);
    $added = storedImage($article, $revision);

    $this->actingAs($this->revisor)
        ->from(route('revisor.index'))
        ->patch(route('revisor.acceptRevision', $revision), ['token' => 'secret-token'])
        ->assertRedirect(route('revisor.index'))
        ->assertSessionHas('message', __('ui.revisionAccepted', ['title' => 'Original title']));

    $article->refresh();

    expect($article->title)->toBe('Revised title')
        ->and($article->city)->toBe('Revised city')
        ->and($article->description)->toBe('Revised description')
        ->and((float) $article->price)->toBe(99.5)
        ->and($article->category_id)->toBe($revision->category_id)
        ->and($article->delivery_shipping)->toBeTrue()
        ->and($article->is_accepted)->toBeTrue()
        ->and($article->images->pluck('id')->sort()->values()->all())->toBe([$kept->id, $added->id])
        ->and(Image::find($removed->id))->toBeNull()
        ->and(ArticleRevision::find($revision->id))->toBeNull()
        ->and($added->fresh()->revision_id)->toBeNull();

    Storage::disk('public')->assertMissing($removed->path);
    Storage::disk('public')->assertMissing(dirname($removed->path).'/crop_400x300_'.basename($removed->path));
    Storage::disk('public')->assertExists($kept->path);
    Storage::disk('public')->assertExists($added->path);
});

test('a revision is not touched without the matching token', function (string $route, ?string $token) {
    $article = Article::factory()->accepted()->create(['title' => 'Original title']);
    $image = storedImage($article);
    $revision = pendingRevision($article, ['images_to_delete' => [$image->id]]);
    $added = storedImage($article, $revision);

    $this->actingAs($this->revisor)
        ->from(route('revisor.index'))
        ->patch(route($route, $revision), array_filter(['token' => $token]))
        ->assertRedirect(route('revisor.index'))
        ->assertSessionHas('error', __('ui.revisionChanged'));

    expect($article->fresh()->title)->toBe('Original title')
        ->and($revision->fresh())->not->toBeNull()
        ->and($image->fresh())->not->toBeNull()
        ->and($added->fresh()->revision_id)->toBe($revision->id);

    Storage::disk('public')->assertExists($image->path);
    Storage::disk('public')->assertExists($added->path);
})->with([
    'accept, wrong token' => ['revisor.acceptRevision', 'stale-token'],
    'accept, missing token' => ['revisor.acceptRevision', null],
    'reject, wrong token' => ['revisor.rejectRevision', 'stale-token'],
    'reject, missing token' => ['revisor.rejectRevision', null],
]);

test('rejecting a revision deletes it with its new images and leaves the article unchanged', function () {
    $article = Article::factory()->accepted()->create(['title' => 'Original title']);
    $kept = storedImage($article);
    $revision = pendingRevision($article, ['images_to_delete' => [$kept->id]]);
    $added = storedImage($article, $revision);

    $this->actingAs($this->revisor)
        ->from(route('revisor.index'))
        ->patch(route('revisor.rejectRevision', $revision), ['token' => 'secret-token'])
        ->assertRedirect(route('revisor.index'))
        ->assertSessionHas('message', __('ui.revisionRejected', ['title' => 'Original title']));

    $article->refresh();

    expect($article->title)->toBe('Original title')
        ->and($article->is_accepted)->toBeTrue()
        ->and($article->images->pluck('id')->all())->toBe([$kept->id])
        ->and(ArticleRevision::find($revision->id))->toBeNull()
        ->and(Image::find($added->id))->toBeNull();

    Storage::disk('public')->assertExists($kept->path);
    Storage::disk('public')->assertMissing($added->path);
});

test('with restrictions on a revisor cannot accept or reject their own revision', function (string $route, string $key) {
    $article = Article::factory()->accepted()->create(['user_id' => $this->revisor->id, 'title' => 'Original title']);
    $revision = pendingRevision($article);

    $this->actingAs($this->revisor)
        ->patch(route($route, $revision), ['token' => 'secret-token'])
        ->assertSessionHas('error', __($key, ['title' => 'Original title']));

    expect($revision->fresh())->not->toBeNull()
        ->and($article->fresh()->title)->toBe('Original title');
})->with([
    'accept' => ['revisor.acceptRevision', 'ui.cannotAcceptOwnRevision'],
    'reject' => ['revisor.rejectRevision', 'ui.cannotRejectOwnRevision'],
]);

test('toBeRevisedCount counts pending articles and revisions excluding own ones', function () {
    Article::factory()->count(2)->create();
    Article::factory()->accepted()->create();
    Article::factory()->rejected()->create();
    pendingRevision(Article::factory()->accepted()->create());
    Article::factory()->create(['user_id' => $this->revisor->id]);
    pendingRevision(Article::factory()->accepted()->create(['user_id' => $this->revisor->id]));

    $this->actingAs($this->revisor);

    expect(Article::toBeRevisedCount())->toBe(3);

    config()->set('app.revisor_restrictions', false);

    expect(Article::toBeRevisedCount())->toBe(5);
});

test('the dashboard shows how many listings and edits are waiting', function () {
    config()->set('app.revisor_restrictions', true);
    $revisor = User::factory()->create(['is_revisor' => true]);
    Article::factory()->count(2)->create();
    $accepted = Article::factory()->accepted()->create();
    $accepted->revision()->create([
        'title' => 'Titolo modificato', 'city' => 'Roma', 'description' => 'Descrizione modificata',
        'price' => 10, 'category_id' => $accepted->category_id, 'delivery_shipping' => false, 'token' => 'x',
    ]);

    $this->actingAs($revisor)->get(route('revisor.index'))
        ->assertOk()
        ->assertViewHas('pendingArticles', 2)
        ->assertViewHas('pendingRevisions', 1);
});
