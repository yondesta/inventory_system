-- MySQL dump 10.13  Distrib 8.0.40, for Win64 (x86_64)
--
-- Host: localhost    Database: inventory_system
-- ------------------------------------------------------
-- Server version	8.0.40

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Housekeeping Supplies'),(2,'Stationery and Printing'),(3,'Operational Supplies'),(4,'Patient Supplies'),(5,'Safety Supplies');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'Administration','Administration - HR'),(2,'Emergency','OPD - Emergency Department'),(3,'Main Store','Main Store'),(4,'Surgical Ward','Surgical Ward IPD');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `category_id` int DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `min_level` int DEFAULT '0',
  `current_stock` int DEFAULT '0',
  `reorder_level` int DEFAULT '0',
  `pieces_per_box` int DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `items`
--

LOCK TABLES `items` WRITE;
/*!40000 ALTER TABLE `items` DISABLE KEYS */;
INSERT INTO `items` VALUES (1,'Pencil',2,'box',0,39,10,1),(2,'Toner',2,'pcs',0,6,1,2),(3,'Toilet Seat',3,'pcs',0,5,1,1),(4,'Network Cable',1,'mtr',0,2,1,1);
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_txn`
--

DROP TABLE IF EXISTS `stock_txn`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_txn` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `item_id` int NOT NULL,
  `department_id` int DEFAULT NULL,
  `qty` int NOT NULL,
  `txn_type` enum('receive','issue') NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `supplier_id` int DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `unit_price` decimal(10,2) DEFAULT '0.00',
  `total_price` decimal(12,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `created_by` (`created_by`),
  KEY `supplier_id` (`supplier_id`),
  CONSTRAINT `stock_txn_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `stock_txn_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_txn_ibfk_3` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_txn`
--

LOCK TABLES `stock_txn` WRITE;
/*!40000 ALTER TABLE `stock_txn` DISABLE KEYS */;
INSERT INTO `stock_txn` VALUES (17,1,NULL,22,'receive','PO123',1,1,'2025-08-13 15:14:34',23.00,506.00),(18,2,NULL,7,'receive','PO223',1,1,'2025-08-13 15:14:49',456.00,3192.00),(19,1,1,7,'issue','PO224',NULL,1,'2025-08-13 15:23:21',0.00,0.00),(20,2,1,2,'issue','PO224',NULL,1,'2025-08-13 15:23:21',0.00,0.00),(21,1,2,3,'issue','PO227',NULL,1,'2025-08-14 06:08:05',0.00,0.00),(22,2,2,1,'issue','PO227',NULL,1,'2025-08-14 06:08:05',0.00,0.00),(23,1,1,2,'issue','PO227',NULL,1,'2025-08-14 06:09:14',0.00,0.00),(24,1,1,2,'issue','PO123',NULL,1,'2025-08-14 09:41:16',0.00,0.00),(25,1,1,1,'issue','AD-001',NULL,1,'2025-08-14 09:44:43',0.00,0.00),(26,1,3,25,'receive','PO129',1,1,'2025-08-14 09:59:39',15.00,375.00),(27,2,3,2,'receive','AD-003',1,1,'2025-08-14 10:05:27',900.00,1800.00),(28,1,3,30,'receive','AD-003',1,1,'2025-08-14 10:05:27',25.00,750.00),(29,2,1,5,'issue','PO1233',NULL,1,'2025-08-14 11:06:20',0.00,NULL),(30,2,1,1,'issue','PO1232',NULL,1,'2025-08-14 11:06:43',0.00,NULL),(31,1,1,10,'issue','AD-0016',NULL,1,'2025-08-14 11:08:28',0.00,NULL),(35,1,NULL,50,'receive','AD-001',1,1,'2025-08-14 13:12:39',25.00,1250.00),(36,2,NULL,5,'receive','AD-001',1,1,'2025-08-14 13:12:39',550.00,2750.00),(37,1,1,12,'issue','AD-0011',NULL,1,'2025-08-14 14:10:44',0.00,NULL),(38,2,1,1,'issue','AD-0011',NULL,1,'2025-08-14 14:10:44',0.00,NULL),(39,1,2,5,'issue','AD-001',NULL,1,'2025-08-14 14:47:25',0.00,NULL),(40,2,2,2,'issue','AD-001',NULL,1,'2025-08-14 14:47:25',0.00,NULL),(41,1,1,2,'issue','PO123',NULL,1,'2025-08-14 14:47:52',0.00,NULL),(42,1,1,3,'issue','PO1236',NULL,1,'2025-08-14 14:58:35',0.00,NULL),(43,1,NULL,4,'receive','PO123',1,1,'2025-08-14 15:02:13',23.00,92.00),(44,1,NULL,10,'receive','AD-0013',1,1,'2025-08-15 10:58:05',25.00,250.00),(45,2,NULL,5,'receive','AD-0013',1,1,'2025-08-15 10:58:05',250.00,1250.00),(46,1,NULL,7,'receive','AD-00114',1,1,'2025-08-15 11:00:27',25.00,175.00),(47,1,1,10,'issue','AD-00115',NULL,1,'2025-08-15 11:02:41',0.00,NULL),(48,2,1,1,'issue','AD-00115',NULL,1,'2025-08-15 11:02:41',0.00,NULL),(49,3,NULL,5,'receive','PO12332',2,1,'2025-08-15 14:57:11',1500.00,7500.00),(50,4,NULL,2,'receive','AD-00132',1,1,'2025-08-15 15:14:02',15000.00,30000.00);
/*!40000 ALTER TABLE `stock_txn` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_txn_items`
--

DROP TABLE IF EXISTS `stock_txn_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_txn_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `txn_id` bigint DEFAULT NULL,
  `item_id` int DEFAULT NULL,
  `qty` int DEFAULT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `txn_id` (`txn_id`),
  KEY `item_id` (`item_id`),
  CONSTRAINT `stock_txn_items_ibfk_1` FOREIGN KEY (`txn_id`) REFERENCES `stock_txn` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_txn_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_txn_items`
--

LOCK TABLES `stock_txn_items` WRITE;
/*!40000 ALTER TABLE `stock_txn_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_txn_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'Mebruk Stationary','Mebruk Sami','0911255224','mebruk@gmail.com','Woliso, Ethiopia','2025-08-11 10:07:34'),(2,'Jafar Building Material','Jafar Mohamed','0911255224','jafar@gmail.com','Woliso, Ethiopia','2025-08-15 14:56:20');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `role` enum('admin','clerk','viewer') NOT NULL DEFAULT 'clerk',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin','yondesta@hotmail.com','$2y$10$2VV5dkmVRPdlSQT8Ex9tWuYp3Ct5rND1oevKHpkCihMzP5yEuJinW','admin','2025-08-11 09:17:50');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-08-17 12:34:07
