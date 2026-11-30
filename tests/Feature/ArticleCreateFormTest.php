<?php

use App\Jobs\GoogleVisionLabelImage;
use App\Jobs\GoogleVisionSafeSearch;
use App\Jobs\RemoveFaces;
use App\Jobs\ResizeImage;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Queue::fake();

    $this->user = User::factory()->create();
    $this->category = Category::factory()->create();
    $this->actingAs($this->user);
});

function validCreateForm(Category $category): Testable
{
    return Livewire::test('article.create')
        ->set('title', 'Bicicletta da corsa')
        ->set('description', 'Bicicletta in ottime condizioni, poco usata.')
        ->set('city', 'Bari')
        ->set('price', '150.50')
        ->set('category', (string) $category->id)
        ->set('temporary_images', [UploadedFile::fake()->image('foto.jpg')]);
}

it('rejects a negative price', function () {
    validCreateForm($this->category)
        ->set('price', '-1')
        ->call('store')
        ->assertHasErrors(['price' => 'min']);

    expect(Article::count())->toBe(0);
});

it('rejects a price that does not fit the decimal column', function () {
    validCreateForm($this->category)
        ->set('price', '1000000')
        ->call('store')
        ->assertHasErrors(['price' => 'max']);
});

it('rejects a title that is too long', function () {
    validCreateForm($this->category)
        ->set('title', str_repeat('a', 101))
        ->call('store')
        ->assertHasErrors(['title' => 'max']);
});

it('rejects a category that does not exist', function () {
    validCreateForm($this->category)
        ->set('category', '999999')
        ->call('store')
        ->assertHasErrors(['category' => 'exists']);
});

it('requires at least one image', function () {
    validCreateForm($this->category)
        ->set('images', [])
        ->call('store')
        ->assertHasErrors(['images' => 'required']);

    expect(Article::count())->toBe(0);
});

it('rejects non image files', function () {
    Livewire::test('article.create')
        ->set('temporary_images', [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')])
        ->assertHasErrors(['temporary_images.0' => 'image']);
});

it('stores the article for the logged user and dispatches the vision chain', function () {
    validCreateForm($this->category)
        ->call('store')
        ->assertHasNoErrors()
        ->assertRedirect(route('homepage'));

    $article = Article::sole();

    expect($article->user_id)->toBe($this->user->id)
        ->and($article->category_id)->toBe($this->category->id)
        ->and((float) $article->price)->toBe(150.5)
        ->and($article->images()->count())->toBe(1);

    Storage::disk('public')->assertExists($article->images()->first()->path);

    Queue::assertPushedWithChain(GoogleVisionSafeSearch::class, [
        GoogleVisionLabelImage::class,
        RemoveFaces::class,
        ResizeImage::class,
    ]);
});

it('cannot be tricked into setting the article from the client', function () {
    $other = Article::factory()->create();

    Livewire::test('article.create')->set('article', $other);
})->throws(CannotUpdateLockedPropertyException::class);

it('deletes only its own temporary files after storing', function () {
    $tmpDisk = FileUploadConfiguration::storage();
    $otherUpload = FileUploadConfiguration::path('altro-utente.bin');
    $tmpDisk->put($otherUpload, 'contenuto');

    $realTmp = storage_path('app/livewire-tmp/altro-utente-test.bin');
    File::ensureDirectoryExists(dirname($realTmp));
    File::put($realTmp, 'contenuto');

    try {
        $component = validCreateForm($this->category);
        $ownUpload = $component->get('images')[0]->getRealPath();

        $component->call('store')->assertHasNoErrors();

        expect($tmpDisk->exists($otherUpload))->toBeTrue()
            ->and(File::exists($realTmp))->toBeTrue()
            ->and(file_exists($ownUpload))->toBeFalse();
    } finally {
        File::delete($realTmp);
    }
});
