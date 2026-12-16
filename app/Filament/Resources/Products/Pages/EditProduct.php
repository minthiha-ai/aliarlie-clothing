<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** Keeps the warning at the top right after sizes or stock change below. */
    #[On('product-sizes-changed')]
    public function refreshSaleProblem(): void
    {
        $this->getRecord()->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('See in shop')
                ->color('gray')
                ->url(fn (Product $record): string => route('shop.product', $record))
                ->openUrlInNewTab()
                ->visible(fn (Product $record): bool => $record->is_active),
            DeleteAction::make(),
        ];
    }
}
