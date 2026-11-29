<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DueDates\CurrentMonthDueDateRefresher;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Projects every device account's billing day into the current month.
 */
final class RefreshCurrentDueDatesCommand extends Command
{
    protected $signature = 'accounts:refresh-current-due-dates
        {--dry-run : count what would change, write nothing}';

    protected $description = 'Move every device account\'s payment_due_date to its billing day in the current month.';

    public static function schedule(Schedule $schedule): Event
    {
        return $schedule->command('accounts:refresh-current-due-dates')
            ->dailyAt('00:10')
            ->timezone((string) config('app.timezone'))
            ->withoutOverlapping()
            ->onOneServer();
    }

    public function handle(CurrentMonthDueDateRefresher $refresher): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $refresher->refresh(CarbonImmutable::instance(now()), $dryRun);

        $this->line(sprintf('payment_due_date: %s for %s', $dryRun ? 'dry run' : 'refreshed', $result->month));
        $this->line("  examined: {$result->examined}");
        $this->line("  valid billing day: {$result->valid}");
        $this->line(($dryRun ? '  would change: ' : '  changed: ').$result->changed);
        $this->line(($dryRun ? '  already current: ' : '  unchanged: ').$result->current);
        $this->line("  skipped, no billing day: {$result->missing}");
        $this->line("  skipped, unreadable billing day: {$result->invalid}");
        foreach ($result->invalidSample as $row) {
            $this->line("    #{$row['id']} account {$row['account_number']}: payment_date «{$row['payment_date']}»");
        }

        return self::SUCCESS;
    }
}
