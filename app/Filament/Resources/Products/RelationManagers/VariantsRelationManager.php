<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Tables\StockColumn;
use App\Models\ProductVariant;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset as ComponentsFieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Sizes and stock';

    protected static ?string $modelLabel = 'size';

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ComponentsFieldset::make('Variant Info')
                    ->schema([
                        TextInput::make('sku')
                            ->label('SKU')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),

                        TextInput::make('size')
                            ->required()
                            ->maxLength(50)
                            ->rule(fn (Get $get, ?ProductVariant $record): Closure => $this->notAlreadyAdded($get('color'), $record)),

                        TextInput::make('color')
                            ->required()
                            ->maxLength(50),

                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('MMK ')
                            ->minValue(0),

                        TextInput::make('discount_price')
                            ->numeric()
                            ->prefix('MMK ')
                            ->lt('price')
                            ->minValue(0)
                            ->helperText('Must be less than price'),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2),

                ComponentsFieldset::make('Stock')
                    ->relationship('stock')
                    ->schema([
                        TextInput::make('quantity')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(0)
                            ->label('Available Quantity'),
                    ])
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('color')
            ->emptyStateHeading('No sizes yet')
            ->emptyStateDescription("Customers can't buy this product until it has sizes with stock.")
            ->columns([
                TextColumn::make('color')
                    ->label('Colour')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('size')
                    ->searchable()
                    ->sortable(),

                StockColumn::make('stock.quantity')
                    ->afterStateUpdated(fn () => $this->dispatch('product-sizes-changed')),

                TextColumn::make('price')
                    ->money('MMK', decimalPlaces: 0)
                    ->description(fn (ProductVariant $record): ?string => $record->discount_price !== null ? 'Now MMK '.number_format((float) $record->discount_price) : null)
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->afterStateUpdated(fn () => $this->dispatch('product-sizes-changed')),

                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                $this->addSizesAction(),
            ])
            ->recordActions([
                EditAction::make()->modal()
                    ->after(fn () => $this->dispatch('product-sizes-changed')),
                DeleteAction::make()
                    ->after(fn () => $this->dispatch('product-sizes-changed')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn () => $this->dispatch('product-sizes-changed')),
                ]),
            ]);
    }

    private function addSizesAction(): Action
    {
        return Action::make('add_sizes')
            ->label('Add sizes')
            ->icon(Heroicon::OutlinedPlus)
            ->authorize(fn (): bool => Gate::allows('create', ProductVariant::class))
            ->modalHeading('Add sizes of one colour')
            ->modalSubmitActionLabel('Add sizes')
            ->schema([
                Grid::make(3)->schema([
                    TextInput::make('color')
                        ->label('Colour')
                        ->required()
                        ->maxLength(50)
                        ->datalist(fn (): array => $this->getOwnerRecord()->variants()->distinct()->pluck('color')->all()),
                    TextInput::make('price')
                        ->required()
                        ->numeric()
                        ->prefix('MMK')
                        ->minValue(0)
                        ->default(fn (): int => (int) $this->getOwnerRecord()->price),
                    TextInput::make('discount_price')
                        ->label('Sale price')
                        ->numeric()
                        ->prefix('MMK')
                        ->minValue(0)
                        ->lt('price')
                        ->default(fn (): ?int => $this->getOwnerRecord()->discount_price !== null ? (int) $this->getOwnerRecord()->discount_price : null),
                ]),
                Repeater::make('sizes')
                    ->helperText('Remove the sizes you do not have.')
                    ->schema([
                        TextInput::make('size')
                            ->required()
                            ->maxLength(50)
                            ->distinct()
                            ->datalist(['S', 'M', 'L', 'XL', 'XXL'])
                            ->rule(fn (Get $get): Closure => $this->notAlreadyAdded($get('../../color'))),
                        TextInput::make('quantity')
                            ->label('Pieces in stock')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100000),
                    ])
                    ->table([
                        TableColumn::make('Size')->markAsRequired(),
                        TableColumn::make('Pieces in stock')->markAsRequired(),
                    ])
                    ->compact()
                    ->minItems(1)
                    ->reorderable(false)
                    ->default(array_map(fn (string $size): array => ['size' => $size, 'quantity' => null], ['M', 'L', 'XL', 'XXL']))
                    ->addActionLabel('Another size'),
            ])
            ->action(function (array $data): void {
                $this->getOwnerRecord()->addSizes(
                    $data['color'],
                    (float) $data['price'],
                    filled($data['discount_price']) ? (float) $data['discount_price'] : null,
                    $data['sizes'],
                );
                $this->dispatch('product-sizes-changed');
            })
            ->successNotificationTitle('Sizes added');
    }

    private function notAlreadyAdded(?string $color, ?ProductVariant $except = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($color, $except): void {
            $exists = $this->getOwnerRecord()->variants()
                ->where('size', trim((string) $value))
                ->where('color', trim((string) $color))
                ->when($except, fn (Builder $query) => $query->whereKeyNot($except->getKey()))
                ->exists();

            if ($exists) {
                $fail("{$color} {$value} is already in the list.");
            }
        };
    }
}
