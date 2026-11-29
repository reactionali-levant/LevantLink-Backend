<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use InvalidArgumentException;

/**
 * A supplier billing mailbox.
 *
 * Canonical spelling is bg.{day} and bg.{day}.01. Hyphens name the same
 * mailbox, so bg-6 and bg.6 occupy one bucket of 75.
 *
 * Days 29–31 are administered as the 28th (normalizeDay). Capacity is 75.
 */
final class BillingAccountKey
{
    public const CAPACITY = 75;

    public const MAX_SEQUENCE = 99;

    public const ERR_INVALID = 'invalid_billing_account';

    public const ERR_INVALID_DAY = 'invalid_billing_day';

    /** @var list<string> */
    public const SEPARATORS = ['.', '-'];

    private const MIN_DAY = 1;

    private const MAX_DAY = 31;

    private const CLAMP_DAY = 28;

    private const PATTERN = '/^bg[.-](\d{1,2})(?:[.-](\d{2}))?$/';

    private function __construct(
        public readonly string $value,
        public readonly int $day,
        public readonly ?int $sequence,
    ) {}

    /**
     * @throws InvalidArgumentException ERR_INVALID
     */
    public static function parse(string $raw): self
    {
        return self::tryParse($raw) ?? throw new InvalidArgumentException(self::ERR_INVALID);
    }

    public static function tryParse(?string $raw): ?self
    {
        if ($raw === null) {
            return null;
        }

        $candidate = strtolower(trim($raw));
        if (preg_match(self::PATTERN, $candidate, $matches) !== 1) {
            return null;
        }

        $day = (int) $matches[1];
        if ($day < self::MIN_DAY || $day > self::MAX_DAY) {
            return null;
        }

        if (! isset($matches[2]) || $matches[2] === '') {
            return new self(self::format($day, null), $day, null);
        }

        $sequence = (int) $matches[2];
        if ($sequence < 1 || $sequence > self::MAX_SEQUENCE) {
            return null;
        }

        return new self(self::format($day, $sequence), $day, $sequence);
    }

    public static function tryParseMailbox(?string $raw): ?self
    {
        if ($raw === null) {
            return null;
        }

        $candidate = trim($raw);
        if (! str_contains($candidate, '@')) {
            return self::tryParse($candidate);
        }

        $parts = explode('@', $candidate);

        return count($parts) === 2 ? self::tryParse($parts[0]) : null;
    }

    public static function dayFromDate(string $date): int
    {
        $day = self::normalizeDay((int) Carbon::parse($date)->day);

        if ($day === null) {
            throw new InvalidArgumentException(self::ERR_INVALID_DAY);
        }

        return $day;
    }

    /**
     * An integer day from 1 to 31. Days 28–31 are administered as the 28th.
     */
    public static function normalizeDay(mixed $raw): ?int
    {
        if (is_bool($raw) || $raw === null) {
            return null;
        }
        if (is_string($raw)) {
            $raw = trim($raw);
        }
        if (! is_numeric($raw)) {
            return null;
        }

        $number = $raw + 0;
        if (! is_int($number) && (! is_float($number) || floor($number) !== $number)) {
            return null;
        }

        $day = (int) $number;
        if ($day < self::MIN_DAY || $day > self::MAX_DAY) {
            return null;
        }

        return $day >= self::CLAMP_DAY ? self::CLAMP_DAY : $day;
    }

    /**
     * SQL terms for one billing-day family. A child must follow a separator,
     * so bg.2 does not include bg.20.
     *
     * @return array{exact: list<string>, prefixes: list<string>}
     */
    public static function familyMatchTerms(int $day): array
    {
        self::assertDay($day);

        $exact = [];
        $prefixes = [];
        foreach (self::SEPARATORS as $separator) {
            $base = 'bg'.$separator.$day;
            $exact[] = $base;
            foreach (self::SEPARATORS as $child) {
                $prefixes[] = $base.$child;
            }
        }

        return ['exact' => $exact, 'prefixes' => $prefixes];
    }

    /**
     * @param  mixed  $providerDay  as the provider reports it
     */
    public function servesBillingDay(mixed $providerDay): bool
    {
        $day = self::normalizeDay($providerDay);

        return $day !== null && $this->day === $day;
    }

    public static function base(int $day): self
    {
        self::assertDay($day);

        return new self(self::format($day, null), $day, null);
    }

    public static function child(int $day, int $sequence): self
    {
        self::assertDay($day);
        if ($sequence < 1 || $sequence > self::MAX_SEQUENCE) {
            throw new InvalidArgumentException(self::ERR_INVALID);
        }

        return new self(self::format($day, $sequence), $day, $sequence);
    }

    /**
     * @return list<self>
     */
    public static function candidatesForDay(int $day): array
    {
        self::assertDay($day);

        $out = [self::base($day)];
        for ($i = 1; $i <= self::MAX_SEQUENCE; $i++) {
            $out[] = self::child($day, $i);
        }

        return $out;
    }

    /**
     * The first mailbox in the family with fewer than $capacity rows.
     *
     * @param  array<string,int>  $counts  canonical mailbox => count
     */
    public static function firstWithRoom(int $day, array $counts, int $capacity = self::CAPACITY): ?self
    {
        $base = self::base($day);
        if (($counts[$base->value] ?? 0) < $capacity) {
            return $base;
        }

        for ($sequence = 1; $sequence <= self::MAX_SEQUENCE; $sequence++) {
            $child = self::child($day, $sequence);
            if (($counts[$child->value] ?? 0) < $capacity) {
                return $child;
            }
        }

        return null;
    }

    public function isBase(): bool
    {
        return $this->sequence === null;
    }

    public function next(): ?self
    {
        $sequence = ($this->sequence ?? 0) + 1;

        return $sequence > self::MAX_SEQUENCE ? null : self::child($this->day, $sequence);
    }

    public function mailboxLocalPart(): string
    {
        return str_replace('.', '-', $this->value);
    }

    public function email(string $domain): string
    {
        return $this->mailboxLocalPart().'@'.$domain;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Every stored spelling of this mailbox, so bg.6 and bg-6 match together.
     *
     * @return list<string>
     */
    public function spellings(): array
    {
        if ($this->sequence === null) {
            return ['bg.'.$this->day, 'bg-'.$this->day];
        }

        $sequence = str_pad((string) $this->sequence, 2, '0', STR_PAD_LEFT);
        $spellings = [];
        foreach (self::SEPARATORS as $daySeparator) {
            foreach (self::SEPARATORS as $sequenceSeparator) {
                $spellings[] = 'bg'.$daySeparator.$this->day.$sequenceSeparator.$sequence;
            }
        }

        return $spellings;
    }

    private static function format(int $day, ?int $sequence): string
    {
        return $sequence === null
            ? 'bg.'.$day
            : 'bg.'.$day.'.'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }

    private static function assertDay(int $day): void
    {
        if ($day < self::MIN_DAY || $day > self::MAX_DAY) {
            throw new InvalidArgumentException(self::ERR_INVALID_DAY);
        }
    }
}
