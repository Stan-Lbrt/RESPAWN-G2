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
public/     seul dossier accessible depuis le navigateur
config/     configuration (config.php n'est pas versionné)
```

## Installation en local

1. Copier `config/config.exemple.php` en `config/config.php` et l'adapter.
2. Lancer le serveur de développement depuis le dossier `application` :
   ```
   php -S localhost:8080 -t public
   ```
3. Ouvrir http://localhost:8080
