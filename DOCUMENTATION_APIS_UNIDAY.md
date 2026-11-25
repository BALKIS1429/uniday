# Documentation pédagogique des APIs utilisées dans UniDay

## 1. Vue d’ensemble

UniDay utilise deux catégories d’API :

- **Les APIs REST internes** sont fournies par le serveur Laravel de UniDay. Elles utilisent les routes présentes dans `routes/api.php`.
- **L’API externe Open-Meteo** est appelée depuis Laravel par `Illuminate\Support\Facades\Http`. Le navigateur ne communique pas directement avec Open-Meteo.

## 2. Différence entre REST, Fetch API et API externe

- **REST** est une architecture HTTP utilisée pour exposer des ressources comme les matières, les devoirs et les séances d’étude.
- **Fetch API** est une API JavaScript exécutée dans le navigateur. Dans UniDay, elle envoie les requêtes vers les routes `/api/...`.
- **API externe** est un service hébergé ailleurs. UniDay appelle Open-Meteo depuis le serveur Laravel.
- **Laravel HTTP Client** est utilisé côté PHP avec `Http::get(...)` pour appeler Open-Meteo.
- **SQLite/Eloquent** conserve les données internes. Open-Meteo ne lit ni n’écrit dans cette base.

Dans UniDay :

1. JavaScript utilise `fetch(...)` via `requestApi(...)`.
2. Laravel reçoit la requête REST.
3. Un contrôleur valide les données et interroge Eloquent.
4. Eloquent lit ou écrit les données SQLite.
5. Laravel renvoie du JSON.
6. JavaScript traite le JSON et met à jour la page.

## 3. Convention commune des requêtes JavaScript

Toutes les fonctions internes utilisent cette base :

- Fichier : `resources/js/app.js`
- Fonction : `requestApi(url, options = {})`
- Header : `Accept: application/json`
- Header avec corps JSON : `Content-Type: application/json`
- Authentification navigateur : cookie de session avec `credentials: 'same-origin'`
- Protection des mutations : `X-CSRF-TOKEN`
- Le jeton CSRF est lu dans `resources/views/layouts/app.blade.php` avec :
  `<meta name="csrf-token" content="{{ csrf_token() }}">`

Authentification utilisée par les interfaces navigateur :

- Les pages Blade utilisent l’authentification de session Laravel.
- Les routes `/api/...` sont protégées par `auth:sanctum`.
- Le Fetch API conserve la session avec `credentials: 'same-origin'`.
- Les mutations non GET utilisent `X-CSRF-TOKEN`.

La même API peut aussi être appelée avec un jeton Sanctum Bearer pour les clients externes.

## 4. API interne d’inscription

### Provenance

- API REST interne Laravel.
- Route configurée dans `routes/api.php`.

### Rôle

Crée un compte étudiant.

### Endpoint

- `POST /api/register`

### Paramètres

Corps JSON :

| Paramètre | Type | Obligatoire | Règle |
|---|---|---|---|
| `name` | chaîne | Oui | 1 à 255 caractères |
| `email` | chaîne | Oui | email valide, unique |
| `password` | chaîne | Oui | 8 à 255 caractères |

Headers :

- `Accept: application/json`
- `Content-Type: application/json`

### Exemple réel de requête

Exemple vérifié dans `tests/Feature/Api/AuthApiTest.php` :

```http
POST /api/register
Accept: application/json
Content-Type: application/json

{
  "name": "Nour",
  "email": "nour@example.com",
  "password": "secret123"
}
```

### Exemple de réponse 201

```json
{
  "data": {
    "id": 1,
    "name": "Nour",
    "email": "nour@example.com"
  }
}
```

Le mot de passe et le jeton ne sont pas renvoyés.

### Traitement

- Contrôleur : `app/Http/Controllers/Api/AuthController.php`
- Validation : `app/Http/Requests/Api/RegisterRequest.php`
- Format utilisateur : `app/Http/Resources/UserResource.php`
- Base de données : Eloquent crée l’utilisateur dans la table `users`.

### Utilisation JavaScript

Cette API existe dans le backend mais n’est pas appelée avec Fetch dans `resources/js/app.js`. L’inscription du navigateur utilise actuellement la route Blade `POST /register`, traitée par `app/Http/Controllers/Auth/SessionAuthController.php`.

### État

- Implémentée : oui
- Testée : oui
- Consommée par Fetch dans l’interface : non

## 5. API interne de connexion

### Provenance

- API REST interne Laravel.
- Route configurée dans `routes/api.php`.

### Rôle

Vérifie les identifiants et crée un jeton Sanctum.

### Endpoint

- `POST /api/login`

### Paramètres

| Paramètre | Type | Obligatoire |
|---|---|---|
| `email` | chaîne email | Oui |
| `password` | chaîne | Oui |

### Exemple réel de requête

Exemple vérifié dans `tests/Feature/Api/AuthApiTest.php` :

```http
POST /api/login
Accept: application/json
Content-Type: application/json

{
  "email": "nour@example.com",
  "password": "secret123"
}
```

### Exemple de réponse 200

```json
{
  "data": {
    "user": {
      "id": 1,
      "name": "Nour",
      "email": "nour@example.com"
    },
    "token": "plain-text-sanctum-token"
  }
}
```

Si les identifiants sont incorrects :

```json
{
  "message": "Les identifiants sont incorrects."
}
```

Code HTTP : `401`.

### Traitement

- Contrôleur : `app/Http/Controllers/Api/AuthController.php`
- Validation : `app/Http/Requests/Api/LoginRequest.php`
- Vérification du mot de passe : `Hash::check(...)`
- Création du jeton : `createToken('uniday-api')`
- Table : `users` et `personal_access_tokens`

### Utilisation JavaScript

Cette API existe dans le backend mais n’est pas appelée par Fetch dans `resources/js/app.js`. La connexion navigateur utilise `POST /login` et la session Blade.

### État

- Implémentée : oui
- Testée : oui
- Consommée par Fetch dans l’interface : non

## 6. API interne de déconnexion

### Provenance

- API REST interne Laravel.

### Rôle

Supprime le jeton Sanctum actif ou ferme la session web.

### Endpoint

- `POST /api/logout`

### Authentification

- `Authorization: Bearer <token>` pour un client Sanctum.
- Ou la session web avec `credentials: 'same-origin'`.

### Réponse

- Aucun contenu : code `204`.

### Traitement

- Contrôleur : `app/Http/Controllers/Api/AuthController.php`
- Si le jeton est un `PersonalAccessToken`, le jeton est supprimé.
- Si la requête vient du navigateur, la session web est invalidée.

### État

- Implémentée : oui
- Testée : la déconnexion web est testée, l’API logout REST possède aussi une implémentation.

## 7. API interne utilisateur connecté

### Provenance

- API REST interne Laravel.

### Rôle

Retourne les informations de l’utilisateur authentifié.

### Endpoint

- `GET /api/user`

### Authentification

- Jeton Sanctum Bearer ou session Sanctum.

### Exemple de réponse

```json
{
  "data": {
    "id": 1,
    "name": "Nour",
    "email": "nour@example.com"
  }
}
```

### Traitement

- Contrôleur : `app/Http/Controllers/Api/AuthController.php`
- Format : `app/Http/Resources/UserResource.php`

### État

- Implémentée : oui
- Testée : dans les tests API d’authentification
- Consommée par Fetch : non actuellement

## 8. API REST des matières

### Provenance

- API REST interne Laravel.
- Routes générées par `Route::apiResource('subjects', SubjectController::class)`.

### Rôle

Lister, créer, afficher, modifier et supprimer les matières de l’étudiant connecté.

### Endpoints exacts

| Méthode | Endpoint | Action |
|---|---|---|
| GET | `/api/subjects` | Liste |
| POST | `/api/subjects` | Création |
| GET | `/api/subjects/{subject}` | Détail |
| PUT | `/api/subjects/{subject}` | Modification complète |
| PATCH | `/api/subjects/{subject}` | Modification partielle |
| DELETE | `/api/subjects/{subject}` | Suppression |

### Authentification

- Route protégée par `auth:sanctum`.
- Navigateur : session + CSRF.
- Client API : `Authorization: Bearer <token>`.

### Paramètres de création/modification

| Paramètre | Type | Règle |
|---|---|---|
| `name` | chaîne | obligatoire en POST/PUT |
| `description` | chaîne ou null | facultatif |
| `color` | chaîne ou null | facultatif |

### Exemple réel de requête POST

```http
POST /api/subjects
Accept: application/json
Content-Type: application/json
X-CSRF-TOKEN: <jeton-csrf>

{
  "name": "Mathématiques",
  "description": "Analyse et algèbre",
  "color": "#7057d9"
}
```

### Exemple de réponse 201

```json
{
  "data": {
    "id": 1,
    "name": "Mathématiques",
    "description": "Analyse et algèbre",
    "color": "#7057d9",
    "created_at": "2026-11-25T11:00:00.000000Z",
    "updated_at": "2026-11-25T11:00:00.000000Z"
  }
}
```

### Réponse GET

```json
{
  "data": [
    {
      "id": 1,
      "name": "Mathématiques",
      "description": "Analyse et algèbre",
      "color": "#7057d9",
      "created_at": "2026-11-25T11:00:00.000000Z",
      "updated_at": "2026-11-25T11:00:00.000000Z"
    }
  ]
}
```

### Base de données

- Modèle : `app/Models/Subject.php`
- Relation : `User -> subjects`
- Table : `subjects`
- Isolation : `$request->user()->subjects()`
- Suppression : HTTP `204` sans corps JSON

### Fichier qui envoie la requête

- `resources/js/app.js`
- Chargement : `loadSubjects()` vers `apiUrl`
- Création/modification : `requestApi(..., { method: 'POST'/'PUT', body: JSON.stringify(payload) })`
- Suppression : `requestApi(..., { method: 'DELETE' })`
- La page fournit `apiUrl` dans `resources/views/subjects/index.blade.php`.

### Fichier qui traite la réponse

- `resources/js/app.js`
- `payload.data` est vérifié comme tableau.
- `renderSubjects()` reconstruit les cartes.
- Les erreurs sont affichées par `handleRequestError()`.
- Les formulaires ajoutent/modifient les données puis recharge la liste.

### Traitement côté Laravel

- Contrôleur : `app/Http/Controllers/Api/SubjectController.php`
- Validation : `app/Http/Requests/Api/SubjectRequest.php`
- Réponse : `app/Http/Resources/SubjectResource.php`

### État

- Implémentée : oui
- Testée : oui
- Utilisée par Fetch dans l’interface : oui

## 9. API REST des devoirs

### Provenance

- API REST interne Laravel.
- Routes générées par `Route::apiResource('tasks', TaskController::class)`.

### Rôle

Lister, filtrer, créer, modifier et supprimer les devoirs/tâches.

### Endpoints exacts

| Méthode | Endpoint | Action |
|---|---|---|
| GET | `/api/tasks` | Liste et filtres |
| POST | `/api/tasks` | Création |
| GET | `/api/tasks/{task}` | Détail |
| PUT | `/api/tasks/{task}` | Modification complète |
| PATCH | `/api/tasks/{task}` | Modification partielle |
| DELETE | `/api/tasks/{task}` | Suppression |

### Paramètres GET

| Paramètre | Valeurs possibles |
|---|---|
| `subject_id` | identifiant de matière appartenant à l’utilisateur |
| `status` | `pending`, `in_progress`, `completed` |
| `priority` | `low`, `medium`, `high` |
| `due_date` | date valide |
| `search` | texte, maximum 255 caractères |
| `due_date_order` | `asc`, `desc` |

### Paramètres POST/PUT

| Paramètre | Type | Règle |
|---|---|---|
| `title` | chaîne | obligatoire |
| `description` | chaîne ou null | facultatif |
| `subject_id` | entier ou null | matière appartenant à l’utilisateur |
| `due_date` | date | obligatoire |
| `priority` | chaîne | `low`, `medium`, `high` |
| `status` | chaîne | `pending`, `in_progress`, `completed` |

### Exemple réel de requête POST

Exemple issu de `tests/Feature/Api/TaskApiTest.php` :

```http
POST /api/tasks
Accept: application/json
Content-Type: application/json
X-CSRF-TOKEN: <jeton-csrf>

{
  "title": "Réviser les fonctions",
  "description": "Relire le chapitre 3",
  "subject_id": 1,
  "due_date": "2026-12-10",
  "priority": "high",
  "status": "in_progress"
}
```

### Exemple de réponse 201

```json
{
  "data": {
    "id": 1,
    "title": "Réviser les fonctions",
    "description": "Relire le chapitre 3",
    "subject_id": 1,
    "due_date": "2026-12-10",
    "priority": "high",
    "status": "in_progress",
    "created_at": "2026-11-25T11:00:00.000000Z",
    "updated_at": "2026-11-25T11:00:00.000000Z"
  }
}
```

Si `priority` et `status` ne sont pas envoyés, Laravel utilise `medium` et `pending`.

### Base de données

- Modèle : `app/Models/Task.php`
- Relation : `User -> tasks`
- Relation optionnelle : `Task -> subject`
- Table : `tasks`
- Isolation : `$request->user()->tasks()`
- Les enums utilisent `low/medium/high` et `pending/in_progress/completed`.

### Fichier qui envoie la requête

- `resources/js/app.js`
- `loadTasks()` construit les filtres et appelle `taskListUrl()`.
- Le formulaire appelle `POST` ou `PUT`.
- La suppression appelle `DELETE`.
- Les paramètres sont envoyés dans `payload` puis avec `JSON.stringify(payload)`.

### Fichier qui traite la réponse

- `resources/js/app.js`
- `payload.data` est transformé en cartes.
- `renderTasks()` affiche le titre, la matière, la date, la priorité et le statut.
- Les filtres utilisent les paramètres GET.

### Traitement côté Laravel

- Contrôleur : `app/Http/Controllers/Api/TaskController.php`
- Validation : `app/Http/Requests/Api/TaskRequest.php`
- Réponse : `app/Http/Resources/TaskResource.php`

### État

- Implémentée : oui
- Testée : oui
- Utilisée par Fetch dans l’interface : oui

## 10. API REST des séances d’étude

### Provenance

- API REST interne Laravel.
- Routes générées par `Route::apiResource('study-sessions', StudySessionController::class)`.

### Rôle

Gérer les séances du Smart Study Planner.

### Endpoints exacts

| Méthode | Endpoint | Action |
|---|---|---|
| GET | `/api/study-sessions` | Liste |
| POST | `/api/study-sessions` | Création |
| GET | `/api/study-sessions/{study_session}` | Détail |
| PUT | `/api/study-sessions/{study_session}` | Modification complète |
| PATCH | `/api/study-sessions/{study_session}` | Modification partielle |
| DELETE | `/api/study-sessions/{study_session}` | Suppression |

### Paramètres

| Paramètre | Type | Règle |
|---|---|---|
| `subject_id` | entier ou null | matière appartenant à l’utilisateur |
| `title` | chaîne | obligatoire |
| `session_date` | date | obligatoire |
| `start_time` | heure `H:i` | obligatoire |
| `duration_minutes` | entier | 15 à 480 |
| `status` | chaîne | `planned`, `completed`, `cancelled` |
| `notes` | chaîne ou null | maximum 2000 caractères |

### Exemple réel de requête POST

Exemple issu de `tests/Feature/StudyPlannerPageControllerTest.php` :

```http
POST /api/study-sessions
Accept: application/json
Content-Type: application/json
X-CSRF-TOKEN: <jeton-csrf>

{
  "subject_id": 1,
  "title": "Révision des forces",
  "session_date": "2026-12-01",
  "start_time": "18:30",
  "duration_minutes": 90,
  "notes": "Faire les exercices"
}
```

### Exemple de réponse 201

```json
{
  "data": {
    "id": 1,
    "user_id": 1,
    "subject_id": 1,
    "title": "Révision des forces",
    "session_date": "2026-12-01T00:00:00.000000Z",
    "start_time": "18:30",
    "duration_minutes": 90,
    "status": "planned",
    "notes": "Faire les exercices",
    "created_at": "2026-11-25T11:00:00.000000Z",
    "updated_at": "2026-11-25T11:00:00.000000Z",
    "subject": {
      "id": 1,
      "name": "Physique"
    }
  }
}
```

### Base de données

- Modèle : `app/Models/StudySession.php`
- Relations : `User -> studySessions`, `StudySession -> subject`
- Table : `study_sessions`
- Migration : `database/migrations/2026_11_25_102906_create_study_sessions_table.php`
- Isolation : `$request->user()->studySessions()`

### Fichier qui envoie la requête

- `resources/js/app.js`
- `loadSessions()` effectue `GET /api/study-sessions`.
- Le formulaire effectue `POST` ou `PUT`.
- Le bouton Suppprimer effectue `DELETE`.
- `loadSubjects()` charge aussi les matières par `GET /api/subjects`.

### Fichier qui traite la réponse

- `resources/js/app.js`
- `renderSessions()` affiche les cartes.
- Les compteurs `plannedSessionCount`, `completedSessionCount` et `plannedMinutesCount` sont recalculés.
- Les erreurs réseau ou 401 sont gérées.

### Traitement côté Laravel

- Contrôleur : `app/Http/Controllers/Api/StudySessionController.php`
- Validation : `app/Http/Requests/Api/StudySessionRequest.php`
- Les réponses sont construites directement en JSON dans le contrôleur.

### État

- Implémentée : oui
- Testée : oui
- Utilisée par Fetch dans l’interface : oui

## 11. API REST météo interne

### Provenance

- API REST interne Laravel.
- Elle agit comme un proxy entre le navigateur et Open-Meteo.

### Rôle

Permet au dashboard d’obtenir la météo de Tunis sans appeler directement Open-Meteo depuis JavaScript.

### Endpoint

- `GET /api/weather`

### Authentification

- Route protégée par `auth:sanctum`.
- Navigateur : session + cookie.
- Les paramètres géographiques ne viennent pas du navigateur.

### Paramètres

Aucun paramètre utilisateur.

Le serveur fixe :

- latitude : `36.8065`
- longitude : `10.1815`
- ville : `Tunis`
- timezone : `Africa/Tunis`

### Exemple réel de réponse simulée dans le test

Exemple issu de `tests/Feature/WeatherApiTest.php` :

```json
{
  "data": {
    "city": "Tunis",
    "temperature": 24.7,
    "weather_code": 1
  }
}
```

### Réponse en cas d’échec externe

Code `503` :

```json
{
  "message": "La météo est momentanément indisponible."
}
```

Code `502` si la réponse externe ne contient pas `current.temperature_2m`.

### Base de données

Aucune lecture ni écriture météorologique dans SQLite.

### Fichier qui envoie la requête

- `resources/js/app.js`
- `initializeDashboardWeather()` appelle `requestApi('/api/weather')`.
- La page dashboard fournit le panneau avec `[data-weather-panel]` dans `resources/views/welcome.blade.php`.

### Fichier qui traite la réponse

- `resources/js/app.js`
- `weatherTemperature.textContent` affiche la température arrondie.
- `weatherDescription.textContent` affiche « Temps dégagé », « Temps nuageux » ou « Pluie probable ».
- `weatherIcon.textContent` affiche une icône simple.
- En cas d’erreur : « Indisponible » et « Météo momentanément inaccessible ».

### Traitement côté Laravel

- Contrôleur : `app/Http/Controllers/Api/WeatherController.php`
- Service HTTP : `Illuminate\Support\Facades\Http`
- Base externe : Open-Meteo

### État

- Implémentée : oui
- Testée : oui
- Dépendante du réseau externe : oui

## 12. API externe Open-Meteo

### Provenance

- API externe : Open-Meteo.
- URL externe : `https://api.open-meteo.com/v1/forecast`

### Rôle

Fournir la température actuelle et le code météo de Tunis.

### Appel HTTP exact effectué par Laravel

```http
GET https://api.open-meteo.com/v1/forecast
    ?latitude=36.8065
    &longitude=10.1815
    &current=temperature_2m,weather_code
    &timezone=Africa/Tunis
```

Dans le code Laravel :

```php
Http::timeout(5)
    ->acceptJson()
    ->get('https://api.open-meteo.com/v1/forecast', [
        'latitude' => 36.8065,
        'longitude' => 10.1815,
        'current' => 'temperature_2m,weather_code',
        'timezone' => 'Africa/Tunis',
    ]);
```

### Paramètres externes

| Paramètre | Valeur |
|---|---|
| `latitude` | `36.8065` |
| `longitude` | `10.1815` |
| `current` | `temperature_2m,weather_code` |
| `timezone` | `Africa/Tunis` |

### Headers

- `Accept: application/json` envoyé par Laravel avec `acceptJson()`.
- Aucun token ou clé API n’est configuré dans le code.

### Authentification externe

Aucune clé API n’est nécessaire pour cet appel Open-Meteo tel qu’il est implémenté.

### Format réel attendu d’Open-Meteo

```json
{
  "latitude": 36.8,
  "longitude": 10.18,
  "timezone": "Africa/Tunis",
  "current": {
    "temperature_2m": 24.7,
    "weather_code": 1
  }
}
```

### Interprétation du code météo

UniDay utilise uniquement trois catégories dans le JavaScript :

- code `>= 80` : pluie probable
- code `>= 45` : temps nuageux
- autre code : temps dégagé

Cette logique est affichée dans `resources/js/app.js`.

### Fichier exact de l’appel

- `app/Http/Controllers/Api/WeatherController.php`
- Fonction : `show()`
- Service : `Illuminate\Support\Facades\Http`

### Fichier exact du traitement final

- `resources/js/app.js`
- Fonction : `initializeDashboardWeather()`
- Vue : `resources/views/welcome.blade.php`

### Tests

- `tests/Feature/WeatherApiTest.php`
- Test avec succès : HTTP externe simulé à `24.7°C`.
- Test d’échec : Open-Meteo simulé avec code `503`.
- Test invité : accès direct `/api/weather` sans authentification → `401`.

### État

- Implémentée : oui
- Testée : oui avec HTTP fake
- Requête réelle réseau : contrôlée par Laravel au chargement du dashboard
- Gestion des erreurs : 503, 502 et fallback JavaScript

## 13. APIs seulement présentes mais non utilisées par Fetch

Les APIs suivantes sont réellement implémentées côté Laravel :

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/user`

Elles sont testées dans `tests/Feature/Api/AuthApiTest.php`, mais l’interface actuelle utilise principalement les routes web/session pour l’inscription et la connexion :

- `POST /register`
- `POST /login`
- `POST /logout`

Leur état est donc :

- Implémentées : oui
- Testées : oui
- Consommées depuis l’interface JavaScript : non actuellement

## 14. APIs réellement consommées par Fetch dans UniDay

| API | Endpoints Fetch | État |
|---|---|---|
| Matières | `/api/subjects*` | Implémentée, testée, utilisée |
| Devoirs | `/api/tasks*` | Implémentée, testée, utilisée |
| Séances d’étude | `/api/study-sessions*` | Implémentée, testée, utilisée |
| Météo | `/api/weather` | Implémentée, testée, utilisée |

## 15. Flux complet d’une API interne

Exemple avec l’ajout d’une matière :

1. L’utilisateur remplit le formulaire dans `resources/views/subjects/index.blade.php`.
2. JavaScript récupère les valeurs dans `resources/js/app.js`.
3. `requestApi()` ajoute les headers et appelle `fetch()`.
4. Laravel reçoit `POST /api/subjects`.
5. `SubjectRequest` valide les champs.
6. `SubjectController` crée la matière avec `subjects()->create(...)`.
7. Eloquent écrit dans SQLite.
8. `SubjectResource` transforme le résultat en JSON.
9. `fetch()` reçoit la réponse.
10. `loadSubjects()` recharge `GET /api/subjects`.
11. `renderSubjects()` affiche les cartes.

## 16. Flux complet de la météo

1. Le dashboard charge `resources/views/welcome.blade.php`.
2. `initializeDashboardWeather()` est appelé depuis `resources/js/app.js`.
3. JavaScript appelle `GET /api/weather`.
4. Laravel reçoit la requête avec la session Sanctum.
5. `WeatherController` appelle Open-Meteo avec le Laravel HTTP Client.
6. Open-Meteo renvoie température et code météo.
7. Laravel transforme la réponse JSON au format UniDay.
8. JavaScript affiche température, description et icône.
9. En cas d’erreur, l’interface affiche « Indisponible ».
