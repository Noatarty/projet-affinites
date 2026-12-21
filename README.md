# Affinités, site de rencontres (Readme. generer par Copilot)

## Prérequis

- Docker et Docker Compose
- Les ports 8000 (site) et 8081 (phpMyAdmin) doivent être libres

## Lancer le projet

Depuis le dossier du dépôt : docker compose up -d --build

Au premier démarrage, le conteneur app prépare tout seul l'application :
installation des dépendances avec Composer, attente de MySQL, création des tables (migrations)
et chargement des profils. 

Le site est prêt quand le message "Application prête" apparaît.

l'accès à la base est défini dans docker-compose.yml (variable DATABASE_URL), il n'y a donc pas de fichier .env.local à créer.

## Tester

- <http://localhost:8000/profils> : liste des profils, recherche par ville et par pseudo, fiche, création et modification
- <http://localhost:8000/tuteurs>, `/etudiants`, `/sujets` : pages issues des TP précédents
- <http://localhost:8000/bonjour/John> : première page Twig
  
## Ce qui n'as pas été fait par moi :

- Les commentaires
- Le script d'auto lancement 'entrypoint.sh'
- La feuille de style
- Les macros Twig pour le style
  
## Commandes

### Recharger les profils
docker exec -w /var/www/apptuteur symfony_app php bin/console app:charger-profils

## Routes

| Route | Chemin | Méthodes |
|---|---|---|
| `accueil` | `/` | GET |
| `index` | `/index` | GET |
| `bonjour` | `/bonjour/{nom}` | GET |
| `calcul` | `/calcul/{nombre}` | GET |
| `tuteur_index` | `/tuteurs` | GET |
| `tuteur_show` | `/tuteurs/{id}` | GET |
| `tuteur_nouveau` | `/tuteur/nouveau` | GET |
| `tuteur_enregistrer` | `/tuteur/enregistrer` | POST |
| `tuteur_recherche` | `/search_tuteur` | GET |
| `tuteur_verifier` | `/search_tuteur/resultats` | GET |
| `etudiant_index` | `/etudiants` | GET |
| `sujet_index` | `/sujets` | GET |
| `profil_index` | `/profils` | GET |
| `profil_show` | `/profils/{id}` | GET |
| `profil_nouveau` | `/profils/nouveau` | GET, POST |
| `profil_modifier` | `/profils/{id}/modifier` | GET, POST |

## Organisation du dépôt

docker-compose.yml     les 4 services (app, webserver, db, phpmyadmin)
Dockerfile             image PHP 8.3-FPM (extensions pdo_mysql, intl, zip + Composer)
docker/entrypoint.sh   démarrage : composer install, attente de MySQL, migrations, profils
nginx.conf             configuration Nginx (racine : apptuteur/public)
apptuteur/             l'application Symfony

## Choix techniques

- PHP 8.3 et Symfony 7.4 LTS : PHP 8.1 trop ancien pour les versions récentes de Symfony.
- Démarrage automatisé (`docker/entrypoint.sh`) : vendor/ n'est pas versionné et la base est vide, le conteneur prépare lui-même l'application pour que le lancement tienne en une commande.
- Formulaires HTML écrits à la main avec jeton CSRF (comme dans les TP), validation faite côté serveur.
- Jeu de démonstration par commande console et non par une route : une route GET ne doit pas modifier la base.
