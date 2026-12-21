#!/bin/sh
# Script générer par Copilot exécuté au démarrage du conteneur "app".
# Objectif : à partir d'un dépôt fraîchement cloné, obtenir un site fonctionnel
# sans aucune commande manuelle (vendor/ n'est pas versionné, la base est vide).
set -e

APP_DIR=/var/www/apptuteur

# Le dossier de l'application peut ne pas exister encore (création du projet avec composer create-project)
if [ -d "$APP_DIR" ]; then
    cd "$APP_DIR"
fi

# On ne prépare l'application que pour le démarrage normal (php-fpm),
# pas pour un "docker compose run app <autre commande>".
if [ "$1" = "php-fpm" ]; then

    # 1. Dépendances PHP (vendor/ est ignoré par Git)
    if [ ! -f vendor/autoload.php ]; then
        echo "[entrypoint] Installation des dépendances (composer install)..."
        composer install --no-interaction --prefer-dist
    fi

    # 2. Attente de MySQL : le conteneur db peut démarrer plus lentement que celui-ci
    echo "[entrypoint] Attente de la base de données..."
    essais=0
    until php bin/console doctrine:database:create --if-not-exists > /dev/null 2>&1; do
        essais=$((essais + 1))
        if [ "$essais" -ge 60 ]; then
            echo "[entrypoint] ERREUR : la base de données ne répond pas." >&2
            exit 1
        fi
        sleep 2
    done

    # 3. Schéma de la base, puis jeu de données de démonstration (commande idempotente)
    echo "[entrypoint] Migrations et chargement des profils..."
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    php bin/console app:charger-profils

    # 4. PHP-FPM tourne avec l'utilisateur www-data : il doit pouvoir écrire dans var/ (cache, logs)
    mkdir -p var
    chown -R www-data:www-data var

    echo "[entrypoint] Application prête : http://localhost:8000"
fi

exec "$@"
