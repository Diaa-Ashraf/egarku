<?php

declare(strict_types=1);

namespace App\Enums;

enum AdReportAction: string
{
    case None = 'none';
    case WarningSent = 'warning_sent';
    case AdHidden = 'ad_hidden';
    case UserBanned = 'user_banned';

    public function label(): string
    {
        return match ($this) {
            self::None => 'بانتظار القرار',
            self::WarningSent => 'تحذير رسمي للمعلن',
            self::AdHidden => 'إخفاء / رفض الإعلان',
            self::UserBanned => 'حظر حساب المعلن',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'gray',
            self::WarningSent => 'warning',
            self::AdHidden => 'danger',
            self::UserBanned => 'danger',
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
