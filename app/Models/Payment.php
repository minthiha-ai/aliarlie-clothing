<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;
    use LogsAdminActivity;

    protected $fillable = [
        'payment_logo',
        'payment_type',
        'name',
        'number',
        'status',
    ];

    public function scopeAvailableOnline(Builder $query): void
    {
        $query
            ->where('status', 'active')
            ->where('payment_type', 'online_payment');
    }
}
