-- Base de donnees E-Stock Pro
CREATE DATABASE IF NOT EXISTS `gestion_stock_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gestion_stock_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `produits`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `utilisateurs`;
SET FOREIGN_KEY_CHECKS = 1;

-- Table des categories
CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `libelle` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_libelle` (`libelle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des produits
CREATE TABLE `produits` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `libelle` VARCHAR(150) NOT NULL,
    `prix` DECIMAL(10, 2) NOT NULL,
    `quantite` INT NOT NULL DEFAULT 0,
    `seuil_alerte` INT NOT NULL DEFAULT 5,
    `categorie_id` INT UNSIGNED NULL DEFAULT NULL,
    `date_ajout` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_produits_categorie` (`categorie_id`),
    CONSTRAINT `fk_produits_categorie`
        FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des utilisateurs
CREATE TABLE `utilisateurs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(80) NOT NULL,
    `prenom` VARCHAR(80) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `role` ENUM('ADMIN', 'GESTIONNAIRE') NOT NULL DEFAULT 'GESTIONNAIRE',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_utilisateurs_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comptes de test (Admin : kill.100 / Gestionnaire : kill.200)
INSERT INTO `utilisateurs` (`nom`, `prenom`, `email`, `mot_de_passe`, `role`) VALUES
('El hichami', 'Walid', 'elhichami@10.com', '$2y$10$ApimmPqtdcKmZwpnT0y2oOj1YEqqn8kT44rU2agSal.ua8Xn6kqj2', 'ADMIN'),
('Zoldyck', 'killua', 'itatchi@10.com', '$2y$10$O/C4lef/8O2Ub5u2dFxR4ejTNrgd2JfxngDbphTQxqCpSgsFHtcf2', 'GESTIONNAIRE');

-- Categories de demonstration
INSERT INTO `categories` (`libelle`) VALUES
('Informatique'),
('Peripheriques'),
('Reseaux'),
('Bureautique'),
('Accessoires');

-- Produits de demonstration
INSERT INTO `produits` (`libelle`, `prix`, `quantite`, `seuil_alerte`, `categorie_id`) VALUES
('PC Portable Dell Latitude 5540', 9850.00, 12, 5, 1),
('ecran IPS 27" Full HD', 2150.00, 4, 5, 2),
('Clavier Mecanique AZERTY', 420.00, 18, 6, 2),
('Souris Sans Fil Ergonomique', 240.00, 3, 5, 2),
('Routeur Wi-Fi 6 Gigabit', 890.00, 9, 4, 3),
('Switch 24 Ports Manageable', 2650.00, 2, 3, 3),
('Imprimante Laser Multifonction', 3100.00, 6, 3, 4),
('Ramette Papier A4 80g (Carton)', 225.00, 0, 5, 4),
('Câble HDMI 2.1 (2m)', 95.00, 25, 10, 5),
('Disque SSD NVMe 1 To', 780.00, 5, 5, 1);
