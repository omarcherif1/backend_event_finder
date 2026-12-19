<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => static::$password ??= Hash::make('password'),
            'role'              => 'user',
            'is_active'         => true,
            'remember_token'    => Str::random(10),
        ];
    }

    /** Utilisateur standard (rôle user). */
    public function user(): static
    {
        return $this->state(['role' => 'user']);
    }

    /** Organisateur (peut créer des lieux et des événements). */
    public function organizer(): static
    {
        return $this->state(['role' => 'organizer']);
    }

    /** Administrateur (accès complet). */
    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }

    /** Email non vérifié. */
    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
