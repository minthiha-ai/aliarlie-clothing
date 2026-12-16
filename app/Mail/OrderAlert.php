<?php

namespace App\Mail;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the shop about a new order, or one the customer cancelled.
 */
class OrderAlert extends Mailable
{
    public function __construct(public Order $order, public bool $isCancellation = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading().' '.$this->order->order_code);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.order-alert', with: [
            'heading' => $this->heading(),
            'adminUrl' => OrderResource::getUrl('edit', ['record' => $this->order], panel: 'admin'),
        ]);
    }

    private function heading(): string
    {
        return $this->isCancellation ? 'Customer cancelled order' : 'New order';
    }
}
