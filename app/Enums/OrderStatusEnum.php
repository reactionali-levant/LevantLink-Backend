<?php

namespace App\Enums;

enum OrderStatusEnum: int
{
    case PENDING       = 1;
    case WAREHOUSE     = 2;
    case CHECK_PAYMENT = 3;
    case ACTIVATION    = 4;
    case COMPLETED     = 5;
    case CANCELLED     = 6;
    case PROCESSING    = 7;

    public function label(): string
    {
        return match ($this) {
            self::PENDING       => 'قيد الانتظار',
            self::WAREHOUSE     => 'المستودع',
            self::CHECK_PAYMENT => 'التحقق من الدفع',
            self::ACTIVATION    => 'قيد التفعيل',
            self::COMPLETED     => 'مكتمل',
            self::CANCELLED     => 'ملغى',
            self::PROCESSING    => 'قيد المعالجة',
        };
    }

    public function nameEn(): string
    {
        return match ($this) {
            self::PENDING       => 'pending',
            self::WAREHOUSE     => 'warehouse',
            self::CHECK_PAYMENT => 'check_payment',
            self::ACTIVATION    => 'activation',
            self::COMPLETED     => 'completed',
            self::CANCELLED     => 'cancelled',
            self::PROCESSING    => 'processing',
        };
    }

    public static function casesForOrderType(?int $orderTypeId = null): array
    {
        if (in_array($orderTypeId, [
            StaticOrderTypeEnum::ACTIVATION->value,
            StaticOrderTypeEnum::CHANGE_SUBSCRIPTION->value,
            StaticOrderTypeEnum::REACTIVATION->value,
        ], true)) {
            return [
                self::PENDING,
                self::ACTIVATION,
                self::CHECK_PAYMENT,
                self::COMPLETED,
            ];
        }

        if ($orderTypeId === StaticOrderTypeEnum::INSTALLATION->value) {
            return [
                self::PENDING,
                self::PROCESSING,
                self::CHECK_PAYMENT,
                self::COMPLETED,
            ];
        }

        if (in_array($orderTypeId, [
            StaticOrderTypeEnum::PURCHASE->value
        ], true)) {
            return [
                self::PENDING,
                self::WAREHOUSE,
                self::CHECK_PAYMENT,
                self::COMPLETED,
            ];
        }

        if (in_array($orderTypeId, [
            StaticOrderTypeEnum::ADD_DEVICE->value,
            StaticOrderTypeEnum::SUSPEND->value,
            StaticOrderTypeEnum::TERMINATION->value
        ], true)) {
            return [
                self::PENDING,
                self::CHECK_PAYMENT,
                self::COMPLETED,
            ];
        }

        return self::cases();
    }

    public function nextStep(): ?self
    {
        return match ($this) {
            self::PENDING       => self::WAREHOUSE,
            self::WAREHOUSE     => self::CHECK_PAYMENT,
            self::CHECK_PAYMENT => self::COMPLETED,
            default             => null,
        };
    }

    public function nextStepForOrderType(int $orderTypeId): ?self
    {
        if ($orderTypeId === StaticOrderTypeEnum::INSTALLATION->value) {
            return match ($this) {
                self::PENDING    => self::CHECK_PAYMENT,
                self::CHECK_PAYMENT => self::PROCESSING,
                self::PROCESSING => self::COMPLETED,
                default          => null,
            };
        }

        if (in_array($orderTypeId, [
            StaticOrderTypeEnum::ACTIVATION->value,
            StaticOrderTypeEnum::CHANGE_SUBSCRIPTION->value,
            StaticOrderTypeEnum::REACTIVATION->value,
        ], true)) {
            return match ($this) {
                self::PENDING       => self::CHECK_PAYMENT,
                self::CHECK_PAYMENT    => self::ACTIVATION,
                self::ACTIVATION => self::COMPLETED,
                default             => null,
            };
        }

        if (in_array($orderTypeId, [
            StaticOrderTypeEnum::ADD_DEVICE->value,
            StaticOrderTypeEnum::SUSPEND->value,
            StaticOrderTypeEnum::TERMINATION->value
        ], true)) {
            return match ($this) {
                self::PENDING       => self::CHECK_PAYMENT,
                self::CHECK_PAYMENT => self::COMPLETED,
                default             => null,
            };
        }

        return $this->nextStep();
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function isCancellable(?int $orderTypeId = null): bool
    {
        $blocked = [
            self::CHECK_PAYMENT,
            self::CANCELLED,
            self::COMPLETED,
            self::PROCESSING,
        ];

        if ($orderTypeId !== StaticOrderTypeEnum::CHANGE_SUBSCRIPTION->value) {
            $blocked[] = self::ACTIVATION;
        }

        return ! in_array($this, $blocked, true);
    }
}
