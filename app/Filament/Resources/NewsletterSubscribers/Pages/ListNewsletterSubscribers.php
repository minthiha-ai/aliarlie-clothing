<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Download emails')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => response()->streamDownload(function (): void {
                    foreach (NewsletterSubscriber::query()->orderBy('id')->lazy() as $subscriber) {
                        echo $subscriber->email.PHP_EOL;
                    }
                }, 'newsletter-emails.txt')),
        ];
    }
}
