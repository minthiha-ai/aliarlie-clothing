<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('User Details')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        DateTimePicker::make('email_verified_at')
                            ->label('Email verified at'),
                        TextInput::make('password')
                            ->password()
                            ->required(fn ($livewire): bool => $livewire instanceof CreateUser)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->rule(Password::default())
                            ->maxLength(255)
                            ->helperText('At least 12 characters with letters and numbers. Leave blank to keep the current password.'),
                        Toggle::make('is_admin')
                            ->label('Can access the admin panel')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                            ->helperText('You cannot remove your own access.'),
                        Toggle::make('is_owner')
                            ->label('Owner')
                            ->default(false)
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                            ->helperText('Owners can also delete records, manage admins and payment accounts, and read the activity log.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
