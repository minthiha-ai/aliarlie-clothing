<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\LogsAdminActivity;
use App\Services\OrderNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;
    use LogsAdminActivity;

    /** Payment proofs hold bank details, so they stay off the public disk. */
    public const PROOF_DISK = 'local';

    protected $fillable = [
        'customer_id',
        'state_region_id',
        'township_id',
        'delivery_fees',
        'order_code',
        'payment_id',
        'payment_proof_photo',
        'payment_method',
        'total_amount',
        'status',
        'contact_email',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'delivery_fees' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Order $order): void {
            if (! $order->isDirty('status')) {
                return;
            }

            // Read the saved status rather than this instance's copy, so two admins
            // cancelling the same order cannot return its stock twice.
            $savedStatus = static::query()->whereKey($order->getKey())->lockForUpdate()->value('status');
            $wasCancelled = $savedStatus === 'cancelled';
            $isCancelled = $order->status === 'cancelled';

            if ($isCancelled && ! $wasCancelled) {
                $order->returnStock();
            } elseif ($wasCancelled && ! $isCancelled) {
                $order->takeStock();
            }
        });

        static::updated(function (Order $order): void {
            if ($order->wasChanged('status') && $order->status !== OrderStatus::Pending->value) {
                app(OrderNotifier::class)->statusChanged($order);
            }
        });

        // Items are removed by a database cascade, which skips OrderItem's own events.
        static::deleting(function (Order $order): void {
            $order->load('items');

            // Cancelled orders already returned their stock; shipped goods have left the shop.
            if (! in_array($order->status, ['cancelled', 'shipped', 'delivered'], true)) {
                $order->returnStock();
            }
        });
    }

    /**
     * @return array<string, array{value: mixed}>
     */
    protected function activitySnapshot(): array
    {
        $items = $this->relationLoaded('items')
            ? $this->items->map(fn (OrderItem $item): string => "{$item->quantity} × {$item->product_name} ({$item->variantLabel()}) at {$item->price}")->all()
            : [];

        return [
            ...collect($this->getAttributes())->only(['customer_id', 'status', 'payment_method', 'delivery_fees', 'total_amount', 'contact_email'])
                ->map(fn (mixed $value): array => ['value' => $value])
                ->all(),
            ...($items === [] ? [] : ['items' => ['value' => implode('; ', $items)]]),
        ];
    }

    /**
     * Whether there is enough stock to reopen this order after it was cancelled.
     */
    public function hasStockToReopen(): bool
    {
        return $this->items()
            ->with('productVariant.stock')
            ->get()
            ->groupBy('product_variant_id')
            ->every(fn (Collection $items): bool => $items->sum('quantity') <= ($items->first()->productVariant?->availableStock() ?? 0));
    }

    /**
     * Customers may cancel until the shop has confirmed payment or shipped the order.
     */
    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === OrderStatus::Pending->value;
    }

    public function scopeToHandle(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::toHandle());
    }

    /**
     * Whether the shop can move this order to a status in one click: its next step,
     * or cancelled while it has not left the shop.
     */
    public function canMoveTo(OrderStatus $status): bool
    {
        if ($status === OrderStatus::Cancelled) {
            return in_array($this->status, OrderStatus::toHandle(), true);
        }

        $steps = array_keys($this->progressSteps());
        $position = array_search($this->status, $steps, true);

        return $position !== false && ($steps[$position + 1] ?? null) === $status->value;
    }

    /**
     * What the current (or given) status means for the customer.
     */
    public function statusMessage(?OrderStatus $status = null): string
    {
        $isOnlinePayment = $this->payment_method === 'online_payment';

        return match ($status ?? OrderStatus::from($this->status)) {
            OrderStatus::Pending => $isOnlinePayment
                ? 'Thank you for your order. We are checking your payment and will email you once it is confirmed.'
                : 'Thank you for your order. We are getting it ready, and you pay when it arrives.',
            OrderStatus::Paid => 'We have received your payment and are getting your order ready.',
            OrderStatus::Shipped => $isOnlinePayment
                ? 'Your order has left our shop and is on its way to you.'
                : 'Your order has left our shop and is on its way to you. Please have your payment ready.',
            OrderStatus::Delivered => 'Your order has been delivered. We hope you love it.',
            OrderStatus::Cancelled => $isOnlinePayment
                ? 'This order has been cancelled. If you have already paid, we will contact you about your refund.'
                : 'This order has been cancelled. You have nothing to pay.',
        };
    }

    /**
     * The steps a customer follows, as status => label. Cash orders skip the payment step.
     *
     * @return array<string, string>
     */
    public function progressSteps(): array
    {
        $showsPayment = $this->payment_method === 'online_payment' || $this->status === OrderStatus::Paid->value;

        return [
            OrderStatus::Pending->value => 'Placed',
            ...($showsPayment ? [OrderStatus::Paid->value => 'Paid'] : []),
            OrderStatus::Shipped->value => 'On its way',
            OrderStatus::Delivered->value => 'Delivered',
        ];
    }

    private function returnStock(): void
    {
        $this->items()->get()->each(
            fn (OrderItem $item) => $item->productVariant?->stock?->increment('quantity', $item->quantity)
        );
    }

    private function takeStock(): void
    {
        $this->items()->get()->each(
            fn (OrderItem $item) => $item->productVariant?->stock?->decrement('quantity', $item->quantity)
        );
    }

    public static function generateCode(): string
    {
        do {
            $code = 'ALIAR-'.Str::upper(Str::random(8));
        } while (static::query()->where('order_code', $code)->exists());

        return $code;
    }

    /**
     * Short-lived signed link to the payment proof.
     */
    public function paymentProofUrl(): ?string
    {
        return $this->payment_proof_photo
            ? Storage::disk(self::PROOF_DISK)->temporaryUrl($this->payment_proof_photo, now()->addMinutes(30))
            : null;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    public function deliveryAddress(): ?OrderAddress
    {
        return $this->addresses->firstWhere('type', 'shipping') ?? $this->addresses->first();
    }

    public function stateRegion(): BelongsTo
    {
        return $this->belongsTo(StateRegion::class);
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function recalculateTotalAmount(): void
    {
        $itemsTotal = (float) $this->items()
            ->selectRaw('COALESCE(SUM(price * quantity), 0) as total')
            ->value('total');

        $deliveryFees = (float) ($this->delivery_fees ?? 0);

        $this->update([
            'total_amount' => $itemsTotal + $deliveryFees,
        ]);
    }

    /**
     * Recalculate totals after bulk updates where model events are bypassed.
     *
     * @param  array<int, int>  $orderIds
     */
    public static function recalculateTotalsForOrders(array $orderIds): void
    {
        static::query()
            ->whereIn('id', $orderIds)
            ->each(function (Order $order): void {
                $order->recalculateTotalAmount();
            });
    }
}
