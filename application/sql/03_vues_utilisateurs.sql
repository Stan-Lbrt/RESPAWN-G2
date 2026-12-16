-- =====================================================================
-- Respawn : vues utiles et comptes MariaDB (moindre privilège)
-- À lancer après 01_schema.sql et 02_donnees.sql, en root.
-- Remplacer les mots de passe avant exécution.
-- =====================================================================
USE respawn;

-- Prêts en cours (accueil et bancs de test : « où est chaque kit ? »)
CREATE OR REPLACE VIEW v_prets_en_cours AS
SELECT p.id_pret, p.id_kit, g.nom AS groupe, v.numero AS version,
       p.date_sortie, p.date_retour_prevue,
       (p.date_retour_prevue < CURRENT_DATE) AS en_retard,
       CONCAT(e.prenom, ' ', e.nom) AS remis_par
FROM pret p
JOIN groupe_partenaire g ON g.id_groupe = p.id_groupe
JOIN version_logiciel v  ON v.id_version = p.id_version
JOIN employe e           ON e.id_employe = p.id_employe_sortie
WHERE p.date_retour IS NULL;

-- Accessoires manquants ou abîmés au retour (avant de reprêter un kit)
CREATE OR REPLACE VIEW v_kits_incomplets AS
SELECT p.id_kit, p.id_pret, a.libelle AS accessoire, c.quantite_rendue,
       ck.quantite AS quantite_attendue, c.etat
FROM controle_retour c
JOIN pret p             ON p.id_pret = c.id_pret
JOIN accessoire a       ON a.id_accessoire = c.id_accessoire
JOIN composition_kit ck ON ck.id_kit = p.id_kit AND ck.id_accessoire = c.id_accessoire
WHERE c.etat <> 'ok' OR c.quantite_rendue < ck.quantite;

-- Suivi visible par les partenaires (ce qui se passe après leur signalement)
CREATE OR REPLACE VIEW v_suivi_partenaire AS
SELECT s.id_signalement, s.titre, s.statut, p.id_groupe, v.numero AS version,
       f.date_suivi, f.nouveau_statut, f.commentaire
FROM signalement s
JOIN pret p             ON p.id_pret = s.id_pret
JOIN version_logiciel v ON v.id_version = s.id_version
LEFT JOIN suivi_signalement f ON f.id_signalement = s.id_signalement AND f.visible_partenaire = TRUE;

-- ---------------------------------------------------------------------
-- Comptes MariaDB
-- ---------------------------------------------------------------------
-- 1) L'application PHP (même serveur) : lecture/écriture, pas de DDL
CREATE USER IF NOT EXISTS 'respawn_app'@'localhost' IDENTIFIED BY 'A_REMPLACER';
GRANT SELECT, INSERT, UPDATE ON respawn.* TO 'respawn_app'@'localhost';
GRANT DELETE ON respawn.composition_kit      TO 'respawn_app'@'localhost';
GRANT DELETE ON respawn.autorisation_version TO 'respawn_app'@'localhost';
GRANT DELETE ON respawn.acces_document       TO 'respawn_app'@'localhost';

-- 2) Sauvegarde (mariadb-dump lancé par cron)
CREATE USER IF NOT EXISTS 'respawn_backup'@'localhost' IDENTIFIED BY 'A_REMPLACER';
GRANT SELECT, SHOW VIEW, LOCK TABLES, TRIGGER, EVENT ON respawn.* TO 'respawn_backup'@'localhost';
GRANT PROCESS ON *.* TO 'respawn_backup'@'localhost';

-- 3) Développeurs : lecture seule depuis le VLAN Développement (192.168.0.32/27)
CREATE USER IF NOT EXISTS 'respawn_lecture'@'192.168.0.32/255.255.255.224' IDENTIFIED BY 'A_REMPLACER';
GRANT SELECT ON respawn.* TO 'respawn_lecture'@'192.168.0.32/255.255.255.224';

FLUSH PRIVILEGES;
