# MiniChat — salons publics

Application de discussion publique réalisée avec PHP, MySQL, HTML, CSS et JavaScript. Les utilisateurs créent un compte, se connectent, créent des salons publics ou rejoignent ceux de la liste. Chaque message est enregistré dans le salon actif et les nouveaux messages s’affichent automatiquement. Le projet peut fonctionner avec XAMPP ou WampServer.

## Installation avec XAMPP (Windows)

1. Décompressez l'archive du projet dans `C:\xampp\htdocs`. Le chemin final doit être `C:\xampp\htdocs\minichat`.
2. Ouvrez le panneau de contrôle XAMPP et démarrez **Apache** et **MySQL**.
3. Dans un navigateur, ouvrez `http://localhost/phpmyadmin/`.
4. Dans phpMyAdmin, choisissez l'onglet **Importer**, sélectionnez `C:\xampp\htdocs\minichat\schema.sql`, puis cliquez sur **Importer** en bas de page.
5. Ouvrez `config/database.php` et vérifiez les paramètres MySQL. La configuration XAMPP courante est `root` avec un mot de passe vide.
6. Ouvrez `http://localhost/minichat/` et créez un compte.

## Mise à jour d'une installation déjà utilisée

Si tu as déjà installé la première version et créé des comptes ou des messages, conserve ta base existante. Copie les fichiers de la nouvelle version dans le dossier du projet, puis importe `migration_rooms.sql` une seule fois dans phpMyAdmin. La migration crée la table des salons et rattache les messages déjà présents au « Salon général ».

## Installation avec WampServer

- WampServer avec Apache, PHP et MySQL démarrés
- PHP 8.1 ou plus récent, avec les extensions PDO et pdo_mysql
- Navigateur récent

1. Copiez le dossier `minichat` dans le répertoire `www` de WampServer (souvent `C:\wamp64\www\minichat`).
2. Ouvrez phpMyAdmin, puis importez le fichier `schema.sql`.
3. Vérifiez les paramètres MySQL dans `config/database.php` (configuration WampServer courante : utilisateur `root`, mot de passe vide).
4. Démarrez Apache et MySQL dans WampServer.
5. Ouvrez `http://localhost/minichat/` et créez un compte.

## Mise à jour d'une installation WampServer déjà utilisée

Copiez les fichiers de la nouvelle version dans le dossier du projet, puis importez `migration_rooms.sql` une seule fois dans phpMyAdmin. La migration conserve les comptes et les messages déjà présents.

## Organisation

- `inscription.php`, `connexion.php`, `deconnexion.php` : gestion des comptes et de la session
- `chat.php` : interface du salon
- `api/messages.php` : lecture et enregistrement des messages par salon
- `api/rooms.php` : liste et création des salons publics
- `config/database.php` : connexion PDO à MySQL
- `schema.sql` : création complète pour une nouvelle installation
- `migration_rooms.sql` : ajout des salons à une installation existante
- `assets/` : styles et actualisation des messages côté navigateur

## Conception de la base

- `users` : identité minimale, e-mail unique et empreinte du mot de passe
- `rooms` : nom du salon et compte qui l’a créé
- `messages` : salon, contenu, auteur et date d’envoi

Les mots de passe sont stockés avec `password_hash`, les requêtes SQL utilisent des paramètres préparés, les sorties HTML sont échappées et l’interface affiche le texte des messages comme du texte. La première version ne conserve pas les adresses IP ni la durée de visite : il faudra confirmer que ces données sont exigées avant de les ajouter.

Tous les salons sont publics et accessibles aux personnes connectées. Il n'y a pas de validation d'adhésion ni de salon privé dans cette version.

## Déploiement et essais sur le réseau local

Le projet a été essayé sur le poste qui héberge XAMPP, avec deux comptes et plusieurs salons. L’accès depuis un deuxième appareil sur le même réseau local a également fonctionné en utilisant l’adresse IPv4 du poste serveur. Pour reproduire cet accès, démarrer Apache et MySQL, autoriser les connexions HTTP sur le réseau privé si nécessaire, puis ouvrir depuis le second appareil `http://ADRESSE_IPV4_DU_SERVEUR/minichat/`. L’adresse IPv4 dépend du réseau. Le poste serveur doit rester allumé et XAMPP doit rester démarré pendant l’utilisation.

Un accès depuis le réseau local ne rend pas le site public sur Internet. Pour un hébergement public, il faut configurer un serveur et protéger les identifiants de base de données.
