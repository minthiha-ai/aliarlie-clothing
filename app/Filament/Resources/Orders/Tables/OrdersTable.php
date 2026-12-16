<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\Actions\OrderStatusActions;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'township'])->withSum('items', 'quantity'))
            ->columns([
                ...self::summaryColumns(),
                TextColumn::make('stateRegion.name')
                    ->label('State / Region')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('delivery_fees')
                    ->label('Delivery')
                    ->money('MMK', decimalPlaces: 0)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('payment.name')
                    ->label('Paid to')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ImageColumn::make('payment_proof_photo')
                    ->label('Screenshot')
                    ->disk(Order::PROOF_DISK)
                    ->visibility('private')
                    ->square()
                    ->imageSize(40)
                    ->url(fn (Order $record): ?string => $record->paymentProofUrl())
                    ->openUrlInNewTab()
                    ->extraImgAttributes(['loading' => 'lazy']),
            ])
            ->filters([
                SelectFilter::make('payment_method')
                    ->options([
                        'cod' => 'Cash on delivery',
                        'online_payment' => 'Online payment',
                    ]),
            ])
            ->recordActions([
                ...self::statusButtons(),
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    OrderStatusActions::cancel(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No orders here');
    }

    /**
     * Also used by the dashboard.
     *
     * @return list<TextColumn>
     */
    public static function summaryColumns(): array
    {
        return [
            TextColumn::make('order_code')
                ->label('Order')
                ->description(fn (Order $record): ?string => $record->created_at?->diffForHumans())
                ->searchable(),
            TextColumn::make('customer.name')
                ->description(fn (Order $record): ?string => $record->township?->name)
                ->searchable(),
            TextColumn::make('items_sum_quantity')
                ->label('Pieces')
                ->placeholder('-')
                ->alignCenter(),
            TextColumn::make('total_amount')
                ->label('Total')
                ->money('MMK', decimalPlaces: 0)
                ->description(fn (Order $record): string => $record->payment_method === 'cod' ? 'Cash on delivery' : 'Online payment')
                ->sortable(),
            TextColumn::make('status')
                ->badge()
                ->formatStateUsing(fn (string $state): string => OrderStatus::from($state)->name)
                ->color(fn (string $state): string => OrderStatus::from($state)->adminColor())
                ->sortable(),
        ];
    }

    /**
     * @return list<Action>
     */
    public static function statusButtons(): array
    {
        return array_map(fn ($action) => $action->button()->size('sm'), OrderStatusActions::steps());
    }
}
