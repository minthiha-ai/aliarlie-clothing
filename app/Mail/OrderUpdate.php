<?php

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells a customer their order was received or its status changed.
 */
class OrderUpdate extends Mailable
{
    public function __construct(public Order $order, public OrderStatus $status) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: array_filter([config('shop.order_alert_email') ? new Address(config('shop.order_alert_email')) : null]),
            subject: $this->heading().' ('.$this->order->order_code.')',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.order-update', with: [
            'heading' => $this->heading(),
            'statusMessage' => $this->order->statusMessage($this->status),
        ]);
    }

    private function heading(): string
    {
        return match ($this->status) {
            OrderStatus::Pending => 'We received your order',
            OrderStatus::Paid => 'Your payment is confirmed',
            OrderStatus::Shipped => 'Your order is on its way',
            OrderStatus::Delivered => 'Your order was delivered',
            OrderStatus::Cancelled => 'Your order was cancelled',
        };
    }
}
