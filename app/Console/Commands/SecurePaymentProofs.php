<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecurePaymentProofs extends Command
{
    protected $signature = 'payments:secure-proofs';

    protected $description = 'Move payment proofs uploaded before they were private off the public disk';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(Order::PROOF_DISK);
        $moved = 0;

        foreach ($public->allFiles('payments/proofs') as $path) {
            if (! $private->exists($path) && ! $private->put($path, $public->get($path))) {
                $this->error("Could not copy {$path}; left in place.");

                return self::FAILURE;
            }

            $public->delete($path);
            $moved++;
        }

        $this->info("Moved {$moved} payment proof(s) to private storage.");

        return self::SUCCESS;
    }
}
