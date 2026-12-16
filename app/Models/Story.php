<?php

namespace App\Models;

use App\Models\Concerns\ResizesPhoto;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Story extends Model
{
    use HasFactory;
    use ResizesPhoto;

    protected $fillable = [
        'sort_order',
        'image',
        'title',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
