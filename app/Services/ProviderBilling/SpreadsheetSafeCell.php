<?php

declare(strict_types=1);

namespace App\Services\ProviderBilling;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Neutralise spreadsheet formula injection for exported cells.
 */
final class SpreadsheetSafeCell
{
    public static function text(mixed $value): string
    {
        $raw = $value === null ? '' : (string) $value;
        if ($raw !== '' && preg_match('/^[=+\-@]/', $raw) === 1) {
            return "'".$raw;
        }

        return $raw;
    }

    public static function put(
        Worksheet $sheet,
        int $column,
        int $row,
        string|int|float|null $value,
        string $format = 'xlsx',
    ): void {
        $cell = $sheet->getCell([$column, $row]);

        if ($value === null) {
            $cell->setValueExplicit('', DataType::TYPE_STRING);

            return;
        }

        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);

            return;
        }

        $cell->setValueExplicit(self::text($value), DataType::TYPE_STRING);
    }
}
