<?php

declare(strict_types=1);

namespace App\Enums;

enum ContractPaymentType: string
{
    case Rent = 'rent';
    case Deposit = 'deposit';
    case Fee = 'fee';
    case Installment = 'installment';

    public function label(): string
    {
        return match ($this) {
            self::Rent => 'إيجار',
            self::Deposit => 'تأمين',
            self::Fee => 'رسوم خدمة',
            self::Installment => 'قسط',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Rent => 'primary',
            self::Deposit => 'info',
            self::Fee => 'warning',
            self::Installment => 'gray',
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
