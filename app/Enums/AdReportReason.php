<?php

declare(strict_types=1);

namespace App\Enums;

enum AdReportReason: string
{
    case FakeListing = 'fake_listing';
    case WrongPrice = 'wrong_price';
    case AlreadyRented = 'already_rented';
    case BrokerPosingAsOwner = 'broker_posing_as_owner';
    case ScamSuspected = 'scam_suspected';
    case InappropriateContent = 'inappropriate_content';
    case Unreachable = 'unreachable';

    public function label(): string
    {
        return match ($this) {
            self::FakeListing => 'إعلان وهمي',
            self::WrongPrice => 'سعر غير حقيقي',
            self::AlreadyRented => 'الوحدة مؤجرة بالفعل',
            self::BrokerPosingAsOwner => 'وسيط ينتحل صفة مالك',
            self::ScamSuspected => 'اشتباه احتيال',
            self::InappropriateContent => 'محتوى غير لائق',
            self::Unreachable => 'المعلن لا يرد',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::FakeListing, self::ScamSuspected, self::BrokerPosingAsOwner => 'danger',
            self::WrongPrice, self::AlreadyRented, self::InappropriateContent => 'warning',
            self::Unreachable => 'gray',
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
