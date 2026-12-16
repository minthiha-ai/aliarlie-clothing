<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Tables\StockColumn;
use App\Models\ProductVariant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Low stock')
            ->description('Sizes on sale with '.ProductVariant::LOW_STOCK.' or fewer left. Type a new number to restock.')
            ->query(fn () => ProductVariant::query()->lowStock()->with(['product', 'stock'])->withAggregate('stock', 'quantity'))
            ->defaultSort('stock_quantity')
            ->columns([
                TextColumn::make('product.name')
                    ->searchable()
                    ->url(fn (ProductVariant $record): string => ProductResource::getUrl('edit', ['record' => $record->product_id])),
                TextColumn::make('size'),
                TextColumn::make('color')
                    ->label('Colour'),
                StockColumn::make('stock.quantity'),
            ])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Nothing is running low');
    }
}
