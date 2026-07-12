<?php

namespace App\Enums;

use App\Contracts\HasLabel;

enum HeadquartersType: string implements HasLabel
{
    case Subsector = 'subsector';
    case Sector = 'sector';
    case Main = 'main';

    public function label(): string
    {
        return match ($this) {
            self::Subsector => 'Subsector',
            self::Sector => 'Sector',
            self::Main => 'Main',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Subsector => 'warning',
            self::Sector => 'info',
            self::Main => 'success',
        };
    }
}
