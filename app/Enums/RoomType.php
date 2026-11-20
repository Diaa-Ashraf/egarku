<?php

declare(strict_types=1);

namespace App\Enums;

enum RoomType: string
{
    case PrivateRoom = 'private_room';
    case SharedRoom = 'shared_room';
    case MasterSuite = 'master_suite';
    case StudioPartition = 'studio_partition';

    public function label(): string
    {
        return match ($this) {
            self::PrivateRoom => 'غرفة خاصة',
            self::SharedRoom => 'غرفة مشتركة',
            self::MasterSuite => 'غرفة ماستر بحمام خاص',
            self::StudioPartition => 'بارتشن / استوديو مقسم',
        };
    }
}
