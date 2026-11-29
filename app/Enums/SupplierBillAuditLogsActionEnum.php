<?php

namespace App\Enums;

enum SupplierBillAuditLogsActionEnum: string
{
    case UPDATE = 'update';
    case SOFT_DELETE = 'soft_delete';
    case ROLLBACK = 'rollback';

    public function label(): string
    {
        return match ($this) {
            self::UPDATE => 'تعديل',
            self::SOFT_DELETE => 'حذف',
            self::ROLLBACK => 'تراجع',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
