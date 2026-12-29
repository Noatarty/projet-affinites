# Affinités, site de rencontres

## Prérequis

- Docker et Docker Compose
- Les ports 8000 (site) et 8081 (phpMyAdmin) doivent être libres

## Lancer le projet

- git clone <url-du-depot>
- cd projet-affinites
- docker compose up -d --build
- docker compose logs -f app (Attendre le message Application prête pour naviguer dessus

Au premier démarrage, le conteneur app prépare tout seul l'application :
installation des dépendances avec Composer, attente de MySQL, création des tables (migrations)
et chargement des profils. 
L'accès à la base est défini dans docker-compose.yml (variable DATABASE_URL), il n'y a donc pas de fichier .env.local à créer.

## Commandes
- docker compose exec -w /var/www/apptuteur app php bin/console app:charger-profils
- docker compose exec -w /var/www/apptuteur app php bin/console debug:router

## Routes
-  tuteur_verifier      GET        /search_tuteur/resultats
-  accueil              ANY        /
-  index                ANY        /index
-  bonjour              ANY        /bonjour/{nom}
-  profil_index         GET        /profils
-  profil_show          GET        /profils/{id}
-  profil_nouveau       GET|POST   /profils/nouveau
-  profil_modifier      GET|POST   /profils/{id}/modifier
-  profil_decouvrir     GET        /decouvrir
-  demo_connexion       GET        /demo/connexion
-  demo_choisir         POST       /demo/connexion/{id}
-  demo_deconnexion     POST       /demo/deconnexion
-  stats_index          GET        /statistiques
-  sujet_index          GET        /sujets
-  tuteur_index         GET        /tuteurs
-  tuteur_show          GET        /tuteurs/{id}
- calcul               ANY        /calcul/{nombre}
  
## Ce qui n'as pas été fait par moi :
Etape 0: (Claude)
- La mise au propre (style, commentaires) des TP 3 a 5 pour partir sur une base propre 
- Le script d'auto lancement 'entrypoint.sh' et la configuration Dockerfile)
- Les macros Twig pour le style
- La feuille de style
- 
Pendant le projet :
- Les commentaires (Copilot)

## Organisation du dépôt

- docker-compose.yml     les 4 services (app, webserver, db, phpmyadmin)
- Dockerfile             image PHP 8.3-FPM (extensions pdo_mysql, intl, zip + Composer)
- docker/entrypoint.sh   démarrage : composer install, attente de MySQL, migrations, profils
- nginx.conf             configuration Nginx (racine : apptuteur/public)
- apptuteur/             l'application Symfony

##  Choix techniques

- Toute action qui modifie la base est un POST protégé par un jeton CSRF
- Contrainte unique (émetteur, destinataire) en base en plus de la vérification en PHP
- Age filtré par date de naissance, car l'âge n'est pas une colonne.
- Jeu de démonstration chargé par commande console, pas par une route.
- Démarrage automatisé par docker/entrypoint.sh.

## Ce qui ne fonctionne pas ou reste limité
- Le profil courant est gardé en session (pas d'authentification) et est répéter plusieurs fois
- Il n'y as de pagination ni de blocage de profils (je n'ai pas eu le temps de faire les exos facultatifs)
