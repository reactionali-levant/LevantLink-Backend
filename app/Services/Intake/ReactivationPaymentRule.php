<?php

declare(strict_types=1);

namespace App\Services\Intake;

use App\Support\Billing\ProviderBillingBusinessTime;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Whether a confirmed reactivation leaves the supplier a payment to make.
 *
 *     payment_due_date  <  the business day the line was reactivated
 *
 * Strictly before. Also keeps the Phase-0 scaffold evaluate() for free/invoice
 * context until full intake decision trees land.
 */
final class ReactivationPaymentRule
{
    public const STATUS_REQUIRED = 'payment_required';

    public const STATUS_WAIVED = 'payment_waived';

    public const STATUS_UNKNOWN = 'unknown';

    public const REQUIRED = 'required';

    public const NOT_OVERDUE = 'not_overdue';

    public const DUE_DATE_MISSING = 'payment_due_date_missing';

    public const DUE_DATE_UNREADABLE = 'payment_due_date_unreadable';

    public const TIME_UNTRUSTED = 'reactivation_time_untrusted';

    /**
     * @param  array{financial_status?:?string,days_suspended?:?int,has_open_invoice?:bool}  $context
     * @return array{status:string,reason:string}
     */
    public function evaluate(array $context): array
    {
        $status = trim((string) ($context['financial_status'] ?? ''));
        if ($status === 'مجاني') {
            return [
                'status' => self::STATUS_WAIVED,
                'reason' => 'account_marked_free',
            ];
        }

        if (($context['has_open_invoice'] ?? false) === true) {
            return [
                'status' => self::STATUS_REQUIRED,
                'reason' => 'open_invoice_exists',
            ];
        }

        $days = $context['days_suspended'] ?? null;
        if (is_int($days) && $days > 0) {
            return [
                'status' => self::STATUS_REQUIRED,
                'reason' => 'suspended_account',
            ];
        }

        return [
            'status' => self::STATUS_UNKNOWN,
            'reason' => 'insufficient_context',
        ];
    }

    /**
     * Due-date check used when completing a reactivation-type intake request.
     *
     * @param  mixed  $paymentDueDate
     * @return array{decision:string,reactivated_on:?string,payment_due_date:?string,business_timezone:string}
     */
    public function decideDueDate(
        DateTimeInterface $reactivatedAt,
        string $timeSource,
        mixed $paymentDueDate,
    ): array {
        $zone = ProviderBillingBusinessTime::zone();
        $answer = static fn (string $decision, ?string $day, ?string $due): array => [
            'decision' => $decision,
            'reactivated_on' => $day,
            'payment_due_date' => $due,
            'business_timezone' => $zone,
        ];

        $due = self::calendarDate($paymentDueDate);
        if ($timeSource === 'received') {
            return $answer(self::TIME_UNTRUSTED, null, $due);
        }

        $day = ProviderBillingBusinessTime::day(CarbonImmutable::instance($reactivatedAt))->format('Y-m-d');
        if ($paymentDueDate === null || $paymentDueDate === '') {
            return $answer(self::DUE_DATE_MISSING, $day, null);
        }
        if ($due === null) {
            return $answer(self::DUE_DATE_UNREADABLE, $day, null);
        }

        return $answer($due < $day ? self::REQUIRED : self::NOT_OVERDUE, $day, $due);
    }

    public static function calendarDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T][0-9:.]+)?$/', trim($value), $m) !== 1) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? "{$m[1]}-{$m[2]}-{$m[3]}" : null;
    }
}
