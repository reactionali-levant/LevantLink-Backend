<?php

declare(strict_types=1);

namespace App\Services\DueDates;

use App\Support\Audit\AuditLogger;
use App\Support\Billing\CurrentMonthDueDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Keeps device_accounts.payment_due_date in the current calendar month.
 */
final readonly class CurrentMonthDueDateRefresher
{
    public const AUDIT_ACTION = 'account.payment_due_dates_refreshed';

    private const INVALID_SAMPLE = 10;

    public function __construct(private AuditLogger $audit) {}

    public function refresh(CarbonImmutable $now, bool $dryRun = false): CurrentMonthDueDateRefresh
    {
        $month = substr((string) CurrentMonthDueDate::for(1, $now), 0, 7);
        $examined = $valid = $changed = $current = $missing = $invalid = 0;
        $invalidValues = [];

        foreach ($this->billingDays() as $raw => $rows) {
            $examined += $rows;
            $raw = (string) $raw;
            if (trim($raw) === '') {
                $missing += $rows;

                continue;
            }

            $target = CurrentMonthDueDate::for($raw, $now);
            if ($target === null) {
                $invalid += $rows;
                $invalidValues[] = $raw;

                continue;
            }

            $valid += $rows;
            $stale = $this->stale($raw, $target);
            $written = $dryRun ? $stale->count() : $stale->update(['payment_due_date' => $target]);
            $changed += $written;
            $current += max(0, $rows - $written);
        }

        $result = new CurrentMonthDueDateRefresh(
            month: $month,
            dryRun: $dryRun,
            examined: $examined,
            valid: $valid,
            changed: $changed,
            current: $current,
            missing: $missing,
            invalid: $invalid,
            invalidSample: $this->sample($invalidValues),
        );

        if (! $dryRun) {
            $this->audit->success('accounts', self::AUDIT_ACTION, null, [
                'month' => $month,
                'changed' => $changed,
                'unchanged' => $current,
                'skipped_missing' => $missing,
                'skipped_invalid' => $invalid,
            ]);
        }

        return $result;
    }

    /**
     * @return array<string,int>
     */
    private function billingDays(): array
    {
        $days = [];
        $groups = DB::table('device_accounts')
            ->whereNull('deleted_at')
            ->select('payment_date')
            ->selectRaw('COUNT(*) AS n')
            ->groupBy('payment_date')
            ->get();
        foreach ($groups as $group) {
            $key = (string) ($group->payment_date ?? '');
            $days[$key] = ($days[$key] ?? 0) + (int) $group->n;
        }

        return $days;
    }

    private function stale(string $raw, string $target): Builder
    {
        return DB::table('device_accounts')
            ->whereNull('deleted_at')
            ->where('payment_date', $raw)
            ->where(fn (Builder $q): Builder => $q->whereNull('payment_due_date')->orWhereDate('payment_due_date', '<>', $target));
    }

    /**
     * @param  list<string>  $values
     * @return list<array{id:int,account_number:string,payment_date:string}>
     */
    private function sample(array $values): array
    {
        if ($values === []) {
            return [];
        }

        return DB::table('device_accounts')
            ->whereNull('deleted_at')
            ->whereIn('payment_date', $values)
            ->orderBy('id')
            ->limit(self::INVALID_SAMPLE)
            ->get(['id', 'account_number', 'payment_date'])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'account_number' => (string) ($row->account_number ?? ''),
                'payment_date' => (string) $row->payment_date,
            ])
            ->all();
    }
}
