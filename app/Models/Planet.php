<?php

namespace App\Models;

use App\Support\TravellerMap;
use Database\Factories\PlanetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $sector
 * @property string $hex
 * @property string|null $notes
 * @property string|null $name_override
 * @property string|null $uwp_override
 * @property string|null $allegiance_override
 * @property string|null $zone_override
 * @property string|null $stars_override
 * @property string|null $bases_override
 * @property string|null $remarks_override
 * @property string|null $pbg_override
 * @property-read string $name
 * @property-read string $display_label
 */
#[Fillable(['sector', 'hex', 'notes', 'name_override', 'uwp_override', 'allegiance_override', 'zone_override', 'stars_override', 'bases_override', 'remarks_override', 'pbg_override'])]
class Planet extends Model
{
    /** @use HasFactory<PlanetFactory> */
    use HasFactory;

    /** @return HasMany<Animal, $this> */
    public function nativeAnimals(): HasMany
    {
        return $this->hasMany(Animal::class, 'native_planet_id');
    }

    /** @return HasMany<OrganizationBase, $this> */
    public function organizationBases(): HasMany
    {
        return $this->hasMany(OrganizationBase::class);
    }

    /** @return Attribute<string, never> */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->display_label);
    }

    /** @return Attribute<string, never> */
    protected function displayLabel(): Attribute
    {
        return Attribute::get(function () {
            $data = TravellerMap::getWorldData($this->sector, $this->hex);

            return $data ? "{$data['Name']} ({$this->hex})" : "$this->sector / $this->hex";
        });
    }
}
