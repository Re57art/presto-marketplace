<?php

use App\Enums\Likelihood;
use App\Exceptions\VisionUnavailableException;
use App\Jobs\AnalyzeImage;
use App\Models\Article;
use App\Models\Image;
use App\Models\User;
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

test('faces are pixelated and the rest of the photo is untouched', function () {
    Storage::fake('public');
    $article = Article::factory()->create();
    $path = "articles/{$article->id}/noise.png";

    $gd = imagecreatetruecolor(200, 200);
    mt_srand(7);
    for ($x = 0; $x < 200; $x++) {
        for ($y = 0; $y < 200; $y++) {
            imagesetpixel($gd, $x, $y, imagecolorallocate($gd, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
        }
    }
    ob_start();
    imagepng($gd);
    Storage::disk('public')->put($path, ob_get_clean());
    $before = imagecreatefromstring(Storage::disk('public')->get($path));

    $image = $article->images()->create(['path' => $path]);
    app()->instance(GoogleVision::class, fakeVision([['x' => 40, 'y' => 60, 'width' => 80, 'height' => 80]]));

    app()->call([new AnalyzeImage($image->id), 'handle']);

    $after = imagecreatefromstring(Storage::disk('public')->get($path));
    $block = intdiv(80, 7);

    expect(imagecolorat($after, 41, 61))->toBe(imagecolorat($after, 41 + $block - 2, 61 + $block - 2))
        ->and(imagecolorat($after, 5, 5))->toBe(imagecolorat($before, 5, 5))
        ->and(imagecolorat($after, 190, 190))->toBe(imagecolorat($before, 190, 190));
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

test('without valid credentials the image is marked and the chain goes on', function () {
    $image = imageOnDisk();
    app()->instance(GoogleVision::class, new class extends GoogleVision
    {
        public function analyze(string $contents): array
        {
            throw new VisionUnavailableException('UNAUTHENTICATED');
        }
    });

    app()->call([new AnalyzeImage($image->id), 'handle']);

    expect($image->fresh()->analysisUnavailable())->toBeTrue()
        ->and($image->fresh()->flaggedSafeSearch())->toBe([]);
});

test('a missing credentials file is reported as unavailable, not retried', function () {
    config()->set('services.google_vision.credentials', '/nope/missing.json');

    expect(fn () => (new GoogleVision)->analyze('x'))->toThrow(VisionUnavailableException::class);
});

test('the revisor sees that the analysis is unavailable', function () {
    $image = imageOnDisk();
    $image->markAnalysisUnavailable();

    $this->actingAs(User::factory()->create(['is_revisor' => true]))
        ->get(route('revisor.index'))
        ->assertSee(__('ui.analysisUnavailable'))
        ->assertDontSee(__('ui.safeSearchClean'));
});
