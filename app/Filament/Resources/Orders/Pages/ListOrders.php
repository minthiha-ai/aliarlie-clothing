<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'to_handle' => Tab::make('To handle')
                ->badge(Order::query()->toHandle()->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->toHandle()),
            'shipped' => self::statusTab(OrderStatus::Shipped),
            'delivered' => self::statusTab(OrderStatus::Delivered),
            'cancelled' => self::statusTab(OrderStatus::Cancelled),
            'all' => Tab::make('All'),
        ];
    }

    private static function statusTab(OrderStatus $status): Tab
    {
        return Tab::make($status->name)
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value));
    }
}
