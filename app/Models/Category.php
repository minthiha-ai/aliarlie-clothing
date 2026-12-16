<?php

namespace App\Models;

use App\Models\Concerns\BlocksUnsafeDeletion;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use BlocksUnsafeDeletion, HasFactory;
    use LogsAdminActivity;

    protected $fillable = [
        'name',
        'slug',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function deletionBlocker(): ?string
    {
        return $this->products()->exists()
            ? "{$this->name} still has products, so it can't be deleted. Move them to another category first."
            : null;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
