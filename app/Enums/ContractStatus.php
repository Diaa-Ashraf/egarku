<?php

declare(strict_types=1);

namespace App\Enums;

enum ContractStatus: string
{
    case Draft = 'draft';
    case PendingSignatures = 'pending_signatures';
    case PendingPayment = 'pending_payment';
    case Active = 'active';
    case Completed = 'completed';
    case Disputed = 'disputed';
    case Terminated = 'terminated';
    case Transferred = 'transferred';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::PendingSignatures => 'بانتظار التوقيع',
            self::PendingPayment => 'بانتظار السداد',
            self::Active => 'نشط',
            self::Completed => 'مكتمل',
            self::Disputed => 'متنازع عليه',
            self::Terminated => 'منتهي مبكراً',
            self::Transferred => 'منقول لمستأجر آخر',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::PendingSignatures => 'warning',
            self::PendingPayment => 'warning',
            self::Active => 'success',
            self::Completed => 'info',
            self::Disputed => 'danger',
            self::Terminated => 'danger',
            self::Transferred => 'primary',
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
