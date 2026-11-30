<?php

use App\Jobs\AnalyzeImage;
use App\Models\Article;
use App\Models\Category;
use App\Models\Image;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Queue::fake();

    $this->owner = User::factory()->create();
    $this->article = Article::factory()->rejected()->for($this->owner)->create();
    $this->image = Image::forceCreate([
        'article_id' => $this->article->id,
        'path' => "articles/{$this->article->id}/foto.jpg",
    ]);
});

it('forbids non owners from opening the form', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('article.update', ['article' => $this->article])
        ->assertForbidden();
});

it('does not let the client change images_to_delete', function () {
    $this->actingAs($this->owner);

    Livewire::test('article.update', ['article' => $this->article])
        ->set('images_to_delete', [$this->image->id]);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not let the client swap the article', function () {
    $this->actingAs($this->owner);
    $other = Article::factory()->create();

    Livewire::test('article.update', ['article' => $this->article])
        ->set('article', $other);
})->throws(CannotUpdateLockedPropertyException::class);

it('still lets the owner remove an existing image server side', function () {
    $this->actingAs($this->owner);

    Livewire::test('article.update', ['article' => $this->article])
        ->call('removeExistingImage', $this->image->id)
        ->assertSet('images_to_delete', [$this->image->id]);
});

it('ignores images that belong to another article', function () {
    $this->actingAs($this->owner);
    $foreign = Image::forceCreate([
        'article_id' => Article::factory()->create()->id,
        'path' => 'articles/altro/foto.jpg',
    ]);

    Livewire::test('article.update', ['article' => $this->article])
        ->call('removeExistingImage', $foreign->id)
        ->assertSet('images_to_delete', []);
});

it('validates the fields on update', function () {
    $this->actingAs($this->owner);

    Livewire::test('article.update', ['article' => $this->article])
        ->set('form.price', '-5')
        ->set('form.title', str_repeat('a', 101))
        ->set('form.category', '999999')
        ->call('update')
        ->assertHasErrors(['form.price' => 'min', 'form.title' => 'max', 'form.category' => 'exists']);
});

it('lets the owner update a non accepted article', function () {
    $this->actingAs($this->owner);
    $category = Category::factory()->create();

    Livewire::test('article.update', ['article' => $this->article])
        ->set('form.title', 'Titolo aggiornato')
        ->set('form.price', '99.90')
        ->set('form.category', (string) $category->id)
        ->set('temporary_images', [UploadedFile::fake()->image('nuova.jpg')])
        ->call('update')
        ->assertHasNoErrors()
        ->assertRedirect(route('article.myArticles'));

    $this->article->refresh();

    expect($this->article->title)->toBe('Titolo aggiornato')
        ->and((float) $this->article->price)->toBe(99.9)
        ->and($this->article->category_id)->toBe($category->id)
        ->and($this->article->is_accepted)->toBeNull()
        ->and($this->article->images()->count())->toBe(2);

    Queue::assertPushed(AnalyzeImage::class);
});

it('keeps other users temporary uploads after saving', function () {
    $this->actingAs($this->owner);

    $tmpDisk = FileUploadConfiguration::storage();
    $otherUpload = FileUploadConfiguration::path('altro-utente.bin');
    $tmpDisk->put($otherUpload, 'contenuto');

    Livewire::test('article.update', ['article' => $this->article])
        ->set('temporary_images', [UploadedFile::fake()->image('nuova.jpg')])
        ->call('update')
        ->assertHasNoErrors();

    expect($tmpDisk->exists($otherUpload))->toBeTrue();
});
