<?php

namespace App\Models;

use App\Modules\Users\Models\UserPreference;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'city',
        'is_active',
        'avatar',
        'fcm_token',
        'provider',
        'provider_id',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => 'string',
            'is_active'         => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Accesseurs
    // -------------------------------------------------------------------------

    /**
     * Retourne l'avatar encodé en Data URL (base64) prêt pour l'affichage.
     * Retourne null si aucun avatar n'est défini.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar
            ? 'data:image/jpeg;base64,' . $this->avatar
            : null;
    }

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    /**
     * Les lieux (bars, clubs, restaurants…) créés par cet utilisateur.
     */
    public function places(): HasMany
    {
        return $this->hasMany(\App\Modules\Places\Models\Place::class);
    }

    /**
     * Les abonnements de cet utilisateur (à des lieux ou types d'événements).
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(\App\Modules\Subscriptions\Models\Subscription::class);
    }

    /**
     * Les préférences de recherche et de notification de cet utilisateur.
     */
    public function preferences(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Filtre les utilisateurs ayant le rôle "organizer".
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrganizers($query)
    {
        return $query->where('role', 'organizer');
    }

    /**
     * Filtre les utilisateurs ayant le rôle "admin".
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAdmins($query)
    {
        return $query->where('role', 'admin');
    }
}
