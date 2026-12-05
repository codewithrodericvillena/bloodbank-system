<?php

namespace App\Console\Commands;

use App\Models\BloodUnit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('blood:expire')]
#[Description('Mark blood units past their expiration date as expired')]
class ExpireBloodUnits extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = BloodUnit::whereIn('status', ['available', 'reserved'])
            ->whereDate('expiration_date', '<', today())
            ->update(['status' => 'expired']);

        $this->info("Expired {$count} blood unit(s).");

        return self::SUCCESS;
    }
}
