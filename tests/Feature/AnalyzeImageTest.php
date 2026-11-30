<?php

use App\Enums\Likelihood;
use App\Jobs\AnalyzeImage;
use App\Models\Article;
use App\Models\Image;
use App\Services\GoogleVision;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

function fakeVision(array $faces = []): GoogleVision
{
    return new class($faces) extends GoogleVision
    {
        public int $calls = 0;

        public function __construct(private array $faces) {}

        public function analyze(string $contents): array
        {
            $this->calls++;

            return [
                'labels' => ['Phone', 'Gadget'],
                'safe_search' => ['adult' => 1, 'spoof' => 2, 'medical' => 1, 'violence' => 3, 'racy' => 5],
                'faces' => $this->faces,
            ];
        }
    };
}

function imageOnDisk(): Image
{
    Storage::fake('public');
    $article = Article::factory()->create();
    $path = UploadedFile::fake()->image('photo.jpg', 200, 200)->store("articles/{$article->id}", 'public');

    return $article->images()->create(['path' => $path]);
}

test('one Vision request stores labels and safe search', function () {
    $image = imageOnDisk();
    app()->instance(GoogleVision::class, $vision = fakeVision());

    app()->call([new AnalyzeImage($image->id), 'handle']);

    $image->refresh();
    expect($vision->calls)->toBe(1)
        ->and($image->labels)->toBe(['Phone', 'Gadget'])
        ->and($image->violence)->toBe(Likelihood::Possible)
        ->and($image->racy)->toBe(Likelihood::VeryLikely)
        ->and($image->racy->icon())->toContain('text-danger');
});

test('faces are covered on the stored image', function () {
    $image = imageOnDisk();
    $before = Storage::disk('public')->get($image->path);
    app()->instance(GoogleVision::class, fakeVision([['x' => 20, 'y' => 20, 'width' => 80, 'height' => 80]]));

    app()->call([new AnalyzeImage($image->id), 'handle']);

    expect(Storage::disk('public')->get($image->path))->not->toBe($before);
});

test('the job is rate limited by the configured per minute quota', function () {
    config()->set('services.google_vision.per_minute', 4);

    expect((new AnalyzeImage(1))->middleware()[0])->toBeInstanceOf(RateLimited::class);

    $limit = RateLimiter::limiter('google-vision')(new AnalyzeImage(1));
    expect($limit->maxAttempts)->toBe(4)
        ->and($limit->decaySeconds)->toBe(60);
});

test('a deleted image is skipped without calling Vision', function () {
    app()->instance(GoogleVision::class, $vision = fakeVision());

    app()->call([new AnalyzeImage(999), 'handle']);

    expect($vision->calls)->toBe(0);
});
