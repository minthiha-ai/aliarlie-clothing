<?php

namespace App\Services;

use GdImage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * Smaller copies of uploaded photos: WebP for the pages and one JPEG for link previews.
 * Copies live in "sizes" on the public disk. Pages fall back to the original when there are none.
 */
class PhotoSizes
{
    public const WIDTHS = [400, 800, 1600];

    private const SHARE_WIDTH = 1200;

    /**
     * @return array<int, string> Width => URL, smallest first; empty when the photo has no copies.
     */
    public function urls(string $path): array
    {
        $urls = [];

        foreach (self::WIDTHS as $width) {
            $copy = $this->copyPath($path, $width);

            if ($this->disk()->exists($copy)) {
                $urls[$width] = $this->disk()->url($copy);
            }
        }

        return $urls;
    }

    /**
     * The largest copy, or the original.
     */
    public function url(string $path): string
    {
        return collect($this->urls($path))->last() ?? $this->disk()->url($path);
    }

    /**
     * JPEG, because not every chat app shows WebP in link previews.
     */
    public function shareUrl(string $path): string
    {
        $copy = $this->sharePath($path);

        return $this->disk()->url($this->disk()->exists($copy) ? $copy : $path);
    }

    /**
     * @return bool Whether the photo could be resized.
     */
    public function make(string $path): bool
    {
        $photo = $this->open($path);

        if (! $photo) {
            return false;
        }

        foreach (self::WIDTHS as $width) {
            $this->save($this->copyPath($path, $width), $this->resize($photo, $width), fn (GdImage $copy) => imagewebp($copy, null, 80));

            // A larger copy would only repeat this one.
            if ($width >= imagesx($photo)) {
                break;
            }
        }

        $this->save($this->sharePath($path), $this->resize($photo, self::SHARE_WIDTH, flatten: true), fn (GdImage $copy) => imagejpeg($copy, null, 82));

        return true;
    }

    public function has(string $path): bool
    {
        return $this->disk()->exists($this->sharePath($path));
    }

    private function open(string $path): ?GdImage
    {
        if (! function_exists('imagewebp') || ! $this->disk()->exists($path)) {
            return null;
        }

        $file = $this->disk()->path($path);
        $size = @getimagesize($file);

        if (! $size || ! $this->fitsInMemory($size[0] * $size[1])) {
            return null;
        }

        $photo = @imagecreatefromstring((string) file_get_contents($file));

        if (! $photo) {
            return null;
        }

        imagepalettetotruecolor($photo);

        return $this->upright($photo, $file, $size[2]);
    }

    /**
     * Phones store photos sideways with a note on how to turn them; copies lose that note.
     */
    private function upright(GdImage $photo, string $file, int $type): GdImage
    {
        $orientation = $type === IMAGETYPE_JPEG && function_exists('exif_read_data')
            ? (@exif_read_data($file)['Orientation'] ?? 1)
            : 1;

        $degrees = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $degrees === 0 ? $photo : imagerotate($photo, $degrees, 0);
    }

    private function resize(GdImage $photo, int $width, bool $flatten = false): GdImage
    {
        $width = min($width, imagesx($photo));
        $height = max(1, (int) round(imagesy($photo) * $width / imagesx($photo)));
        $copy = imagecreatetruecolor($width, $height);

        if ($flatten) {
            imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        } else {
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
        }

        imagecopyresampled($copy, $photo, 0, 0, 0, 0, $width, $height, imagesx($photo), imagesy($photo));

        return $copy;
    }

    private function save(string $path, GdImage $copy, callable $write): void
    {
        ob_start();
        $write($copy);
        $this->disk()->put($path, (string) ob_get_clean());
    }

    /**
     * Opening a photo takes about five bytes a pixel, and a turned one takes it twice.
     */
    private function fitsInMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || $pixels * 10 < $limit - memory_get_usage();
    }

    private function copyPath(string $path, int $width): string
    {
        return "sizes/{$width}/{$path}.webp";
    }

    private function sharePath(string $path): string
    {
        return "sizes/share/{$path}.jpg";
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk('public');
    }
}
