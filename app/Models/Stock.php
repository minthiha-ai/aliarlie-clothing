<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    use HasFactory;
    use LogsAdminActivity;

    protected $fillable = [
        'product_variant_id',
        'quantity',
        'reserved',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reserved' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // "updated" rather than "saved": increment() and decrement() never fire "saved".
        static::created(fn (Stock $stock) => $stock->productVariant?->product?->recalculateInstock());
        static::updated(fn (Stock $stock) => $stock->productVariant?->product?->recalculateInstock());
        static::deleted(fn (Stock $stock) => $stock->productVariant?->product?->recalculateInstock());
    }

    protected function activityLabel(): ?string
    {
        return $this->productVariant?->sku;
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
