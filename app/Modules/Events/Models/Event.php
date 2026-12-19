<?php

namespace App\Modules\Events\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory, HasUuids;

    protected static function newFactory(): Factory
    {
        return EventFactory::new();
    }

    /**
     * Colonnes sûres pour les listes (sans cover base64 lourd).
     * Utilisées par EventService::getEvents() pour alléger les réponses paginées.
     */
    public const LIST_COLUMNS = [
        'id', 'place_id', 'title', 'type', 'start_at', 'end_at',
        'price', 'is_free', 'capacity', 'is_published',
        'views_count', 'interested_count', 'created_at', 'updated_at',
    ];

    protected $fillable = [
        'place_id',
        'title',
        'description',
        'type',
        'cover',
        'start_at',
        'end_at',
        'price',
        'is_free',
        'capacity',
        'is_published',
        'views_count',
        'interested_count',
    ];

    protected $casts = [
        'start_at'        => 'datetime',
        'end_at'          => 'datetime',
        'price'           => 'float',
        'is_free'         => 'boolean',
        'is_published'    => 'boolean',
        'views_count'     => 'integer',
        'interested_count'=> 'integer',
    ];

    // -------------------------------------------------------------------------
    // Accesseurs
    // -------------------------------------------------------------------------

    /**
     * Retourne la couverture de l'événement en Data URL base64.
     */
    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover
            ? 'data:image/jpeg;base64,' . $this->cover
            : null;
    }

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    /**
     * Le lieu où se déroule l'événement.
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Places\Models\Place::class);
    }

    /**
     * Les tags libres associés à cet événement.
     */
    public function tags(): HasMany
    {
        return $this->hasMany(EventTag::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Filtre les événements publiés (is_published = true).
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Filtre les événements à venir (start_at > now).
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('start_at', '>', now());
    }

    /**
     * Filtre les événements démarrant aujourd'hui.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('start_at', today());
    }

    /**
     * Filtre les événements par type musical ou thématique.
     *
     * @param  Builder  $query
     * @param  string   $type  ex : 'techno', 'jazz', 'concert'
     * @return Builder
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Filtre les événements par fourchette de prix.
     *
     * @param  Builder    $query
     * @param  float|null $min  Prix minimum (inclusif).
     * @param  float|null $max  Prix maximum (inclusif).
     * @return Builder
     */
    public function scopeInPriceRange(Builder $query, ?float $min, ?float $max): Builder
    {
        if ($min !== null) {
            $query->where('price', '>=', $min);
        }
        if ($max !== null) {
            $query->where('price', '<=', $max);
        }

        return $query;
    }

    // -------------------------------------------------------------------------
    // Méthodes métier
    // -------------------------------------------------------------------------

    /**
     * Incrémente le compteur de vues sans modifier updated_at.
     *
     * Utilise withoutTimestamps() pour éviter de remonter l'événement dans les
     * tris chronologiques à chaque consultation.
     *
     * @return void
     */
    public function incrementViews(): void
    {
        static::withoutTimestamps(fn () => $this->increment('views_count'));
    }
}
