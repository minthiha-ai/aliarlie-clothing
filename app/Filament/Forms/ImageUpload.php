<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\FileUpload;

/**
 * Photo upload. SVG is left out because it can carry scripts.
 */
class ImageUpload extends FileUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(2048);
    }
}
