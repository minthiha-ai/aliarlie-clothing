<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\DeliveryInfos\DeliveryInfoResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\DeliveryInfo;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = CarbonImmutable::now(FilamentTimezone::get());
        $monthStart = $today->startOfMonth();
        $thisMonth = $this->sales($monthStart, $monthStart->addMonth());
        $lastMonth = $this->sales($monthStart->subMonth(), $monthStart);

        $waiting = Order::query()->toHandle()->count();
        $notForSale = Product::query()->activeButSoldOut()->count();
        $withoutFee = DeliveryInfo::query()->where('delivery_fees', 0)->count();

        return array_values(array_filter([
            Stat::make('Orders to handle', number_format($waiting))
                ->description($waiting > 0 ? 'Waiting for payment check or shipping' : 'Nothing waiting')
                ->color($waiting > 0 ? 'warning' : 'gray')
                ->url(OrderResource::getUrl()),
            Stat::make('Sales in '.$today->format('F'), $this->money($thisMonth))
                ->description($this->money($lastMonth).' in '.$monthStart->subMonth()->format('F'))
                ->color('gray'),
            $notForSale > 0
                ? Stat::make("Products customers can't buy", number_format($notForSale))
                    ->description('Shown in the shop without stock')
                    ->color('danger')
                    ->url(ProductResource::getUrl('index', ['filters' => ['cannot_be_bought' => ['isActive' => true]]]))
                : null,
            $withoutFee > 0
                ? Stat::make('Townships with free delivery', number_format($withoutFee))
                    ->description('Set their fee if delivery is not free')
                    ->color('warning')
                    ->url(DeliveryInfoResource::getUrl())
                : null,
        ]));
    }

    /**
     * Paid, shipped and delivered orders by the day they were placed.
     */
    private function sales(CarbonImmutable $from, CarbonImmutable $until): float
    {
        return (float) Order::query()
            ->whereIn('status', OrderStatus::sales())
            ->where('created_at', '>=', $from->utc())
            ->where('created_at', '<', $until->utc())
            ->sum('total_amount');
    }

    private function money(float $amount): string
    {
        return 'MMK '.number_format($amount);
    }
}
