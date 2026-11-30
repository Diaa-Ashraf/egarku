<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPhoneNumber implements ValidationRule
{
    public function __construct(
        private readonly bool $allowLandline = false,
    ) {}

    /**
     * Normalize Arabic-Indic numerals and common separators before validation/storage.
     */
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $converted = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return preg_replace('/[\s\-\(\)\.]/u', '', trim($converted)) ?? trim($converted);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalized = self::normalize($value);

        if (! is_string($normalized) || $normalized === '') {
            $fail('يرجى إدخال رقم هاتف صحيح (مثال: 01012345678).');

            return;
        }

        $isEgyptianMobile = preg_match('/^01[0125]\d{8}$/', $normalized) === 1;
        $isEgyptianLandline = $this->allowLandline && preg_match('/^0[2-9]\d{7,8}$/', $normalized) === 1;
        $isInternational = preg_match('/^(?:\+|00)[1-9]\d{8,14}$/', $normalized) === 1;

        if (! $isEgyptianMobile && ! $isEgyptianLandline && ! $isInternational) {
            $fail('يرجى إدخال رقم هاتف صحيح (مثال: 01012345678).');
        }
    }
}
