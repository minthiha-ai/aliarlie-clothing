<?php

namespace App\Filament\Resources\Banners\Schemas;

use App\Filament\Forms\ImageUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Banner Information')
                    ->description('Manage banner content and visibility.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Title')
                            ->maxLength(255)
                            ->placeholder('Summer Sale Banner')
                            ->columnSpan(1),
                        Select::make('page')
                            ->label('Page')
                            ->options([
                                'default' => 'Default',
                                'home' => 'Home',
                                'shop' => 'Shop',
                                'collection' => 'Collection',
                                'contact' => 'Contact',
                            ])
                            ->columnSpan(1),

                        Select::make('product_id')
                            ->label('Link to Product')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('None – no link')
                            ->helperText('Optional. When set, the banner links to this product. Active home banners whose product is in stock open the home page in 3D, using the product’s main photo.')
                            ->columnSpan(1),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('Inactive banners will not be shown on the website.')
                            ->default(true)
                            ->inline(false)
                            ->columnSpan(1),

                        ImageUpload::make('image')
                            ->label('Banner Image')
                            ->disk('public')
                            ->directory('banners')
                            ->imageEditor()
                            ->imagePreviewHeight('200')
                            ->required()

                            ->helperText('Recommended size: 1600×600px. JPG or PNG, max 2MB.')
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->placeholder('Optional short description for this banner')
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Sort Order')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.')
                            ->columnSpan(1),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
