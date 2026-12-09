-- MySQL dump 10.13  Distrib 8.0.32, for Linux (aarch64)
--
-- Host: localhost    Database: app
-- ------------------------------------------------------
-- Server version	8.0.32

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `bubble_tea`
--

DROP TABLE IF EXISTS `bubble_tea`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bubble_tea` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `description` longtext,
  `image_name` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `inactivated_at` datetime DEFAULT NULL,
  `created_by_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_CE06E6E3B03A8386` (`created_by_id`),
  CONSTRAINT `FK_CE06E6E3B03A8386` FOREIGN KEY (`created_by_id`) REFERENCES `user` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bubble_tea`
--

LOCK TABLES `bubble_tea` WRITE;
/*!40000 ALTER TABLE `bubble_tea` DISABLE KEYS */;
INSERT INTO `bubble_tea` VALUES (27,'Classic Milk Tea','Thé noir au lait et à la tapioca','8b1070487f90ef1b0a90e74b5e0c411e.png','2026-12-01 18:10:39',NULL,7),(28,'Brown Sugar Pearl Milk','Lait, perles de tapioca et sirop de sucre roux','c7f49577bd33082eeece237ba787794a.png','2026-12-01 18:11:46',NULL,7),(29,'Taro Milk Tea','Boisson lactée au taro et à la tapioca','4d53bbac8c76a52eb9cfec36f8c3b73c.jpg','2026-12-01 18:12:54',NULL,7),(30,'Matcha Pearl Latte','Matcha au lait et aux perles de tapioca','544acf5188bb67edd44d6c339ab7cc38.jpg','2026-12-01 18:15:09',NULL,7);
/*!40000 ALTER TABLE `bubble_tea` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `currency`
--

DROP TABLE IF EXISTS `currency`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `currency` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(3) NOT NULL,
  `name` varchar(50) NOT NULL,
  `symbol` varchar(10) NOT NULL,
  `is_active` tinyint NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `currency`
--

LOCK TABLES `currency` WRITE;
/*!40000 ALTER TABLE `currency` DISABLE KEYS */;
INSERT INTO `currency` VALUES (1,'EUR','Euro','€',1),(2,'USD','Dollar','$',1);
/*!40000 ALTER TABLE `currency` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctrine_migration_versions`
--

DROP TABLE IF EXISTS `doctrine_migration_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctrine_migration_versions`
--

LOCK TABLES `doctrine_migration_versions` WRITE;
/*!40000 ALTER TABLE `doctrine_migration_versions` DISABLE KEYS */;
INSERT INTO `doctrine_migration_versions` VALUES ('DoctrineMigrations\\Version20261007072125','2026-10-21 06:10:55',9),('DoctrineMigrations\\Version20261007072237','2026-10-21 06:10:55',5),('DoctrineMigrations\\Version20261007093524','2026-10-21 06:10:55',5),('DoctrineMigrations\\Version20261014081311','2026-10-21 06:10:55',7),('DoctrineMigrations\\Version20261014095122','2026-10-21 06:10:55',161),('DoctrineMigrations\\Version20261112143227','2026-11-12 14:37:11',90),('DoctrineMigrations\\Version20261112144236','2026-11-12 14:43:02',46),('DoctrineMigrations\\Version20261118082841','2026-11-18 08:28:53',43),('DoctrineMigrations\\Version20261201165813','2026-12-01 16:59:47',49);
/*!40000 ALTER TABLE `doctrine_migration_versions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `drink_log`
--

DROP TABLE IF EXISTS `drink_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `drink_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `store_bubble_tea_id` int NOT NULL,
  `consumed_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `rating` decimal(2,1) NOT NULL,
  `note` longtext,
  `photo_name` varchar(255) DEFAULT NULL,
  `paid_price` decimal(10,2) DEFAULT NULL,
  `paid_currency_id` int DEFAULT NULL,
  `temperature` int DEFAULT NULL,
  `sugar_level` int DEFAULT NULL,
  `ice_level` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `drink_log`
--

LOCK TABLES `drink_log` WRITE;
/*!40000 ALTER TABLE `drink_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `drink_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store`
--

DROP TABLE IF EXISTS `store`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(255) NOT NULL,
  `country` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `image_name` varchar(255) DEFAULT NULL,
  `inactivated_at` datetime DEFAULT NULL,
  `created_by_id` int NOT NULL,
  `created_at` datetime NOT NULL,
  `currency_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_FF575877B03A8386` (`created_by_id`),
  KEY `IDX_FF57587738248176` (`currency_id`),
  CONSTRAINT `FK_FF57587738248176` FOREIGN KEY (`currency_id`) REFERENCES `currency` (`id`),
  CONSTRAINT `FK_FF575877B03A8386` FOREIGN KEY (`created_by_id`) REFERENCES `user` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store`
--

LOCK TABLES `store` WRITE;
/*!40000 ALTER TABLE `store` DISABLE KEYS */;
INSERT INTO `store` VALUES (12,'Moon Tea','11 Rue des Arènes','Limoges','France','87000','top-bubble-tea-limoges-moon-tea-devanture-1.jpg',NULL,7,'2026-12-01 18:16:48',1),(13,'Bubble Zen','9 Rue Cruche d\'Or','Limoges','France','87000','bubble-zen.jpg',NULL,7,'2026-12-01 18:18:13',1),(15,'Gong Cha','17 Rue des Changes','Toulouse','France','31000','igqyBWW3sSpmuOQHBkTha62zHS0G3LeEJcuUUsYH.jpg',NULL,7,'2026-12-01 18:20:21',1),(16,'Teapioca Bubble Tea','15 Rue des Trésoriers de la Bourse','Montpellier','France','34000','teapioca-montpellier.jpg',NULL,7,'2026-12-01 18:21:16',1);
/*!40000 ALTER TABLE `store` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store_bubble_tea`
--

DROP TABLE IF EXISTS `store_bubble_tea`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_bubble_tea` (
  `id` int NOT NULL AUTO_INCREMENT,
  `price` decimal(10,2) NOT NULL,
  `is_available` tinyint NOT NULL,
  `created_at` datetime NOT NULL,
  `store_id` int NOT NULL,
  `bubble_tea_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_E0EFBD0E2CA25A58` (`bubble_tea_id`),
  KEY `IDX_E0EFBD0EB092A811` (`store_id`),
  CONSTRAINT `FK_E0EFBD0E2CA25A58` FOREIGN KEY (`bubble_tea_id`) REFERENCES `bubble_tea` (`id`),
  CONSTRAINT `FK_E0EFBD0EB092A811` FOREIGN KEY (`store_id`) REFERENCES `store` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_bubble_tea`
--

LOCK TABLES `store_bubble_tea` WRITE;
/*!40000 ALTER TABLE `store_bubble_tea` DISABLE KEYS */;
INSERT INTO `store_bubble_tea` VALUES (42,5.60,1,'2026-12-01 19:55:35',12,28),(43,6.00,1,'2026-12-01 19:55:51',12,29);
/*!40000 ALTER TABLE `store_bubble_tea` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user`
--

DROP TABLE IF EXISTS `user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(180) NOT NULL,
  `roles` json NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  `cgu_validated_at` datetime NOT NULL,
  `is_verified` tinyint NOT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `username` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_IDENTIFIER_EMAIL` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user`
--

LOCK TABLES `user` WRITE;
/*!40000 ALTER TABLE `user` DISABLE KEYS */;
INSERT INTO `user` VALUES (7,'teacher@example.invalid','[\"ROLE_ADMIN\", \"ROLE_USER\"]','[REDACTED]','2026-12-01 18:08:03','2026-12-01 18:08:03',0,NULL,'oleniatko','Alina Mishcherikova');
/*!40000 ALTER TABLE `user` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-09  7:10:15
