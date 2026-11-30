<?php

namespace App\Jobs;

use App\Models\Image;
use Google\Cloud\Vision\V1\AnnotateImageRequest;
use Google\Cloud\Vision\V1\BatchAnnotateImagesRequest;
use Google\Cloud\Vision\V1\Client\ImageAnnotatorClient;
use Google\Cloud\Vision\V1\Feature;
use Google\Cloud\Vision\V1\Feature\Type;
use Google\Cloud\Vision\V1\Image as VisionImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image as SpatieImage;

class RemoveFaces implements ShouldQueue
{
    use Queueable;

    protected const FACE_OFFSET_RATIO = 0.13;

    /**
     * Create a new job instance.
     */
    public function __construct(private $article_image_id)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $i = Image::find($this->article_image_id);

        if (! $i) {
            return;
        }

        $src = storage_path('app/public/'.$i->path);

        $image = file_get_contents($src);

        $googleVisionClient = new ImageAnnotatorClient([
            'credentials' => config('services.google_vision.credentials'),
        ]);
        $google_image = new VisionImage([
            'content' => $image,
        ]);

        $googleFeature = new Feature;
        $googleFeature->setType(Type::FACE_DETECTION);

        $request = new AnnotateImageRequest;
        $request->setImage($google_image);
        $request->setFeatures([$googleFeature]);

        $batchRequest = new BatchAnnotateImagesRequest;
        $batchRequest->setRequests([$request]);

        $responseBatch = $googleVisionClient->batchAnnotateImages($batchRequest);
        $response = $responseBatch->getResponses()[0];

        $faces = $response->getFaceAnnotations();

        $googleVisionClient->close();

        if (count($faces) === 0) {
            return;
        }

        $editedImage = SpatieImage::useImageDriver(ImageDriver::Gd)->load($src);

        foreach ($faces as $face) {
            $vertices = $face->getBoundingPoly()->getVertices();
            $bounds = [];
            foreach ($vertices as $vertex) {
                $bounds[] = [$vertex->getX(), $vertex->getY()];
            }

            $w = $bounds[2][0] - $bounds[0][0];
            $h = $bounds[2][1] - $bounds[0][1];

            $editedImage->watermark(
                base_path('resources/images/face.png'),
                AlignPosition::TopLeft,
                paddingX: $bounds[0][0],
                paddingY: (int) round($bounds[0][1] - $h * self::FACE_OFFSET_RATIO),
                width: $w,
                height: $h,
                fit: Fit::Stretch
            );
        }

        $editedImage->save($src);
    }
}
