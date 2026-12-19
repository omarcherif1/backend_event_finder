<?php

namespace App\Modules\Events\Services;

use App\Models\User;
use App\Modules\Events\Models\Event;
use App\Modules\Notifications\Jobs\NotifyPlaceSubscribersJob;
use App\Modules\Places\Models\Place;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Intervention\Image\Laravel\Facades\Image;

class EventService
{
    private const IMAGE_QUALITY  = 75;
    private const IMAGE_MAX_WIDTH = 1200;
    private const IMAGE_MAX_BYTES = 512_000;

    // -------------------------------------------------------------------------
    // Lecture
    // -------------------------------------------------------------------------

    /**
     * Retourne une liste paginée d'événements publiés avec filtres optionnels.
     *
     * Filtres supportés :
     *  - lat, lng, radius  : OPTIONNEL — filtre les events dont le lieu est dans ce rayon (km).
     *                        Si absent, aucun filtre géographique n'est appliqué.
     *  - type              : type d'événement (techno, jazz, etc.)
     *  - date              : 'today' | 'tonight' | 'tomorrow' | 'weekend' | 'YYYY-MM-DD'
     *  - is_free           : boolean — événements gratuits uniquement
     *  - price_max         : decimal — prix maximum
     *  - place_id          : uuid — événements d'un lieu précis
     *  - search            : recherche full-text dans title et description (ilike)
     *
     * Comportement par défaut (sans filtre date) :
     *  Retourne uniquement les événements à venir (start_at >= now()).
     *  Si un filtre date est fourni, il prend le dessus sur ce comportement.
     *
     * La colonne `cover` (base64) n'est pas sélectionnée pour alléger les réponses liste.
     *
     * @param  array       $filters  Tableau de filtres issus du query string.
     * @param  User|null   $_user    Utilisateur authentifié (optionnel, pour personnalisation future).
     * @return LengthAwarePaginator<Event>
     */
    public function getEvents(array $filters, ?User $_user = null): LengthAwarePaginator
    {
        $query = Event::select(array_map(
            fn ($col) => "events.{$col}",
            Event::LIST_COLUMNS
        ))
            ->published()
            ->with(['place:id,name,city,lat,lng', 'tags'])
            ->orderBy('events.start_at');

        // Par défaut, afficher uniquement les événements à venir.
        // Si un filtre date est fourni, il remplace ce comportement.
        if (empty($filters['date'])) {
            $query->upcoming();
        }

        // Filtre géographique OPTIONNEL : événements dans le rayon autour d'un point
        if (!empty($filters['lat']) && !empty($filters['lng'])) {
            $radius = (float) ($filters['radius'] ?? 10);
            $nearbyPlaceIds = Place::getNearby(
                (float) $filters['lat'],
                (float) $filters['lng'],
                $radius
            )->active()->pluck('id');

            $query->whereIn('events.place_id', $nearbyPlaceIds);
        }

        // Filtre lieu précis
        if (!empty($filters['place_id'])) {
            $query->where('events.place_id', $filters['place_id']);
        }

        // Filtre type d'événement
        if (!empty($filters['type'])) {
            $query->byType($filters['type']);
        }

        // Filtre date
        if (!empty($filters['date'])) {
            $this->applyDateFilter($query, $filters['date']);
        }

        // Filtre gratuit
        if (isset($filters['is_free'])) {
            $query->where('is_free', filter_var($filters['is_free'], FILTER_VALIDATE_BOOLEAN));
        }

        // Filtre prix maximum
        if (!empty($filters['price_max'])) {
            $query->where('price', '<=', (float) $filters['price_max']);
        }

        // Recherche full-text (ilike = case-insensitive PostgreSQL)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('events.title', 'ilike', "%{$search}%")
                    ->orWhere('events.description', 'ilike', "%{$search}%");
            });
        }

        return $query->paginate(15);
    }

    /**
     * Retourne le détail complet d'un événement et incrémente son compteur de vues.
     *
     * Charge les relations place (avec logo/cover) et tags.
     * La colonne cover (base64) est incluse dans cette requête de détail.
     *
     * @param  string     $id    UUID de l'événement.
     * @param  User|null  $user  Utilisateur authentifié (optionnel).
     * @return Event
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException  Si introuvable.
     */
    public function getEventById(string $id, ?User $user = null): Event
    {
        $event = Event::with(['place', 'place.upcomingEvents', 'tags'])
            ->withCount('tags')
            ->findOrFail($id);

        $isOwner = $user && $event->place && $event->place->user_id === $user->id;
        $isAdmin = $user && $user->role === 'admin';

        // Retourne 404 (et non 403) pour ne pas révéler l'existence de l'event
        if (! $event->is_published && ! $isOwner && ! $isAdmin) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
        }

        // N'incrémente les vues que sur les events publics (ne pas fausser les stats brouillon)
        if ($event->is_published) {
            $event->incrementViews();
        }

        return $event;
    }

    /**
     * Retourne les événements publiés et à venir d'un lieu spécifique.
     *
     * @param  string  $placeId  UUID du lieu.
     * @return LengthAwarePaginator<Event>
     */
    public function getPlaceEvents(string $placeId): LengthAwarePaginator
    {
        return Event::select(array_map(fn ($col) => "events.{$col}", Event::LIST_COLUMNS))
            ->where('events.place_id', $placeId)
            ->published()
            ->upcoming()
            ->with('tags')
            ->orderBy('start_at')
            ->paginate(15);
    }

    /**
     * Retourne les événements de tous les lieux d'un organisateur.
     *
     * @param  User  $organizer  L'utilisateur authentifié.
     * @return LengthAwarePaginator<Event>
     */
    public function getOrganizerEvents(User $organizer): LengthAwarePaginator
    {
        $placeIds = $organizer->places()->pluck('id');

        return Event::select(array_map(fn ($col) => "events.{$col}", Event::LIST_COLUMNS))
            ->whereIn('events.place_id', $placeIds)
            ->with(['place:id,name,city', 'tags'])
            ->orderByDesc('events.start_at')
            ->paginate(15);
    }

    // -------------------------------------------------------------------------
    // Écriture
    // -------------------------------------------------------------------------

    /**
     * Crée un nouvel événement dans un lieu appartenant à l'organisateur.
     *
     * Vérifie que le place_id fourni appartient bien à l'organisateur (ou est admin),
     * compresse la cover si nécessaire, crée l'événement et attache les tags.
     * Si l'événement est publié dès la création, dispatche NotifyPlaceSubscribersJob.
     *
     * @param  array  $data       Données validées du StoreEventRequest.
     * @param  User   $organizer  L'utilisateur authentifié.
     * @return Event
     *
     * @throws AuthorizationException  Si le lieu n'appartient pas à l'organisateur.
     */
    public function createEvent(array $data, User $organizer): Event
    {
        $place = Place::findOrFail($data['place_id']);

        // La vérification de rôle est faite par EventPolicy::create() dans le controller.
        // On vérifie uniquement ici que le lieu appartient à cet organisateur spécifique.
        if ($organizer->role !== 'admin' && $place->user_id !== $organizer->id) {
            throw new AuthorizationException('You can only create events in your own places.');
        }

        if (!empty($data['cover'])) {
            $data['cover'] = $this->compressBase64Image($data['cover']);
        }

        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $event = Event::create($data);

        $this->syncTags($event, $tags);

        if ($event->is_published) {
            NotifyPlaceSubscribersJob::dispatch($event);
        }

        return $event->load(['place', 'tags']);
    }

    /**
     * Met à jour un événement existant.
     *
     * Vérifie les droits, recompresse la cover si modifiée, met à jour les champs
     * et synchronise les tags. Si l'événement passe de non-publié à publié,
     * dispatche NotifyPlaceSubscribersJob.
     *
     * @param  Event  $event  L'événement à modifier.
     * @param  array  $data   Données validées du UpdateEventRequest.
     * @param  User   $user   L'utilisateur authentifié.
     * @return Event
     *
     * @throws AuthorizationException  Si l'utilisateur n'a pas les droits.
     */
    public function updateEvent(Event $event, array $data, User $user): Event
    {
        $place = $event->place ?? $event->load('place')->place;

        if ($user->role !== 'admin' && $place?->user_id !== $user->id) {
            throw new AuthorizationException('You are not allowed to update this event.');
        }

        $wasPublished = $event->is_published;

        if (!empty($data['cover'])) {
            $data['cover'] = $this->compressBase64Image($data['cover']);
        }

        $tags = $data['tags'] ?? null;
        unset($data['tags']);

        $event->update($data);

        if ($tags !== null) {
            $this->syncTags($event, $tags);
        }

        // Notifier si l'event vient d'être publié
        if (!$wasPublished && $event->fresh()->is_published) {
            NotifyPlaceSubscribersJob::dispatch($event);
        }

        return $event->fresh()->load(['place', 'tags']);
    }

    /**
     * Supprime un événement et ses tags associés.
     *
     * Les tags sont supprimés en cascade (défini dans la migration).
     *
     * @param  Event  $event  L'événement à supprimer.
     * @param  User   $user   L'utilisateur authentifié.
     * @return void
     *
     * @throws AuthorizationException  Si l'utilisateur n'a pas les droits.
     */
    public function deleteEvent(Event $event, User $user): void
    {
        $place = $event->place ?? $event->load('place')->place;

        if ($user->role !== 'admin' && $place?->user_id !== $user->id) {
            throw new AuthorizationException('You are not allowed to delete this event.');
        }

        $event->delete();
    }

    /**
     * Bascule l'intérêt d'un utilisateur pour un événement.
     *
     * Utilise le cache (file) comme pseudo-pivot pour suivre l'état par utilisateur.
     * Avec Redis activé, ce mécanisme deviendra plus fiable.
     *
     * Note : pour une implémentation production-ready, ajouter une table
     * `user_event_interests` (user_id, event_id) avec contrainte unique.
     *
     * @param  Event  $event  L'événement ciblé.
     * @param  User   $user   L'utilisateur authentifié.
     * @return int  Le nouveau total de interested_count.
     */
    public function toggleInterested(Event $event, User $user): int
    {
        $cacheKey = "interested.event_{$event->id}.user_{$user->id}";

        if (Cache::has($cacheKey)) {
            Event::withoutTimestamps(fn () => $event->decrement('interested_count'));
            Cache::forget($cacheKey);
        } else {
            Event::withoutTimestamps(fn () => $event->increment('interested_count'));
            Cache::put($cacheKey, true, now()->addDays(30));
        }

        return (int) $event->fresh()->interested_count;
    }

    // -------------------------------------------------------------------------
    // Helpers privés
    // -------------------------------------------------------------------------

    /**
     * Applique un filtre de date à la requête selon le préset ou la date ISO fournis.
     *
     * Présets supportés : today, tonight (≥ 18h), tomorrow, weekend (sam & dim).
     * Sinon, interprète comme une date au format YYYY-MM-DD.
     *
     * @param  Builder  $query
     * @param  string   $date
     * @return void
     */
    private function applyDateFilter(Builder $query, string $date): void
    {
        match ($date) {
            'today'    => $query->whereDate('events.start_at', today()),
            'tonight'  => $query->whereDate('events.start_at', today())
                ->whereTime('events.start_at', '>=', '18:00:00'),
            'tomorrow' => $query->whereDate('events.start_at', today()->addDay()),
            'weekend'  => $query->where('events.start_at', '>=', now())
                // DOW PostgreSQL : 0 = Dimanche, 6 = Samedi
                ->whereRaw("EXTRACT(DOW FROM events.start_at)::int IN (0, 6)"),
            default    => $query->whereDate('events.start_at', $date),
        };
    }

    /**
     * Synchronise les tags d'un événement : supprime les anciens, crée les nouveaux.
     *
     * @param  Event         $event
     * @param  array<string> $tags
     * @return void
     */
    private function syncTags(Event $event, array $tags): void
    {
        $event->tags()->delete();

        if (!empty($tags)) {
            $event->tags()->createMany(
                array_map(fn ($tag) => ['tag' => mb_strtolower(trim($tag))], $tags)
            );
        }
    }

    /**
     * Compresse une image encodée en base64 si elle dépasse IMAGE_MAX_BYTES.
     *
     * @param  string  $base64  Base64 avec ou sans préfixe Data URL.
     * @return string           Base64 pur compressé.
     */
    private function compressBase64Image(string $base64): string
    {
        $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
        $binary = base64_decode($base64);

        if (strlen($binary) <= self::IMAGE_MAX_BYTES) {
            return $base64;
        }

        $image = Image::read($binary);

        if ($image->width() > self::IMAGE_MAX_WIDTH) {
            $image->scaleDown(width: self::IMAGE_MAX_WIDTH);
        }

        return base64_encode((string) $image->toJpeg(self::IMAGE_QUALITY));
    }
}
