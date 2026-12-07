# Audit initial UniDay

## Fonctionnalités existantes

- Inscription, connexion, déconnexion, mot de passe oublié et changement de mot de passe
- Matières, chapitres, devoirs, examens, disponibilités et séances d’étude
- Planning intelligent avec verrouillage, réutilisation de séances et détection des chevauchements
- Tableau de bord, progression, SOS examens, Focus, défis et paramètres
- API REST Sanctum avec ressources et validation
- Tests PHPUnit couvrant les modules principaux

## Points vérifiés

- 128 tests initiaux passent.
- Le build Vite initial réussit.
- Les contrôleurs principaux filtrent les ressources selon l’utilisateur.
- Les relations liées sont protégées par les validations métier.
- Le planning protège les séances déjà planifiées et vérifie les chevauchements.

## Corrections réalisées

- Prévention du lazy loading en développement.
- Ajout des données réelles du jour, du mois et des alertes académiques au tableau de bord.
- Ajout du suivi mensuel et des chapitres à la page de progression.
- Ajout d’index de requêtes pour devoirs et séances.
- Ajout de la recherche globale web et API.
- Ajout de la vue mensuelle dans le planning.
- Suppression de l’indicateur de notification factice dans la barre supérieure.

## Points à surveiller

- Les dépendances externes météo peuvent échouer hors réseau : l’interface doit conserver un état d’erreur.
- Les notifications sont actuellement des préférences et des alertes calculées ; aucun planificateur de notifications historiques n’est encore installé.
- Le mode calendrier doit continuer à utiliser les données réelles des modules existants.
