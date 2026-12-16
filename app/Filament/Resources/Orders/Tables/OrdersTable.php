<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('customer.name')
                    ->searchable(),
                TextColumn::make('order_code')
                    ->searchable(),
                TextColumn::make('stateRegion.name')
                    ->label('State / Region')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('township.name')
                    ->label('Township')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('delivery_fees')
                    ->label('Delivery')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'MMK '.number_format((float) $state, 2) : 'MMK 0.00')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => $state !== null ? 'MMK '.number_format((float) $state, 2) : '')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderStatus::from($state)->name)
                    ->color(fn (string $state): string => OrderStatus::from($state)->adminColor())
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->badge()
                    ->sortable(),
                TextColumn::make('payment.name')
                    ->label('Payment')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ImageColumn::make('payment_proof_photo')
                    ->label('Proof')
                    ->disk(Order::PROOF_DISK)
                    ->visibility('private')
                    ->square()
                    ->size(48)
                    ->url(fn (Order $record): ?string => $record->paymentProofUrl())
                    ->openUrlInNewTab()
                    ->extraImgAttributes(['loading' => 'lazy']),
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
                SelectFilter::make('status')
                    ->options(OrderStatus::options()),
                SelectFilter::make('payment_method')
                    ->options([
                        'cod' => 'COD',
                        'online_payment' => 'Online payment',
                    ]),
            ])
            ->recordActions([
                EditAction::make()->modal(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
