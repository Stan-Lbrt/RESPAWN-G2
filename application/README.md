# Respawn

Application web de gestion des kits pédagogiques (petites voitures avec un Raspberry Pi) :
prêts aux groupes partenaires, contrôle des accessoires au retour, signalements de bugs.

Projet interdisciplinaire BAC2, 2026-2027.

## Technologies

- PHP 8.1 ou plus, sans framework
- MariaDB (ou MySQL 8)
- Serveur Linux (Ubuntu Server) avec Apache

## Structure

```
public/     seul dossier accessible : index.php (point d'entrée), CSS
config/     configuration (config.php n'est pas versionné)
src/        classes PHP (namespace Respawn\, chargées automatiquement)
vues/       gabarits HTML
sql/        création de la base et données de départ
```

Toutes les URL passent par `public/index.php`, qui appelle le bon contrôleur grâce au routeur
(`src/Core/Router.php`). Avec Apache, `public/.htaccess` redirige les URL vers `index.php`.

## Base de données

La base `respawn` compte 20 tables :

- organisation interne : `departement`, `fonction`, `employe`, `type_materiel`, `materiel`
- partenaires : `groupe_partenaire`, `membre_groupe`
- comptes : `role`, `compte`
- logiciel embarqué : `version_logiciel`, `autorisation_version`
- kits : `kit`, `accessoire`, `composition_kit`
- prêts : `pret`, `controle_retour`
- signalements : `signalement`, `suivi_signalement`
- documents : `document`, `acces_document`

`sql/02_donnees.sql` remplit les départements, fonctions, employés, types de matériel, matériel et rôles.
`sql/04_donnees_test.sql` ajoute des données de test (groupes partenaires, versions, kits, prêts, comptes) :
uniquement pour le développement, pas sur le serveur en service.

Attention : `sql/01_schema.sql` supprime puis recrée la base. Ne pas le relancer sur une base dont on veut garder les données.

## Installation en local

1. Créer la base en exécutant `sql/01_schema.sql`, `sql/02_donnees.sql` puis `sql/04_donnees_test.sql`,
   avec phpMyAdmin (onglet Importer) ou en ligne de commande depuis le dossier `application` :
   ```
   mysql -u root -p < sql/01_schema.sql
   mysql -u root -p < sql/02_donnees.sql
   mysql -u root -p < sql/04_donnees_test.sql
   ```
2. Copier `config/config.exemple.php` en `config/config.php` et l'adapter.
3. Lancer le serveur de développement depuis le dossier `application` :
   ```
   php -S localhost:8080 -t public public/index.php
   ```
4. Ouvrir http://localhost:8080
