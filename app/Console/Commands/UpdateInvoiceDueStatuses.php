<?php

namespace App\Console\Commands;

use App\Services\Invoice\InvoiceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class UpdateInvoiceDueStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:update-due-statuses';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update pending and due invoices to due or overdue based on due_at';

    /**
     * Execute the console command.
     */
    public function handle(InvoiceService $service): int
    {
        $this->info('Updating invoice due and overdue statuses...');

        try {
            $result = $service->updateDueAndOverdueStatuses();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            Log::error('Failed to update invoice due statuses: ' . $e->getMessage());

            return Command::FAILURE;
        }

        $message = sprintf(
            'Marked %d invoice(s) as overdue and %d invoice(s) as due.',
            $result['overdue'],
            $result['due']
        );

        $this->info($message);
        Log::info($message);

        return Command::SUCCESS;
    }
}
