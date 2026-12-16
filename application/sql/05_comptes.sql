-- =====================================================================
-- Respawn : un compte pour chaque employé et chaque membre partenaire
-- À lancer après 04_donnees_test.sql. Peut être relancé : les comptes
-- qui existent déjà ne sont pas modifiés.
-- =====================================================================
USE respawn;

-- Même mot de passe provisoire que les comptes de test
SET @mdp = (SELECT mot_de_passe_hash FROM compte WHERE adresse = 'tthiry@respawn.local');

-- Employés : le rôle dépend du département
INSERT INTO compte (adresse, mot_de_passe_hash, id_role, id_employe)
SELECT CONCAT(e.identifiant, '@respawn.local'), @mdp, r.id_role, e.id_employe
FROM employe e
JOIN role r ON r.libelle = CASE e.code_departement
    WHEN 'ACC' THEN 'accueil'
    WHEN 'DEV' THEN 'developpeur'
    WHEN 'TES' THEN 'testeur'
    WHEN 'COO' THEN 'coordination'
  END
LEFT JOIN compte c ON c.id_employe = e.id_employe
WHERE c.id_compte IS NULL AND e.actif = TRUE;

-- Membres des groupes partenaires
INSERT INTO compte (adresse, mot_de_passe_hash, id_role, id_membre)
SELECT n.adresse, @mdp, r.id_role, m.id_membre
FROM (
    SELECT 'Julie' AS prenom, 'Martin' AS nom, 'julie.martin@petitscodeurs.test' AS adresse
    UNION ALL SELECT 'Inès', 'Bodart', 'ines.bodart@stjoseph.test'
    UNION ALL SELECT 'Théo', 'Simon',  'theo.simon@legarage.test'
) n
JOIN membre_groupe m ON m.prenom = n.prenom AND m.nom = n.nom
JOIN role r ON r.libelle = 'partenaire'
LEFT JOIN compte c ON c.id_membre = m.id_membre
WHERE c.id_compte IS NULL;

SELECT r.libelle AS role, COUNT(*) AS comptes
FROM compte c JOIN role r ON r.id_role = c.id_role
GROUP BY r.libelle;
