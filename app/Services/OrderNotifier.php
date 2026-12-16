<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Mail\OrderAlert;
use App\Mail\OrderUpdate;
use App\Models\Order;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Emails customers and the shop about orders.
 */
class OrderNotifier
{
    public function placed(Order $order): void
    {
        $this->statusChanged($order);
        $this->send(config('shop.order_alert_email'), new OrderAlert($order));
    }

    public function statusChanged(Order $order): void
    {
        $this->send(
            $order->contact_email ?: $order->customer?->email,
            new OrderUpdate($order, OrderStatus::from($order->status)),
        );
    }

    public function cancelledByCustomer(Order $order): void
    {
        $this->send(config('shop.order_alert_email'), new OrderAlert($order, isCancellation: true));
    }

    /**
     * Sent once the change is saved and the page has been returned, so a slow or broken
     * mail server never delays or breaks an order. Needs no queue worker.
     */
    private function send(?string $address, Mailable $mail): void
    {
        if (! $address) {
            return;
        }

        DB::afterCommit(fn () => defer(function () use ($address, $mail): void {
            try {
                Mail::to($address)->send($mail);
            } catch (Throwable $exception) {
                report($exception);
            }
        })->always());
    }
}
