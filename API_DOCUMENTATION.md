# EventFinder API — Documentation

**Base URL** : `http://localhost:8000/api`  
**Version** : v1 — préfixe `/api/v1/`  
**Format** : JSON  
**Auth** : Bearer token Sanctum (`Authorization: Bearer {token}`)

Toutes les réponses suivent ce format standard :
```json
{
  "success": true | false,
  "message": "...",
  "data":    { ... } | null,
  "errors":  { ... } | null
}
```

---

## Rate Limiting

| Limite              | Cible                         | Endpoints concernés                    |
|---------------------|-------------------------------|----------------------------------------|
| 60 req/min par IP   | Visiteurs non authentifiés    | Lectures publiques, register, login    |
| 120 req/min par user| Utilisateurs authentifiés     | Toutes les routes protégées par auth   |
| 30 req/min par user | Écritures organisateur        | POST/PUT/DELETE places et events       |

**Réponse 429**
```json
{ "success": false, "message": "Too Many Requests. Please slow down.", "data": null, "errors": null }
```

---

## Health Check

### GET /api/v1/health
Vérifie que l'API est disponible.

| Champ | Valeur |
|-------|--------|
| Auth  | Non |

**Réponse 200**
```json
{
  "success": true,
  "message": "EventFinder API is running.",
  "data": { "version": "1.0.0", "timestamp": "2024-01-01T12:00:00+00:00" },
  "errors": null
}
```

---

## Auth

### POST /api/v1/auth/register
Crée un compte utilisateur.

| Champ | Valeur |
|-------|--------|
| Auth  | Non |
| Throttle | 60/min par IP |

**Body**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "user"
}
```

**Réponse 201**
```json
{
  "success": true,
  "message": "Account created successfully.",
  "data": {
    "user": { "id": "uuid", "name": "John Doe", "email": "john@example.com", "role": "user", "avatar_url": null, "fcm_token": null, "created_at": "..." },
    "token": "1|abcdefg..."
  },
  "errors": null
}
```

---

### POST /api/v1/auth/login
Authentifie un utilisateur.

| Champ | Valeur |
|-------|--------|
| Auth  | Non |
| Throttle | 60/min par IP |

> **Compte désactivé** : si `is_active = false`, le login est refusé avec une réponse `401` :
> ```json
> { "success": false, "message": "Your account has been deactivated. Please contact support.", "data": null, "errors": null }
> ```

**Body**
```json
{ "email": "john@example.com", "password": "password123" }
```

**Réponse 200**
```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "user": { "id": "uuid", "name": "John Doe", "email": "john@example.com", "role": "user" },
    "token": "2|xyz..."
  },
  "errors": null
}
```

---

### POST /api/v1/auth/logout
Révoque le token actif.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

---

### POST /api/v1/auth/refresh
Génère un nouveau token (rotation).

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Réponse 200**
```json
{ "success": true, "message": "Token refreshed successfully.", "data": { "token": "3|new..." }, "errors": null }
```

---

### GET /api/v1/auth/me
Retourne le profil complet de l'utilisateur connecté.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

---

## Places (Lieux)

### GET /api/v1/places
Liste les lieux actifs avec filtres optionnels.

| Champ | Valeur |
|-------|--------|
| Auth  | Non |
| Throttle | 60/min par IP |

> **Moteur géospatial** : Les requêtes géographiques utilisent PostGIS (ST_DWithin + index GIST)
> pour des performances optimales à grande échelle. Le champ `distance` retourné est calculé
> en kilomètres via ST_Distance. Les coordonnées `lat`/`lng` restent les champs de référence
> pour la création/modification de lieux ; la colonne géométrique interne `geom` est gérée
> automatiquement et n'apparaît jamais dans les réponses API.

**Comportement selon les paramètres géographiques :**

| Cas | Tri |
|-----|-----|
| `lat` + `lng` fournis | Filtrage ST_DWithin (index GIST), tri par `ST_Distance` croissante. Colonne `distance` (km) disponible. |
| `lat` / `lng` absents | Tri par `created_at DESC`. Filtre `city` recommandé. |

**Query params**

| Param       | Type    | Requis | Description |
|-------------|---------|--------|-------------|
| lat         | float   | Non    | Latitude du point de référence |
| lng         | float   | Non    | Longitude du point de référence |
| radius      | float   | Non    | Rayon en km (défaut : 10, ignoré sans lat/lng) |
| type        | string  | Non    | bar, lounge, restaurant, boite_de_nuit, club, rooftop, autre |
| city        | string  | Non    | Filtre par ville (insensible à la casse) |
| is_verified | bool    | Non    | 1 = lieux vérifiés uniquement |

**Réponse 200**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "data": [
      { "id": "uuid", "name": "Le Rooftop", "type": "rooftop", "city": "Tunis", "lat": 36.8, "lng": 10.18, "distance": 0.45, "is_verified": true, "events_count": 3 }
    ],
    "current_page": 1, "last_page": 1, "per_page": 15, "total": 1
  }
}
```

> **Note** : La colonne `distance` n'est présente que si `lat` + `lng` sont fournis.

---

### GET /api/v1/places/{id}
Détail d'un lieu avec ses 5 prochains événements.

| Champ | Valeur |
|-------|--------|
| Auth  | Non (optionnel) |

> **Lieu inactif** : retourne `404` (et non `403`) si le lieu a `is_active = false` et que la requête n'est pas authentifiée avec les droits du propriétaire ou d'un admin. Ce comportement est intentionnel — ne pas révéler l'existence de la ressource.

---

### POST /api/v1/places
Crée un nouveau lieu. Réservé aux organisateurs.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (role: organizer \| admin) |
| Throttle | 30/min par user |

**Body**
```json
{
  "name": "Le Rooftop",
  "type": "rooftop",
  "description": "Bar panoramique...",
  "address": "12 Rue de la Paix",
  "city": "Tunis",
  "lat": 36.8190,
  "lng": 10.1658,
  "logo": "base64...",
  "cover": "base64..."
}
```

**Réponse 201** — même structure que GET /places/{id}

---

### PUT /api/v1/places/{id}
Met à jour un lieu. Tous les champs sont optionnels.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (propriétaire \| admin) |
| Throttle | 30/min par user |

---

### DELETE /api/v1/places/{id}
Supprime un lieu et ses événements (cascade).

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (propriétaire \| admin) |
| Throttle | 30/min par user |

---

### GET /api/v1/my/places
Lieux appartenant à l'organisateur connecté.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

---

## Events (Événements)

### GET /api/v1/events
Liste les événements publiés avec filtres.

| Champ | Valeur |
|-------|--------|
| Auth  | Non |
| Throttle | 60/min par IP |

**Comportement par défaut :** Sans filtre `date`, retourne uniquement les événements **à venir** (`start_at >= maintenant`). Fournir `date` annule ce comportement.

**Query params**

| Param     | Type    | Description |
|-----------|---------|-------------|
| lat / lng | float   | **Optionnel** — filtre les events des lieux dans le rayon |
| radius    | float   | Rayon km (défaut : 10, ignoré sans lat/lng) |
| type      | string  | techno, jazz, hip_hop, live, cocktail, soiree, concert, autre |
| date      | string  | today, tonight, tomorrow, weekend, YYYY-MM-DD |
| is_free   | bool    | 1 = gratuits uniquement |
| price_max | float   | Prix maximum |
| place_id  | uuid    | Événements d'un lieu précis |
| search    | string  | Recherche dans titre et description (insensible à la casse) |

---

### GET /api/v1/events/{id}
Détail complet d'un événement (incrémente `views_count` uniquement si publié).

| Champ | Valeur |
|-------|--------|
| Auth  | Non (optionnel) |

> **Événement non publié** : retourne `404` (et non `403`) si `is_published = false` et que la requête n'est pas authentifiée avec les droits du propriétaire du lieu ou d'un admin. `views_count` n'est pas incrémenté sur les brouillons.

---

### POST /api/v1/events
Crée un événement dans un lieu de l'organisateur.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |
| Throttle | 30/min par user |

**Body**
```json
{
  "place_id": "uuid",
  "title": "Soirée Techno",
  "type": "techno",
  "description": "Description...",
  "cover": "base64...",
  "start_at": "2024-06-15T22:00:00Z",
  "end_at": "2024-06-16T05:00:00Z",
  "price": 20.00,
  "is_free": false,
  "capacity": 200,
  "is_published": true,
  "tags": ["open-bar", "dress-code"]
}
```

> **Note** : Si `is_published: true` dès la création, une notification FCM est envoyée à tous les abonnés du lieu et du type d'événement.

---

### PUT /api/v1/events/{id}
Met à jour un événement.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (propriétaire du lieu \| admin) |
| Throttle | 30/min par user |

> **Note** : Si l'événement passe de `is_published: false` à `true`, les notifications sont envoyées au moment de la mise à jour.

---

### DELETE /api/v1/events/{id}
Supprime un événement et ses tags.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (propriétaire du lieu \| admin) |
| Throttle | 30/min par user |

---

### POST /api/v1/events/{id}/interested
Bascule l'intérêt de l'utilisateur pour cet événement (toggle).

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Réponse 200**
```json
{ "success": true, "message": "Interest updated.", "data": { "interested_count": 43 } }
```

---

### GET /api/v1/places/{id}/events
Événements publiés et à venir d'un lieu spécifique.

| Champ | Valeur |
|-------|--------|
| Auth  | Non |

---

### GET /api/v1/my/events
Événements de tous les lieux de l'organisateur connecté.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

---

## User Profile (Profil Utilisateur)

### GET /api/v1/users/{id}
Retourne le profil public d'un organisateur ou administrateur avec ses lieux actifs.

| Champ | Valeur |
|-------|--------|
| Auth  | Non |

> **Note** : Les profils `role = 'user'` ne sont pas accessibles — retourne `404`. Seuls les profils `organizer` et `admin` sont publics.

**Réponse 200**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "id": "uuid",
    "name": "John Doe",
    "role": "organizer",
    "city": "Tunis",
    "avatar_url": "data:image/jpeg;base64,...",
    "created_at": "2024-01-01T00:00:00.000000Z",
    "places": [
      { "id": "uuid", "name": "Le Rooftop", "type": "rooftop", "city": "Tunis", "is_verified": true, "events_count": 3 }
    ]
  }
}
```

**Réponse 404** — si l'utilisateur a `role = 'user'` ou n'existe pas
```json
{ "success": false, "message": "Organizer not found.", "data": null, "errors": null }
```

---

### PUT /api/v1/users/profile
Met à jour le profil de l'utilisateur connecté.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Body** (tous les champs optionnels)
```json
{
  "name": "Nouveau Nom",
  "city": "Sfax",
  "avatar": "base64..."
}
```

> **Note** : `avatar` accepte une image base64 (avec ou sans préfixe `data:image/...`). Elle est automatiquement compressée si > 250 KB.

**Réponse 200**
```json
{
  "success": true,
  "message": "Profile updated successfully.",
  "data": {
    "id": "uuid",
    "name": "Nouveau Nom",
    "email": "john@example.com",
    "city": "Sfax",
    "avatar_url": "data:image/jpeg;base64,..."
  }
}
```

---

### GET /api/v1/users/preferences
Retourne les préférences de l'utilisateur connecté (crée les préférences par défaut si absentes).

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Réponse 200**
```json
{
  "data": {
    "id": "uuid",
    "user_id": "uuid",
    "favorite_event_types": ["techno", "jazz"],
    "default_search_radius": 10,
    "default_transport_mode": "walking"
  }
}
```

---

### PUT /api/v1/users/preferences
Met à jour les préférences de l'utilisateur connecté.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Body** (tous les champs optionnels)
```json
{
  "favorite_event_types": ["techno", "jazz"],
  "default_search_radius": 15,
  "default_transport_mode": "driving"
}
```

| Champ | Valeurs valides |
|-------|----------------|
| default_transport_mode | walking, cycling, driving, transit |
| default_search_radius  | 1–100 (km) |

---

### PUT /api/v1/users/fcm-token
Met à jour le token Firebase Cloud Messaging.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Body**
```json
{ "fcm_token": "fXIBD9x7R..." }
```

---

## Subscriptions (Abonnements)

> **Important** : Les routes DELETE utilisent l'identifiant de la **ressource** (UUID du lieu ou libellé du type), pas l'ID de la ligne subscription.

### GET /api/v1/subscriptions
Retourne tous les abonnements de l'utilisateur.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Réponse 200**
```json
{
  "data": {
    "places": [
      { "subscription_id": "uuid", "place": { "id": "uuid", "name": "Le Rooftop", "type": "rooftop" }, "notify_new_event": true }
    ],
    "event_types": [
      { "subscription_id": "uuid", "event_type": "techno", "notify_new_event": true }
    ]
  }
}
```

---

### POST /api/v1/subscriptions/place/{place_id}
Abonne l'utilisateur à un lieu. Idempotent.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Body** (optionnel)
```json
{ "notify_new_event": true, "notify_reminder": true, "notify_proximity": false }
```

---

### DELETE /api/v1/subscriptions/place/{place_id}
Désabonne l'utilisateur d'un lieu.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

> `{place_id}` = UUID du **lieu**, pas l'ID de l'abonnement.

---

### POST /api/v1/subscriptions/type/{type}
Abonne l'utilisateur à un type d'événement.

Types valides : `techno`, `jazz`, `hip_hop`, `live`, `cocktail`, `soiree`, `concert`, `autre`

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

---

### DELETE /api/v1/subscriptions/type/{type}
Désabonne l'utilisateur d'un type d'événement.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

> `{type}` = libellé du type (ex : `techno`), pas l'ID de l'abonnement.

---

## Notifications

### GET /api/v1/notifications
Notifications de l'utilisateur connecté, paginées par 20.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

**Query params** : `type` (new_event, reminder, proximity, system)

**Réponse 200**
```json
{
  "data": {
    "data": [
      { "id": "uuid", "type": "new_event", "title": "Nouveau événement", "body": "...", "is_read": false, "sent_at": "..." }
    ]
  }
}
```

---

### POST /api/v1/notifications/read-all
Marque toutes les notifications non lues comme lues.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

---

### PATCH /api/v1/notifications/{id}/read
Marque une notification spécifique comme lue.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui |

---

## Admin

> Toutes les routes admin nécessitent `role: admin`.

### GET /api/v1/admin/places/pending
Liste les lieux actifs en attente de vérification (`is_verified = false`), paginés par 20.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (admin) |

---

### POST /api/v1/admin/places/{id}/verify
Marque un lieu comme vérifié (`is_verified = true`).

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (admin) |

---

### POST /api/v1/admin/places/{id}/unverify
Retire la vérification d'un lieu (`is_verified = false`).

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (admin) |

---

### GET /api/v1/admin/users
Liste tous les utilisateurs avec filtres.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (admin) |

**Query params**

| Param     | Description |
|-----------|-------------|
| role      | user \| organizer \| admin |
| is_active | 1 \| 0 |
| search    | Recherche dans name et email |

**Réponse 200** — liste paginée de 20 utilisateurs (id, name, email, role, city, is_active, created_at)

---

### PATCH /api/v1/admin/users/{id}/toggle-status
Active ou désactive un compte utilisateur.

| Champ | Valeur |
|-------|--------|
| Auth  | Oui (admin) |

> Ne peut pas être appliqué à un compte admin.

**Réponse 200**
```json
{ "success": true, "message": "User account deactivated successfully.", "data": { "is_active": false } }
```

---

## Codes d'erreur

| Code | Signification |
|------|--------------|
| 400  | Bad Request — paramètres invalides |
| 401  | Unauthorized — token manquant ou expiré |
| 403  | Forbidden — droits insuffisants |
| 404  | Not Found — ressource introuvable |
| 422  | Unprocessable Entity — erreur de validation |
| 429  | Too Many Requests — rate limit atteint |
| 500  | Internal Server Error |

**Format d'erreur de validation (422)**
```json
{
  "success": false,
  "message": "The given data was invalid.",
  "data": null,
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```
