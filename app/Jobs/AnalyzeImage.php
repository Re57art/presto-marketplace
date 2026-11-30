<?php

namespace App\Jobs;

use App\Models\Image;
use App\Services\GoogleVision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image as SpatieImage;

class AnalyzeImage implements ShouldQueue
{
    use Queueable;

    protected const FACE_OFFSET_RATIO = 0.13;

    public array $backoff = [30, 120, 300];

    public function __construct(public int $imageId) {}

    public function middleware(): array
    {
        return [new RateLimited('google-vision')];
    }

    // con il rate limit il job viene rimesso in coda molte volte: conta il tempo, non i tentativi
    public function retryUntil(): \DateTime
    {
        return now()->addHours(12);
    }

    public function handle(GoogleVision $vision): void
    {
        $image = Image::find($this->imageId);

        if (! $image) {
            return;
        }

        $src = Storage::disk('public')->path($image->path);
        $result = $vision->analyze(file_get_contents($src));

        $image->forceFill(['labels' => $result['labels'], ...$result['safe_search']])->save();

        if ($result['faces'] === []) {
            return;
        }

        $editedImage = SpatieImage::useImageDriver(ImageDriver::Gd)->load($src);

        foreach ($result['faces'] as $face) {
            $editedImage->watermark(
                base_path('resources/images/face.png'),
                AlignPosition::TopLeft,
                paddingX: $face['x'],
                paddingY: (int) round($face['y'] - $face['height'] * self::FACE_OFFSET_RATIO),
                width: $face['width'],
                height: $face['height'],
                fit: Fit::Stretch
            );
        }

        $editedImage->save($src);
    }
}
