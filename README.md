# EventFinder API

Backend REST API pour la plateforme EventFinder — découverte et gestion d'événements géolocalisés.

## Stack technique

| Composant       | Technologie                          |
|-----------------|--------------------------------------|
| Framework       | Laravel 12 (PHP 8.2)                 |
| Base de données | PostgreSQL + PostGIS (géospatial)    |
| Cache / Queue   | Redis                                |
| Auth            | Laravel Sanctum + JWT (tymon/jwt)    |
| Queue dashboard | Laravel Horizon                      |
| Permissions     | Spatie Laravel Permission            |
| Images          | Intervention Image v3                |
| Notifications   | Firebase (FCM) via kreait/laravel-firebase |

## Prérequis

- PHP 8.2+
- PostgreSQL 14+ avec extension PostGIS
- Redis 6+
- Composer 2+

## Installation

```bash
# 1. Cloner le dépôt
git clone <repo-url> event_finder
cd event_finder

# 2. Installer les dépendances
composer install

# 3. Copier et configurer l'environnement
cp .env.example .env
php artisan key:generate

# 4. Activer PostGIS sur la base de données (une seule fois)
psql -U postgres -d eventfinder -f database/sql/enable_postgis.sql

# 5. Lancer les migrations
php artisan migrate

# 6. Générer le lien de stockage public
php artisan storage:link

# 7. Démarrer le serveur de développement
php artisan serve
```

## Configuration Firebase

Télécharge le fichier de credentials depuis la console Firebase :
`Paramètres du projet > Comptes de service > Générer une nouvelle clé privée`

Place le fichier JSON dans `storage/app/firebase-credentials.json` et vérifie que `.env` contient :

```
FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json
```

## Structure du projet

```
app/
└── Modules/                    # Architecture modulaire
    ├── Auth/                   # Authentification & autorisation
    │   ├── Controllers/
    │   ├── Services/
    │   ├── Requests/
    │   └── Resources/
    ├── Events/                 # Gestion des événements
    │   ├── Controllers/
    │   ├── Models/
    │   ├── Services/
    │   ├── Requests/
    │   └── Resources/
    ├── Places/                 # Lieux géolocalisés (PostGIS)
    │   ├── Controllers/
    │   ├── Models/
    │   ├── Services/
    │   ├── Requests/
    │   └── Resources/
    ├── Subscriptions/          # Abonnements aux événements
    │   ├── Controllers/
    │   ├── Models/
    │   ├── Services/
    │   ├── Requests/
    │   └── Resources/
    ├── Notifications/          # Notifications push (Firebase FCM)
    │   ├── Controllers/
    │   ├── Models/
    │   ├── Services/
    │   └── Jobs/
    ├── Analytics/              # Statistiques et rapports
    │   ├── Controllers/
    │   └── Services/
    └── Media/                  # Upload et gestion des médias
        ├── Controllers/
        ├── Services/
        └── Requests/

config/
├── sanctum.php                 # Config Sanctum (tokens API)
├── horizon.php                 # Config Horizon (queue dashboard)
└── permission.php              # Config Spatie Permission (RBAC)

database/
├── migrations/                 # Migrations Laravel
└── sql/
    └── enable_postgis.sql      # Script d'activation PostGIS
```

## Variables d'environnement clés

```env
APP_NAME=EventFinder
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_DATABASE=eventfinder
DB_USERNAME=postgres

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

FILESYSTEM_DISK=public

FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json
```

## Queue & Horizon

```bash
# Démarrer les workers en développement
php artisan queue:work

# Démarrer Horizon (Linux / WSL uniquement)
php artisan horizon

# Dashboard Horizon accessible à :
# http://localhost:8000/horizon
```

> **Note :** Horizon requiert les extensions PHP `pcntl` et `posix` (Linux/macOS). Sur Windows, utilise WSL2 ou `php artisan queue:work` directement.

## Licence

Projet privé — tous droits réservés.
