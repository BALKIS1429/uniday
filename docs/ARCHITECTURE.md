# Architecture UniDay

## Structure

- `app/Models` : modèles Eloquent et relations
- `app/Http/Controllers/Api` : API REST Sanctum
- `app/Http/Controllers` : pages web
- `app/Http/Requests/Api` : validation des ressources API
- `app/Http/Resources` : sérialisation JSON
- `app/Services/StudyPlanGenerator.php` : génération du planning
- `resources/views` : interfaces Blade
- `resources/js/app.js` : interactions frontend
- `database/migrations` : schéma SQLite
- `tests/Feature` : tests HTTP, autorisations et vues

## Flux principal

1. Un utilisateur s’inscrit ou se connecte.
2. Il crée ses matières et chapitres.
3. Il ajoute des devoirs et examens.
4. Il configure ses disponibilités.
5. Le générateur calcule les priorités et places les séances.
6. Les séances terminées alimentent les statistiques, séries et progression.

## Isolation des données

Les contrôleurs utilisent systématiquement les relations de l’utilisateur authentifié ou vérifient `user_id` avant de résoudre une ressource. Les sujets servent de frontière supplémentaire pour les chapitres.
