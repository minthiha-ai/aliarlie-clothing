<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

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

    /**
     * Give every township of a region the same fee.
     *
     * @return int How many townships were set.
     */
    public static function setForRegion(int $stateRegionId, float $fee, bool $keepExisting = false): int
    {
        return DB::transaction(function () use ($stateRegionId, $fee, $keepExisting): int {
            $townships = Township::query()
                ->where('state_region_id', $stateRegionId)
                ->when($keepExisting, fn (Builder $query) => $query->whereDoesntHave(
                    'deliveryInfo',
                    fn (Builder $query) => $query->where('delivery_fees', '>', 0),
                ))
                ->get();

            $townships->each(fn (Township $township) => static::updateOrCreate(
                ['township_id' => $township->id],
                ['state_region_id' => $stateRegionId, 'delivery_fees' => $fee],
            ));

            return $townships->count();
        });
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
