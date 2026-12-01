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

-- Descarcă datele pentru tabela gestiune_cnc.amplasare: ~1 rows (aproximativ)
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

-- Descarcă datele pentru tabela gestiune_cnc.articol: ~1 rows (aproximativ)
INSERT INTO `articol` (`id_articol`, `cod_articol`, `denumire`, `producator`, `categorie`, `prag_minim`, `arhivat`) VALUES
	(3, '156834', 'Senzor', 'Siemen', 'senzor', 4, 0),
	(4, 'DEMO-SNZ-001', 'Senzor inductiv M12', 'Producator demo A', 'Senzori', 5, 0),
	(5, 'DEMO-REL-002', 'Releu 24 V DC', 'Producator demo B', 'Relee', 10, 0),
	(6, 'DEMO-CNT-003', 'Contactor tripolar 16 A', 'Producator demo A', 'Contactoare', 4, 0),
	(7, 'DEMO-CAB-004', 'Cablu M12 4 pini, 2 m', 'Producator demo B', 'Cabluri', 6, 0),
	(8, 'DEMO-SIG-005', 'Siguranta fuzibila 10 A', 'Producator demo C', 'Sigurante', 20, 0);

-- Descarcă datele pentru tabela gestiune_cnc.cerere_cont: ~0 rows (aproximativ)

-- Descarcă datele pentru tabela gestiune_cnc.echipament: ~11 rows (aproximativ)
INSERT INTO `echipament` (`id_echipament`, `cod`, `denumire`, `hala`, `prioritate`, `pozitie_x`, `pozitie_y`) VALUES
	(5, 'FLEX_FST', 'Flexomat FST', 'Hala principala', 2, 13.10, 17.90),
	(6, 'FLEX_FSG', 'Flexomat FSG', 'Hala principala', 2, 46.80, 17.90),
	(7, 'AAP11_U13', 'AAP 11 U 13', 'Hala principala', 2, 68.00, 45.20),
	(8, 'SIEMENS_FSG', 'Siemens FSG', 'Hala principala', 2, 14.00, 63.70),
	(9, 'SIEMENS_FST', 'Siemens FST', 'Hala principala', 2, 61.80, 84.80),
	(10, 'AEB35', 'AEB 35', 'Hala principala', 2, 86.60, 68.20),
	(11, 'UNS_CLEME', 'Masina uns cleme', 'Hala principala', 2, 29.70, 81.50),
	(12, 'LASER', 'Laser gravura', 'Hala principala', 2, 29.70, 69.20),
	(13, 'PRESA', 'Presa automata', 'Hala principala', 2, 29.70, 57.10),
	(14, 'ROBOT_CNC', 'CNC/robot mic', 'Hala principala', 2, 90.60, 14.40),
	(15, 'ELECTROD', 'Electrod', 'Hala principala', 2, 92.10, 26.30);

-- Descarcă datele pentru tabela gestiune_cnc.incercare_acces: ~2 rows (aproximativ)

-- Descarcă datele pentru tabela gestiune_cnc.interventie: ~1 rows (aproximativ)

-- Descarcă datele pentru tabela gestiune_cnc.istoric_interventie: ~0 rows (aproximativ)

-- Descarcă datele pentru tabela gestiune_cnc.miscare_stoc: ~1 rows (aproximativ)
INSERT INTO `miscare_stoc` (`id_miscare`, `id_stoc`, `id_utilizator`, `id_interventie`, `tip`, `variatie_cantitate`, `motiv`, `inregistrata_la`) VALUES
	(2, 3, 11, NULL, 'receptie', 20, 'Stoc inițial la adăugarea piesei', '2026-11-30 20:11:29'),
	(17, 15, 11, NULL, 'receptie', 8, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(18, 16, 11, NULL, 'receptie', 2, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(19, 17, 11, NULL, 'receptie', 10, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(20, 18, 11, NULL, 'receptie', 6, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(21, 19, 11, NULL, 'receptie', 3, 'Stoc demonstrativ', '2026-11-30 20:58:26'),
	(22, 20, 11, NULL, 'receptie', 40, 'Stoc demonstrativ', '2026-11-30 20:58:26');

-- Descarcă datele pentru tabela gestiune_cnc.oprire: ~0 rows (aproximativ)

-- Descarcă datele pentru tabela gestiune_cnc.resetare_parola: ~0 rows (aproximativ)

-- Descarcă datele pentru tabela gestiune_cnc.rol: ~6 rows (aproximativ)
INSERT INTO `rol` (`id_rol`, `denumire`) VALUES
	(12, 'administrator_departament'),
	(13, 'administrator_general'),
	(11, 'mecanic'),
	(2, 'mecanic_test'),
	(14, 'monitor'),
	(10, 'operator_cnc');

-- Descarcă datele pentru tabela gestiune_cnc.sesizare: ~1 rows (aproximativ)

-- Descarcă datele pentru tabela gestiune_cnc.stoc_piesa: ~1 rows (aproximativ)
INSERT INTO `stoc_piesa` (`id_stoc`, `id_articol`, `id_amplasare`, `stare`, `cantitate`) VALUES
	(3, 3, 3, 'utilizabila', 20),
	(15, 4, 14, 'utilizabila', 8),
	(16, 4, 14, 'defecta', 2),
	(17, 5, 16, 'utilizabila', 10),
	(18, 6, 17, 'utilizabila', 6),
	(19, 7, 14, 'utilizabila', 3),
	(20, 8, 19, 'utilizabila', 40);

-- Descarcă datele pentru tabela gestiune_cnc.utilizator: ~6 rows (aproximativ)
INSERT INTO `utilizator` (`id_utilizator`, `id_rol`, `nume_complet`, `email`, `parola_hash`, `departament`, `activ`) VALUES
	(2, 2, 'Mecanic Test', 'mecanic-test@example.invalid', 'CONT_DE_TEST_DEZACTIVAT', NULL, 0),
	(9, 10, 'Operator Demo', 'operator@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', 'Producție', 1),
	(10, 11, 'Mecanic Demo', 'mecanic@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', 'Mentenanță', 1),
	(11, 12, 'Administrator Mentenanță Demo', 'admin.mentenanta@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', 'Mentenanță', 1),
	(12, 13, 'Administrator General Demo', 'admin@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', NULL, 1),
	(14, 14, 'Monitor Hala', 'monitor@mesh.test', '$2y$10$sWnnaOnQVfL4X0Yai.R1MeE3VFKz1EZ8QWmeIIEVt0WGVQG4UAPHa', NULL, 1);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
