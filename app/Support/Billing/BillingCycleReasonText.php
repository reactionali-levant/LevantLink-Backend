<?php

declare(strict_types=1);

namespace App\Support\Billing;

/**
 * An unresolved billing cycle, said in a sentence a person can act on.
 */
final readonly class BillingCycleReasonText
{
    public static function arabic(?string $reason): string
    {
        return match (true) {
            $reason === BillingCycle::REASON_EVIDENCE_ABSENT => 'لم تصل بيانات دورة الفوترة من Starlink',
            $reason === BillingCycle::REASON_NOT_CURRENT => 'لم تتوفر دورة فوترة حالية من Starlink',
            $reason === BillingCycle::REASON_ACCOUNT_MISMATCH => 'الحساب المرتجع من Starlink لا يطابق الحساب المطلوب',
            $reason === BillingCycle::REASON_DATES_UNREADABLE => 'تعذّر قراءة تواريخ دورة الفوترة',
            $reason === BillingCycle::REASON_DATES_INVALID => 'تواريخ دورة الفوترة غير متسقة',
            $reason === 'cycle_absent' => 'لم تتوفر دورة فوترة حالية من Starlink',
            is_string($reason) && str_starts_with($reason, 'cycle_read_failed') => 'تعذّر الوصول إلى Starlink وقت التسجيل',
            is_string($reason) && str_starts_with($reason, 'cycle_script_error') => 'خطأ تقني في الإضافة وقت التسجيل',
            $reason === 'no_payment_history',
            $reason === 'history_empty',
            is_string($reason) && str_starts_with($reason, 'history_failed') => 'سجل قديم: لم يصل سجل محاولات الدفع',
            default => 'دورة الفوترة غير محددة — يمكن إعادة الفحص من حساب Starlink',
        };
    }
}
