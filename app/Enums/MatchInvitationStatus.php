<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchInvitationStatus: string
{
    case Sent = 'sent';
    case Viewed = 'viewed';
    case Accepted = 'accepted';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'تم الإرسال',
            self::Viewed => 'تمت المشاهدة',
            self::Accepted => 'مقبولة',
            self::Declined => 'مرفوضة',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sent => 'info',
            self::Viewed => 'warning',
            self::Accepted => 'success',
            self::Declined => 'danger',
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
