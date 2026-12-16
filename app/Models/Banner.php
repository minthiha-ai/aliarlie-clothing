<?php

namespace App\Models;

use App\Models\Concerns\ResizesPhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends Model
{
    use HasFactory;
    use ResizesPhoto;

    protected $fillable = [
        'title',
        'image',
        'description',
        'page',
        'is_active',
        'sort_order',
        'product_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Active banners for a page, falling back to ones that apply everywhere.
     */
    public function scopeActiveForPage(Builder $query, string $page): void
    {
        $query
            ->where('is_active', true)
            ->where(function (Builder $query) use ($page): void {
                $query
                    ->whereIn('page', [$page, 'default'])
                    ->orWhereNull('page');
            })
            ->orderBy('sort_order')
            ->latest();
    }

    public static function forPage(string $page): ?self
    {
        return static::query()->activeForPage($page)->first();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
