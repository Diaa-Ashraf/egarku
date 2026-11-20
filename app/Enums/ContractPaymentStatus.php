<?php

declare(strict_types=1);

namespace App\Enums;

enum ContractPaymentStatus: string
{
    case Scheduled = 'scheduled';
    case Paid = 'paid';
    case Late = 'late';
    case Overdue = 'overdue';
    case Waived = 'waived';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'مجدول',
            self::Paid => 'مدفوع',
            self::Late => 'مدفوع بتأخير',
            self::Overdue => 'متأخر السداد',
            self::Waived => 'معفى',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'info',
            self::Paid => 'success',
            self::Late => 'warning',
            self::Overdue => 'danger',
            self::Waived => 'gray',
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
