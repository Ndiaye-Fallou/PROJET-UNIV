-- ============================================================
-- UnivManager — Schéma MySQL / MariaDB (utf8mb4, InnoDB)
-- Compatible MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS `univ_manager`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `univ_manager`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `journal_activites`;
DROP TABLE IF EXISTS `utilisateurs`;
DROP TABLE IF EXISTS `emploi_du_temps`;
DROP TABLE IF EXISTS `notes`;
DROP TABLE IF EXISTS `inscriptions`;
DROP TABLE IF EXISTS `cours`;
DROP TABLE IF EXISTS `etudiants`;
DROP TABLE IF EXISTS `enseignants`;
DROP TABLE IF EXISTS `departements`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `departements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `nom` VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dept_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enseignants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `matricule` VARCHAR(30) NOT NULL,
  `nom` VARCHAR(80) NOT NULL,
  `prenom` VARCHAR(80) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telephone` VARCHAR(30) NULL,
  `specialite` VARCHAR(120) NULL,
  `grade` ENUM('Assistant','Maître de conférences','Professeur','Chercheur','Vacataire') NOT NULL DEFAULT 'Maître de conférences',
  `departement_id` INT UNSIGNED NULL,
  `statut` ENUM('actif','inactif','congé') NOT NULL DEFAULT 'actif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ens_matricule` (`matricule`),
  UNIQUE KEY `uq_ens_email` (`email`),
  KEY `idx_ens_dept` (`departement_id`),
  CONSTRAINT `fk_ens_dept` FOREIGN KEY (`departement_id`) REFERENCES `departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `etudiants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `matricule` VARCHAR(30) NOT NULL,
  `nom` VARCHAR(80) NOT NULL,
  `prenom` VARCHAR(80) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telephone` VARCHAR(30) NULL,
  `date_naissance` DATE NULL,
  `sexe` ENUM('M','F') NULL,
  `departement_id` INT UNSIGNED NULL,
  `annee` ENUM('L1','L2','L3','M1','M2') NOT NULL DEFAULT 'L1',
  `statut` ENUM('actif','inactif','diplômé','suspendu') NOT NULL DEFAULT 'actif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_etu_matricule` (`matricule`),
  UNIQUE KEY `uq_etu_email` (`email`),
  KEY `idx_etu_dept` (`departement_id`),
  KEY `idx_etu_statut` (`statut`),
  CONSTRAINT `fk_etu_dept` FOREIGN KEY (`departement_id`) REFERENCES `departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cours` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `libelle` VARCHAR(160) NOT NULL,
  `credits` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `volume_horaire` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `semestre` ENUM('S1','S2','S3','S4','S5','S6') NOT NULL DEFAULT 'S1',
  `departement_id` INT UNSIGNED NULL,
  `enseignant_id` INT UNSIGNED NULL,
  `description` TEXT NULL,
  `statut` ENUM('actif','archivé') NOT NULL DEFAULT 'actif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cours_code` (`code`),
  KEY `idx_cours_dept` (`departement_id`),
  KEY `idx_cours_ens` (`enseignant_id`),
  CONSTRAINT `fk_cours_dept` FOREIGN KEY (`departement_id`) REFERENCES `departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cours_ens` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `etudiant_id` INT UNSIGNED NOT NULL,
  `cours_id` INT UNSIGNED NOT NULL,
  `semestre` ENUM('S1','S2','S3','S4','S5','S6') NOT NULL,
  `statut` ENUM('en cours','validée','abandonnée') NOT NULL DEFAULT 'en cours',
  `date_inscription` DATE NOT NULL DEFAULT (CURRENT_DATE),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inscription` (`etudiant_id`, `cours_id`, `semestre`),
  KEY `idx_ins_cours` (`cours_id`),
  CONSTRAINT `fk_ins_etu` FOREIGN KEY (`etudiant_id`) REFERENCES `etudiants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ins_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inscription_id` INT UNSIGNED NOT NULL,
  `type` ENUM('Devoir','Examen','Projet','TP','Quiz') NOT NULL DEFAULT 'Devoir',
  `valeur` DECIMAL(5,2) NOT NULL,
  `coefficient` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `commentaire` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notes_ins` (`inscription_id`),
  CONSTRAINT `fk_notes_ins` FOREIGN KEY (`inscription_id`) REFERENCES `inscriptions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `emploi_du_temps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cours_id` INT UNSIGNED NOT NULL,
  `enseignant_id` INT UNSIGNED NULL,
  `salle` VARCHAR(60) NOT NULL,
  `jour` ENUM('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi') NOT NULL,
  `heure_debut` TIME NOT NULL,
  `heure_fin` TIME NOT NULL,
  `semestre` ENUM('S1','S2','S3','S4','S5','S6') NOT NULL DEFAULT 'S1',
  PRIMARY KEY (`id`),
  KEY `idx_edt_jour` (`jour`, `heure_debut`),
  KEY `idx_edt_cours` (`cours_id`),
  CONSTRAINT `fk_edt_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_edt_ens` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `utilisateurs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(80) NOT NULL,
  `prenom` VARCHAR(80) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `mot_de_passe` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','enseignant','etudiant') NOT NULL DEFAULT 'etudiant',
  `etudiant_id` INT UNSIGNED NULL,
  `enseignant_id` INT UNSIGNED NULL,
  `actif` TINYINT(1) NOT NULL DEFAULT 1,
  `dernier_login` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_etu` (`etudiant_id`),
  KEY `idx_user_ens` (`enseignant_id`),
  CONSTRAINT `fk_user_etu` FOREIGN KEY (`etudiant_id`) REFERENCES `etudiants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_user_ens` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `journal_activites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` INT UNSIGNED NULL,
  `action` VARCHAR(120) NOT NULL,
  `details` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_date` (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
