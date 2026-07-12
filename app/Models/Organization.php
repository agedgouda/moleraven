<?php

namespace App\Models;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $type
 * @property string|null $notes
 * @property string|null $image_path
 */
#[Fillable(['name', 'type', 'notes', 'image_path'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /** @return HasMany<OrganizationBase, $this> */
    public function bases(): HasMany
    {
        return $this->hasMany(OrganizationBase::class);
    }

    /** @return HasMany<CharacterOrganization, $this> */
    /** @return HasMany<CharacterOrganization, $this> */
    public function characterMemberships(): HasMany
    {
        return $this->hasMany(CharacterOrganization::class);
    }

    /** @return HasMany<NpcOrganization, $this> */
    public function npcMemberships(): HasMany
    {
        return $this->hasMany(NpcOrganization::class);
    }

    /** @return HasMany<OrganizationOrganization, $this> */
    public function orgLinks(): HasMany
    {
        return $this->hasMany(OrganizationOrganization::class);
    }

    /** @return HasMany<OrganizationOrganization, $this> */
    public function orgLinkedBy(): HasMany
    {
        return $this->hasMany(OrganizationOrganization::class, 'related_organization_id');
    }
}
