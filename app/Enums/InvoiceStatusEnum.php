<?php

namespace App\Enums;

enum InvoiceStatusEnum: string
{
    case PENDING = 'pending';
    case CANCELLED = 'cancelled';
    case PAID = 'paid';
    case DUE = 'due';
    case OVERDUE = 'overdue';

    public function id(): int
    {
        return match ($this) {
            self::PENDING   => 1,
            self::CANCELLED => 2,
            self::PAID      => 3,
            self::DUE       => 4,
            self::OVERDUE   => 5,
        };
    }
    public function label(): string
    {
        return match ($this) {
            self::PENDING   => "قيد الانتظار",
            self::CANCELLED => "ملغاة",
            self::PAID      => "مدفوعة",
            self::DUE       => "مستحقة",
            self::OVERDUE   => "متأخرة",
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::PENDING   => 'pending',
            self::CANCELLED => 'cancelled',
            self::PAID      => 'paid',
            self::DUE       => 'due',
            self::OVERDUE   => 'overdue',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function getLabelByName(?string $name): string
    {
        if (! $name) {
            return '-';
        }
        $normalized = strtolower(trim($name));
        $case = self::tryFrom($normalized);

        if ($case) {
            return $case->label();
        }

        return match ($normalized) {
            'pending', ' قيد الانتظار' => self::PENDING->label(),
            'cancelled', 'canceled', 'ملغاة' => self::CANCELLED->label(),
            'paid', 'مدفوعة' => self::PAID->label(),
            'due', 'مستحقة' => self::DUE->label(),
            'overdue', 'متأخرة' => self::OVERDUE->label(),
            default => $name,
        };
    }
}
