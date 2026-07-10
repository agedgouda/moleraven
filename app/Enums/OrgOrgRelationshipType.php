<?php

namespace App\Enums;

use App\Contracts\HasLabel;

enum OrgOrgRelationshipType: string implements HasLabel
{
    case Enemy = 'enemy';
    case Competitor = 'competitor';
    case Subsidiary = 'subsidiary';
    case ParentCompany = 'parent_company';

    public function label(): string
    {
        return match ($this) {
            self::Enemy => 'Enemy',
            self::Competitor => 'Competitor',
            self::Subsidiary => 'Subsidiary',
            self::ParentCompany => 'Parent Company',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Enemy => 'danger',
            self::Competitor => 'warning',
            self::Subsidiary => 'info',
            self::ParentCompany => 'success',
        };
    }
}
