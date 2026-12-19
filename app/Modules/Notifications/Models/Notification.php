<?php

namespace App\Modules\Notifications\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historique des notifications push envoyées via Firebase FCM.
 *
 * Distinct de la table Laravel database-notifications (Notifiable trait) :
 * cette table est dédiée au suivi des push notifications FCM de l'application.
 */
class Notification extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'type',     // 'new_event' | 'reminder' | 'proximity' | 'system'
        'title',
        'body',
        'data',     // JSON — payload additionnel (event_id, place_id, deep-link…)
        'read_at',
        'sent_at',
    ];

    protected $casts = [
        'data'    => 'array',
        'read_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    /**
     * Le destinataire de la notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Filtre les notifications non lues (read_at = null).
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /**
     * Filtre les notifications par type.
     *
     * @param  Builder  $query
     * @param  string   $type  'new_event' | 'reminder' | 'proximity' | 'system'
     * @return Builder
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    // -------------------------------------------------------------------------
    // Méthodes métier
    // -------------------------------------------------------------------------

    /**
     * Marque cette notification comme lue.
     *
     * Sans effet si elle est déjà lue.
     *
     * @return void
     */
    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }
}
