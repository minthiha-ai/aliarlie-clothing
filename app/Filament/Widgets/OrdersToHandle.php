<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class OrdersToHandle extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Orders to handle')
            ->description('Oldest first')
            ->query(fn () => Order::query()->toHandle()->with(['customer', 'township'])->withSum('items', 'quantity'))
            ->defaultSort('created_at')
            ->columns(OrdersTable::summaryColumns())
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->recordActions(OrdersTable::statusButtons())
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('No orders waiting')
            ->emptyStateDescription('New orders show up here.');
    }
}
