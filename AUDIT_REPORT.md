# AUDIT_REPORT.md — EventFinder API
**Date** : 2026-06-12  
**Auditeur** : Agent d'audit technique senior  
**Version auditée** : après corrections A1–A5, C1–C6, UserFactory fix  
**Commande exécutée** : `php artisan test`  

---

## 1. Résultats des tests

```
Tests:    69 passed (150 assertions)
Duration: 13.26s
```

**Répartition par suite :**

| Suite                     | Tests | Statut   |
|---------------------------|-------|----------|
| Unit\ExampleTest          | 1     | ✅ PASS  |
| Feature\AdminTest         | 13    | ✅ PASS  |
| Feature\AuthTest          | 10    | ✅ PASS  |
| Feature\EventTest         | 20    | ✅ PASS  |
| Feature\ExampleTest       | 1     | ✅ PASS  |
| Feature\PlaceTest         | 15    | ✅ PASS  |
| Feature\SubscriptionTest  | 9     | ✅ PASS  |
| **TOTAL**                 | **69**| **100 %**|

---

## 2. Vérification des régressions (corrections appliquées)

### A1 — Blocage à la connexion des comptes désactivés
**Fichier** : `app/Modules/Auth/Services/AuthService.php` lignes 60–63  
```php
if ($user->is_active === false) {
    Auth::logout();
    throw new AuthenticationException('Your account has been deactivated. Please contact support.');
}
```
**Statut** : ✅ Présent et fonctionnel  
**Test couvrant** : `AuthTest::test_inactive_user_cannot_login` → 401 ✅

    ---

### A2 — Révocation des tokens lors de la désactivation d'un compte
**Fichier** : `app/Modules/Admin/Controllers/AdminController.php` lignes 98–100  
```php
if (! $user->is_active) {
    $user->tokens()->delete();
}
```
**Statut** : ✅ Présent et fonctionnel  
**Test couvrant** : `AdminTest::test_deactivation_revokes_user_tokens` ✅

---

### A3 — Événements non publiés invisibles aux non-propriétaires
**Fichier** : `app/Modules/Events/Services/EventService.php` lignes 125–145  
```php
public function getEventById(string $id, ?User $user = null): Event
{
    $event = Event::with([...])->findOrFail($id);
    $isOwner = $user && $event->place && $event->place->user_id === $user->id;
    $isAdmin  = $user && $user->role === 'admin';
    if (! $event->is_published && ! $isOwner && ! $isAdmin) {
        throw new ModelNotFoundException(); // 404 au lieu de 403 (ne révèle pas l'existence)
    }
    if ($event->is_published) {
        $event->incrementViews(); // pas de comptage sur les brouillons
    }
    return $event;
}
```
**Statut** : ✅ Présent et fonctionnel  
**Tests couvrant** : `test_unpublished_event_returns_404_for_guest`, `test_unpublished_event_returns_404_for_regular_user`, `test_owner_can_view_own_unpublished_event`, `test_unpublished_event_does_not_increment_views` ✅

---

### A4 — Lieux inactifs invisibles aux non-propriétaires
**Fichier** : `app/Modules/Places/Services/PlaceService.php` lignes 88–105  
```php
public function getPlaceById(string $id, ?User $user = null): Place
{
    $place = Place::with([...])->withCount('events')->findOrFail($id);
    $isOwner = $user && $place->user_id === $user->id;
    $isAdmin  = $user && $user->role === 'admin';
    if (! $place->is_active && ! $isOwner && ! $isAdmin) {
        throw new ModelNotFoundException(); // 404 au lieu de 403
    }
    return $place;
}
```
**Statut** : ✅ Présent et fonctionnel  
**Tests couvrant** : `test_inactive_place_returns_404_for_guest`, `test_owner_can_view_own_inactive_place` ✅

---

### A5 — Profils publics limités aux organisateurs/admins
**Fichier** : `app/Modules/Users/Controllers/UserController.php` lignes 36–38  
```php
if ($user->role === 'user') {
    return $this->notFoundResponse('Organizer not found.');
}
```
**Statut** : ✅ Présent et fonctionnel  

---

### C1 — Filtre is_verified corrigé (filter_var)
**Fichier** : `app/Modules/Places/Services/PlaceService.php` lignes 59–62  
```php
->when(
    isset($filters['is_verified']),
    fn ($q) => $q->where('is_verified', filter_var($filters['is_verified'], FILTER_VALIDATE_BOOLEAN))
);
```
**Statut** : ✅ Présent et fonctionnel  
**Tests couvrant** : `test_is_verified_filter_returns_only_verified_places`, `test_is_verified_false_returns_unverified_places` ✅

---

### C2 — Validation start_at : after_or_equal:now pour les mises à jour
**Fichier** : `app/Modules/Events/Requests/UpdateEventRequest.php` ligne 26  
```php
'start_at' => ['sometimes', 'date', 'after_or_equal:now'],
```
**Statut** : ✅ Présent  
*(Note : StoreEventRequest garde `after:now` — intentionnel, la création exige une date strictement future.)*

---

### C3 — N+1 corrigé dans getUserSubscriptions
**Fichier** : `app/Modules/Subscriptions/Services/SubscriptionService.php` lignes 130–133  
```php
$places = Place::select(['id', 'name', 'type', 'city', 'logo'])
    ->whereIn('id', $placeSubs->pluck('subscribable_id'))
    ->get()
    ->keyBy('id');
```
**Statut** : ✅ Une seule requête SQL pour tous les lieux abonnés  

---

### C4 — default_search_radius aligné avec la migration (5 km)
**Fichier** : `app/Modules/Users/Services/UserPreferenceService.php` ligne 19  
```php
'default_search_radius' => 5,
```
**Migration** : `2026_06_12_000002_create_user_preferences_table.php` → `->default(5)` ✅  
**Statut** : ✅ Cohérent  

---

### C5 — EventPolicy::create() et authorize() dans EventController
**Fichier** : `app/Policies/EventPolicy.php` lignes 27–30  
```php
public function create(User $user): bool
{
    return $user->role === 'organizer' || $user->role === 'admin';
}
```
**Fichier** : `app/Modules/Events/Controllers/EventController.php` ligne 79  
```php
$this->authorize('create', Event::class);
```
**Statut** : ✅ Policy complète, authorize() appelée avant la logique métier  
**Tests couvrant** : `test_organizer_can_create_event_for_own_place`, `test_organizer_cannot_create_event_for_other_place`, `test_guest_cannot_create_event` ✅

---

### C6 — EnsureUserIsAdmin bloque les comptes désactivés
**Fichier** : `app/Http/Middleware/EnsureUserIsAdmin.php` ligne 29  
```php
if ($request->user()?->role !== 'admin' || ! $request->user()?->is_active) {
    return $this->forbiddenResponse('Admin access required.');
}
```
**Statut** : ✅ Vérifie rôle ET is_active  
**Tests couvrant** : `AdminTest` (13 tests, dont accès refusé user/organizer/guest) ✅

---

### UserFactory — is_active par défaut
**Fichier** : `database/factories/UserFactory.php` ligne 25  
```php
'is_active' => true,
```
**Statut** : ✅ Présent — corrige le bug d'interaction avec C6 (10 tests AdminTest en 403 sans ce fix)  

---

## 3. Problèmes restants non corrigés

### 3.1 Majeurs

---

#### M1 — compressBase64Image() dupliquée dans 3 fichiers
**Sévérité** : Majeure | **Priorité** : Haute avant v1  

| Fichier | Méthode | Limite bytes |
|---------|---------|--------------|
| `app/Modules/Places/Services/PlaceService.php:221` | `compressBase64Image()` | 512 000 (500 KB) |
| `app/Modules/Events/Services/EventService.php:373` | `compressBase64Image()` | 512 000 (500 KB) |
| `app/Modules/Users/Controllers/UserController.php:112` | `compressAvatar()` | 256 000 (250 KB) |

La logique est identique à 95 % (strip data URL, decode, check size, scaleDown, toJpeg). Un bug corrigé dans l'un devra être corrigé dans les deux autres manuellement.

**Fix recommandé** : Extraire dans un `App\Services\ImageCompressor` injectable avec une limite configurable.

---

#### M2 — Double autorisation service + policy
**Sévérité** : Majeure | **Priorité** : Moyenne  

`PlaceService::createPlace()` (ligne 121) re-vérifie `in_array($organizer->role, ['organizer', 'admin'])` alors que `PlacePolicy::create()` est déjà appelée via `$this->authorize('create', Place::class)` dans le contrôleur.

`PlaceService::updatePlace()` (ligne 151) et `deletePlace()` (ligne 183) re-vérifient ownership/admin alors que `PlacePolicy::update()` / `delete()` sont déjà appelées.

Même pattern dans `EventService::updateEvent()` (ligne 244) et `deleteEvent()` (ligne 286).

**Conséquences** : Si la policy évolue, les vérifications dans le service peuvent diverger silencieusement.

**Fix recommandé** : Supprimer les vérifications redondantes dans les services — faire confiance à la couche policy.

---

#### M3 — SubscriptionController : validation inline au lieu de FormRequest
**Sévérité** : Majeure | **Priorité** : Moyenne  

`subscribeToPlace()` (ligne 47) et `subscribeToType()` (ligne 99) utilisent `$request->validate([...])` inline :

```php
$options = $request->validate([
    'notify_new_event' => ['sometimes', 'boolean'],
    'notify_reminder'  => ['sometimes', 'boolean'],
    'notify_proximity' => ['sometimes', 'boolean'],
]);
```

**Conséquences** : Validation non testable unitairement, incohérence avec le reste du projet.

**Fix recommandé** : Créer `App\Modules\Subscriptions\Requests\UpdateSubscriptionRequest`.

---

#### M4 — getOrganizerPlaces() retourne une Collection non paginée
**Sévérité** : Majeure | **Priorité** : Haute avant v1  

`PlaceService::getOrganizerPlaces()` (ligne 198) retourne `Collection<Place>` sans pagination. Pour un organisateur avec de nombreux lieux, toute la collection est chargée en mémoire.

La réponse `GET /api/v1/my/places` n'a pas de métadonnées de pagination (`total`, `per_page`, `current_page`), contrairement à tous les autres endpoints de liste.

**Contraste** : `getOrganizerEvents()` (EventService ligne 170) retourne bien un `LengthAwarePaginator`.

**Fix recommandé** : Remplacer `.get()` par `.paginate(15)` dans `getOrganizerPlaces()`, adapter PlaceController::myPlaces() comme myEvents().

---

#### M5 — Pas de validation de taille sur les champs base64
**Sévérité** : Majeure | **Priorité** : Haute avant v1  

Les règles de validation pour `cover`, `logo` (StorePlaceRequest, UpdatePlaceRequest) et `cover` (StoreEventRequest, UpdateEventRequest) acceptent n'importe quelle string sans limite :

```php
'cover' => ['nullable', 'string'],  // base64 - aucune limite de taille
'logo'  => ['nullable', 'string'],  // base64 - aucune limite de taille
```

Un client peut envoyer une image base64 de plusieurs dizaines de MB, saturant la mémoire PHP et les colonnes TEXT de la base de données.

**Fix recommandé** : Ajouter `max:2000000` sur les champs base64 (≈ 1.5 MB encodé ≈ 1.1 MB image brute). Ou créer une règle `Base64MaxSize`.

---

### 3.2 Mineurs / Dette technique

---

#### m1 — toggleInterested() : cache fichier fragile
**Fichier** : `app/Modules/Events/Services/EventService.php` lignes 306–318  

Le suivi de l'état "intéressé" utilise le cache (driver `file` par défaut). Ce cache est volatile : il disparaît lors d'un `php artisan cache:clear`, d'un redémarrage serveur, ou dans un environnement multi-serveurs.

**Impact** : Un utilisateur peut incrémenter `interested_count` plusieurs fois après un reset du cache.

**Fix recommandé (long terme)** : Table `user_event_interests (user_id, event_id, UNIQUE)`. En attendant : documenter la limitation.

---

#### m2 — Pagination offset au lieu de cursor-based
**Sévérité** : Mineure | **Contexte** : recommandation pour appli mobile  

Tous les endpoints de liste utilisent `LengthAwarePaginator` (offset-based). Pour une appli mobile avec scroll infini, la pagination par curseur évite les doublons lors d'insertions entre deux pages.

**Endpoints concernés** : `/events`, `/places`, `/my/events`, `/notifications`, `/admin/users`, `/admin/places/pending`.

**Fix recommandé** : Évaluer `cursorPaginate(15)` pour les endpoints à fort volume mobile.

---

#### m3 — Notifications reminder et proximity jamais déclenchées
**Sévérité** : Mineure | **Priorité** : Post-v1  

La table `subscriptions` stocke `notify_reminder` et `notify_proximity`, mais :
- Aucun scheduler dans `routes/console.php` pour envoyer des rappels avant un événement.
- Aucun système de géolocalisation en temps réel pour la proximité.

Ces colonnes sont **stockées mais non exploitées** : silently ignored.

**Recommandation** : Documenter que reminder/proximity sont prévus pour la v2, ou implémenter un job schedulé minimal pour les rappels J-1.

---

#### m4 — AdminController::pendingPlaces() sans PlaceResource
**Fichier** : `app/Modules/Admin/Controllers/AdminController.php` ligne 28  

```php
return $this->successResponse($places); // paginator brut, sans Resource
```

Les autres endpoints wrappent via `PlaceResource::collection(...)`. Ici, des champs comme `logo_url` (accesseur calculé) ne seront pas inclus, et des champs bruts internes pourraient être exposés.

**Fix recommandé** :
```php
return $this->successResponse(PlaceResource::collection($places)->response()->getData(true));
```

---

#### m5 — handleOAuthLogin() : code mort (aucune route)
**Fichier** : `app/Modules/Auth/Services/AuthService.php` lignes 125–166  

La méthode `handleOAuthLogin()` est complète mais aucune route API ne l'appelle. Pas un bug — prévu pour la phase frontend — mais du code non couvert par les tests qui peut diverger.

---

#### m6 — Couverture de tests incomplète
**Sévérité** : Mineure  

Modules sans tests Feature dédiés :

| Module | Endpoints non testés |
|--------|---------------------|
| Users | `PUT /users/profile`, `GET /users/preferences`, `PUT /users/preferences`, `GET /users/{id}` |
| Notifications | `GET /notifications`, `POST /notifications/read-all`, `PATCH /notifications/{id}/read` |

---

## 4. Scores par module

| Module | Score | Changement | Détail |
|--------|-------|-----------|--------|
| Auth | 95/100 | +15 | A1 ✅, m5 handleOAuthLogin non routé |
| Places | 82/100 | +12 | A4 ✅, C1 ✅, M2 double auth, M4 myPlaces non paginé, M5 no size validation |
| Events | 83/100 | +13 | A3 ✅, C2 ✅, C5 ✅, M1 duplication image, M5 no size validation, m1 cache fragile |
| Subscriptions | 90/100 | +10 | C3 ✅, M3 inline validation |
| Notifications | 75/100 | +5 | m3 reminder/proximity non déclenchés, m4 sans Resource, m6 pas de tests |
| Users | 85/100 | +10 | A5 ✅, C4 ✅, M1 duplication avatar, m6 pas de tests |
| Admin | 92/100 | +22 | A2 ✅, C6 ✅, m4 pendingPlaces sans Resource |
| Transverse | 88/100 | +8 | M1 duplication cross-module, m2 pagination offset |

**Score global : 86/100** *(+11 points vs audit initial à 75/100)*

---

## 5. Prêt pour la phase frontend

| Critère | Statut | Note |
|---------|--------|------|
| Tous les endpoints répondent | ✅ | 156 lignes routes/api.php complètes |
| Format de réponse uniforme (ApiResponse) | ✅ | success/message/data/errors |
| Authentification Sanctum fonctionnelle | ✅ | token bearer, révocation, refresh |
| Gestion des erreurs 401/403/404/422 | ✅ | ForceJsonResponse + handlers |
| Rate limiting configuré | ✅ | api-guest:60, api-auth:120, api-organizer-write:30 |
| Filtres géographiques (PostGIS/Haversine) | ✅ | colonne geom + index GIST |
| Push notifications (FCM) | ✅ | FcmNotificationJob sur queue 'notifications' |
| Pagination des listes publiques | ✅ | LengthAwarePaginator 15/page |
| Pagination myPlaces | ❌ | Collection non paginée (M4) — à corriger |
| Contrôle d'accès (policy + middleware) | ✅ | PlacePolicy, EventPolicy, EnsureUserIsAdmin |
| Validation de la taille des images | ❌ | Aucune limite sur base64 (M5) — à corriger |
| Reminder/proximity notifications | ❌ | Non implémentées (m3) — prévu v2 |

**Recommandation avant ouverture frontend** : corriger M4 (pagination myPlaces) et M5 (taille base64) en priorité absolue.

---

## 6. Plan d'action

### Bloquants avant v1

| Ref | Fichier(s) | Action |
|-----|-----------|--------|
| M4 | `PlaceService.php:198`, `PlaceController.php:152` | `get()` → `paginate(15)`, adapter myPlaces() |
| M5 | `StorePlaceRequest`, `UpdatePlaceRequest`, `StoreEventRequest`, `UpdateEventRequest` | Ajouter `max:2000000` sur les champs `cover`/`logo` |

### Souhaitables avant v1

| Ref | Fichier(s) | Action |
|-----|-----------|--------|
| M1 | PlaceService, EventService, UserController | Extraire `ImageCompressor` service injectable |
| M2 | PlaceService, EventService | Supprimer les vérifications redondantes post-policy |
| M3 | SubscriptionController | Créer `UpdateSubscriptionRequest` |
| m4 | AdminController | Wrapper `pendingPlaces` via PlaceResource |

### Post-v1 (dette technique)

| Ref | Priorité | Action |
|-----|---------|--------|
| m1 | Haute | Table `user_event_interests` pour remplacer le cache fichier |
| m6 | Moyenne | Ajouter UserTest + NotificationTest |
| m3 | Moyenne | Implémenter scheduler pour notifications reminder (J-1) |
| m2 | Basse | Évaluer cursor pagination pour scroll infini mobile |

---

*Rapport généré le 2026-06-12. Tests exécutés : `php artisan test` → **69/69 ✅***
