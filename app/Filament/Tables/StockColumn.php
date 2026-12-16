<?php

namespace App\Filament\Tables;

use App\Models\ProductVariant;
use Filament\Tables\Columns\TextInputColumn;

/**
 * Stock of a size, edited in place.
 */
class StockColumn extends TextInputColumn
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('In stock')
            ->type('number')
            ->rules(['required', 'integer', 'min:0', 'max:100000'])
            ->width('8rem')
            ->updateStateUsing(function (ProductVariant $record, mixed $state): int {
                $record->stock()->updateOrCreate([], ['quantity' => (int) $state]);

                return (int) $state;
            });
    }
}
