<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\OrganizationBase;
use App\Models\Planet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationBase>
 */
class OrganizationBaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'planet_id' => Planet::factory(),
            'is_headquarters' => false,
            'headquarters_type' => null,
        ];
    }

    public function headquarters(): static
    {
        return $this->state(['is_headquarters' => true, 'headquarters_type' => 'main']);
    }
}
