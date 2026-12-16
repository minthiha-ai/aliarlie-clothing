<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetAdminTwoFactor extends Command
{
    protected $signature = 'admin:reset-two-factor {email : The admin who lost their phone}';

    protected $description = 'Turn off two-factor login for an admin so they can set it up again';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No admin has that email address.');

            return self::FAILURE;
        }

        $user->resetTwoFactor();
        $this->info("Two-factor login is off for {$user->email}.");

        return self::SUCCESS;
    }
}
