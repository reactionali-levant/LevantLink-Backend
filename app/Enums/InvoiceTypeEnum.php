<?php

namespace App\Enums;

enum InvoiceTypeEnum: string
{
    case ORDER_INVOICE = 'order_invoice';
    case MONTHLY_INVOICE = 'monthly_invoice';

    public function label(): string
    {
        return match ($this) {
            self::ORDER_INVOICE => "فاتورة طلب",
            self::MONTHLY_INVOICE => "فاتورة شهرية",
        };
    }

    public function id(): int
    {
        return match ($this) {
            self::ORDER_INVOICE   => 1,
            self::MONTHLY_INVOICE => 2,
        };
    }

    public static function getLabelByName(?string $name): string
    {
        if (! $name) {
            return '-';
        }

        return match (strtolower(trim($name))) {
            'order invoice', 'order_invoice'     => 'فاتورة طلب',
            'monthly invoice', 'monthly_invoice' => 'فاتورة شهرية',
            default                              => $name,
        };
    }

    public function getValue(): string
    {
        return match ($this) {
            self::ORDER_INVOICE => 'order invoice',
            self::MONTHLY_INVOICE => 'monthly invoice',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
