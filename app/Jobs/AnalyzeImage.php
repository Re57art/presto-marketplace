<?php

namespace App\Jobs;

use App\Exceptions\VisionUnavailableException;
use App\Models\Image;
use App\Services\GoogleVision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image as SpatieImage;

class AnalyzeImage implements ShouldQueue
{
    use Queueable;

    // Vision ritaglia il volto stretto: allarghiamo verso l'alto per coprire anche la fronte
    protected const FACE_MARGIN_RATIO = 0.13;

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

        try {
            $result = $vision->analyze(file_get_contents($src));
        } catch (VisionUnavailableException $e) {
            // senza credenziali valide riprovare non serve: si segna l'immagine e la catena (resize, watermark) prosegue
            Log::warning('Google Vision non disponibile, immagine non analizzata', ['image' => $image->id, 'reason' => $e->getMessage()]);
            $image->markAnalysisUnavailable();

            return;
        }

        $image->forceFill(['labels' => $result['labels'], ...$result['safe_search']])->save();

        if ($result['faces'] === []) {
            return;
        }

        $editedImage = SpatieImage::useImageDriver(ImageDriver::Gd)->load($src);
        [$imageWidth, $imageHeight] = [$editedImage->getWidth(), $editedImage->getHeight()];

        foreach ($result['faces'] as $face) {
            $x = max(0, $face['x']);
            $y = max(0, (int) round($face['y'] - $face['height'] * self::FACE_MARGIN_RATIO));
            $width = min($imageWidth - $x, $face['width']);
            $height = min($imageHeight - $y, (int) round($face['height'] * (1 + self::FACE_MARGIN_RATIO)));

            if ($width < 2 || $height < 2) {
                continue;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'face').'.png';
            SpatieImage::useImageDriver(ImageDriver::Gd)->load($src)
                ->manualCrop($width, $height, $x, $y)
                ->pixelate(min(100, max(8, intdiv($width, 7))))
                ->save($tmp);

            $editedImage->insert($tmp, AlignPosition::TopLeft, $x, $y);
            @unlink($tmp);
        }

        $editedImage->save($src);
    }
}
