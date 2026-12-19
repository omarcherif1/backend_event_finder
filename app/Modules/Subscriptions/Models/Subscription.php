<?php

namespace App\Modules\Subscriptions\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'subscribable_type',  // 'place' | 'event_type'
        'subscribable_id',    // uuid du lieu OU libellé du type ('techno', 'jazz'…)
        'notify_new_event',
        'notify_reminder',
        'notify_proximity',
    ];

    protected $casts = [
        'notify_new_event' => 'boolean',
        'notify_reminder'  => 'boolean',
        'notify_proximity' => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    /**
     * L'utilisateur titulaire de cet abonnement.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Filtre les abonnements à un lieu spécifique.
     *
     * @param  Builder  $query
     * @param  string   $placeId  UUID du lieu.
     * @return Builder
     */
    public function scopeForPlace(Builder $query, string $placeId): Builder
    {
        return $query->where('subscribable_type', 'place')
            ->where('subscribable_id', $placeId);
    }

    /**
     * Filtre les abonnements à un type d'événement spécifique.
     *
     * @param  Builder  $query
     * @param  string   $type  ex : 'techno', 'jazz'
     * @return Builder
     */
    public function scopeForEventType(Builder $query, string $type): Builder
    {
        return $query->where('subscribable_type', 'event_type')
            ->where('subscribable_id', $type);
    }

    // -------------------------------------------------------------------------
    // Méthodes statiques
    // -------------------------------------------------------------------------

    /**
     * Vérifie si un utilisateur est abonné à une entité donnée.
     *
     * @param  User    $user  L'utilisateur à vérifier.
     * @param  string  $type  'place' | 'event_type'
     * @param  string  $id    UUID du lieu ou libellé du type.
     * @return bool
     */
    public static function isSubscribed(User $user, string $type, string $id): bool
    {
        return static::where('user_id', $user->id)
            ->where('subscribable_type', $type)
            ->where('subscribable_id', $id)
            ->exists();
    }
}
