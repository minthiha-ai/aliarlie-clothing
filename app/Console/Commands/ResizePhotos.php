<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Collection;
use App\Models\Info;
use App\Models\ProductImage;
use App\Models\Story;
use App\Services\PhotoSizes;
use Illuminate\Console\Command;

class ResizePhotos extends Command
{
    protected $signature = 'photos:resize {--force : Make the copies again even if they exist}';

    protected $description = 'Make smaller copies of photos uploaded before the shop did this by itself';

    public function handle(PhotoSizes $sizes): int
    {
        $made = 0;
        $failed = [];

        foreach ([ProductImage::class, Banner::class, Story::class, Collection::class, Info::class] as $model) {
            foreach ($model::query()->whereNotNull($model::photoField())->distinct()->pluck($model::photoField()) as $path) {
                if (! $this->option('force') && $sizes->has($path)) {
                    continue;
                }

                $sizes->make($path) ? $made++ : $failed[] = $path;
            }
        }

        $this->info("Resized {$made} photos.");

        foreach ($failed as $path) {
            $this->warn("Skipped {$path}: missing, not a photo, or too large.");
        }

        return self::SUCCESS;
    }
}
