<?php

namespace App\Modules\Places\Services;

use App\Models\User;
use App\Modules\Places\Models\Place;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Intervention\Image\Laravel\Facades\Image;

class PlaceService
{
    /** Qualité JPEG appliquée lors de la compression (0–100). */
    private const IMAGE_QUALITY = 75;

    /** Largeur maximale des images en pixels avant redimensionnement. */
    private const IMAGE_MAX_WIDTH = 1200;

    /** Taille maximale d'un avatar/logo/cover en octets (500 KB). */
    private const IMAGE_MAX_BYTES = 512_000;

    // -------------------------------------------------------------------------
    // Lecture
    // -------------------------------------------------------------------------

    /**
     * Retourne la liste paginée des lieux actifs avec filtres optionnels.
     *
     * Deux modes selon la présence des coordonnées géographiques :
     *
     * MODE GÉO (lat + lng fournis) :
     *   - Utilise la formule Haversine pour trier par distance croissante.
     *   - La colonne virtuelle `distance` (km) est disponible dans PlaceResource.
     *   - radius par défaut : 10 km si non fourni.
     *
     * MODE SANS GÉO (lat ou lng absent) :
     *   - Retourne les lieux actifs triés par created_at DESC.
     *   - Filtrable par `city` si fourni.
     *   - Pas de colonne `distance` dans la réponse.
     *
     * Dans les deux cas, les colonnes `logo` et `cover` (base64 lourd) ne sont
     * pas sélectionnées — seuls logo_url/cover_url (accesseurs) sont exposés.
     *
     * @param  float|null  $lat     Latitude du point de référence (optionnel).
     * @param  float|null  $lng     Longitude du point de référence (optionnel).
     * @param  float|null  $radius  Rayon de recherche en km (optionnel, défaut 10).
     * @param  array{type?: string, city?: string, is_verified?: bool}  $filters
     * @return LengthAwarePaginator<Place>
     */
    public function getPlacesNearby(?float $lat, ?float $lng, ?float $radius, array $filters = []): LengthAwarePaginator
    {
        $commonFilters = function ($query) use ($filters) {
            $query->active()
                ->withCount('events')
                ->when($filters['type'] ?? null, fn ($q, $type) => $q->byType($type))
                ->when($filters['city'] ?? null, fn ($q, $city) => $q->byCity($city))
                ->when(
                    isset($filters['is_verified']),
                    fn ($q) => $q->where('is_verified', filter_var($filters['is_verified'], FILTER_VALIDATE_BOOLEAN))
                );
        };

        if ($lat !== null && $lng !== null) {
            // Mode géo : tri Haversine par distance croissante
            $query = Place::getNearby($lat, $lng, $radius ?? 10.0);
            $commonFilters($query);
        } else {
            // Mode sans géo : tri par date de création décroissante
            $query = Place::query();
            $commonFilters($query);
            $query->orderByDesc('created_at');
        }

        return $query->paginate(15);
    }

    /**
     * Retourne le détail complet d'un lieu avec son logo, sa couverture
     * et ses 5 prochains événements publiés.
     *
     * @param  string  $id  UUID du lieu.
     * @return Place
     *
     * @throws ModelNotFoundException  Si le lieu n'existe pas.
     */
    public function getPlaceById(string $id, ?User $user = null): Place
    {
        $place = Place::with([
            'upcomingEvents' => fn ($q) => $q->limit(5),
        ])
            ->withCount('events')
            ->findOrFail($id);

        $isOwner = $user && $place->user_id === $user->id;
        $isAdmin = $user && $user->role === 'admin';

        // Retourne 404 (et non 403) pour ne pas révéler l'existence du lieu inactif
        if (! $place->is_active && ! $isOwner && ! $isAdmin) {
            throw new ModelNotFoundException();
        }

        return $place;
    }

    /**
     * Crée un nouveau lieu pour un organisateur.
     *
     * Vérifie que l'utilisateur a le rôle 'organizer' ou 'admin',
     * puis compresse les images base64 si elles dépassent la taille maximale.
     *
     * @param  array  $data       Données validées du StorePlaceRequest.
     * @param  User   $organizer  L'utilisateur authentifié.
     * @return Place
     *
     * @throws AuthorizationException  Si l'utilisateur n'est pas organisateur.
     */
    public function createPlace(array $data, User $organizer): Place
    {
        if (! in_array($organizer->role, ['organizer', 'admin'])) {
            throw new AuthorizationException('Only organizers can create places.');
        }

        if (isset($data['logo'])) {
            $data['logo'] = $this->compressBase64Image($data['logo']);
        }

        if (isset($data['cover'])) {
            $data['cover'] = $this->compressBase64Image($data['cover']);
        }

        return $organizer->places()->create($data);
    }

    /**
     * Met à jour les données d'un lieu existant.
     *
     * Seuls le propriétaire et les admins peuvent effectuer cette opération.
     * Les images sont recompressées si elles ont été modifiées.
     *
     * @param  Place  $place  Le lieu à modifier.
     * @param  array  $data   Données validées du UpdatePlaceRequest.
     * @param  User   $user   L'utilisateur authentifié.
     * @return Place
     *
     * @throws AuthorizationException  Si l'utilisateur n'est pas propriétaire ni admin.
     */
    public function updatePlace(Place $place, array $data, User $user): Place
    {
        if ($user->role !== 'admin' && $place->user_id !== $user->id) {
            throw new AuthorizationException('You are not allowed to update this place.');
        }

        if (isset($data['logo'])) {
            $data['logo'] = $this->compressBase64Image($data['logo']);
        }

        if (isset($data['cover'])) {
            $data['cover'] = $this->compressBase64Image($data['cover']);
        }

        $place->update($data);

        return $place->fresh();
    }

    /**
     * Supprime un lieu.
     *
     * Seuls le propriétaire et les admins peuvent supprimer un lieu.
     * La suppression entraîne la suppression en cascade des événements associés
     * (définie dans la migration via onDelete('cascade')).
     *
     * @param  Place  $place  Le lieu à supprimer.
     * @param  User   $user   L'utilisateur authentifié.
     * @return void
     *
     * @throws AuthorizationException  Si l'utilisateur n'est pas propriétaire ni admin.
     */
    public function deletePlace(Place $place, User $user): void
    {
        if ($user->role !== 'admin' && $place->user_id !== $user->id) {
            throw new AuthorizationException('You are not allowed to delete this place.');
        }

        $place->delete();
    }

    /**
     * Retourne tous les lieux créés par un organisateur.
     *
     * Les colonnes logo et cover sont masquées pour alléger la réponse liste.
     *
     * @param  User  $organizer
     * @return Collection<int, Place>
     */
    public function getOrganizerPlaces(User $organizer): Collection
    {
        return $organizer->places()
            ->withCount('events')
            ->orderByDesc('created_at')
            ->get()
            ->makeHidden(['logo', 'cover']);
    }

    // -------------------------------------------------------------------------
    // Helpers privés
    // -------------------------------------------------------------------------

    /**
     * Compresse une image encodée en base64 via Intervention Image.
     *
     * Si l'image dépasse IMAGE_MAX_BYTES, elle est redimensionnée à IMAGE_MAX_WIDTH px
     * de large puis réencodée en JPEG avec IMAGE_QUALITY % de qualité.
     * Retourne toujours une chaîne base64 pure (sans préfixe Data URL).
     *
     * @param  string  $base64  Image encodée en base64 (avec ou sans préfixe data:...).
     * @return string           Image compressée encodée en base64.
     */
    private function compressBase64Image(string $base64): string
    {
        // Supprimer le préfixe Data URL si présent
        $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
        $binary = base64_decode($base64);

        // Pas de compression nécessaire si déjà sous la limite
        if (strlen($binary) <= self::IMAGE_MAX_BYTES) {
            return $base64;
        }

        $image = Image::read($binary);

        if ($image->width() > self::IMAGE_MAX_WIDTH) {
            $image->scaleDown(width: self::IMAGE_MAX_WIDTH);
        }

        $compressed = (string) $image->toJpeg(self::IMAGE_QUALITY);

        return base64_encode($compressed);
    }
}
