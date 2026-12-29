# Réponses aux questions du sujet

## Partie 1 : Le profil courant

### Pourquoi conserver l'identifiant en session plutôt que l'objet Profil lui-même ? Pourquoi relire le profil en base à chaque requête ?

La session permet de garder des données d’une requête à l’autre, mais si on  prenait une copie de l'objet Profil bah ce serait un 'screenshot' a un moment T, il suivra plus les migrations doctrine ou autre modifs.

En relisant le profil à chaque requête on résout le problème au dessus en gardant les infos a jour au cas ou il y est eu une maj entre deux requetes.

### Pourquoi les routes qui modifient la session sont-elles en POST avec un jeton CSRF, alors qu'elles n'écrivent rien en base ?

Elles changent le profil avec lequel on agit et donc sans jeton on pourrait (exemple un autre site) changer le profil courant sans que l'on s'en rendre compte.

## Partie 2 : Envoyer un cœur – une relation entre entités

### Ouvrez src/Entity/Coeur.php. Repérez les attributs ORM\ManyToOne et ORM\JoinColumn. Quel est le type PHP de la propriété $emetteur : un entier ou un objet ?

C'est un objet Profil.

### Dans phpMyAdmin, observez la table coeur : que sont devenues les propriétés emetteur et destinataire ? Repérez les clés étrangères et l'index unique. Que se passerait-il pour les cœurs d'un profil supprimé définitivement ?

Les propriétés emetteur et destinataire sont devenus des colonnes d’entiers (emetteur_id, destinataire_id) et sont des clés étrangères vers profil.id .

Pour les coeurs d'un profil supprimé définitivement, la bdd grace a ON DELETE CASCADE supprimerais tous les coeurs envoyés et reçus.

### Remarquez que findOneBy() reçoit des objets Profil pour les relations : que compare Doctrine en réalité ?

La requête SQL compare les identifiants (emetteur_id et destinataire_id) aux id des deux objets Profil.

### Testez : sans profil courant, vers soi-même, deux fois vers le même profil, puis un cœur réciproque. Pourquoi l'envoi ne doit-il jamais passer par un simple lien GET ?

Un lien doit seulement lire des infos car peut être suivi sans que l’utilisateur le veuille, un coeur doit donc etre enregistrer seulement en POST avec un token CSRF.

## Partie 3 : Mes cœurs et mes matchs

### Que représentent c et r ? Pourquoi la condition de jointure inverse-t-elle émetteur et destinataire ?

c est un coeur envoyé et r est la réponse du destinataire. Une réponse vient du destinataire et arrive chez l’émetteur c'est pour ça qu'elle est inversée.

### Dans coeur.destinataire.pseudo, Twig appelle getDestinataire() puis getPseudo(). Le profil destinataire est chargé par Doctrine au moment où on en a besoin. Dans la barre de débogage Symfony, combien de requêtes la page exécute-t-elle ?

1 pour le profil courant, 1 pour findMatchs(), 1 pour les coeurs envoyés et 1 pour les reçus. Ensuite une par profil à afficher.

### Le bouton n'apparaît que sur ses propres cœurs : pourquoi faut-il quand même vérifier l'émetteur côté serveur ?

Même si le bouton est marquer hidden, si quelqu'un connait la route rien ne l'empeche de l'appeler directement avec un autre id que le sien.

## Partie 4 : Découvrir des profils

### Cette liste n'est jamais vide. Pourquoi est-ce utile pour une condition NOT IN ?

La liste des identifiants a exclure contient toujours le profil courant afin d'eviter de s'afficher soit même. C'est pratique pour une NOT IN() car doctrine remplacerai une liste vide par NULL et NOT IN (NULL) renvoi également aucune ligne ce que on evite du coup.

### Pourquoi ne peut-on pas écrire p.age dans la requête alors que profil.age fonctionne dans Twig ?

Car l'age n'est pas une colonne de la bdd on la calcule a partir de la date de naissance. age est déja calculer par getAge() pour le twig mais age n'est pas une donnée disponible en base pour la requete.

## Partie 5 : Finitions Twig et statistiques

### Affichez ces résultats dans deux tableaux. Ici, Twig reçoit des tableaux et non des objets : pourquoi peut-on pourtant écrire ligne.ville?

Car pour Twig la notation avec un point fonctionne pour les deux types objets et tableau, soit il lit la clé ligne[ville] pour un tableau soit il lit la propriété ville de l'objet ligne