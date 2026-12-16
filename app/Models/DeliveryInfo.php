<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryInfo extends Model
{
    use LogsAdminActivity;

    protected $fillable = [
        'state_region_id',
        'township_id',
        'delivery_fees',
    ];

    protected function casts(): array
    {
        return [
            'delivery_fees' => 'decimal:2',
        ];
    }

    public function stateRegion(): BelongsTo
    {
        return $this->belongsTo(StateRegion::class);
    }

    protected function activityLabel(): ?string
    {
        return $this->township?->name;
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }
}
