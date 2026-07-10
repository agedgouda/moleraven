<?php

namespace App\Models;

use App\Enums\CharacterStatus;
use Database\Factories\CharacterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property bool $is_current
 * @property CharacterStatus $status
 * @property int $strength
 * @property int $dexterity
 * @property int $endurance
 * @property int $intelligence
 * @property int $education
 * @property int $social_standing
 * @property int $age
 * @property int|null $homeworld_planet_id
 * @property int|null $last_known_planet_id
 * @property int $credits
 * @property int $debt
 * @property string|null $notes
 * @property string|null $image_path
 */
#[Fillable([
    'user_id', 'name', 'is_current', 'status',
    'strength', 'dexterity', 'endurance', 'intelligence', 'education', 'social_standing',
    'age', 'homeworld_planet_id', 'last_known_planet_id', 'credits', 'debt', 'notes', 'image_path',
])]
class Character extends Model
{
    /** @use HasFactory<CharacterFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'status' => CharacterStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Character $character) {
            if ($character->is_current) {
                static::where('user_id', $character->user_id)
                    ->where('id', '!=', $character->id)
                    ->update(['is_current' => false]);
            }
        });
    }

    public function uppString(): string
    {
        return implode('', array_map(
            fn (int $stat) => strtoupper(dechex($stat)),
            [$this->strength, $this->dexterity, $this->endurance, $this->intelligence, $this->education, $this->social_standing]
        ));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Planet, $this> */
    public function homeworld(): BelongsTo
    {
        return $this->belongsTo(Planet::class, 'homeworld_planet_id');
    }

    /** @return BelongsTo<Planet, $this> */
    public function lastKnownPlanet(): BelongsTo
    {
        return $this->belongsTo(Planet::class, 'last_known_planet_id');
    }

    /** @return HasMany<CareerTerm, $this> */
    public function careerTerms(): HasMany
    {
        return $this->hasMany(CareerTerm::class)->orderBy('term');
    }

    /** @return HasMany<Skill, $this> */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class)->orderBy('name');
    }

    /** @return HasMany<InventoryItem, $this> */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class)->orderBy('name');
    }

    /** @return HasMany<CharacterNpc, $this> */
    /** @return HasMany<CharacterNpc, $this> */
    public function characterNpcs(): HasMany
    {
        return $this->hasMany(CharacterNpc::class);
    }

    /** @return HasMany<CharacterOrganization, $this> */
    public function organizations(): HasMany
    {
        return $this->hasMany(CharacterOrganization::class);
    }

    /** @return HasMany<DiaryEntry, $this> */
    public function diaryEntries(): HasMany
    {
        return $this->hasMany(DiaryEntry::class)->orderByDesc('entry_date');
    }
}
