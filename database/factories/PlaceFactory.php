<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Places\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    protected $model = Place::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory()->organizer(),
            'name'        => fake()->company() . ' ' . fake()->randomElement(['Bar', 'Lounge', 'Club', 'Rooftop']),
            'type'        => fake()->randomElement(['bar', 'lounge', 'restaurant', 'boite_de_nuit', 'club', 'rooftop', 'autre']),
            'description' => fake()->paragraph(),
            'address'     => fake()->streetAddress(),
            'city'        => 'Paris',
            // Coordonnées aléatoires dans le périmètre de Paris (±0.05°)
            'lat'         => fake()->randomFloat(7, 48.815, 48.902),
            'lng'         => fake()->randomFloat(7, 2.225, 2.470),
            'is_active'   => true,
            'is_verified' => false,
        ];
    }

    /** Lieu actif et vérifié. */
    public function verified(): static
    {
        return $this->state(['is_verified' => true]);
    }

    /** Lieu inactif. */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
