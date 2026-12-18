<?php

declare(strict_types=1);

namespace App\Enums;

enum AdReportStatus: string
{
    case Pending = 'pending';
    case UnderReview = 'under_review';
    case ConfirmedViolation = 'confirmed_violation';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'جديد',
            self::UnderReview => 'قيد المراجعة',
            self::ConfirmedViolation => 'مغلق — مخالفة مؤكدة',
            self::Dismissed => 'مغلق — مرفوض',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::UnderReview => 'info',
            self::ConfirmedViolation => 'danger',
            self::Dismissed => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
