<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])->schema([
                    Group::make([
                        self::items(),
                        self::customerNote(),
                    ])->columnSpan(['lg' => 2]),
                    Group::make([
                        self::summary(),
                        self::delivery(),
                        self::payment(),
                    ]),
                ]),
            ]);
    }

    private static function items(): Section
    {
        return Section::make('Items to pack')
            ->schema([
                Callout::make('The items of this order were lost on the old server')
                    ->description('Only its total was kept.')
                    ->warning()
                    ->visible(fn (Order $record): bool => $record->items->isEmpty()),
                RepeatableEntry::make('items')
                    ->hiddenLabel()
                    ->visible(fn (Order $record): bool => $record->items->isNotEmpty())
                    ->contained(false)
                    ->schema([
                        Grid::make(['default' => 2, 'md' => 5])->schema([
                            ImageEntry::make('photo')
                                ->hiddenLabel()
                                ->disk('public')
                                ->state(fn (OrderItem $record): ?string => $record->productVariant?->product?->images->sortByDesc('is_primary')->first()?->image_path)
                                ->imageSize(64)
                                ->square(),
                            TextEntry::make('product_name')
                                ->label('Product')
                                ->weight(FontWeight::Medium)
                                ->helperText(fn (OrderItem $record): string => (string) $record->sku),
                            TextEntry::make('size')
                                ->label('Size and colour')
                                ->state(fn (OrderItem $record): string => $record->variantLabel()),
                            TextEntry::make('quantity')
                                ->weight(FontWeight::Medium),
                            TextEntry::make('price')
                                ->label('Each')
                                ->money('MMK', decimalPlaces: 0),
                        ]),
                    ]),
            ]);
    }

    private static function customerNote(): Section
    {
        return Section::make('Note from the customer')
            ->visible(fn (Order $record): bool => filled($record->notes))
            ->schema([TextEntry::make('notes')->hiddenLabel()]);
    }

    private static function summary(): Section
    {
        return Section::make('Order')
            ->columns(2)
            ->schema([
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderStatus::from($state)->name)
                    ->color(fn (string $state): string => OrderStatus::from($state)->adminColor()),
                TextEntry::make('created_at')
                    ->label('Placed')
                    ->dateTime('j M Y, g:i A'),
                TextEntry::make('delivery_fees')
                    ->label('Delivery')
                    ->money('MMK', decimalPlaces: 0),
                TextEntry::make('total_amount')
                    ->label('Total')
                    ->money('MMK', decimalPlaces: 0)
                    ->size(TextSize::Large)
                    ->weight(FontWeight::SemiBold)
                    ->columnSpanFull(),
            ]);
    }

    private static function delivery(): Section
    {
        return Section::make('Deliver to')
            ->schema([
                TextEntry::make('receiver')
                    ->label('Name')
                    ->state(fn (Order $record): ?string => $record->deliveryAddress()?->receiver_name ?? $record->customer?->name),
                TextEntry::make('phone')
                    ->state(fn (Order $record): ?string => $record->deliveryAddress()?->phone)
                    ->url(fn (?string $state): ?string => $state ? 'tel:'.preg_replace('/[^0-9+]/', '', $state) : null)
                    ->placeholder('Not recorded'),
                TextEntry::make('address')
                    ->state(fn (Order $record): ?string => $record->deliveryAddress()?->oneLine())
                    ->copyable()
                    ->placeholder('Not recorded'),
                TextEntry::make('contact_email')
                    ->label('Email')
                    ->state(fn (Order $record): ?string => $record->contact_email ?? $record->customer?->email)
                    ->copyable(),
            ]);
    }

    private static function payment(): Section
    {
        return Section::make('Payment')
            ->schema([
                TextEntry::make('payment_method')
                    ->label('Method')
                    ->formatStateUsing(fn (string $state, Order $record): string => $state === 'cod'
                        ? 'Cash on delivery'
                        : collect(['Online payment', $record->payment?->name])->filter()->implode(', ')),
                ImageEntry::make('payment_proof_photo')
                    ->label('Payment screenshot')
                    ->disk(Order::PROOF_DISK)
                    ->visibility('private')
                    ->imageHeight(240)
                    ->url(fn (Order $record): ?string => $record->paymentProofUrl())
                    ->openUrlInNewTab()
                    ->visible(fn (Order $record): bool => $record->payment_method === 'online_payment')
                    ->placeholder('No screenshot'),
            ]);
    }
}
