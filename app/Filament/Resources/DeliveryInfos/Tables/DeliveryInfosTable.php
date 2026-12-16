<?php

namespace App\Filament\Resources\DeliveryInfos\Tables;

use App\Models\DeliveryInfo;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DeliveryInfosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('stateRegion.name')
                    ->label('State / Region')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('township.name')
                    ->label('Township')
                    ->searchable()
                    ->sortable(),
                TextInputColumn::make('delivery_fees')
                    ->label('Fee (MMK)')
                    ->type('number')
                    ->getStateUsing(fn (DeliveryInfo $record): int => (int) $record->delivery_fees)
                    ->rules(['required', 'numeric', 'min:0', 'max:10000000'])
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('state_region_id')
                    ->relationship('stateRegion', 'name')
                    ->label('State / Region')
                    ->searchable()
                    ->preload(),
            ])
            ->defaultSort('stateRegion.name')
            ->paginationPageOptions([25, 50, 100])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('state_region_id');
    }
}
