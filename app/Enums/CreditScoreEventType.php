<?php

declare(strict_types=1);

namespace App\Enums;

enum CreditScoreEventType: string
{
    case OnTimePayment = 'on_time_payment';
    case LatePayment = 'late_payment';
    case DefaultedPayment = 'defaulted_payment';
    case PositiveReview = 'positive_review';
    case NegativeReview = 'negative_review';
    case VerifiedIdentity = 'verified_identity';
    case VerifiedOwner = 'verified_owner';
    case FakeAdViolation = 'fake_ad_violation';
    case DisputePenalty = 'dispute_penalty';
    case ContractCompleted = 'contract_completed';
    case ManualAdjustment = 'manual_adjustment';

    public function label(): string
    {
        return match ($this) {
            self::OnTimePayment => 'التزام بسداد دفعة في موعدها',
            self::LatePayment => 'تأخير عن سداد دفعة إيجار',
            self::DefaultedPayment => 'تعثر في سداد دفعة',
            self::PositiveReview => 'تقييم إيجابي بعد عقد موثق',
            self::NegativeReview => 'تقييم سلبي بعد عقد موثق',
            self::VerifiedIdentity => 'توثيق الهوية بنجاح',
            self::VerifiedOwner => 'توثيق ملكية وحدة بنجاح',
            self::FakeAdViolation => 'تأكيد مخالفة إعلان وهمي أو مضلل',
            self::DisputePenalty => 'نزاع مؤكد على العقد',
            self::ContractCompleted => 'إتمام عقد إيجار بنجاح',
            self::ManualAdjustment => 'تعديل إداري يدوي',
        };
    }

    public function defaultDelta(): int
    {
        return match ($this) {
            self::OnTimePayment => 15,
            self::LatePayment => -25,
            self::DefaultedPayment => -70,
            self::PositiveReview => 10,
            self::NegativeReview => -20,
            self::VerifiedIdentity => 30,
            self::VerifiedOwner => 25,
            self::FakeAdViolation => -60,
            self::DisputePenalty => -45,
            self::ContractCompleted => 20,
            self::ManualAdjustment => 0,
        };
    }
}
