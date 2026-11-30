<?php

namespace App\Services;

use App\Exceptions\VisionUnavailableException;
use Google\ApiCore\ApiException;
use Google\ApiCore\ApiStatus;
use Google\Cloud\Vision\V1\AnnotateImageRequest;
use Google\Cloud\Vision\V1\BatchAnnotateImagesRequest;
use Google\Cloud\Vision\V1\Client\ImageAnnotatorClient;
use Google\Cloud\Vision\V1\Feature;
use Google\Cloud\Vision\V1\Feature\Type;
use Google\Cloud\Vision\V1\Image as VisionImage;
use GuzzleHttp\Exception\ClientException;

class GoogleVision
{
    /**
     * Una sola richiesta per immagine con tutte e tre le analisi: la quota delle API è molto bassa.
     *
     * @return array{labels: list<string>, safe_search: array<string, int>, faces: list<array{x: int, y: int, width: int, height: int}>}
     */
    public function analyze(string $contents): array
    {
        $credentials = config('services.google_vision.credentials');

        if (! is_string($credentials) || ! is_file($credentials)) {
            throw new VisionUnavailableException('Google Vision credentials file not found.');
        }

        $client = new ImageAnnotatorClient(['credentials' => $credentials]);

        $request = (new AnnotateImageRequest)
            ->setImage(new VisionImage(['content' => $contents]))
            ->setFeatures(array_map(
                fn (int $type) => (new Feature)->setType($type),
                [Type::SAFE_SEARCH_DETECTION, Type::LABEL_DETECTION, Type::FACE_DETECTION],
            ));

        try {
            $response = $client->batchAnnotateImages((new BatchAnnotateImagesRequest)->setRequests([$request]))->getResponses()[0];
        } catch (ApiException $e) {
            if (in_array($e->getStatus(), [ApiStatus::UNAUTHENTICATED, ApiStatus::PERMISSION_DENIED], true)) {
                throw new VisionUnavailableException($e->getMessage(), previous: $e);
            }
            throw $e;
        } catch (ClientException $e) {
            if (str_contains((string) $e->getResponse()->getBody(), 'invalid_grant')) {
                throw new VisionUnavailableException($e->getMessage(), previous: $e);
            }
            throw $e;
        } finally {
            $client->close();
        }

        $safeSearch = $response->getSafeSearchAnnotation();

        $labels = [];
        foreach ($response->getLabelAnnotations() as $label) {
            $labels[] = $label->getDescription();
        }

        $faces = [];
        foreach ($response->getFaceAnnotations() as $face) {
            $vertices = $face->getBoundingPoly()->getVertices();
            $faces[] = [
                'x' => $vertices[0]->getX(),
                'y' => $vertices[0]->getY(),
                'width' => $vertices[2]->getX() - $vertices[0]->getX(),
                'height' => $vertices[2]->getY() - $vertices[0]->getY(),
            ];
        }

        return [
            'labels' => $labels,
            'safe_search' => [
                'adult' => $safeSearch?->getAdult() ?? 0,
                'spoof' => $safeSearch?->getSpoof() ?? 0,
                'medical' => $safeSearch?->getMedical() ?? 0,
                'violence' => $safeSearch?->getViolence() ?? 0,
                'racy' => $safeSearch?->getRacy() ?? 0,
            ],
            'faces' => $faces,
        ];
    }
}
