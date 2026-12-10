<?php

namespace App\Enums;

enum Technology: string
{
    case Hdd = 'hdd';
    case Ssd = 'ssd';

    public function label(): string
    {
        return match ($this) {
            self::Hdd => 'HDD',
            self::Ssd => 'SSD',
        };
    }
}
