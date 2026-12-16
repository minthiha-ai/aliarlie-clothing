<?php

namespace App\Filament\Actions;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class OrderStatusActions
{
    /**
     * One button per status rather than a generic "next step", so a page left open
     * cannot move an order further than its button says.
     *
     * @return list<Action>
     */
    public static function steps(): array
    {
        return [
            self::moveTo(OrderStatus::Paid, 'Confirm payment', Heroicon::OutlinedBanknotes),
            self::moveTo(OrderStatus::Shipped, 'Mark as shipped', Heroicon::OutlinedTruck),
            self::moveTo(OrderStatus::Delivered, 'Mark as delivered', Heroicon::OutlinedCheckCircle),
        ];
    }

    public static function cancel(): Action
    {
        return self::moveTo(OrderStatus::Cancelled, 'Cancel order', Heroicon::OutlinedXCircle)
            ->modalSubmitActionLabel('Cancel this order')
            ->modalCancelActionLabel('Keep it');
    }

    private static function moveTo(OrderStatus $status, string $label, Heroicon $icon): Action
    {
        return Action::make("mark_{$status->value}")
            ->label($label)
            ->icon($icon)
            ->color($status === OrderStatus::Cancelled ? 'danger' : 'primary')
            ->visible(fn (Order $record): bool => $record->canMoveTo($status))
            ->authorize('update')
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => "{$label}: {$record->order_code}")
            ->modalDescription($status === OrderStatus::Cancelled
                ? 'The items go back into stock and the customer is emailed.'
                : 'The customer is emailed about this.')
            ->modalCancelActionLabel('Not yet')
            ->action(function (Order $record, OrderService $orders) use ($status): void {
                try {
                    $orders->moveTo($record, $status);
                    $record->refresh();

                    Notification::make()->success()->title("{$record->order_code} is now {$status->value}")->send();
                } catch (CheckoutException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                }
            });
    }
}
