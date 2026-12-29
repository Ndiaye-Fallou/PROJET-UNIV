-- ============================================================
-- UnivManager — Données de démonstration
-- Comptes : admin@univ.fr / Admin123!
--           prof@univ.fr / Prof123!
--           etudiant@univ.fr / Etud123!
-- ============================================================
USE `univ_manager`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `journal_activites`;
TRUNCATE TABLE `utilisateurs`;
TRUNCATE TABLE `emploi_du_temps`;
TRUNCATE TABLE `notes`;
TRUNCATE TABLE `inscriptions`;
TRUNCATE TABLE `cours`;
TRUNCATE TABLE `etudiants`;
TRUNCATE TABLE `enseignants`;
TRUNCATE TABLE `departements`;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `departements` (`id`, `code`, `nom`, `description`) VALUES
(1, 'INFO',  'Informatique',                'Génie logiciel, systèmes, données et intelligence artificielle'),
(2, 'MATH',  'Mathématiques',               'Analyse, algèbre, probabilités et modélisation'),
(3, 'PHYS',  'Physique',                    'Mécanique, électromagnétisme et physique appliquée'),
(4, 'ECON',  'Économie & Gestion',          'Microéconomie, gestion et comptabilité'),
(5, 'DROIT', 'Droit & Sciences Politiques', 'Droit civil, droit public et relations internationales');

INSERT INTO `enseignants` (`id`, `matricule`, `nom`, `prenom`, `email`, `telephone`, `specialite`, `grade`, `departement_id`, `statut`) VALUES
(1, 'ENS-2019-001', 'Moreau',    'Bernard',  'bernard.moreau@univ.fr',    '01 42 10 20 01', 'Systèmes d''exploitation',        'Professeur',              1, 'actif'),
(2, 'ENS-2020-014', 'Dubois',    'Claire',   'claire.dubois@univ.fr',     '01 42 10 20 02', 'Génie logiciel & Web',            'Maître de conférences',   1, 'actif'),
(3, 'ENS-2021-008', 'Benali',    'Karim',    'karim.benali@univ.fr',      '01 42 10 20 03', 'Bases de données & IA',           'Maître de conférences',   1, 'actif'),
(4, 'ENS-2016-003', 'Laurent',   'Sophie',   'sophie.laurent@univ.fr',    '01 42 10 20 04', 'Analyse fonctionnelle',           'Professeur',              2, 'actif'),
(5, 'ENS-2022-019', 'Mercier',   'Julien',   'julien.mercier@univ.fr',    '01 42 10 20 05', 'Algèbre & géométrie',             'Maître de conférences',   2, 'actif'),
(6, 'ENS-2021-022', 'Haddad',    'Nadia',    'nadia.haddad@univ.fr',      '01 42 10 20 06', 'Électromagnétisme',               'Maître de conférences',   3, 'actif'),
(7, 'ENS-2015-011', 'Lefèvre',   'Antoine',  'antoine.lefevre@univ.fr',   '01 42 10 20 07', 'Mécanique théorique',             'Professeur',              3, 'actif'),
(8, 'ENS-2023-005', 'Fontaine',  'Marie',    'marie.fontaine@univ.fr',    '01 42 10 20 08', 'Comptabilité & finance',          'Maître de conférences',   4, 'actif'),
(9, 'ENS-2017-009', 'Girard',    'Thomas',   'thomas.girard@univ.fr',     '01 42 10 20 09', 'Économie de l''entreprise',       'Professeur',              4, 'actif'),
(10,'ENS-2018-016', 'Rousseau',  'Élise',    'elise.rousseau@univ.fr',    '01 42 10 20 10', 'Droit constitutionnel',           'Maître de conférences',   5, 'actif'),
(11,'ENS-2024-031', 'Petit',     'Lucas',    'lucas.petit@univ.fr',       '01 42 10 20 11', 'Sécurité des systèmes',           'Assistant',               1, 'congé');

INSERT INTO `etudiants` (`id`, `matricule`, `nom`, `prenom`, `email`, `telephone`, `date_naissance`, `sexe`, `departement_id`, `annee`, `statut`) VALUES
(1,  'ETU-2024-001', 'Martin',   'Lucas',    'lucas.martin@etud.univ.fr',    '06 11 22 33 01', '2004-03-14', 'M', 1, 'L1', 'actif'),
(2,  'ETU-2024-002', 'Bernard',  'Emma',     'emma.bernard@etud.univ.fr',    '06 11 22 33 02', '2004-07-02', 'F', 1, 'L1', 'actif'),
(3,  'ETU-2024-003', 'Camara',   'Ibrahim',  'ibrahim.camara@etud.univ.fr',  '06 11 22 33 03', '2003-11-21', 'M', 1, 'L1', 'actif'),
(4,  'ETU-2024-004', 'Petit',    'Chloé',    'chloe.petit@etud.univ.fr',     '06 11 22 33 04', '2005-01-09', 'F', 1, 'L1', 'actif'),
(5,  'ETU-2024-005', 'Morel',    'Hugo',     'hugo.morel@etud.univ.fr',      '06 11 22 33 05', '2004-05-30', 'M', 1, 'L1', 'actif'),
(6,  'ETU-2022-106', 'Leroy',    'Inès',     'ines.leroy@etud.univ.fr',      '06 11 22 33 06', '2002-09-18', 'F', 1, 'L3', 'actif'),
(7,  'ETU-2022-107', 'Garnier',  'Théo',     'theo.garnier@etud.univ.fr',    '06 11 22 33 07', '2003-02-11', 'M', 1, 'L3', 'actif'),
(8,  'ETU-2022-108', 'Faure',    'Manon',    'manon.faure@etud.univ.fr',     '06 11 22 33 08', '2002-12-05', 'F', 1, 'L3', 'actif'),
(9,  'ETU-2021-204', 'Roux',     'Nathan',   'nathan.roux@etud.univ.fr',     '06 11 22 33 09', '2001-06-27', 'M', 1, 'M1', 'actif'),
(10, 'ETU-2024-011', 'Vincent',  'Jade',     'jade.vincent@etud.univ.fr',    '06 11 22 33 10', '2004-08-16', 'F', 2, 'L1', 'actif'),
(11, 'ETU-2024-012', 'Fournier', 'Romain',   'romain.fournier@etud.univ.fr', '06 11 22 33 11', '2004-04-03', 'M', 2, 'L1', 'actif'),
(12, 'ETU-2022-113', 'Blanchard','Léa',      'lea.blanchard@etud.univ.fr',   '06 11 22 33 12', '2002-10-12', 'F', 2, 'L3', 'actif'),
(13, 'ETU-2024-014', 'Gauthier', 'Enzo',     'enzo.gauthier@etud.univ.fr',   '06 11 22 33 13', '2004-09-25', 'M', 3, 'L1', 'actif'),
(14, 'ETU-2024-015', 'Chevalier','Alice',    'alice.chevalier@etud.univ.fr', '06 11 22 33 14', '2004-02-19', 'F', 3, 'L1', 'actif'),
(15, 'ETU-2022-116', 'François', 'Paul',     'paul.francois@etud.univ.fr',   '06 11 22 33 15', '2003-01-04', 'M', 3, 'L3', 'actif'),
(16, 'ETU-2024-017', 'Legrand',  'Sarah',    'sarah.legrand@etud.univ.fr',   '06 11 22 33 16', '2004-11-08', 'F', 4, 'L1', 'actif'),
(17, 'ETU-2024-018', 'Garcia',   'Mateo',    'mateo.garcia@etud.univ.fr',    '06 11 22 33 17', '2004-03-22', 'M', 4, 'L1', 'actif'),
(18, 'ETU-2022-119', 'Roussel',  'Camille',  'camille.roussel@etud.univ.fr', '06 11 22 33 18', '2002-07-14', 'F', 4, 'L3', 'actif'),
(19, 'ETU-2024-020', 'Lambert',  'Yanis',    'yanis.lambert@etud.univ.fr',   '06 11 22 33 19', '2004-05-06', 'M', 5, 'L1', 'actif'),
(20, 'ETU-2024-021', 'Bonnet',   'Léa',      'lea.bonnet@etud.univ.fr',      '06 11 22 33 20', '2004-12-29', 'F', 5, 'L1', 'actif'),
(21, 'ETU-2022-122', 'Renard',   'Arthur',   'arthur.renard@etud.univ.fr',   '06 11 22 33 21', '2002-08-10', 'M', 5, 'L3', 'suspendu'),
(22, 'ETU-2023-023', 'Diallo',   'Amina',    'amina.diallo@etud.univ.fr',    '06 11 22 33 22', '2003-04-17', 'F', 1, 'L2', 'actif'),
(23, 'ETU-2023-024', 'Muller',   'Louis',    'louis.muller@etud.univ.fr',    '06 11 22 33 23', '2003-06-09', 'M', 2, 'L2', 'actif'),
(24, 'ETU-2021-225', 'Haddad',   'Sofia',    'sofia.haddad@etud.univ.fr',    '06 11 22 33 24', '2001-10-02', 'F', 4, 'M1', 'diplômé');

INSERT INTO `cours` (`id`, `code`, `libelle`, `credits`, `volume_horaire`, `semestre`, `departement_id`, `enseignant_id`, `description`, `statut`) VALUES
(1,  'INFO101', 'Introduction à la programmation',        4, 40, 'S1', 1, 2,  'Bases de la programmation impérative en Python.', 'actif'),
(2,  'INFO102', 'Algorithmique et structures de données', 4, 48, 'S1', 1, 1,  'Listes, arbres, graphes et complexité.',          'actif'),
(3,  'INFO201', 'Bases de données relationnelles',        4, 45, 'S3', 1, 3,  'Modèle relationnel, SQL et normalisation.',       'actif'),
(4,  'INFO202', 'Développement Web',                      4, 45, 'S3', 1, 2,  'HTML, CSS, JavaScript, PHP et architectures MVC.', 'actif'),
(5,  'INFO301', 'Réseaux informatiques',                  3, 36, 'S5', 1, 1,  'TCP/IP, routage et sécurité réseau.',              'actif'),
(6,  'INFO302', 'Intelligence artificielle',              4, 40, 'S5', 1, 3,  'Recherche, apprentissage supervisé et réseaux.',   'actif'),
(7,  'MATH101', 'Analyse mathématique I',                 5, 60, 'S1', 2, 4,  'Limites, continuité, dérivation et intégration.',  'actif'),
(8,  'MATH201', 'Algèbre linéaire',                       4, 48, 'S3', 2, 5,  'Espaces vectoriels, matrices et valeurs propres.', 'actif'),
(9,  'MATH301', 'Probabilités et statistiques',           4, 45, 'S5', 2, 4,  'Variables aléatoires, lois et estimation.',        'actif'),
(10, 'PHYS101', 'Mécanique générale',                     4, 48, 'S1', 3, 7,  'Cinématique, dynamique et conservation.',          'actif'),
(11, 'PHYS201', 'Électricité et magnétisme',              4, 45, 'S3', 3, 6,  'Circuits, champ magnétique et induction.',         'actif'),
(12, 'ECON101', 'Microéconomie',                          3, 36, 'S1', 4, 9,  'Offre, demande, élasticité et équilibre.',         'actif'),
(13, 'ECON201', 'Comptabilité générale',                  4, 45, 'S3', 4, 8,  'Bilan, compte de résultat et écritures.',          'actif'),
(14, 'DROIT101','Introduction au droit',                  3, 36, 'S1', 5, 10, 'Sources du droit, personnes et contrats.',         'actif'),
(15, 'DROIT201','Droit constitutionnel',                  3, 36, 'S3', 5, 10, 'Institutions et principes constitutionnels.',     'actif');

INSERT INTO `inscriptions` (`etudiant_id`, `cours_id`, `semestre`, `statut`, `date_inscription`) VALUES
-- L1 Informatique
(1,1,'S1','en cours','2026-09-12'), (1,2,'S1','en cours','2026-09-12'), (1,7,'S1','en cours','2026-09-12'), (1,10,'S1','en cours','2026-09-12'),
(2,1,'S1','en cours','2026-09-12'), (2,2,'S1','en cours','2026-09-12'), (2,7,'S1','en cours','2026-09-12'), (2,12,'S1','en cours','2026-09-12'),
(3,1,'S1','en cours','2026-09-13'), (3,2,'S1','en cours','2026-09-13'), (3,7,'S1','en cours','2026-09-13'), (3,10,'S1','en cours','2026-09-13'),
(4,1,'S1','en cours','2026-09-13'), (4,2,'S1','abandonnée','2026-09-13'), (4,7,'S1','en cours','2026-09-13'), (4,12,'S1','en cours','2026-09-13'),
(5,1,'S1','validée','2026-09-14'),  (5,2,'S1','validée','2026-09-14'),  (5,7,'S1','validée','2026-09-14'),  (5,10,'S1','validée','2026-09-14'),
-- L2 Informatique (S3)
(22,3,'S3','en cours','2026-09-14'), (22,4,'S3','en cours','2026-09-14'), (22,8,'S3','en cours','2026-09-14'), (22,11,'S3','en cours','2026-09-14'),
-- L3 Informatique (S5)
(6,3,'S3','validée','2025-09-10'),  (6,4,'S3','validée','2025-09-10'),  (6,5,'S5','en cours','2026-09-15'), (6,6,'S5','en cours','2026-09-15'),
(7,3,'S3','validée','2025-09-10'),  (7,4,'S3','validée','2025-09-10'),  (7,5,'S5','en cours','2026-09-15'), (7,6,'S5','en cours','2026-09-15'),
(8,3,'S3','validée','2025-09-10'),  (8,4,'S3','validée','2025-09-10'),  (8,5,'S5','en cours','2026-09-15'), (8,6,'S5','en cours','2026-09-15'),
-- M1 Informatique
(9,5,'S5','validée','2025-09-10'),  (9,6,'S5','validée','2025-09-10'),  (9,9,'S5','en cours','2026-09-15'), (9,2,'S1','en cours','2026-09-15'),
-- L1 Mathématiques
(10,7,'S1','en cours','2026-09-12'), (10,1,'S1','en cours','2026-09-12'), (10,2,'S1','en cours','2026-09-12'), (10,10,'S1','en cours','2026-09-12'),
(11,7,'S1','en cours','2026-09-12'), (11,1,'S1','en cours','2026-09-12'), (11,10,'S1','en cours','2026-09-12'), (11,12,'S1','en cours','2026-09-12'),
-- L2 Mathématiques (S3)
(23,7,'S1','validée','2025-09-10'), (23,8,'S3','en cours','2026-09-14'), (23,9,'S5','en cours','2026-09-14'), (23,11,'S3','en cours','2026-09-14'),
-- L3 Mathématiques (S5)
(12,8,'S3','validée','2025-09-10'), (12,9,'S5','en cours','2026-09-15'), (12,6,'S5','en cours','2026-09-15'),
-- L1 Physique
(13,10,'S1','en cours','2026-09-12'), (13,7,'S1','en cours','2026-09-12'), (13,2,'S1','en cours','2026-09-12'), (13,1,'S1','en cours','2026-09-12'),
(14,10,'S1','en cours','2026-09-12'), (14,7,'S1','en cours','2026-09-12'), (14,12,'S1','en cours','2026-09-12'),
-- L3 Physique (S5)
(15,11,'S3','validée','2025-09-10'), (15,9,'S5','en cours','2026-09-15'), (15,10,'S1','en cours','2026-09-15'),
-- L1 Économie
(16,12,'S1','en cours','2026-09-12'), (16,1,'S1','en cours','2026-09-12'), (16,7,'S1','en cours','2026-09-12'), (16,14,'S1','en cours','2026-09-12'),
(17,12,'S1','en cours','2026-09-12'), (17,1,'S1','en cours','2026-09-12'), (17,14,'S1','en cours','2026-09-12'),
-- L3 Économie (S5)
(18,13,'S3','validée','2025-09-10'), (18,9,'S5','en cours','2026-09-15'), (18,12,'S1','en cours','2026-09-15'),
-- L1 Droit
(19,14,'S1','en cours','2026-09-12'), (19,12,'S1','en cours','2026-09-12'), (19,1,'S1','en cours','2026-09-12'),
(20,14,'S1','en cours','2026-09-12'), (20,12,'S1','en cours','2026-09-12'), (20,7,'S1','en cours','2026-09-12'),
-- L3 Droit (suspendu)
(21,15,'S3','abandonnée','2025-09-10'), (21,14,'S1','abandonnée','2026-09-12'),
-- M1 Économie (diplômé)
(24,13,'S3','validée','2024-09-10'),  (24,12,'S1','validée','2025-09-10'), (24,9,'S5','validée','2025-09-10');

INSERT INTO `notes` (`inscription_id`, `type`, `valeur`, `coefficient`, `commentaire`)
SELECT i.id, 'Devoir',
       ROUND(8 + ((i.id * 7 + i.etudiant_id) % 11) + ((i.id * 3) % 5) / 10, 2),
       1, 'Évaluation continue'
FROM `inscriptions` i;

INSERT INTO `notes` (`inscription_id`, `type`, `valeur`, `coefficient`, `commentaire`)
SELECT i.id, 'Examen',
       ROUND(7 + ((i.id * 5 + i.cours_id * 3) % 12) + ((i.id * 7) % 5) / 10, 2),
       2, 'Examen final'
FROM `inscriptions` i WHERE i.statut <> 'abandonnée';

INSERT INTO `notes` (`inscription_id`, `type`, `valeur`, `coefficient`, `commentaire`)
SELECT i.id, CASE WHEN i.id % 2 = 0 THEN 'TP' ELSE 'Quiz' END,
       ROUND(9 + ((i.id * 11) % 10) + ((i.cours_id * 2) % 4) / 10, 2),
       1, 'Travaux pratiques'
FROM `inscriptions` i WHERE i.id % 3 <> 0 AND i.statut <> 'abandonnée';

INSERT INTO `notes` (`inscription_id`, `type`, `valeur`, `coefficient`, `commentaire`)
SELECT i.id, 'Projet',
       ROUND(10 + ((i.id * 13) % 9) + ((i.etudiant_id * 2) % 4) / 10, 2),
       2, 'Projet de fin de module'
FROM `inscriptions` i WHERE i.semestre IN ('S3','S5') AND i.id % 2 = 0;

INSERT INTO `emploi_du_temps` (`cours_id`, `enseignant_id`, `salle`, `jour`, `heure_debut`, `heure_fin`, `semestre`) VALUES
(1, 2, 'A-101', 'Lundi',    '09:00', '11:00', 'S1'),
(2, 1, 'A-102', 'Lundi',    '11:15', '13:15', 'S1'),
(7, 4, 'B-201', 'Lundi',    '14:00', '16:00', 'S1'),
(10,7, 'C-105', 'Mardi',    '09:00', '11:00', 'S1'),
(12,9, 'B-104', 'Mardi',    '11:15', '13:00', 'S1'),
(14,10,'D-202', 'Mardi',    '14:00', '16:00', 'S1'),
(1, 2, 'A-101', 'Mercredi', '09:00', '11:00', 'S1'),
(2, 1, 'A-102', 'Mercredi', '14:00', '16:00', 'S1'),
(7, 4, 'B-201', 'Jeudi',    '09:00', '11:00', 'S1'),
(10,7, 'C-105', 'Jeudi',    '14:00', '16:00', 'S1'),
(3, 3, 'A-203', 'Lundi',    '09:00', '11:00', 'S3'),
(4, 2, 'Labo-1','Lundi',    '14:00', '16:30', 'S3'),
(8, 5, 'B-202', 'Mardi',    '09:00', '11:00', 'S3'),
(11,6, 'C-102', 'Mercredi', '09:00', '11:00', 'S3'),
(13,8, 'D-101', 'Mercredi', '11:15', '13:15', 'S3'),
(15,10,'D-202', 'Jeudi',    '11:15', '13:15', 'S3'),
(4, 2, 'Labo-1','Vendredi', '09:00', '11:30', 'S3'),
(5, 1, 'A-204', 'Mardi',    '14:00', '16:00', 'S5'),
(6, 3, 'A-205', 'Vendredi', '14:00', '16:00', 'S5'),
(9, 4, 'B-203', 'Vendredi', '11:15', '13:15', 'S5');

-- Mot de passe par défaut : Admin123! / Prof123! / Etud123!
INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `etudiant_id`, `enseignant_id`, `actif`, `dernier_login`) VALUES
(1, 'Administrateur', 'Alice', 'admin@univ.fr',     '$2y$12$6qZGhBZFa6p.ZlMUwFvkUOuo9ojp78oAlUWSwDYvxYT5ED2XCeXZq', 'admin',      NULL, NULL, 1, NOW()),
(2, 'Moreau',          'Bernard','prof@univ.fr',    '$2y$12$pdcAcZoe.112hC5klYp1PeG/BGkfUqbb6xRWtwuwRTQ8o96dMDI5q', 'enseignant', NULL, 1,   1, NOW()),
(3, 'Martin',          'Lucas', 'etudiant@univ.fr', '$2y$12$qGfAGds1JHaQpG.hOV1Vl.NnF1Snb/lxSojbdJ4nu66pG.e/HSL9e', 'etudiant',   1,    NULL, 1, NOW()),
(4, 'Dubois',          'Claire','dubois@univ.fr',   '$2y$12$pdcAcZoe.112hC5klYp1PeG/BGkfUqbb6xRWtwuwRTQ8o96dMDI5q', 'enseignant', NULL, 2,   1, NULL),
(5, 'Leroy',           'Inès',  'ines@univ.fr',     '$2y$12$qGfAGds1JHaQpG.hOV1Vl.NnF1Snb/lxSojbdJ4nu66pG.e/HSL9e', 'etudiant',   6,    NULL, 1, NULL);

INSERT INTO `journal_activites` (`utilisateur_id`, `action`, `details`, `created_at`) VALUES
(1, 'Système',   'Initialisation des données de démonstration', NOW() - INTERVAL 2 DAY),
(1, 'Inscription','Inscription de 24 étudiants', NOW() - INTERVAL 1 DAY),
(2, 'Notes',     'Saisie des notes du semestre S1', NOW() - INTERVAL 6 HOUR),
(1, 'Emploi du temps','Publication de l''emploi du temps', NOW() - INTERVAL 2 HOUR);
