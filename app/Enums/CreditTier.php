<?php

declare(strict_types=1);

namespace App\Enums;

enum CreditTier: string
{
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';
    case Platinum = 'platinum';

    public function label(): string
    {
        return match ($this) {
            self::Bronze => 'برونزي',
            self::Silver => 'فضي',
            self::Gold => 'ذهبي',
            self::Platinum => 'بلاتيني',
        };
    }

    public function feeDiscountPct(): int
    {
        return match ($this) {
            self::Bronze => 0,
            self::Silver => 0,
            self::Gold => 15,
            self::Platinum => 30,
        };
    }

    public function depositInstallmentsEligible(): bool
    {
        return $this === self::Platinum;
    }

    public static function fromScore(int $score): self
    {
        return match (true) {
            $score >= 780 => self::Platinum,
            $score >= 680 => self::Gold,
            $score >= 550 => self::Silver,
            default => self::Bronze,
        };
    }
}
