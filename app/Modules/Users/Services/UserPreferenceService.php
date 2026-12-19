<?php

namespace App\Modules\Users\Services;

use App\Models\User;
use App\Modules\Users\Models\UserPreference;

class UserPreferenceService
{
    /**
     * Retourne les préférences d'un utilisateur, en les créant si elles n'existent pas encore.
     */
    public function getOrCreate(User $user): UserPreference
    {
        return UserPreference::firstOrCreate(
            ['user_id' => $user->id],
            [
                'favorite_event_types'   => [],
                'default_search_radius'  => 5,
                'default_transport_mode' => 'walking',
            ]
        );
    }

    /**
     * Met à jour les préférences d'un utilisateur (upsert).
     */
    public function update(User $user, array $data): UserPreference
    {
        $preferences = $this->getOrCreate($user);
        $preferences->update($data);

        return $preferences->fresh();
    }
}
