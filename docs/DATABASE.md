# Modèle de données

## Tables principales

| Table | Rôle |
|---|---|
| users | Comptes, université et niveau académique |
| subjects | Matières suivies par l’utilisateur |
| chapters | Chapitres associés aux matières |
| tasks | Devoirs et tâches académiques |
| exams | Examens associés aux matières |
| study_sessions | Séances planifiées, terminées ou annulées |
| study_availabilities | Créneaux disponibles par jour de semaine |
| daily_tasks | Tâches quotidiennes facultatives |
| study_statistics | Statistiques agrégées journalières |
| notification_settings | Préférences de rappels |

## Relations

- User → Subjects
- User → Tasks
- User → Exams
- User → StudySessions
- Subject → Chapters
- Subject → Tasks
- Subject → Exams
- Exam → StudySessions
- Chapter → StudySessions

Les suppressions liées aux utilisateurs ou matières utilisent les contraintes Eloquent configurées par les migrations. Les données privées ne sont jamais chargées depuis une autre relation utilisateur.
