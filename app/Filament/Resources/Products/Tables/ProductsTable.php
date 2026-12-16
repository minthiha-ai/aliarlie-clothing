<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Models\ProductVariant;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'images', 'variants.stock']))
            ->columns([
                ImageColumn::make('photo')
                    ->label('')
                    ->state(fn (Product $record): ?string => $record->images->sortByDesc('is_primary')->first()?->image_path)
                    ->disk('public')
                    ->imageSize(48)
                    ->square(),
                TextColumn::make('name')
                    ->description(fn (Product $record): ?string => $record->category?->name)
                    ->searchable(),
                TextColumn::make('price')
                    ->money('MMK', decimalPlaces: 0)
                    ->description(fn (Product $record): ?string => $record->discount_price !== null ? 'Now MMK '.number_format((float) $record->discount_price) : null)
                    ->sortable(),
                TextColumn::make('pieces')
                    ->label('In stock')
                    ->state(fn (Product $record): int => $record->variants->where('is_active', true)->sum(fn (ProductVariant $variant): int => $variant->availableStock()))
                    ->alignCenter(),
                TextColumn::make('sale')
                    ->label('In the shop')
                    ->state(fn (Product $record): string => $record->saleProblem() ?? 'On sale')
                    ->badge()
                    ->color(fn (Product $record): string => match (true) {
                        $record->saleProblem() === null => 'success',
                        $record->is_active => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->falseColor('gray'),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('cannot_be_bought')
                    ->label("Shown but can't be bought")
                    ->query(fn (Builder $query) => $query->activeButSoldOut()),
                TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('hide')
                        ->label('Hide from shop')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false]))
                        ->successNotificationTitle('Hidden from the shop')
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }
}
