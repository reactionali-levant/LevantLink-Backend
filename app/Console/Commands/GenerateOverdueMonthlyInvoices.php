<?php

namespace App\Console\Commands;

use App\Services\Invoice\InvoiceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateOverdueMonthlyInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:generate-overdue-monthly';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the next monthly invoice for expired and suspended accounts when the last unpaid monthly invoice is overdue';

    /**
     * Execute the console command.
     */
    public function handle(InvoiceService $service): int
    {
        $this->info('Generating next monthly invoices for expired and suspended accounts...');

        try {
            $created = $service->generateNextMonthlyInvoicesForInactiveAccounts();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            Log::error('Failed to generate overdue monthly invoices: ' . $e->getMessage());

            return Command::FAILURE;
        }

        $message = sprintf('Created %d next monthly invoice(s) for expired/suspended accounts.', $created);

        $this->info($message);
        Log::info($message);

        return Command::SUCCESS;
    }
}
