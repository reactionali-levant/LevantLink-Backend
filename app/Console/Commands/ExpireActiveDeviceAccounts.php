<?php

namespace App\Console\Commands;

use App\Services\Device\DeviceAccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpireActiveDeviceAccounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'device-accounts:mark-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark active device accounts as expired when expiry is today or earlier';

    /**
     * Execute the console command.
     */
    public function handle(DeviceAccountService $service): int
    {
        $this->info('Expiring active device accounts...');

        try {
            $expired = $service->expireActiveAccounts();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            Log::error('Failed to expire active device accounts: ' . $e->getMessage());

            return Command::FAILURE;
        }

        $message = sprintf('Marked %d active device account(s) as expired.', $expired);

        $this->info($message);
        Log::info($message);

        return Command::SUCCESS;
    }
}
