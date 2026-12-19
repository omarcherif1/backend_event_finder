<?php

namespace App\Modules\Places\Models;

use Database\Factories\PlaceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Place extends Model
{
    use HasFactory, HasUuids;

    protected static function newFactory(): Factory
    {
        return PlaceFactory::new();
    }

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'description',
        'address',
        'city',
        'lat',
        'lng',
        'logo',
        'cover',
        'is_active',
        'is_verified',
    ];

    /**
     * geom : colonne geography(Point, 4326) maintenue automatiquement par le hook saved().
     * Elle est masquée des réponses JSON car c'est un binaire PostGIS inutilisable côté client.
     * Ne jamais la manipuler directement via Eloquent — toujours passer par lat/lng.
     */
    protected $hidden = ['geom'];

    protected $casts = [
        'is_active'   => 'boolean',
        'is_verified' => 'boolean',
        'lat'         => 'float',
        'lng'         => 'float',
    ];

    // -------------------------------------------------------------------------
    // Boot
    // -------------------------------------------------------------------------

    protected static function boot(): void
    {
        parent::boot();

        // Synchronise la colonne geom (PostGIS) à chaque création ou modification
        // de lat/lng via Eloquent. Les insertions directes (DB::table) nécessitent
        // une mise à jour manuelle ou la migration de backfill.
        static::saved(function (Place $place): void {
            if (($place->wasChanged(['lat', 'lng']) || $place->wasRecentlyCreated)
                && $place->lat !== null
                && $place->lng !== null
            ) {
                DB::statement(
                    "UPDATE places SET geom = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?",
                    [$place->lng, $place->lat, $place->id]
                );
            }
        });
    }

    // -------------------------------------------------------------------------
    // Accesseurs
    // -------------------------------------------------------------------------

    /**
     * Retourne le logo encodé en Data URL (base64) prêt pour l'affichage img src.
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo
            ? 'data:image/jpeg;base64,' . $this->logo
            : null;
    }

    /**
     * Retourne la photo de couverture encodée en Data URL.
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
     * L'organisateur propriétaire du lieu.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Les événements organisés dans ce lieu.
     */
    public function events(): HasMany
    {
        return $this->hasMany(\App\Modules\Events\Models\Event::class);
    }

    /**
     * Les événements à venir dans ce lieu (start_at > now, publiés).
     */
    public function upcomingEvents(): HasMany
    {
        return $this->hasMany(\App\Modules\Events\Models\Event::class)
            ->where('start_at', '>', now())
            ->where('is_published', true)
            ->orderBy('start_at');
    }

    /**
     * Les abonnements utilisateurs rattachés à ce lieu.
     */
    public function subscribers(): HasMany
    {
        return $this->hasMany(
            \App\Modules\Subscriptions\Models\Subscription::class,
            'subscribable_id'
        )->where('subscribable_type', 'place');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Filtre les lieux actifs (is_active = true).
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Filtre les lieux vérifiés par l'administration.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    /**
     * Filtre les lieux par type d'établissement.
     *
     * @param  Builder  $query
     * @param  string   $type  ex : 'bar', 'lounge', 'club'
     * @return Builder
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Filtre les lieux par ville.
     *
     * @param  Builder  $query
     * @param  string   $city  ex : 'Tunis', 'Sfax'
     * @return Builder
     */
    public function scopeByCity(Builder $query, string $city): Builder
    {
        return $query->where('city', $city);
    }

    // -------------------------------------------------------------------------
    // Requêtes géospatiales
    // -------------------------------------------------------------------------

    /**
     * Retourne un query builder filtrant les lieux dans un rayon donné via PostGIS.
     *
     * Utilise ST_DWithin sur la colonne `geom` (index GIST) pour le filtrage performant,
     * puis ST_Distance pour calculer la distance précise en kilomètres.
     * La colonne virtuelle `distance` (km) est disponible sur chaque résultat.
     *
     * Convention PostGIS : ST_MakePoint(lng, lat) — longitude en premier (axe x).
     * ST_DWithin sur geography travaille en mètres → radiusKm * 1000.
     *
     * @param  float  $lat       Latitude du point de référence (degrés WGS84).
     * @param  float  $lng       Longitude du point de référence (degrés WGS84).
     * @param  float  $radiusKm  Rayon de recherche en kilomètres.
     * @return Builder
     */
    public static function getNearby(float $lat, float $lng, float $radiusKm): Builder
    {
        return static::query()
            ->select('places.*')
            ->selectRaw(
                'ST_Distance(geom, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) / 1000 AS distance',
                [$lng, $lat]
            )
            ->whereRaw(
                'ST_DWithin(geom, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                [$lng, $lat, $radiusKm * 1000]
            )
            ->orderByRaw('distance ASC');
    }
}
