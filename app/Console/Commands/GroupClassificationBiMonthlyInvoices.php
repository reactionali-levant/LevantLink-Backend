<?php

namespace App\Console\Commands;

use App\Services\Invoice\GroupClassificationInvoicesService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class GroupClassificationBiMonthlyInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:group-by-classification 
                            {--month= : Month in Y-m format. Defaults to the current month}
                            {--period=1 : Bi-monthly period: 1 for (1-15), 2 for (16-End)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Group unpaid customer invoices for a bi-monthly period into one invoice per root classification';

    /**
     * Execute the console command.
     */
    public function handle(GroupClassificationInvoicesService $service): int
    {
        try {
            $month = $this->resolveMonth();
            $period = (int) $this->option('period');

            if (!in_array($period, [1, 2])) {
                throw new \InvalidArgumentException('The --period option must be either 1 (for 1-15) or 2 (for 16-End).');
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return Command::FAILURE;
        }

        if ($period === 1) {
            $startDate = $month->copy()->startOfMonth(); 
            $endDate = $month->copy()->day(15)->endOfDay(); 
            $periodLabel = 'First Half (1-15)';
        } else {
            $startDate = $month->copy()->day(16)->startOfDay(); 
            $endDate = $month->copy()->endOfMonth();
            $periodLabel = 'Second Half (16-' . $endDate->format('d') . ')';
        }

        $this->info("Grouping unpaid invoices for {$month->format('Y-m')} - {$periodLabel}...");

        $result = $service->handle($startDate, $endDate, $period);

        $message = sprintf(
            'Created %d grouped invoice(s), linked %d source invoice(s), skipped %d classification(s) with nothing to group for %s (%s).',
            $result['created'],
            $result['linked'],
            $result['skipped'],
            $month->format('Y-m'),
            $periodLabel
        );

        $this->info($message);
        Log::info($message);

        return Command::SUCCESS;
    }

    private function resolveMonth(): Carbon
    {
        $monthOption = $this->option('month');

        if (! $monthOption) {
            return now()->startOfMonth();
        }

        $month = Carbon::createFromFormat('Y-m', $monthOption);

        if (! $month || $month->format('Y-m') !== $monthOption) {
            throw new \InvalidArgumentException('The --month option must be in Y-m format, e.g. 2026-11.');
        }

        return $month->startOfMonth();
    }
}
