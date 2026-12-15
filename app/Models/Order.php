<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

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
