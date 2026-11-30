<?php

namespace App\Livewire\Concerns;

use App\Models\Image;
use Livewire\Attributes\Validate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

trait HandlesArticleImages
{
    #[Validate(['images.*' => 'image|max:2048'])]
    public array $images = [];

    #[Validate('nullable|array')]
    public array $temporary_images = [];

    public function updatedTemporaryImages(): void
    {
        $this->validate([
            'temporary_images.*' => 'image|max:2048',
        ]);

        foreach ($this->temporary_images as $image) {
            $this->images[] = $image;
        }

        $this->temporary_images = [];
    }

    public function removeImage($index): void
    {
        if (in_array($index, array_keys($this->images))) {
            if ($this->images[$index] instanceof TemporaryUploadedFile) {
                $this->images[$index]->delete();
            }

            unset($this->images[$index]);
        }
    }

    private function storeImages(?int $revisionId = null): void
    {
        if (count($this->images) === 0) {
            return;
        }

        foreach ($this->images as $image) {
            $newImage = new Image(['path' => $image->store("articles/{$this->article->id}", 'public')]);
            $newImage->article_id = $this->article->id;
            $newImage->revision_id = $revisionId;
            $newImage->save();

            $newImage->process();

            $image->delete();
        }

        $this->images = [];
    }
}
