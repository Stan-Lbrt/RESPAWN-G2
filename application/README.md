# Respawn

Application web de gestion des kits pédagogiques (petites voitures avec un Raspberry Pi) :
prêts aux groupes partenaires, contrôle des accessoires au retour, signalements de bugs.

Projet interdisciplinaire BAC2, 2026-2027.

## Technologies

- PHP 8.1 ou plus, sans framework
- MariaDB (ou MySQL 8)
- Serveur Linux (AlmaLinux) avec Apache

## Structure

```
public/     seul dossier accessible : index.php (point d'entrée), CSS
config/     configuration (config.php n'est pas versionné)
src/        classes PHP (namespace Respawn\, chargées automatiquement)
  Core/          routeur, contrôleur de base, connexion à la base, jeton CSRF
  Auth/          connexion des utilisateurs
  Controleurs/   un contrôleur par groupe d'écrans
  Services/      règles des prêts, des retours et de la remise en service
  Repositories/  requêtes SQL
  Modeles/       objets et listes de valeurs (Kit, Pret, Compte, StatutKit...)
vues/       gabarits HTML
sql/        création de la base et données de départ
outils/     script de création des comptes
```

Toutes les URL passent par `public/index.php`, qui appelle le bon contrôleur grâce au routeur
(`src/Core/Router.php`). Avec Apache, `public/.htaccess` redirige les URL vers `index.php`.

## Écrans

| Écran | URL | Accès |
| --- | --- | --- |
| Connexion | `/connexion` | tous |
| Tableau de bord | `/` | tous |
| Liste et détail des kits | `/kits`, `/kits/{id}` | personnel |
| Remise en service d'un kit | `/kits/{id}` | accueil, administrateur |
| Prêts en cours et rendus | `/prets` | tous (un partenaire ne voit que ceux de son groupe) |
| Nouveau prêt | `/prets/nouveau` | accueil, administrateur |
| Retour d'un kit avec contrôle des accessoires | `/prets/{id}/retour` | accueil, administrateur |

Pas encore faits : signalements, documents, versions autorisées, gestion des comptes.
La connexion avec Active Directory est prévue (`LdapAuthenticator`) mais désactivée dans la configuration.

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
`sql/03_vues_utilisateurs.sql` crée les vues et les utilisateurs MariaDB (remplacer `A_REMPLACER` par de vrais mots de passe avant de le lancer).
`sql/04_donnees_test.sql` ajoute des données de test (groupes partenaires, versions, kits, prêts, comptes) :
uniquement pour le développement, pas sur le serveur en service.
`sql/05_comptes.sql` crée un compte pour chaque employé et chaque membre partenaire qui n'en a pas.

Ordre des scripts : 01, 02, 03, 04, 05. Le 03 n'est pas nécessaire en local si l'application se connecte en root.

Attention : `sql/01_schema.sql` supprime puis recrée la base. Ne pas le relancer sur une base dont on veut garder les données.

## Installation en local

1. Créer la base en exécutant `sql/01_schema.sql`, `sql/02_donnees.sql`, `sql/04_donnees_test.sql`
   puis `sql/05_comptes.sql`,
   avec phpMyAdmin (onglet Importer) ou en ligne de commande depuis le dossier `application` :
   ```
   mysql -u root -p < sql/01_schema.sql
   mysql -u root -p < sql/02_donnees.sql
   mysql -u root -p < sql/04_donnees_test.sql
   mysql -u root -p < sql/05_comptes.sql
   ```
2. Copier `config/config.exemple.php` en `config/config.php` et l'adapter.
3. Lancer le serveur de développement depuis le dossier `application` :
   ```
   php -S localhost:8080 -t public public/index.php
   ```
4. Ouvrir http://localhost:8080 et se connecter avec un compte de test (mot de passe au début de `sql/04_donnees_test.sql`) :
   - `tthiry@respawn.local` : accueil
   - `ewillems@respawn.local` : développeur
   - `nbrunet@respawn.local` : administrateur
   - `sami.laurent@petitscodeurs.test` : partenaire

Sans les données de test, `php outils/creer_comptes.php` crée les comptes des employés avec un mot de passe provisoire à choisir.
