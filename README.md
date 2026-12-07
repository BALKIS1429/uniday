# UniDay

UniDay est une plateforme Laravel de gestion académique pour étudiants. Elle centralise les matières, devoirs, examens, chapitres, disponibilités, séances d’étude, progression et mode de concentration.

## Fonctionnalités

- Authentification web et API Sanctum
- Tableau de bord avec statistiques académiques réelles
- Gestion des matières, chapitres, devoirs et examens
- Planning intelligent basé sur les examens, chapitres, priorités et disponibilités
- Vues jour, semaine, mois et toutes les séances
- Mode Focus, défis et suivi de progression
- Recherche globale
- Préférences de notifications et paramètres du compte
- Isolation complète des données personnelles

## Technologies

- Laravel 13
- PHP 8.3+
- SQLite par défaut
- Blade
- Tailwind CSS 4
- Bootstrap 5
- Vite 8
- Laravel Sanctum
- PHPUnit 12

## Installation locale

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Sous Windows PowerShell, créez `.env` avec :

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Le projet utilise SQLite. Créez le fichier de base si nécessaire :

```powershell
New-Item -ItemType File database/database.sqlite -Force
```

## Configuration

Variables principales :

```dotenv
APP_NAME=UniDay
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

Vérifiez les migrations avant de démarrer :

```bash
php artisan migrate
php artisan route:list
```

## Tests

```bash
php artisan test --compact
```

Exécuter un groupe précis :

```bash
php artisan test --compact tests/Feature/Api
php artisan test --compact tests/Feature/DashboardPageControllerTest.php
```

## Build frontend

```bash
npm run dev
npm run build
```

## API

Les routes REST protégées utilisent Sanctum. Après inscription ou connexion, utilisez le token dans l’en-tête :

```http
Authorization: Bearer <token>
Accept: application/json
```

La documentation détaillée est disponible dans [docs/API.md](docs/API.md).

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [API](docs/API.md)
- [Base de données](docs/DATABASE.md)
- [Audit technique](docs/AUDIT.md)

## Sécurité

- Le fichier `.env` est exclu du dépôt.
- Les données sont filtrées par l’utilisateur authentifié.
- Les ressources liées sont vérifiées avant création ou modification.
- Les formulaires web utilisent la protection CSRF.
- Les limites de tentatives sont appliquées aux connexions et inscriptions.

## Dépôt

https://github.com/BALKIS1429/uniday
