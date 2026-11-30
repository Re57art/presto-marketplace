<?php

namespace App\Models;

use App\Enums\Likelihood;
use App\Jobs\AnalyzeImage;
use App\Jobs\ResizeImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

class Image extends Model
{
    protected $fillable = [
        'path',
    ];

    protected $casts = [
        'labels' => 'array',
        'adult' => Likelihood::class,
        'spoof' => Likelihood::class,
        'medical' => Likelihood::class,
        'violence' => Likelihood::class,
        'racy' => Likelihood::class,
    ];

    public function process(): void
    {
        Bus::chain([
            new AnalyzeImage($this->id),
            new ResizeImage($this->path, 400, 300),
        ])->dispatch();
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function deleteWithFiles(): void
    {
        Storage::disk('public')->delete($this->path);
        Storage::disk('public')->delete(dirname($this->path).'/crop_400x300_'.basename($this->path));

        $this->delete();
    }

    public function hasCrop(int $w, int $h): bool
    {
        return Storage::disk('public')->exists(dirname($this->path)."/crop_{$w}x{$h}_".basename($this->path));
    }

    public function getUrl($w = null, $h = null)
    {
        return self::getUrlByFilePath($this->path, $w, $h);
    }

    public static function getUrlByFilePath($filePath, $w = null, $h = null)
    {
        if (! $w && ! $h) {
            return Storage::url($filePath);
        }
        $path = dirname($filePath);
        $fileName = basename($filePath);
        $file = "{$path}/crop_{$w}x{$h}_{$fileName}";

        return Storage::url($file);
    }
}
