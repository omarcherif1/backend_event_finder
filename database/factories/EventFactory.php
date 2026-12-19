<?php

namespace Database\Factories;

use App\Modules\Events\Models\Event;
use App\Modules\Places\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $daysAhead = fake()->numberBetween(1, 30);
        $startAt   = now()->addDays($daysAhead)->setHour(fake()->numberBetween(18, 22))->setMinute(0);

        return [
            'place_id'         => Place::factory(),
            'title'            => fake()->sentence(fake()->numberBetween(2, 5)),
            'description'      => fake()->paragraph(),
            'type'             => fake()->randomElement(['techno', 'jazz', 'hip_hop', 'live', 'cocktail', 'soiree', 'concert', 'autre']),
            'start_at'         => $startAt,
            'end_at'           => (clone $startAt)->addHours(fake()->numberBetween(2, 6)),
            'price'            => fake()->randomFloat(2, 5, 50),
            'is_free'          => false,
            'capacity'         => fake()->numberBetween(50, 500),
            'is_published'     => true,
            'views_count'      => 0,
            'interested_count' => 0,
        ];
    }

    /** Événement gratuit. */
    public function free(): static
    {
        return $this->state(['is_free' => true, 'price' => 0]);
    }

    /** Événement en brouillon (non publié). */
    public function draft(): static
    {
        return $this->state(['is_published' => false]);
    }

    /** Événement démarrant aujourd'hui (pour les tests de filtre date). */
    public function today(): static
    {
        return $this->state([
            'start_at' => now()->addHours(2)->setMinute(0)->setSecond(0),
            'end_at'   => now()->addHours(6)->setMinute(0)->setSecond(0),
        ]);
    }

    /** Événement d'un type précis. */
    public function ofType(string $type): static
    {
        return $this->state(['type' => $type]);
    }
}
