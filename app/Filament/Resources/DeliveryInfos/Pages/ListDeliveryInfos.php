<?php

namespace App\Filament\Resources\DeliveryInfos\Pages;

use App\Filament\Resources\DeliveryInfos\DeliveryInfoResource;
use App\Models\DeliveryInfo;
use App\Models\StateRegion;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListDeliveryInfos extends ListRecords
{
    protected static string $resource = DeliveryInfoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('set_region_fee')
                ->label('Set fee for a region')
                ->icon(Heroicon::OutlinedMap)
                ->modalSubmitActionLabel('Set fee')
                ->schema([
                    Select::make('state_region_id')
                        ->label('State / Region')
                        ->options(fn (): array => StateRegion::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('delivery_fees')
                        ->label('Fee for every township')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(10000000)
                        ->prefix('MMK')
                        ->required(),
                    Toggle::make('keep_existing')
                        ->label('Keep fees I already set')
                        ->helperText('Only changes townships whose fee is 0.'),
                ])
                ->action(function (array $data): void {
                    $count = DeliveryInfo::setForRegion((int) $data['state_region_id'], (float) $data['delivery_fees'], (bool) $data['keep_existing']);

                    Notification::make()->success()->title("Fee set for {$count} townships")->send();
                }),
            CreateAction::make()->modal()->color('gray')->label('Add a township fee'),
        ];
    }
}
