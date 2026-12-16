<?php

declare(strict_types=1);

namespace App\Enums;

enum FinishingType: string
{
    case SuperLux = 'super_lux';
    case Lux = 'lux';
    case SemiFinished = 'semi_finished';
    case CoreShell = 'core_shell';
    case Furnished = 'furnished';
    case FurnishedModern = 'furnished_modern';
    case FurnishedClassic = 'furnished_classic';

    public function label(): string
    {
        return match ($this) {
            self::SuperLux => 'سوبر لوكس',
            self::Lux => 'لوكس',
            self::SemiFinished => 'نصف تشطيب',
            self::CoreShell => 'على الطوب الأحمر',
            self::Furnished => 'مفروش بالكامل',
            self::FurnishedModern => 'مفروش مودرن',
            self::FurnishedClassic => 'مفروش كلاسيك',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SuperLux => 'success',
            self::Lux => 'info',
            self::SemiFinished => 'warning',
            self::CoreShell => 'gray',
            self::Furnished => 'primary',
            self::FurnishedModern => 'primary',
            self::FurnishedClassic => 'primary',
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
