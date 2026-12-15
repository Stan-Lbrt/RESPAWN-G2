-- =====================================================================
-- Respawn : script de création de la base (MariaDB 10.11+ ou MySQL 8.0.16+)
-- =====================================================================
DROP DATABASE IF EXISTS respawn;
CREATE DATABASE respawn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE respawn;

-- ---------------------------------------------------------------------
-- Organisation interne : départements, fonctions, employés, matériel
-- ---------------------------------------------------------------------
CREATE TABLE departement (
  code_departement CHAR(3)      NOT NULL,
  libelle          VARCHAR(60)  NOT NULL,
  CONSTRAINT pk_departement PRIMARY KEY (code_departement),
  CONSTRAINT uq_departement_libelle UNIQUE (libelle)
) ENGINE=InnoDB;

CREATE TABLE fonction (
  id_fonction INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle     VARCHAR(60)  NOT NULL,
  CONSTRAINT pk_fonction PRIMARY KEY (id_fonction),
  CONSTRAINT uq_fonction_libelle UNIQUE (libelle)
) ENGINE=InnoDB;

CREATE TABLE employe (
  id_employe       VARCHAR(10)  NOT NULL,          -- ex. EMP-001
  prenom           VARCHAR(50)  NOT NULL,
  nom              VARCHAR(50)  NOT NULL,
  identifiant      VARCHAR(30)  NOT NULL,          -- login AD
  actif            BOOLEAN      NOT NULL DEFAULT TRUE,
  code_departement CHAR(3)      NOT NULL,
  id_fonction      INT UNSIGNED NOT NULL,
  CONSTRAINT pk_employe PRIMARY KEY (id_employe),
  CONSTRAINT uq_employe_identifiant UNIQUE (identifiant),
  CONSTRAINT fk_employe_departement FOREIGN KEY (code_departement) REFERENCES departement (code_departement),
  CONSTRAINT fk_employe_fonction    FOREIGN KEY (id_fonction)      REFERENCES fonction (id_fonction)
) ENGINE=InnoDB;

CREATE TABLE type_materiel (
  id_type_materiel INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle          VARCHAR(40)  NOT NULL,
  CONSTRAINT pk_type_materiel PRIMARY KEY (id_type_materiel),
  CONSTRAINT uq_type_materiel_libelle UNIQUE (libelle)
) ENGINE=InnoDB;

CREATE TABLE materiel (
  id_materiel      VARCHAR(12)  NOT NULL,          -- ex. DEV-FIX-01
  id_type_materiel INT UNSIGNED NOT NULL,
  code_departement CHAR(3)      NOT NULL,
  type_usage       ENUM('individuel','partage') NOT NULL,
  connecte_reseau  BOOLEAN      NOT NULL DEFAULT TRUE,
  id_employe       VARCHAR(10)  NULL,              -- attributaire si usage individuel
  CONSTRAINT pk_materiel PRIMARY KEY (id_materiel),
  CONSTRAINT fk_materiel_type        FOREIGN KEY (id_type_materiel) REFERENCES type_materiel (id_type_materiel),
  CONSTRAINT fk_materiel_departement FOREIGN KEY (code_departement) REFERENCES departement (code_departement),
  CONSTRAINT fk_materiel_employe     FOREIGN KEY (id_employe)       REFERENCES employe (id_employe),
  CONSTRAINT ck_materiel_usage CHECK (
    (type_usage = 'individuel' AND id_employe IS NOT NULL) OR
    (type_usage = 'partage'    AND id_employe IS NULL))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Partenaires (associations, écoles) et leurs membres
-- ---------------------------------------------------------------------
CREATE TABLE groupe_partenaire (
  id_groupe     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom           VARCHAR(100) NOT NULL,
  type_groupe   ENUM('association','ecole','autre') NOT NULL,
  email_contact VARCHAR(120) NULL,
  telephone     VARCHAR(20)  NULL,
  CONSTRAINT pk_groupe_partenaire PRIMARY KEY (id_groupe),
  CONSTRAINT uq_groupe_nom UNIQUE (nom)
) ENGINE=InnoDB;

CREATE TABLE membre_groupe (
  id_membre INT UNSIGNED NOT NULL AUTO_INCREMENT,
  prenom    VARCHAR(50)  NOT NULL,
  nom       VARCHAR(50)  NOT NULL,
  actif     BOOLEAN      NOT NULL DEFAULT TRUE,
  id_groupe INT UNSIGNED NOT NULL,
  CONSTRAINT pk_membre_groupe PRIMARY KEY (id_membre),
  CONSTRAINT fk_membre_groupe FOREIGN KEY (id_groupe) REFERENCES groupe_partenaire (id_groupe)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Comptes et niveaux de permission (une adresse unique par utilisateur)
-- ---------------------------------------------------------------------
CREATE TABLE role (
  id_role     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle     VARCHAR(40)  NOT NULL,
  description VARCHAR(255) NULL,
  CONSTRAINT pk_role PRIMARY KEY (id_role),
  CONSTRAINT uq_role_libelle UNIQUE (libelle)
) ENGINE=InnoDB;

CREATE TABLE compte (
  id_compte         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  adresse           VARCHAR(120) NOT NULL,         -- adresse unique de connexion
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  actif             BOOLEAN      NOT NULL DEFAULT TRUE,
  date_creation     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_role           INT UNSIGNED NOT NULL,
  id_employe        VARCHAR(10)  NULL,
  id_membre         INT UNSIGNED NULL,
  CONSTRAINT pk_compte PRIMARY KEY (id_compte),
  CONSTRAINT uq_compte_adresse UNIQUE (adresse),
  CONSTRAINT uq_compte_employe UNIQUE (id_employe),
  CONSTRAINT uq_compte_membre  UNIQUE (id_membre),
  CONSTRAINT fk_compte_role    FOREIGN KEY (id_role)    REFERENCES role (id_role),
  CONSTRAINT fk_compte_employe FOREIGN KEY (id_employe) REFERENCES employe (id_employe),
  CONSTRAINT fk_compte_membre  FOREIGN KEY (id_membre)  REFERENCES membre_groupe (id_membre),
  -- un compte appartient soit à un employé, soit à un membre partenaire
  CONSTRAINT ck_compte_titulaire CHECK (
    (id_employe IS NOT NULL AND id_membre IS NULL) OR
    (id_employe IS NULL AND id_membre IS NOT NULL))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Versions du logiciel embarqué et autorisations par groupe
-- ---------------------------------------------------------------------
CREATE TABLE version_logiciel (
  id_version       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero           VARCHAR(20)  NOT NULL,          -- ex. 1.4.2
  date_publication DATE         NULL,
  statut           ENUM('interne','en_test','publiee','retiree') NOT NULL DEFAULT 'interne',
  description      TEXT         NULL,
  CONSTRAINT pk_version_logiciel PRIMARY KEY (id_version),
  CONSTRAINT uq_version_numero UNIQUE (numero)
) ENGINE=InnoDB;

CREATE TABLE autorisation_version (
  id_groupe         INT UNSIGNED NOT NULL,
  id_version        INT UNSIGNED NOT NULL,
  date_autorisation DATE         NOT NULL,
  CONSTRAINT pk_autorisation_version PRIMARY KEY (id_groupe, id_version),
  CONSTRAINT fk_autorisation_groupe  FOREIGN KEY (id_groupe)  REFERENCES groupe_partenaire (id_groupe),
  CONSTRAINT fk_autorisation_version FOREIGN KEY (id_version) REFERENCES version_logiciel (id_version)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Kits (voiture + Raspberry) et accessoires
-- ---------------------------------------------------------------------
CREATE TABLE kit (
  id_kit                VARCHAR(10)  NOT NULL,     -- ex. KIT-001
  numero_serie_rpi      VARCHAR(40)  NOT NULL,
  modele_voiture        VARCHAR(60)  NOT NULL,
  date_acquisition      DATE         NULL,
  statut                ENUM('disponible','prete','en_controle','en_reparation','retire') NOT NULL DEFAULT 'disponible',
  id_version_installee  INT UNSIGNED NULL,
  CONSTRAINT pk_kit PRIMARY KEY (id_kit),
  CONSTRAINT uq_kit_serie UNIQUE (numero_serie_rpi),
  CONSTRAINT fk_kit_version FOREIGN KEY (id_version_installee) REFERENCES version_logiciel (id_version)
) ENGINE=InnoDB;

CREATE TABLE accessoire (
  id_accessoire INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle       VARCHAR(60)  NOT NULL,
  CONSTRAINT pk_accessoire PRIMARY KEY (id_accessoire),
  CONSTRAINT uq_accessoire_libelle UNIQUE (libelle)
) ENGINE=InnoDB;

CREATE TABLE composition_kit (
  id_kit        VARCHAR(10)      NOT NULL,
  id_accessoire INT UNSIGNED     NOT NULL,
  quantite      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  CONSTRAINT pk_composition_kit PRIMARY KEY (id_kit, id_accessoire),
  CONSTRAINT fk_composition_kit        FOREIGN KEY (id_kit)        REFERENCES kit (id_kit),
  CONSTRAINT fk_composition_accessoire FOREIGN KEY (id_accessoire) REFERENCES accessoire (id_accessoire),
  CONSTRAINT ck_composition_quantite CHECK (quantite > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Prêts de kits aux groupes et contrôle au retour
-- ---------------------------------------------------------------------
CREATE TABLE pret (
  id_pret            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_sortie        DATETIME     NOT NULL,
  date_retour_prevue DATE         NOT NULL,
  date_retour        DATETIME     NULL,            -- NULL = prêt en cours
  etat_depart        ENUM('neuf','bon','use','defectueux') NOT NULL,
  etat_retour        ENUM('neuf','bon','use','defectueux') NULL,
  remarque_retour    TEXT         NULL,
  id_kit             VARCHAR(10)  NOT NULL,
  id_groupe          INT UNSIGNED NOT NULL,
  id_version         INT UNSIGNED NOT NULL,        -- version installée au départ
  id_employe_sortie  VARCHAR(10)  NOT NULL,        -- agent d'accueil qui remet le kit
  id_employe_retour  VARCHAR(10)  NULL,            -- agent d'accueil qui le reçoit
  CONSTRAINT pk_pret PRIMARY KEY (id_pret),
  CONSTRAINT fk_pret_kit            FOREIGN KEY (id_kit)            REFERENCES kit (id_kit),
  CONSTRAINT fk_pret_groupe         FOREIGN KEY (id_groupe)         REFERENCES groupe_partenaire (id_groupe),
  CONSTRAINT fk_pret_version        FOREIGN KEY (id_version)        REFERENCES version_logiciel (id_version),
  CONSTRAINT fk_pret_employe_sortie FOREIGN KEY (id_employe_sortie) REFERENCES employe (id_employe),
  CONSTRAINT fk_pret_employe_retour FOREIGN KEY (id_employe_retour) REFERENCES employe (id_employe),
  CONSTRAINT ck_pret_dates CHECK (date_retour IS NULL OR date_retour >= date_sortie),
  CONSTRAINT ck_pret_retour CHECK (
    (date_retour IS NULL AND etat_retour IS NULL AND id_employe_retour IS NULL) OR
    (date_retour IS NOT NULL AND etat_retour IS NOT NULL AND id_employe_retour IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE controle_retour (
  id_pret         INT UNSIGNED     NOT NULL,
  id_accessoire   INT UNSIGNED     NOT NULL,
  quantite_rendue TINYINT UNSIGNED NOT NULL,
  etat            ENUM('ok','abime','manquant') NOT NULL,
  CONSTRAINT pk_controle_retour PRIMARY KEY (id_pret, id_accessoire),
  CONSTRAINT fk_controle_pret       FOREIGN KEY (id_pret)       REFERENCES pret (id_pret),
  CONSTRAINT fk_controle_accessoire FOREIGN KEY (id_accessoire) REFERENCES accessoire (id_accessoire)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Signalements de bugs et leur suivi
-- ---------------------------------------------------------------------
CREATE TABLE signalement (
  id_signalement     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_signalement   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  titre              VARCHAR(150) NOT NULL,
  description        TEXT         NOT NULL,
  conditions_test    TEXT         NULL,            -- lieu, nb de joueurs, réseau, etc.
  gravite            ENUM('mineure','majeure','bloquante') NOT NULL,
  statut             ENUM('nouveau','en_analyse','en_correction','corrige','ferme','rejete') NOT NULL DEFAULT 'nouveau',
  id_pret            INT UNSIGNED NOT NULL,        -- donne le kit et le groupe
  id_version         INT UNSIGNED NOT NULL,        -- version effectivement utilisée
  id_compte_auteur   INT UNSIGNED NOT NULL,
  id_employe_assigne VARCHAR(10)  NULL,
  CONSTRAINT pk_signalement PRIMARY KEY (id_signalement),
  CONSTRAINT fk_signalement_pret    FOREIGN KEY (id_pret)            REFERENCES pret (id_pret),
  CONSTRAINT fk_signalement_version FOREIGN KEY (id_version)         REFERENCES version_logiciel (id_version),
  CONSTRAINT fk_signalement_auteur  FOREIGN KEY (id_compte_auteur)   REFERENCES compte (id_compte),
  CONSTRAINT fk_signalement_assigne FOREIGN KEY (id_employe_assigne) REFERENCES employe (id_employe)
) ENGINE=InnoDB;

CREATE TABLE suivi_signalement (
  id_suivi           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_suivi         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nouveau_statut     ENUM('nouveau','en_analyse','en_correction','corrige','ferme','rejete') NOT NULL,
  commentaire        TEXT         NOT NULL,
  visible_partenaire BOOLEAN      NOT NULL DEFAULT TRUE,
  id_signalement     INT UNSIGNED NOT NULL,
  id_employe         VARCHAR(10)  NOT NULL,
  CONSTRAINT pk_suivi_signalement PRIMARY KEY (id_suivi),
  CONSTRAINT fk_suivi_signalement FOREIGN KEY (id_signalement) REFERENCES signalement (id_signalement),
  CONSTRAINT fk_suivi_employe     FOREIGN KEY (id_employe)     REFERENCES employe (id_employe)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Documents et droits d'accès par rôle
-- ---------------------------------------------------------------------
CREATE TABLE document (
  id_document       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titre             VARCHAR(150) NOT NULL,
  categorie         ENUM('consigne','note_correction','dossier_interne','communication') NOT NULL,
  chemin_fichier    VARCHAR(255) NOT NULL,
  date_ajout        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_version        INT UNSIGNED NULL,             -- document lié à une version
  id_employe_auteur VARCHAR(10)  NOT NULL,
  CONSTRAINT pk_document PRIMARY KEY (id_document),
  CONSTRAINT fk_document_version FOREIGN KEY (id_version)        REFERENCES version_logiciel (id_version),
  CONSTRAINT fk_document_auteur  FOREIGN KEY (id_employe_auteur) REFERENCES employe (id_employe)
) ENGINE=InnoDB;

CREATE TABLE acces_document (
  id_document INT UNSIGNED NOT NULL,
  id_role     INT UNSIGNED NOT NULL,
  CONSTRAINT pk_acces_document PRIMARY KEY (id_document, id_role),
  CONSTRAINT fk_acces_document FOREIGN KEY (id_document) REFERENCES document (id_document),
  CONSTRAINT fk_acces_role     FOREIGN KEY (id_role)     REFERENCES role (id_role)
) ENGINE=InnoDB;
