<?php

namespace App\Models;

use App\Enums\HeadquartersType;
use Database\Factories\OrganizationBaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $planet_id
 * @property bool $is_headquarters
 * @property HeadquartersType|null $headquarters_type
 * @property-read Organization $organization
 * @property-read Planet $planet
 */
#[Fillable(['organization_id', 'planet_id', 'is_headquarters', 'headquarters_type'])]
class OrganizationBase extends Model
{
    /** @use HasFactory<OrganizationBaseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_headquarters' => 'boolean',
            'headquarters_type' => HeadquartersType::class,
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Planet, $this> */
    public function planet(): BelongsTo
    {
        return $this->belongsTo(Planet::class);
    }
}
