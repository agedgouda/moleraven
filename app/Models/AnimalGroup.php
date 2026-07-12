<?php

namespace App\Models;

use Database\Factories\AnimalGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $notes
 */
#[Fillable(['name', 'notes'])]
class AnimalGroup extends Model
{
    /** @use HasFactory<AnimalGroupFactory> */
    use HasFactory;

    /** @return HasMany<Animal, $this> */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }
}
