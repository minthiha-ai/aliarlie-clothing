<?php

namespace App\Filament\Resources\Infos\Schemas;

use App\Filament\Forms\ImageUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InfoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Info')
                    ->description('Content shown in the homepage info slider. Image displays full width.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Description')
                            ->rows(4)
                            ->columnSpanFull(),
                        ImageUpload::make('image')
                            ->label('Image')
                            ->disk('public')
                            ->directory('infos')
                            ->imageEditor()
                            ->imagePreviewHeight('200')
                            ->helperText('Full-width image. Recommended: 1920×800px or wider.')
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Sort Order')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.')
                            ->columnSpan(1),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
            ]);
    }
}
