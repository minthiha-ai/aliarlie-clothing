<?php

namespace App\Models;

use App\Models\Concerns\BlocksUnsafeDeletion;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Product extends Model
{
    use BlocksUnsafeDeletion, HasFactory;
    use LogsAdminActivity;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'discount_price',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'is_active' => 'boolean',
            'instock' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function deletionBlocker(): ?string
    {
        $isOrdered = OrderItem::query()
            ->whereIn('product_variant_id', $this->variants()->select('id'))
            ->exists();

        return $isOrdered
            ? "{$this->name} has been ordered, so it can't be deleted. Turn off Active to hide it from the shop."
            : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * Sizes that can be bought now. Load variants.stock first when listing products.
     *
     * @return SupportCollection<int, string>
     */
    public function availableSizes(): SupportCollection
    {
        return ProductVariant::sortSizes(
            $this->variants
                ->filter(fn (ProductVariant $variant): bool => $variant->is_active && $variant->availableStock() > 0)
                ->pluck('size')
        );
    }

    /**
     * Active products with what a product card shows, primary photo first.
     */
    public function scopeForListing(Builder $query): void
    {
        $query
            ->where('is_active', true)
            ->with(['images' => fn (HasMany $query) => $query->orderByDesc('is_primary')->orderBy('id'), 'variants.stock']);
    }

    public function scopeActiveButSoldOut(Builder $query): void
    {
        $query->where('is_active', true)->where('instock', false);
    }

    /**
     * Why customers can't buy this product, or null when they can. Load variants.stock first for lists.
     */
    public function saleProblem(): ?string
    {
        return match (true) {
            ! $this->is_active => 'Hidden from the shop',
            $this->variants->isEmpty() => 'No sizes yet',
            $this->variants->where('is_active', true)->isEmpty() => 'All sizes turned off',
            $this->availableSizes()->isEmpty() => 'Sold out',
            default => null,
        };
    }

    /**
     * Create several sizes of one colour with their stock.
     *
     * @param  array<array{size: string, quantity: int|string}>  $sizes
     */
    public function addSizes(string $color, float $price, ?float $discountPrice, array $sizes): void
    {
        DB::transaction(function () use ($color, $price, $discountPrice, $sizes): void {
            foreach ($sizes as $row) {
                $variant = $this->variants()->create([
                    'sku' => $this->newSku($color, $row['size']),
                    'size' => trim($row['size']),
                    'color' => trim($color),
                    'price' => $price,
                    'discount_price' => $discountPrice,
                    'is_active' => true,
                ]);

                $variant->stock()->create(['quantity' => (int) $row['quantity']]);
            }
        });
    }

    private function newSku(string $color, string $size): string
    {
        $base = Str::upper(Str::limit(Str::slug("{$this->id} {$color} {$size}"), 80, ''));
        $sku = $base;

        for ($number = 2; ProductVariant::query()->where('sku', $sku)->exists(); $number++) {
            $sku = "{$base}-{$number}";
        }

        return $sku;
    }

    /**
     * Recalculate instock from variant stock quantities.
     * Product is in stock if at least one active variant has stock quantity > 0.
     */
    public function recalculateInstock(): void
    {
        $hasStock = $this->variants()
            ->where('is_active', true)
            ->whereHas('stock', fn ($q) => $q->where('quantity', '>', 0))
            ->exists();

        $this->forceFill(['instock' => $hasStock])->saveQuietly();
    }
}
