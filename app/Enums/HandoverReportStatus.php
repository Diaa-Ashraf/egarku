<?php

declare(strict_types=1);

namespace App\Enums;

enum HandoverReportStatus: string
{
    case PendingCounterparty = 'pending_counterparty';
    case Locked = 'locked';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::PendingCounterparty => 'بانتظار اعتماد الطرف الآخر',
            self::Locked => 'معتمد ومجمّد نهائياً',
            self::Disputed => 'معلّق بملاحظة خلاف',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingCounterparty => 'warning',
            self::Locked => 'success',
            self::Disputed => 'danger',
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
