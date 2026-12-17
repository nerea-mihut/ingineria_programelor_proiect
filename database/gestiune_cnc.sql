-- --------------------------------------------------------
-- Server:                       127.0.0.1
-- Versiune server:              8.4.3 - MySQL Community Server - GPL
-- SO server:                    Win64
-- HeidiSQL Versiune:            12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Descarcă structura bazei de date pentru gestiune_cnc
CREATE DATABASE IF NOT EXISTS `gestiune_cnc` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `gestiune_cnc`;

-- Descarcă structura pentru tabelă gestiune_cnc.amplasare
CREATE TABLE IF NOT EXISTS `amplasare` (
  `id_amplasare` int unsigned NOT NULL AUTO_INCREMENT,
  `hala` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rotomat` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `raft` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_amplasare`),
  UNIQUE KEY `uq_amplasare` (`hala`,`rotomat`,`raft`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.amplasare: ~11 rows (aproximativ)
INSERT INTO `amplasare` (`id_amplasare`, `hala`, `rotomat`, `raft`) VALUES
	(16, 'Hala 1', '1', '11'),
	(15, 'Hala 1', '1', '5'),
	(19, 'Hala 1', '1', '6'),
	(4, 'Hala 1', '15', '110'),
	(7, 'Hala 1', '16', '202'),
	(5, 'Hala 2', '15', '111'),
	(6, 'Hala 2', '16', '201'),
	(17, 'Hala 2', '2', '3'),
	(14, 'Hala 2', '2', '7'),
	(8, 'Hala 3', '17', '301'),
	(3, 'Hala principala', '2', '17');

-- Descarcă structura pentru tabelă gestiune_cnc.articol
CREATE TABLE IF NOT EXISTS `articol` (
  `id_articol` int unsigned NOT NULL AUTO_INCREMENT,
  `cod_articol` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `denumire` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `producator` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categorie` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prag_minim` int unsigned NOT NULL DEFAULT '0',
  `arhivat` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_articol`),
  UNIQUE KEY `cod_articol` (`cod_articol`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.articol: ~6 rows (aproximativ)
INSERT INTO `articol` (`id_articol`, `cod_articol`, `denumire`, `producator`, `categorie`, `prag_minim`, `arhivat`) VALUES
	(3, '156834', 'Senzor', 'Siemen', 'senzor', 4, 0),
	(4, 'DEMO-SNZ-001', 'Senzor inductiv M12', 'Producator demo A', 'Senzori', 5, 0),
	(5, 'DEMO-REL-002', 'Releu 24 V DC', 'Producator demo B', 'Relee', 10, 0),
	(6, 'DEMO-CNT-003', 'Contactor tripolar 16 A', 'Producator demo A', 'Contactoare', 4, 0),
	(7, 'DEMO-CAB-004', 'Cablu M12 4 pini, 2 m', 'Producator demo B', 'Cabluri', 6, 0),
	(8, 'DEMO-SIG-005', 'Siguranta fuzibila 10 A', 'Producator demo C', 'Sigurante', 20, 0);

-- Descarcă structura pentru tabelă gestiune_cnc.cerere_cont
CREATE TABLE IF NOT EXISTS `cerere_cont` (
  `id_cerere` int unsigned NOT NULL AUTO_INCREMENT,
  `nume_complet` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parola_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stare` enum('in_asteptare','aprobata','respinsa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'in_asteptare',
  `creata_la` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `procesata_la` datetime DEFAULT NULL,
  `procesata_de` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id_cerere`),
  KEY `idx_cerere_cont_email` (`email`),
  KEY `idx_cerere_cont_stare` (`stare`),
  KEY `fk_cerere_cont_administrator` (`procesata_de`),
  CONSTRAINT `fk_cerere_cont_administrator` FOREIGN KEY (`procesata_de`) REFERENCES `utilizator` (`id_utilizator`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.cerere_cont: ~1 rows (aproximativ)
INSERT INTO `cerere_cont` (`id_cerere`, `nume_complet`, `email`, `parola_hash`, `stare`, `creata_la`, `procesata_la`, `procesata_de`) VALUES
	(15, 'Viorel Electricianul', 'viorel.electricianu@mesh.test', '', 'aprobata', '2026-12-17 12:18:27', '2026-12-17 12:18:55', 12);

-- Descarcă structura pentru tabelă gestiune_cnc.echipament
CREATE TABLE IF NOT EXISTS `echipament` (
  `id_echipament` int unsigned NOT NULL AUTO_INCREMENT,
  `cod` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `denumire` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hala` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prioritate` tinyint unsigned NOT NULL,
  `pozitie_x` decimal(5,2) DEFAULT NULL,
  `pozitie_y` decimal(5,2) DEFAULT NULL,
  `scos_din_functiune` tinyint(1) NOT NULL DEFAULT '0',
  `scos_la` datetime DEFAULT NULL,
  `motiv_scoatere` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_echipament`),
  UNIQUE KEY `uq_echipament_cod` (`cod`),
  CONSTRAINT `chk_echipament_pozitie` CHECK ((((`pozitie_x` is null) and (`pozitie_y` is null)) or ((`pozitie_x` is not null) and (`pozitie_y` is not null) and (`pozitie_x` between 0 and 100) and (`pozitie_y` between 0 and 100)))),
  CONSTRAINT `chk_echipament_prioritate` CHECK ((`prioritate` between 1 and 3))
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.echipament: ~11 rows (aproximativ)
INSERT INTO `echipament` (`id_echipament`, `cod`, `denumire`, `hala`, `prioritate`, `pozitie_x`, `pozitie_y`, `scos_din_functiune`, `scos_la`, `motiv_scoatere`) VALUES
	(5, 'FLEX_FST', 'Flexomat FST', 'Hala principala', 2, 13.10, 17.90, 0, NULL, NULL),
	(6, 'FLEX_FSG', 'Flexomat FSG', 'Hala principala', 1, 46.80, 17.90, 0, NULL, NULL),
	(7, 'AAP11_U13', 'AAP 11 U 13', 'Hala principala', 2, 68.00, 45.20, 0, NULL, NULL),
	(8, 'SIEMENS_FSG', 'Siemens FSG', 'Hala principala', 2, 14.00, 63.70, 0, NULL, NULL),
	(9, 'SIEMENS_FST', 'Siemens FST', 'Hala principala', 2, 61.80, 84.80, 0, NULL, NULL),
	(10, 'AEB35', 'AEB 35', 'Hala principala', 1, 86.60, 68.20, 0, NULL, NULL),
	(11, 'UNS_CLEME', 'Masina uns cleme', 'Hala principala', 2, 29.70, 81.50, 0, NULL, NULL),
	(12, 'LASER', 'Laser gravura', 'Hala principala', 2, 29.70, 69.20, 0, NULL, NULL),
	(13, 'PRESA', 'Presa automata', 'Hala principala', 2, 29.70, 57.10, 0, NULL, NULL),
	(14, 'ROBOT_CNC', 'CNC/robot mic', 'Hala principala', 2, 90.60, 14.40, 1, '2026-12-06 13:32:03', NULL),
	(15, 'ELECTROD', 'Electrod', 'Hala principala', 3, 92.10, 26.30, 0, NULL, NULL);

-- Descarcă structura pentru tabelă gestiune_cnc.incercare_acces
CREATE TABLE IF NOT EXISTS `incercare_acces` (
  `id_incercare` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tip` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresa_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reusita` tinyint(1) NOT NULL DEFAULT '0',
  `moment` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_incercare`),
  KEY `idx_incercare_acces_email` (`tip`,`email`,`moment`),
  KEY `idx_incercare_acces_ip` (`tip`,`adresa_ip`,`moment`)
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.incercare_acces: ~1 rows (aproximativ)
INSERT INTO `incercare_acces` (`id_incercare`, `tip`, `email`, `adresa_ip`, `reusita`, `moment`) VALUES
	(109, 'cerere_resetare', 'nereaadelinmihut@gmail.com', '127.0.0.1', 1, '2026-12-17 12:14:15'),
	(110, 'cerere_cont', 'viorel.electricianu@mesh.test', '127.0.0.1', 1, '2026-12-17 12:18:27');

-- Descarcă structura pentru tabelă gestiune_cnc.interventie
CREATE TABLE IF NOT EXISTS `interventie` (
  `id_interventie` int unsigned NOT NULL AUTO_INCREMENT,
  `id_sesizare` int unsigned NOT NULL,
  `id_mecanic` int unsigned NOT NULL,
  `stare` enum('in_lucru','in_asteptare','finalizata') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'in_lucru',
  `preluata_la` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finalizata_la` datetime DEFAULT NULL,
  `constatari` text COLLATE utf8mb4_unicode_ci,
  `lucrari` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_interventie`),
  UNIQUE KEY `id_sesizare` (`id_sesizare`),
  KEY `fk_interventie_mecanic` (`id_mecanic`),
  CONSTRAINT `fk_interventie_mecanic` FOREIGN KEY (`id_mecanic`) REFERENCES `utilizator` (`id_utilizator`),
  CONSTRAINT `fk_interventie_sesizare` FOREIGN KEY (`id_sesizare`) REFERENCES `sesizare` (`id_sesizare`),
  CONSTRAINT `chk_interventie_finalizare` CHECK ((((`stare` = _utf8mb4'finalizata') and (`finalizata_la` is not null) and (`finalizata_la` >= `preluata_la`)) or ((`stare` <> _utf8mb4'finalizata') and (`finalizata_la` is null))))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.interventie: ~3 rows (aproximativ)
INSERT INTO `interventie` (`id_interventie`, `id_sesizare`, `id_mecanic`, `stare`, `preluata_la`, `finalizata_la`, `constatari`, `lucrari`) VALUES
	(5, 5, 11, 'finalizata', '2026-12-05 20:16:03', '2026-12-09 10:34:56', 'senzor defect pe statia 17', 'inlocuire senzor cu unul nou si reconfigurat statia 17 pt a putea detecta lamelele defecte'),
	(6, 6, 11, 'in_asteptare', '2026-12-09 11:37:14', NULL, NULL, NULL),
	(7, 7, 10, 'finalizata', '2026-12-09 22:19:22', '2026-12-09 22:20:00', 'arc sarit', 'inlocuit conector si pus arcu la loc');

-- Descarcă structura pentru tabelă gestiune_cnc.istoric_interventie
CREATE TABLE IF NOT EXISTS `istoric_interventie` (
  `id_eveniment` int unsigned NOT NULL AUTO_INCREMENT,
  `id_interventie` int unsigned NOT NULL,
  `id_autor` int unsigned NOT NULL,
  `tip_eveniment` enum('preluare','schimbare_stare','predare') COLLATE utf8mb4_unicode_ci NOT NULL,
  `inregistrat_la` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `stare_veche` enum('in_lucru','in_asteptare','finalizata') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stare_noua` enum('in_lucru','in_asteptare','finalizata') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_mecanic_vechi` int unsigned DEFAULT NULL,
  `id_mecanic_nou` int unsigned DEFAULT NULL,
  `observatii` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_eveniment`),
  KEY `id_autor` (`id_autor`),
  KEY `id_mecanic_vechi` (`id_mecanic_vechi`),
  KEY `id_mecanic_nou` (`id_mecanic_nou`),
  KEY `idx_istoric_cronologic` (`id_interventie`,`inregistrat_la`,`id_eveniment`),
  CONSTRAINT `istoric_interventie_ibfk_1` FOREIGN KEY (`id_interventie`) REFERENCES `interventie` (`id_interventie`),
  CONSTRAINT `istoric_interventie_ibfk_2` FOREIGN KEY (`id_autor`) REFERENCES `utilizator` (`id_utilizator`),
  CONSTRAINT `istoric_interventie_ibfk_3` FOREIGN KEY (`id_mecanic_vechi`) REFERENCES `utilizator` (`id_utilizator`),
  CONSTRAINT `istoric_interventie_ibfk_4` FOREIGN KEY (`id_mecanic_nou`) REFERENCES `utilizator` (`id_utilizator`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.istoric_interventie: ~8 rows (aproximativ)
INSERT INTO `istoric_interventie` (`id_eveniment`, `id_interventie`, `id_autor`, `tip_eveniment`, `inregistrat_la`, `stare_veche`, `stare_noua`, `id_mecanic_vechi`, `id_mecanic_nou`, `observatii`) VALUES
	(1, 5, 10, 'preluare', '2026-12-05 20:16:03', NULL, 'in_lucru', NULL, 10, NULL),
	(2, 5, 11, 'predare', '2026-12-09 10:06:33', NULL, NULL, 10, 11, 'senzor defect pe statia 20'),
	(3, 5, 11, 'schimbare_stare', '2026-12-09 10:34:56', 'in_lucru', 'finalizata', NULL, NULL, 'Reparat'),
	(4, 6, 11, 'preluare', '2026-12-09 11:37:14', NULL, 'in_lucru', NULL, 11, NULL),
	(5, 6, 11, 'schimbare_stare', '2026-12-09 11:41:25', 'in_lucru', 'in_asteptare', NULL, NULL, 'nu avem piesa care trebuie'),
	(6, 6, 11, 'schimbare_stare', '2026-12-09 14:01:20', 'in_asteptare', 'in_lucru', NULL, NULL, NULL),
	(7, 7, 10, 'preluare', '2026-12-09 22:19:22', NULL, 'in_lucru', NULL, 10, NULL),
	(8, 7, 10, 'schimbare_stare', '2026-12-09 22:20:00', 'in_lucru', 'finalizata', NULL, NULL, 'Reparat'),
	(9, 6, 11, 'schimbare_stare', '2026-12-11 09:02:07', 'in_lucru', 'in_asteptare', NULL, NULL, 'nu am piesa');

-- Descarcă structura pentru tabelă gestiune_cnc.miscare_stoc
CREATE TABLE IF NOT EXISTS `miscare_stoc` (
  `id_miscare` int unsigned NOT NULL AUTO_INCREMENT,
  `id_stoc` int unsigned NOT NULL,
  `id_utilizator` int unsigned NOT NULL,
  `id_interventie` int unsigned DEFAULT NULL,
  `tip` enum('receptie','eliberare','corectie','eliminare','reintroducere') COLLATE utf8mb4_unicode_ci NOT NULL,
  `variatie_cantitate` int NOT NULL,
  `motiv` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inregistrata_la` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_miscare`),
  KEY `fk_miscare_stoc` (`id_stoc`),
  KEY `fk_miscare_utilizator` (`id_utilizator`),
  KEY `fk_miscare_interventie` (`id_interventie`),
  KEY `idx_miscare_data` (`inregistrata_la`),
  CONSTRAINT `fk_miscare_interventie` FOREIGN KEY (`id_interventie`) REFERENCES `interventie` (`id_interventie`),
  CONSTRAINT `fk_miscare_stoc` FOREIGN KEY (`id_stoc`) REFERENCES `stoc_piesa` (`id_stoc`),
  CONSTRAINT `fk_miscare_utilizator` FOREIGN KEY (`id_utilizator`) REFERENCES `utilizator` (`id_utilizator`),
  CONSTRAINT `chk_miscare_eliberare` CHECK (((`tip` <> _utf8mb4'eliberare') or (`id_interventie` is not null))),
  CONSTRAINT `chk_miscare_motiv` CHECK ((char_length(trim(`motiv`)) > 0)),
  CONSTRAINT `chk_miscare_variatie` CHECK ((((`tip` in (_utf8mb4'receptie',_utf8mb4'reintroducere')) and (`variatie_cantitate` > 0)) or ((`tip` in (_utf8mb4'eliberare',_utf8mb4'eliminare')) and (`variatie_cantitate` < 0)) or ((`tip` = _utf8mb4'corectie') and (`variatie_cantitate` <> 0))))
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.miscare_stoc: ~7 rows (aproximativ)
INSERT INTO `miscare_stoc` (`id_miscare`, `id_stoc`, `id_utilizator`, `id_interventie`, `tip`, `variatie_cantitate`, `motiv`, `inregistrata_la`) VALUES
	(2, 3, 11, NULL, 'receptie', 20, 'Stoc inițial la adăugarea piesei', '2026-11-30 20:11:29'),
	(17, 15, 11, NULL, 'receptie', 8, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(18, 16, 11, NULL, 'receptie', 2, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(19, 17, 11, NULL, 'receptie', 10, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(20, 18, 11, NULL, 'receptie', 6, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(21, 19, 11, NULL, 'receptie', 3, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(22, 20, 11, NULL, 'receptie', 40, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(23, 15, 11, 5, 'eliberare', -1, 'Reparație sesizarea #5', '2026-12-09 10:34:56'),
	(24, 18, 10, 7, 'eliberare', -1, 'Reparație sesizarea #7', '2026-12-09 22:20:00');

-- Descarcă structura pentru tabelă gestiune_cnc.oprire
CREATE TABLE IF NOT EXISTS `oprire` (
  `id_oprire` int unsigned NOT NULL AUTO_INCREMENT,
  `id_sesizare` int unsigned NOT NULL,
  `oprita_la` datetime NOT NULL,
  `reluata_la` datetime DEFAULT NULL,
  `executa_comanda_inainte` tinyint(1) NOT NULL,
  `necesita_reparatie` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id_oprire`),
  KEY `fk_oprire_sesizare` (`id_sesizare`),
  CONSTRAINT `fk_oprire_sesizare` FOREIGN KEY (`id_sesizare`) REFERENCES `sesizare` (`id_sesizare`),
  CONSTRAINT `chk_oprire_comanda` CHECK ((`executa_comanda_inainte` in (0,1))),
  CONSTRAINT `chk_oprire_necesita_reparatie` CHECK ((`necesita_reparatie` in (0,1))),
  CONSTRAINT `chk_oprire_reluare` CHECK (((`reluata_la` is null) or (`reluata_la` >= `oprita_la`)))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.oprire: ~0 rows (aproximativ)

-- Descarcă structura pentru tabelă gestiune_cnc.resetare_parola
CREATE TABLE IF NOT EXISTS `resetare_parola` (
  `id_resetare` int unsigned NOT NULL AUTO_INCREMENT,
  `id_utilizator` int unsigned NOT NULL,
  `stare` enum('solicitata','link_generat','folosita','anulata') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'solicitata',
  `cod_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `solicitata_la` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expira_la` datetime DEFAULT NULL,
  `procesata_la` datetime DEFAULT NULL,
  `procesata_de` int unsigned DEFAULT NULL,
  `folosita_la` datetime DEFAULT NULL,
  PRIMARY KEY (`id_resetare`),
  UNIQUE KEY `uq_resetare_parola_cod` (`cod_hash`),
  KEY `idx_resetare_parola_stare` (`stare`),
  KEY `fk_resetare_parola_utilizator` (`id_utilizator`),
  KEY `fk_resetare_parola_administrator` (`procesata_de`),
  CONSTRAINT `fk_resetare_parola_administrator` FOREIGN KEY (`procesata_de`) REFERENCES `utilizator` (`id_utilizator`),
  CONSTRAINT `fk_resetare_parola_utilizator` FOREIGN KEY (`id_utilizator`) REFERENCES `utilizator` (`id_utilizator`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.resetare_parola: ~1 rows (aproximativ)
INSERT INTO `resetare_parola` (`id_resetare`, `id_utilizator`, `stare`, `cod_hash`, `solicitata_la`, `expira_la`, `procesata_la`, `procesata_de`, `folosita_la`) VALUES
	(5, 16, 'link_generat', 'cb0c5c326bf7fe3867fb5058c3f7737525c9c63dd2e5b3b318d7f0272e174a8a', '2026-12-17 12:19:17', '2026-12-17 13:19:17', '2026-12-17 12:19:17', 12, NULL);

-- Descarcă structura pentru tabelă gestiune_cnc.rol
CREATE TABLE IF NOT EXISTS `rol` (
  `id_rol` int unsigned NOT NULL AUTO_INCREMENT,
  `denumire` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `denumire` (`denumire`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.rol: ~6 rows (aproximativ)
INSERT INTO `rol` (`id_rol`, `denumire`) VALUES
	(12, 'administrator_departament'),
	(13, 'administrator_general'),
	(11, 'mecanic'),
	(2, 'mecanic_test'),
	(14, 'monitor'),
	(10, 'operator_cnc');

-- Descarcă structura pentru tabelă gestiune_cnc.sesizare
CREATE TABLE IF NOT EXISTS `sesizare` (
  `id_sesizare` int unsigned NOT NULL AUTO_INCREMENT,
  `id_echipament` int unsigned NOT NULL,
  `id_operator` int unsigned NOT NULL,
  `descriere_problema` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `raportata_la` datetime DEFAULT (now()),
  `reluata_la` datetime DEFAULT NULL,
  PRIMARY KEY (`id_sesizare`),
  KEY `fk_sesizare_echipament` (`id_echipament`),
  KEY `fk_sesizare_operator` (`id_operator`),
  CONSTRAINT `fk_sesizare_echipament` FOREIGN KEY (`id_echipament`) REFERENCES `echipament` (`id_echipament`),
  CONSTRAINT `fk_sesizare_operator` FOREIGN KEY (`id_operator`) REFERENCES `utilizator` (`id_utilizator`),
  CONSTRAINT `chk_sesizare_descriere` CHECK ((char_length(trim(`descriere_problema`)) > 0))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.sesizare: ~2 rows (aproximativ)
INSERT INTO `sesizare` (`id_sesizare`, `id_echipament`, `id_operator`, `descriere_problema`, `raportata_la`, `reluata_la`) VALUES
	(5, 10, 9, 'Stația 14 — eroare la verificat lamele. posibil sa fie stricat senzorul', '2026-12-05 20:11:00', '2026-12-16 11:10:00'),
	(6, 8, 9, 'Stația 6 — s-o oprit', '2026-12-09 11:36:00', NULL),
	(7, 12, 9, 'Stația 2 — o sarit un arc', '2026-12-09 22:18:00', NULL);

-- Descarcă structura pentru tabelă gestiune_cnc.stoc_piesa
CREATE TABLE IF NOT EXISTS `stoc_piesa` (
  `id_stoc` int unsigned NOT NULL AUTO_INCREMENT,
  `id_articol` int unsigned NOT NULL,
  `id_amplasare` int unsigned NOT NULL,
  `stare` enum('utilizabila','defecta','de_verificat') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantitate` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_stoc`),
  UNIQUE KEY `uq_stoc_articol_amplasare_stare` (`id_articol`,`id_amplasare`,`stare`),
  KEY `fk_stoc_amplasare` (`id_amplasare`),
  CONSTRAINT `fk_stoc_amplasare` FOREIGN KEY (`id_amplasare`) REFERENCES `amplasare` (`id_amplasare`),
  CONSTRAINT `fk_stoc_articol` FOREIGN KEY (`id_articol`) REFERENCES `articol` (`id_articol`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.stoc_piesa: ~7 rows (aproximativ)
INSERT INTO `stoc_piesa` (`id_stoc`, `id_articol`, `id_amplasare`, `stare`, `cantitate`) VALUES
	(3, 3, 3, 'utilizabila', 20),
	(15, 4, 14, 'utilizabila', 7),
	(16, 4, 14, 'defecta', 2),
	(17, 5, 16, 'utilizabila', 10),
	(18, 6, 17, 'utilizabila', 5),
	(19, 7, 14, 'utilizabila', 3),
	(20, 8, 19, 'utilizabila', 40);

-- Descarcă structura pentru tabelă gestiune_cnc.utilizator
CREATE TABLE IF NOT EXISTS `utilizator` (
  `id_utilizator` int unsigned NOT NULL AUTO_INCREMENT,
  `id_rol` int unsigned NOT NULL,
  `nume_complet` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parola_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `departament` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activ` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_utilizator`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_utilizator_rol` (`id_rol`),
  CONSTRAINT `fk_utilizator_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descarcă datele pentru tabela gestiune_cnc.utilizator: ~7 rows (aproximativ)
INSERT INTO `utilizator` (`id_utilizator`, `id_rol`, `nume_complet`, `email`, `parola_hash`, `departament`, `activ`) VALUES
	(2, 11, 'Mecanic Test', 'mecanic-test@example.invalid', 'CONT_DE_TEST_DEZACTIVAT', 'Mentenanță', 0),
	(9, 10, 'Operator Demo', 'operator@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', 'Producție', 1),
	(10, 11, 'Mecanic Demo', 'mecanic@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', 'Mentenanță', 1),
	(11, 12, 'Administrator Mentenanță Demo', 'admin.mentenanta@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', 'Mentenanță', 1),
	(12, 13, 'Administrator General Demo', 'admin@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', NULL, 1),
	(14, 14, 'Monitor Hala', 'monitor@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', NULL, 1),
	(16, 11, 'Viorel Electricianul', 'viorel.electricianu@mesh.test', '$2y$10$3eR3BN9QDHNpuBcOBu0MLeIbzlw6KjtBajvsPoCeNrzto5u8udgaa', 'Mentenanță', 1);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
