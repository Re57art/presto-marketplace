<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('a pending article is hidden from other users', function () {
    $article = Article::factory()->create();

    $this->get(route('article.show', $article))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('article.show', $article))->assertNotFound();
});

test('the author can see their pending article', function () {
    $article = Article::factory()->create();

    $this->actingAs($article->user)->get(route('article.show', $article))->assertOk();
});

test('an accepted article is public', function () {
    $this->get(route('article.show', Article::factory()->accepted()->create()))->assertOk();
});

test('only the author can open the edit page', function () {
    $article = Article::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('article.edit', $article))->assertForbidden();
    $this->actingAs($article->user)->get(route('article.edit', $article))->assertOk();
});

test('only the author can delete an article', function () {
    $article = Article::factory()->create();

    $this->actingAs(User::factory()->create())->delete(route('article.destroy', $article))->assertForbidden();
    expect(Article::find($article->id))->not->toBeNull();

    $this->actingAs($article->user)->delete(route('article.destroy', $article))->assertRedirect(route('article.myArticles'));
    expect(Article::find($article->id))->toBeNull();
});

test('unverified users cannot publish or edit', function () {
    $user = User::factory()->unverified()->create();
    $article = Article::factory()->for($user)->create();

    $this->actingAs($user)->get(route('article.create'))->assertRedirect(route('verification.notice'));
    $this->actingAs($user)->get(route('article.edit', $article))->assertRedirect(route('verification.notice'));
    $this->actingAs($user)->get(route('revisor.become'))->assertRedirect(route('verification.notice'));
});

test('the verify email page renders', function () {
    $this->actingAs(User::factory()->unverified()->create())->get(route('verification.notice'))->assertOk();
});

test('a card falls back to the original photo until the resized one exists', function () {
    Illuminate\Support\Facades\Storage::fake('public');
    $article = Article::factory()->accepted()->create();
    $image = $article->images()->create(['path' => "articles/{$article->id}/photo.jpg"]);

    $this->get(route('article.index'))->assertSee($image->getUrl(), false)->assertDontSee($image->getUrl(400, 300), false);

    Illuminate\Support\Facades\Storage::disk('public')->put("articles/{$article->id}/crop_400x300_photo.jpg", 'x');

    $this->get(route('article.index'))->assertSee($image->getUrl(400, 300), false);
});

test('the search bar preselects the category being browsed or searched', function () {
    $category = App\Models\Category::factory()->create();

    $this->get(route('article.byCategory', $category))
        ->assertSee('<option value="'.$category->id.'" selected', false);

    $this->get(route('article.search', ['category' => $category->id, 'query' => 'lampada']))
        ->assertSee('<option value="'.$category->id.'" selected', false)
        ->assertSee('value="lampada"', false);

    $this->get(route('article.index'))
        ->assertDontSee('<option value="'.$category->id.'" selected', false);
});
