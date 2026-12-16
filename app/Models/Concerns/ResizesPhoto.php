<?php

namespace App\Models\Concerns;

use App\Services\PhotoSizes;

use function Illuminate\Support\defer;

/**
 * Makes smaller copies of the uploaded photo after it is saved.
 */
trait ResizesPhoto
{
    protected static function bootResizesPhoto(): void
    {
        static::saved(function (self $model): void {
            $path = $model->getAttribute(static::photoField());

            if ($path && ($model->wasRecentlyCreated || $model->wasChanged(static::photoField()))) {
                defer(fn () => app(PhotoSizes::class)->make($path));
            }
        });
    }

    public static function photoField(): string
    {
        return 'image';
    }
}
