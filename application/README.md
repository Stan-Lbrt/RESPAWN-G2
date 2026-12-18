# Respawn

Application web de gestion des kits pédagogiques (petites voitures avec un Raspberry Pi) :
prêts aux groupes partenaires, contrôle des accessoires au retour, signalements de bugs et leur suivi,
versions du logiciel autorisées par groupe, documents avec droits par rôle, gestion des comptes.

Projet interdisciplinaire BAC2, 2026-2027.

## Technologies

- PHP 8.1 ou plus, sans framework
- MariaDB (ou MySQL 8)
- Serveur Linux (AlmaLinux) avec Apache

## Structure

```
public/     seul dossier accessible : index.php (point d'entrée), CSS (style.css et le thème noel.css)
config/     configuration (config.php n'est pas versionné)
src/        classes PHP (namespace Respawn\, chargées automatiquement)
  Core/          routeur, contrôleur de base, connexion à la base, jeton CSRF
  Auth/          connexion des utilisateurs
  Controleurs/   un contrôleur par groupe d'écrans
  Services/      règles métier : prêts, retours, remise en service, versions, signalements, documents, comptes
  Repositories/  requêtes SQL
  Modeles/       objets et listes de valeurs (Kit, Pret, Compte, Version, Signalement, StatutKit...)
vues/       gabarits HTML
stockage/   fichiers des documents déposés (hors du dossier public, non versionnés)
sql/        création de la base et données de départ
outils/     script de création des comptes
```

Toutes les URL passent par `public/index.php`, qui appelle le bon contrôleur grâce au routeur
(`src/Core/Router.php`). Avec Apache, `public/.htaccess` redirige les URL vers `index.php`.

## Rôles

| Rôle | Ce qu'il peut faire |
| --- | --- |
| accueil | sortir un kit, enregistrer son retour, remettre un kit en service |
| developpeur | créer les versions, changer leur statut, les autoriser pour un groupe, installer une version sur un kit, suivre les signalements |
| testeur | installer une version sur un kit, suivre les signalements |
| coordination | consulter les kits, les prêts, les signalements et les versions |
| administrateur | tout ce qui précède, plus la gestion des comptes |
| partenaire | voir les prêts, les versions autorisées et les documents de son groupe, signaler un problème et suivre la réponse |

Tout le personnel peut déposer un document et choisir les rôles qui pourront le lire.

## Écrans

| Écran | URL | Accès |
| --- | --- | --- |
| Connexion | `/connexion` | tous |
| Tableau de bord | `/` | tous (contenu selon le rôle) |
| Liste et détail des kits | `/kits`, `/kits/{id}` | personnel |
| Remise en service d'un kit | `/kits/{id}` | accueil, administrateur |
| Installer une version sur un kit | `/kits/{id}` | développeur, testeur, administrateur |
| Prêts en cours et rendus | `/prets` | tous (un partenaire ne voit que ceux de son groupe) |
| Nouveau prêt | `/prets/nouveau` | accueil, administrateur |
| Retour d'un kit avec contrôle des accessoires | `/prets/{id}/retour` | accueil, administrateur |
| Signalements et suivi | `/signalements`, `/signalements/{id}` | tous (un partenaire ne voit que ceux de son groupe, sans les commentaires internes) |
| Nouveau signalement | `/signalements/nouveau` | tous |
| Faire avancer un signalement | `/signalements/{id}` | développeur, testeur, administrateur |
| Versions et autorisations | `/versions` | tous (un partenaire ne voit que les versions autorisées pour son groupe) ; modification : développeur, administrateur |
| Documents | `/documents` | tous, selon les droits du document |
| Comptes | `/comptes` | administrateur |

Règles importantes :
- un kit n'est prêté que si la version installée est autorisée pour le groupe ;
- une version interne ou retirée ne peut pas être autorisée pour un groupe ;
- un signalement garde la version réellement jouée ; si elle diffère de celle du prêt, l'écran le signale ;
- un administrateur ne peut pas modifier son propre rôle ni désactiver son compte.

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

## Dépôt de documents sur le serveur

Les fichiers envoyés sont rangés dans `stockage/documents`, en dehors du dossier `public` :
on ne peut les télécharger qu'en passant par l'application, qui vérifie les droits.
Sur le serveur (AlmaLinux), Apache doit pouvoir écrire dans ce dossier :
```
sudo chown apache:apache /var/www/respawn/stockage/documents
sudo semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/respawn/stockage/documents(/.*)?"
sudo restorecon -Rv /var/www/respawn/stockage/documents
```
La taille maximale est de 10 Mo : vérifier aussi `upload_max_filesize` et `post_max_size` dans `php.ini`.

## Thème de Noël

`public/css/noel.css` ajoute les couleurs de Noël, la guirlande et la neige, sans image ni police externe.
Pour revenir au thème normal, retirer la ligne `noel.css` dans `vues/layout.php`.
