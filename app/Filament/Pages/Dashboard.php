<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\LowStock;
use App\Filament\Widgets\OrdersToHandle;
use App\Filament\Widgets\ShopStats;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 0;

    public function getWidgets(): array
    {
        return [
            ShopStats::class,
            OrdersToHandle::class,
            LowStock::class,
        ];
    }
}
