# API UniDay

Base : `/api`

Toutes les routes ressources ci-dessous nécessitent `Authorization: Bearer <token>` sauf inscription et connexion.

## Authentification

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/register` | Créer un compte |
| POST | `/api/login` | Obtenir un token Sanctum |
| POST | `/api/logout` | Révoquer le token courant |
| GET | `/api/user` | Profil courant |

## Ressources

| Ressource | Routes |
|---|---|
| Matières | `/api/subjects` |
| Chapitres | `/api/chapters` |
| Devoirs | `/api/tasks` |
| Examens | `/api/exams` |
| Disponibilités | `/api/study-availabilities` |
| Séances | `/api/study-sessions` |
| Tâches quotidiennes | `/api/daily-tasks` |
| Statistiques | `/api/study-statistics` |
| Préférences | `/api/notification-settings` |

## Actions de planning

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/study-plans/generate` | Générer les séances |
| POST | `/api/study-plans/reorganize` | Réorganiser les séances générées |
| POST | `/api/study-sessions/{id}/postpone` | Reporter une séance |

## Recherche

```http
GET /api/search?q=math
```

Retourne les matières, devoirs, examens, chapitres et séances appartenant à l’utilisateur courant.

## Format des réponses

Les ressources retournent généralement `{ "data": ... }`. Les erreurs de validation utilisent le format Laravel avec statut `422`. Les ressources absentes ou hors périmètre retournent `404`.
