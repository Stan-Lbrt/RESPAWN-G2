-- =====================================================================
-- Respawn : données de TEST pour développer le PHP
-- À lancer après 01_schema.sql et 02_donnees.sql. Ne pas charger en production.
-- Tous les comptes de test ont le mot de passe : Respawn2026!
-- (hash généré avec password_hash(), vérifiable avec password_verify())
-- =====================================================================
USE respawn;
SET @mdp = '$2y$10$CaY6LZiR5miUDa8T7/x0ouG9qT1TtNXEQZ5ynjTuRuwKHSHMou59C';

-- ---------- Groupes partenaires et membres ----------
INSERT INTO groupe_partenaire (id_groupe, nom, type_groupe, email_contact, telephone) VALUES
  (1, 'ASBL Les Petits Codeurs',      'association', 'contact@petitscodeurs.test', '081 00 00 01'),
  (2, 'École Saint-Joseph (5e)',      'ecole',       'info@stjoseph.test',         '081 00 00 02'),
  (3, 'Maison de jeunes Le Garage',   'association', 'accueil@legarage.test',      NULL);

INSERT INTO membre_groupe (id_membre, prenom, nom, id_groupe) VALUES
  (1, 'Sami',   'Laurent', 1),
  (2, 'Julie',  'Martin',  1),
  (3, 'Louis',  'Henry',   2),
  (4, 'Inès',   'Bodart',  2),
  (5, 'Théo',   'Simon',   3);

-- ---------- Versions du logiciel embarqué et autorisations ----------
INSERT INTO version_logiciel (id_version, numero, date_publication, statut, description) VALUES
  (1, '1.0.0', '2026-09-01', 'publiee', 'Première version : conduite à la télécommande'),
  (2, '1.1.0', '2026-10-15', 'publiee', 'Ajout du capteur ultrason (arrêt devant obstacle)'),
  (3, '1.2.0', NULL,         'en_test', 'Suivi de ligne, en test chez les partenaires'),
  (4, '1.3.0', NULL,         'interne', 'Mode programmation par blocs, interne');

INSERT INTO autorisation_version (id_groupe, id_version, date_autorisation) VALUES
  (1, 2, '2026-10-16'), (1, 3, '2026-11-20'),
  (2, 2, '2026-10-20'),
  (3, 1, '2026-09-05'), (3, 2, '2026-10-16');

-- ---------- Accessoires et kits ----------
INSERT INTO accessoire (id_accessoire, libelle) VALUES
  (1, 'Télécommande'), (2, 'Câble USB-C'), (3, 'Batterie'), (4, 'Chargeur'),
  (5, 'Housse'), (6, 'Carte microSD'), (7, 'Capteur ultrason');

INSERT INTO kit (id_kit, numero_serie_rpi, modele_voiture, date_acquisition, statut, id_version_installee) VALUES
  ('KIT-001', 'RPI4-100000a1', 'Voiture RPi 4',         '2026-08-20', 'prete',         3),
  ('KIT-002', 'RPI4-100000a2', 'Voiture RPi 4',         '2026-08-20', 'prete',         2),
  ('KIT-003', 'RPI4-100000a3', 'Voiture RPi 4',         '2026-08-20', 'en_controle',   2),
  ('KIT-004', 'RPZ2-200000b1', 'Voiture RPi Zero 2 W',  '2026-09-10', 'disponible',    2),
  ('KIT-005', 'RPZ2-200000b2', 'Voiture RPi Zero 2 W',  '2026-09-10', 'disponible',    1),
  ('KIT-006', 'RPZ2-200000b3', 'Voiture RPi Zero 2 W',  '2026-09-10', 'en_reparation', NULL);

-- Chaque kit : 1 de chaque accessoire, sauf 2 batteries
INSERT INTO composition_kit (id_kit, id_accessoire, quantite)
SELECT k.id_kit, a.id_accessoire, IF(a.libelle = 'Batterie', 2, 1)
FROM kit k CROSS JOIN accessoire a;

-- ---------- Comptes de test (un par rôle + 2 partenaires) ----------
INSERT INTO compte (adresse, mot_de_passe_hash, id_role, id_employe, id_membre) VALUES
  ('nbrunet@respawn.local',  @mdp, (SELECT id_role FROM role WHERE libelle = 'administrateur'), 'EMP-020', NULL),
  ('tthiry@respawn.local',   @mdp, (SELECT id_role FROM role WHERE libelle = 'accueil'),        'EMP-001', NULL),
  ('nlebrun@respawn.local',  @mdp, (SELECT id_role FROM role WHERE libelle = 'accueil'),        'EMP-002', NULL),
  ('ewillems@respawn.local', @mdp, (SELECT id_role FROM role WHERE libelle = 'developpeur'),    'EMP-005', NULL),
  ('ibailly@respawn.local',  @mdp, (SELECT id_role FROM role WHERE libelle = 'developpeur'),    'EMP-006', NULL),
  ('alefevre@respawn.local', @mdp, (SELECT id_role FROM role WHERE libelle = 'testeur'),        'EMP-013', NULL),
  ('amasson@respawn.local',  @mdp, (SELECT id_role FROM role WHERE libelle = 'coordination'),   'EMP-021', NULL),
  ('sami.laurent@petitscodeurs.test', @mdp, (SELECT id_role FROM role WHERE libelle = 'partenaire'), NULL, 1),
  ('louis.henry@stjoseph.test',       @mdp, (SELECT id_role FROM role WHERE libelle = 'partenaire'), NULL, 3);

-- ---------- Prêts ----------
-- 1 : rendu, il manquait la télécommande (cas du cahier des charges)
-- 2 : en cours, dans les temps        3 : en cours, en retard
INSERT INTO pret (id_pret, date_sortie, date_retour_prevue, date_retour, etat_depart, etat_retour,
                  remarque_retour, id_kit, id_groupe, id_version, id_employe_sortie, id_employe_retour) VALUES
  (1, '2026-11-03 09:30:00', '2026-11-17', '2026-11-17 16:10:00', 'bon', 'use',
      'Rendu dans sa housse, télécommande absente', 'KIT-003', 2, 2, 'EMP-002', 'EMP-003'),
  (2, '2026-12-07 10:00:00', '2026-12-21', NULL, 'bon', NULL, NULL, 'KIT-001', 1, 3, 'EMP-002', NULL),
  (3, '2026-11-24 14:00:00', '2026-12-08', NULL, 'bon', NULL, NULL, 'KIT-002', 3, 2, 'EMP-001', NULL);

INSERT INTO controle_retour (id_pret, id_accessoire, quantite_rendue, etat) VALUES
  (1, 1, 0, 'manquant'), (1, 2, 1, 'ok'), (1, 3, 2, 'ok'), (1, 4, 1, 'ok'),
  (1, 5, 1, 'ok'),       (1, 6, 1, 'ok'), (1, 7, 1, 'abime');

-- ---------- Signalements et suivi ----------
INSERT INTO signalement (id_signalement, date_signalement, titre, description, conditions_test,
                         gravite, statut, id_pret, id_version, id_compte_auteur, id_employe_assigne) VALUES
  (1, '2026-11-12 11:20:00', 'La voiture ne s''arrête pas devant les obstacles',
      'Le capteur ne réagit pas quand la voiture roule vite.',
      'Classe, sol carrelé, 6 élèves, batterie à moitié', 'majeure', 'corrige', 1, 2,
      (SELECT id_compte FROM compte WHERE adresse = 'louis.henry@stjoseph.test'), 'EMP-006'),
  (2, '2026-12-10 15:45:00', 'Le suivi de ligne perd la ligne dans les virages',
      'Dans les virages serrés, la voiture sort de la ligne noire.',
      'Local de l''ASBL, ruban noir sur sol clair, lumière du jour', 'mineure', 'en_analyse', 2, 3,
      (SELECT id_compte FROM compte WHERE adresse = 'sami.laurent@petitscodeurs.test'), 'EMP-005');

INSERT INTO suivi_signalement (date_suivi, nouveau_statut, commentaire, visible_partenaire, id_signalement, id_employe) VALUES
  ('2026-11-13 09:00:00', 'en_analyse',    'Bug reproduit sur le banc avec la version 1.1.0.', TRUE,  1, 'EMP-013'),
  ('2026-11-14 10:30:00', 'en_correction', 'Fréquence de lecture du capteur trop basse.',      FALSE, 1, 'EMP-006'),
  ('2026-11-20 17:00:00', 'corrige',       'Corrigé dans la version 1.2.0, disponible pour votre groupe.', TRUE, 1, 'EMP-006'),
  ('2026-12-11 09:15:00', 'en_analyse',    'Merci, nous testons sur le banc cette semaine.',   TRUE,  2, 'EMP-005');

-- ---------- Documents et droits ----------
INSERT INTO document (id_document, titre, categorie, chemin_fichier, id_version, id_employe_auteur) VALUES
  (1, 'Installer la version 1.2.0 sur la voiture', 'consigne',        'consignes/installation-1.2.0.pdf', 3, 'EMP-008'),
  (2, 'Note de correction : capteur ultrason',     'note_correction', 'notes/correction-ultrason.md',     3, 'EMP-006'),
  (3, 'Plan de test du suivi de ligne',            'dossier_interne', 'tests/plan-suivi-ligne.docx',      3, 'EMP-013');

INSERT INTO acces_document (id_document, id_role)
SELECT 1, id_role FROM role;                               -- consigne : tout le monde
INSERT INTO acces_document (id_document, id_role)
SELECT 2, id_role FROM role WHERE libelle IN ('developpeur','testeur','administrateur');
INSERT INTO acces_document (id_document, id_role)
SELECT 3, id_role FROM role WHERE libelle IN ('developpeur','testeur');
