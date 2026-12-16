<?php

namespace App\Models;

use App\Models\Concerns\ResizesPhoto;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;
    use ResizesPhoto;

    protected $fillable = [
        'product_id',
        'image_path',
        'is_primary',
    ];

    public static function photoField(): string
    {
        return 'image_path';
    }

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
