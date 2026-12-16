<?php

namespace App\Models;

use App\Models\Concerns\BlocksUnsafeDeletion;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductVariant extends Model
{
    use BlocksUnsafeDeletion, HasFactory;
    use LogsAdminActivity;

    protected $fillable = [
        'product_id',
        'sku',
        'size',
        'color',
        'price',
        'discount_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (ProductVariant $variant): void {
            $variant->product?->recalculateInstock();
        });

        static::deleted(function (ProductVariant $variant): void {
            $variant->product?->recalculateInstock();
        });
    }

    public function deletionBlocker(): ?string
    {
        return $this->orderItems()->exists()
            ? "{$this->sku} has been ordered, so it can't be deleted. Turn off Active to stop selling it."
            : null;
    }

    /**
     * Variants a customer can buy: active, in stock, and of an active product.
     */
    public function scopePurchasable(Builder $query): void
    {
        $query
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('stock', fn (Builder $query) => $query->where('quantity', '>', 0));
    }

    public function availableStock(): int
    {
        return max(0, (int) $this->stock?->quantity);
    }

    public function currentPrice(): float
    {
        return (float) ($this->discount_price ?? $this->price);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stock(): HasOne
    {
        return $this->hasOne(Stock::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
