<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page')
                    ->description('Published pages are linked in the site footer.')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->required()
                            ->alphaDash()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->prefix('/pages/')
                            ->helperText('The page address. Changing it breaks existing links.'),
                        RichEditor::make('body')
                            ->label('Content')
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'link'],
                                ['h2', 'h3', 'bulletList', 'orderedList', 'blockquote', 'table'],
                                ['undo', 'redo'],
                            ])
                            ->required(fn (Get $get): bool => (bool) $get('is_published'))
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('Published')
                            ->live(),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
