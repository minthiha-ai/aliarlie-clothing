<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Actions\OrderStatusActions;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->order_code;
    }

    public function getRelationManagers(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            ...OrderStatusActions::steps(),
            OrderStatusActions::cancel()->outlined(),
            EditAction::make()->color('gray'),
        ];
    }
}
