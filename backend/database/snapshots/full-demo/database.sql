-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: megourmet
-- ------------------------------------------------------
-- Server version	8.4.13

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
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_20_133618_create_personal_access_tokens_table',1),(5,'2026_11_29_230000_align_database_with_design_v41',1),(6,'2026_11_29_230440_add_phone_number_to_restaurants_table',1),(7,'2026_12_08_000000_add_paid_on_to_receipts_table',1),(8,'2026_12_08_000100_remove_previously_expired_password_reset_tokens',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `employee_id` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_name_kana` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `failed_login_attempts` int unsigned NOT NULL DEFAULT '0',
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `is_initial_setup_completed` tinyint(1) NOT NULL DEFAULT '0',
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_employee_id_unique` (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'管理者 テスト','test03@maruchan.dev','$2y$12$lMvMxX0cHbNGGHSYRBEoEO1IDuPaQw8e0SvkXnUefVxbxiM.wcdTa','2026-12-14 01:55:01','2026-12-14 01:55:01','admin','管理者','カンリシャテスト','000-0000-0001',0,'admin',1,NULL),(2,'山田 一郎','test01@maruchan.dev','$2y$12$xpQlLxa8EeEHOKFtNz4Sp.5EJlckDzHIXd0yo.4feYVrk8wYHvlxu','2026-12-14 01:55:02','2026-12-14 01:55:02','syain1','syain1','ヤマダイチロウ','000-0000-0000',0,'employee',1,NULL),(3,'佐藤 太郎','test02@maruchan.dev','$2y$12$8Na5kJxVDami2.ksOUyQ9ObQFNV2vKpa.UdRQAamm3Ycwh4aCkrL2','2026-12-14 01:55:02','2026-12-14 01:55:02','shokai',NULL,NULL,NULL,0,'employee',0,NULL),(4,'加藤 直子','sample0001@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0001','サンプル社員1','ササダ ヒデキ','090-0000-0001',1,'employee',1,NULL),(5,'若松 裕美子','sample0002@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0002','サンプル社員2','フジモト ナオコ','090-0000-0002',2,'employee',1,NULL),(6,'廣川 拓真','sample0003@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0003','サンプル社員3','ヨシモト ユウタ','090-0000-0003',0,'employee',1,NULL),(7,'渡辺 亮介','sample0004@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0004',NULL,NULL,NULL,1,'employee',0,NULL),(8,'松本 太郎','sample0005@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0005','サンプル社員5','イダカ ヒロシ','090-0000-0005',2,'employee',1,NULL),(9,'佐藤 充','sample0006@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0006','サンプル社員6','タカハシ モモコ','090-0000-0006',0,'employee',1,NULL),(10,'工藤 香織','sample0007@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0007','サンプル社員7','ナカムラ ショウタ','090-0000-0007',1,'employee',1,NULL),(11,'吉本 結衣','sample0008@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0008',NULL,NULL,NULL,2,'employee',0,NULL),(12,'田中 さゆり','sample0009@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0009','サンプル社員9','ササキ ジュン','090-0000-0009',0,'employee',1,NULL),(13,'伊藤 加奈','sample0010@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0010','サンプル社員10','ミヤザワ チヨ','090-0000-0010',1,'employee',1,NULL),(14,'西之園 加奈','sample0011@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0011','サンプル社員11','ウノ ハルカ','090-0000-0011',2,'employee',1,NULL),(15,'近藤 陽子','sample0012@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0012',NULL,NULL,NULL,0,'employee',0,NULL),(16,'大垣 明美','sample0013@example.com','$2y$12$Krhv4cE8ogr1ag1quSXRA.pIMwI2TF/ribIaFzmX7qzTW.VZzJ2XO','2026-12-14 01:55:02','2026-12-14 01:55:02','sample0013','サンプル社員13','マツモト レイ','090-0000-0013',1,'employee',1,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `genres`
--

DROP TABLE IF EXISTS `genres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `genres` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_order` int unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `genres`
--

LOCK TABLES `genres` WRITE;
/*!40000 ALTER TABLE `genres` DISABLE KEYS */;
INSERT INTO `genres` VALUES (1,'肉料理',1),(2,'揚げ物',2),(3,'寿司',3),(4,'海鮮',4),(5,'カレー',5),(6,'ラーメン',6),(7,'うどん・そば',7),(8,'定食・丼もの',8),(9,'ファストフード',9),(10,'中華',10),(11,'スイーツ',11),(12,'その他',12);
/*!40000 ALTER TABLE `genres` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `restaurants`
--

DROP TABLE IF EXISTS `restaurants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `restaurants` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `closed_days` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_min` int unsigned DEFAULT NULL,
  `price_max` int unsigned DEFAULT NULL,
  `is_healthy_lunch_eligible` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` int unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `genre_id_1` int unsigned NOT NULL,
  `genre_id_2` int unsigned DEFAULT NULL,
  `genre_id_3` int unsigned DEFAULT NULL,
  `genre_id_4` int unsigned DEFAULT NULL,
  `genre_id_5` int unsigned DEFAULT NULL,
  `store_image` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `food_image_1` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `food_image_2` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `food_image_3` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `food_image_4` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `food_image_5` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `restaurants_genre_id_1_foreign` (`genre_id_1`),
  KEY `restaurants_genre_id_2_foreign` (`genre_id_2`),
  KEY `restaurants_genre_id_3_foreign` (`genre_id_3`),
  KEY `restaurants_genre_id_4_foreign` (`genre_id_4`),
  KEY `restaurants_genre_id_5_foreign` (`genre_id_5`),
  KEY `restaurants_created_by_foreign` (`created_by`),
  CONSTRAINT `restaurants_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `restaurants_genre_id_1_foreign` FOREIGN KEY (`genre_id_1`) REFERENCES `genres` (`id`),
  CONSTRAINT `restaurants_genre_id_2_foreign` FOREIGN KEY (`genre_id_2`) REFERENCES `genres` (`id`),
  CONSTRAINT `restaurants_genre_id_3_foreign` FOREIGN KEY (`genre_id_3`) REFERENCES `genres` (`id`),
  CONSTRAINT `restaurants_genre_id_4_foreign` FOREIGN KEY (`genre_id_4`) REFERENCES `genres` (`id`),
  CONSTRAINT `restaurants_genre_id_5_foreign` FOREIGN KEY (`genre_id_5`) REFERENCES `genres` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `restaurants`
--

LOCK TABLES `restaurants` WRITE;
/*!40000 ALTER TABLE `restaurants` DISABLE KEYS */;
INSERT INTO `restaurants` VALUES (1,'karakara','福岡県福岡市東区松香台２丁目３−１','木',1,1000,1,2,'2026-12-14 01:55:02','2026-12-14 01:55:02',NULL,1,2,NULL,NULL,NULL,'sample-data/github-demo/restaurant-01/storefront.jpg','sample-data/github-demo/restaurant-01/curry.jpg','sample-data/github-demo/restaurant-01/karaage-set.jpg','sample-data/github-demo/restaurant-01/udon.jpg',NULL,NULL,NULL),(2,'サンプル店舗0001','8586984  京都府江古田市東区中村町江古田5-6-9','木',500,3500,0,4,'2026-12-13 01:55:02','2026-12-14 01:55:02',NULL,2,3,NULL,NULL,NULL,'sample-data/github-demo/restaurant-02/noodle-shop.jpg','sample-data/github-demo/restaurant-02/grilled-mackerel.jpg','sample-data/github-demo/restaurant-02/karaage-set.jpg','sample-data/github-demo/restaurant-02/udon.jpg',NULL,NULL,NULL),(3,'サンプル店舗0002','4389319  岐阜県中津川市東区高橋町喜嶋7-7-2 コーポ渡辺106号',NULL,0,3000,1,5,'2026-12-12 01:55:02','2026-12-14 01:55:02',NULL,3,4,5,6,7,'sample-data/github-demo/restaurant-03/grilled-mackerel.jpg','sample-data/github-demo/restaurant-03/karaage-set.jpg','sample-data/github-demo/restaurant-03/storefront.jpg','sample-data/github-demo/restaurant-03/udon.jpg','sample-data/712a7ad0-0aff-4ec8-a84c-6d9fcbf4ee77/food.png','sample-data/712a7ad0-0aff-4ec8-a84c-6d9fcbf4ee77/food.png','092-000-0002'),(4,'サンプル店舗0003','6385215  福井県原田市南区山本町斉藤1-10-1 コーポ伊藤110号','月',2000,2500,0,6,'2026-12-11 01:55:02','2026-12-14 01:55:02',NULL,4,NULL,NULL,NULL,NULL,'sample-data/github-demo/restaurant-04/bakery.jpg','sample-data/github-demo/restaurant-04/bread.jpg','sample-data/github-demo/restaurant-04/chocolate-tart.jpg','sample-data/github-demo/restaurant-04/shortcake.jpg',NULL,NULL,NULL),(5,'サンプル店舗0004','6216198  長崎県浜田市南区村山町吉本3-5-8 ハイツ西之園104号','木',0,500,1,8,'2026-12-10 01:55:02','2026-12-14 01:55:02',NULL,5,6,NULL,NULL,NULL,'sample-data/github-demo/restaurant-05/bread.jpg','sample-data/github-demo/restaurant-05/bakery.jpg','sample-data/github-demo/restaurant-05/chocolate-tart.jpg','sample-data/github-demo/restaurant-05/shortcake.jpg',NULL,NULL,'092-000-0004'),(6,'サンプル店舗0005','7213228  青森県宇野市西区野村町高橋8-2-1 コーポ工藤103号',NULL,2000,5000,0,9,'2026-12-09 01:55:02','2026-12-14 01:55:02',NULL,6,7,8,9,10,'sample-data/github-demo/restaurant-06/casual-cafe.jpg','sample-data/github-demo/restaurant-06/curry.jpg','sample-data/github-demo/restaurant-06/karaage-set.jpg','sample-data/github-demo/restaurant-06/pasta-salad.jpg','sample-data/712a7ad0-0aff-4ec8-a84c-6d9fcbf4ee77/food.png','sample-data/712a7ad0-0aff-4ec8-a84c-6d9fcbf4ee77/food.png',NULL),(7,'サンプル店舗0006','9928090  埼玉県藤本市東区田中町伊藤4-3-1','月',0,1000,1,10,'2026-12-08 01:55:02','2026-12-14 01:55:02',NULL,7,NULL,NULL,NULL,NULL,'sample-data/github-demo/restaurant-07/pasta-salad.jpg','sample-data/github-demo/restaurant-07/bread.jpg','sample-data/github-demo/restaurant-07/casual-cafe.jpg','sample-data/github-demo/restaurant-07/pizza.jpg',NULL,NULL,'092-000-0006'),(8,'サンプル店舗0007','1217623  千葉県山田市西区石田町木村4-1-5 コーポ伊藤109号','木',1000,2000,0,12,'2026-12-07 01:55:02','2026-12-14 01:55:02',NULL,8,9,NULL,NULL,NULL,'sample-data/github-demo/restaurant-08/pizza.jpg','sample-data/github-demo/restaurant-08/casual-cafe.jpg','sample-data/github-demo/restaurant-08/pasta-salad.jpg','sample-data/github-demo/restaurant-08/shortcake.jpg',NULL,NULL,NULL),(9,'サンプル店舗0008','1284467  大阪府宇野市南区中島町山岸10-6-8 ハイツ野村103号',NULL,0,500,1,13,'2026-12-06 01:55:02','2026-12-14 01:55:02',NULL,9,10,11,12,1,'sample-data/github-demo/restaurant-09/tantanmen.jpg','sample-data/github-demo/restaurant-09/karaage-set.jpg','sample-data/github-demo/restaurant-09/noodle-shop.jpg','sample-data/github-demo/restaurant-09/udon.jpg','sample-data/712a7ad0-0aff-4ec8-a84c-6d9fcbf4ee77/food.png','sample-data/712a7ad0-0aff-4ec8-a84c-6d9fcbf4ee77/food.png','092-000-0008'),(10,'サンプル店舗0009','7657946  大阪府西之園市西区山田町井上10-6-4','月',0,500,0,14,'2026-12-05 01:55:02','2026-12-14 01:55:02',NULL,10,NULL,NULL,NULL,NULL,'sample-data/github-demo/restaurant-10/chocolate-tart.jpg','sample-data/github-demo/restaurant-10/bakery.jpg','sample-data/github-demo/restaurant-10/bread.jpg','sample-data/github-demo/restaurant-10/shortcake.jpg',NULL,NULL,NULL);
/*!40000 ALTER TABLE `restaurants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `receipts`
--

DROP TABLE IF EXISTS `receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `receipts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `restaurant_id` int unsigned NOT NULL,
  `amount` int unsigned NOT NULL,
  `receipt_date` date NOT NULL,
  `image_key` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rejection_comment` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `submitted_at` datetime NOT NULL,
  `reviewed_by` int unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `paid_on` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `receipts_user_id_foreign` (`user_id`),
  KEY `receipts_restaurant_id_foreign` (`restaurant_id`),
  KEY `receipts_reviewed_by_foreign` (`reviewed_by`),
  KEY `receipts_paid_on_index` (`paid_on`),
  CONSTRAINT `receipts_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  CONSTRAINT `receipts_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `receipts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `receipts`
--

LOCK TABLES `receipts` WRITE;
/*!40000 ALTER TABLE `receipts` DISABLE KEYS */;
INSERT INTO `receipts` VALUES (1,2,1,1000,'2026-12-13','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-13 01:55:02',NULL,NULL,NULL),(2,2,1,1500,'2026-12-12','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-12 01:55:02',1,'2026-12-12 02:55:02',NULL),(3,2,1,900,'2026-12-11','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-11 01:55:02',1,'2026-12-11 02:55:02',NULL),(4,4,2,1000,'2026-12-12','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-12 01:55:02',NULL,NULL,NULL),(5,4,2,1500,'2026-12-11','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-11 01:55:02',1,'2026-12-11 02:55:02',NULL),(6,4,2,900,'2026-12-10','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-10 01:55:02',1,'2026-12-10 02:55:02',NULL),(7,5,3,1000,'2026-12-11','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-11 01:55:02',NULL,NULL,NULL),(8,5,3,1500,'2026-12-10','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-10 01:55:02',1,'2026-12-10 02:55:02',NULL),(9,5,3,900,'2026-12-09','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-09 01:55:02',1,'2026-12-09 02:55:02',NULL),(10,6,4,1000,'2026-12-10','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-10 01:55:02',NULL,NULL,NULL),(11,6,4,1500,'2026-12-09','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-09 01:55:02',1,'2026-12-09 02:55:02',NULL),(12,6,4,900,'2026-12-08','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-08 01:55:02',1,'2026-12-08 02:55:02',NULL),(13,8,5,1000,'2026-12-09','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-09 01:55:02',NULL,NULL,NULL),(14,8,5,1500,'2026-12-08','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-08 01:55:02',1,'2026-12-08 02:55:02',NULL),(15,8,5,900,'2026-12-07','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-07 01:55:02',1,'2026-12-07 02:55:02',NULL),(16,9,6,1000,'2026-12-08','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-08 01:55:02',NULL,NULL,NULL),(17,9,6,1500,'2026-12-07','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-07 01:55:02',1,'2026-12-07 02:55:02',NULL),(18,9,6,900,'2026-12-06','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-06 01:55:02',1,'2026-12-06 02:55:02',NULL),(19,10,7,1000,'2026-12-07','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-07 01:55:02',NULL,NULL,NULL),(20,10,7,1500,'2026-12-06','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-06 01:55:02',1,'2026-12-06 02:55:02',NULL),(21,10,7,900,'2026-12-05','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-05 01:55:02',1,'2026-12-05 02:55:02',NULL),(22,12,8,1000,'2026-12-06','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-06 01:55:02',NULL,NULL,NULL),(23,12,8,1500,'2026-12-05','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-05 01:55:02',1,'2026-12-05 02:55:02',NULL),(24,12,8,900,'2026-12-04','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-04 01:55:02',1,'2026-12-04 02:55:02',NULL),(25,13,9,1000,'2026-12-05','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-05 01:55:02',NULL,NULL,NULL),(26,13,9,1500,'2026-12-04','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-04 01:55:02',1,'2026-12-04 02:55:02',NULL),(27,13,9,900,'2026-12-03','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-03 01:55:02',1,'2026-12-03 02:55:02',NULL),(28,14,10,1000,'2026-12-04','sample-data/github-demo/receipt.png',NULL,'pending','2026-12-04 01:55:02',NULL,NULL,NULL),(29,14,10,1500,'2026-12-03','sample-data/github-demo/receipt.png',NULL,'approved','2026-12-03 01:55:02',1,'2026-12-03 02:55:02',NULL),(30,14,10,900,'2026-12-02','sample-data/github-demo/receipt.png','サンプル：画像が不鮮明なため','rejected','2026-12-02 01:55:02',1,'2026-12-02 02:55:02',NULL);
/*!40000 ALTER TABLE `receipts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `restaurant_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `rating` int unsigned NOT NULL,
  `comment` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reviews_restaurant_id_foreign` (`restaurant_id`),
  KEY `reviews_user_id_foreign` (`user_id`),
  CONSTRAINT `reviews_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  CONSTRAINT `reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,1,2,1,'サンプル口コミ：おいしかったです。','2026-12-14 01:55:02','2026-12-14 01:55:02',NULL),(2,1,4,2,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-14 01:55:02','2026-12-14 01:55:02',NULL),(3,2,4,3,'サンプル口コミ：おいしかったです。','2026-12-13 01:55:02','2026-12-14 01:55:02',NULL),(4,2,5,4,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-13 01:55:02','2026-12-14 01:55:02',NULL),(5,3,5,5,'サンプル口コミ：おいしかったです。','2026-12-12 01:55:02','2026-12-14 01:55:02',NULL),(6,3,6,1,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-12 01:55:02','2026-12-14 01:55:02',NULL),(7,4,6,2,'サンプル口コミ：おいしかったです。','2026-12-11 01:55:02','2026-12-14 01:55:02',NULL),(8,4,8,3,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-11 01:55:02','2026-12-14 01:55:02',NULL),(9,5,8,4,'サンプル口コミ：おいしかったです。','2026-12-10 01:55:02','2026-12-14 01:55:02',NULL),(10,5,9,5,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-10 01:55:02','2026-12-14 01:55:02',NULL),(11,6,9,1,'サンプル口コミ：おいしかったです。','2026-12-09 01:55:02','2026-12-14 01:55:02',NULL),(12,6,10,2,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-09 01:55:02','2026-12-14 01:55:02',NULL),(13,7,10,3,'サンプル口コミ：おいしかったです。','2026-12-08 01:55:02','2026-12-14 01:55:02',NULL),(14,7,12,4,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-08 01:55:02','2026-12-14 01:55:02',NULL),(15,8,12,5,'サンプル口コミ：おいしかったです。','2026-12-07 01:55:02','2026-12-14 01:55:02',NULL),(16,8,13,1,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-07 01:55:02','2026-12-14 01:55:02',NULL),(17,9,13,2,'サンプル口コミ：おいしかったです。','2026-12-06 01:55:02','2026-12-14 01:55:02',NULL),(18,9,14,3,'長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。長文コメントの表示確認です。','2026-12-06 01:55:02','2026-12-14 01:55:02',NULL);
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `favorites`
--

DROP TABLE IF EXISTS `favorites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `favorites` (
  `user_id` int unsigned NOT NULL,
  `restaurant_id` int unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`user_id`,`restaurant_id`),
  KEY `favorites_restaurant_id_foreign` (`restaurant_id`),
  CONSTRAINT `favorites_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  CONSTRAINT `favorites_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `favorites`
--

LOCK TABLES `favorites` WRITE;
/*!40000 ALTER TABLE `favorites` DISABLE KEYS */;
INSERT INTO `favorites` VALUES (2,1,'2026-12-14 01:55:02'),(2,2,'2026-12-14 01:55:02'),(2,3,'2026-12-14 01:55:02'),(4,2,'2026-12-14 01:55:02'),(4,3,'2026-12-14 01:55:02'),(4,4,'2026-12-14 01:55:02'),(5,3,'2026-12-14 01:55:02'),(5,4,'2026-12-14 01:55:02'),(5,5,'2026-12-14 01:55:02'),(6,4,'2026-12-14 01:55:02'),(6,5,'2026-12-14 01:55:02'),(6,6,'2026-12-14 01:55:02'),(8,5,'2026-12-14 01:55:02'),(8,6,'2026-12-14 01:55:02'),(8,7,'2026-12-14 01:55:02'),(9,6,'2026-12-14 01:55:02'),(9,7,'2026-12-14 01:55:02'),(9,8,'2026-12-14 01:55:02'),(10,7,'2026-12-14 01:55:02'),(10,8,'2026-12-14 01:55:02'),(10,9,'2026-12-14 01:55:02'),(12,8,'2026-12-14 01:55:02'),(12,9,'2026-12-14 01:55:02'),(12,10,'2026-12-14 01:55:02'),(13,1,'2026-12-14 01:55:02'),(13,9,'2026-12-14 01:55:02'),(13,10,'2026-12-14 01:55:02'),(14,1,'2026-12-14 01:55:02'),(14,2,'2026-12-14 01:55:02'),(14,10,'2026-12-14 01:55:02'),(16,1,'2026-12-14 01:55:02'),(16,2,'2026-12-14 01:55:02'),(16,3,'2026-12-14 01:55:02');
/*!40000 ALTER TABLE `favorites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `daily_recommendations`
--

DROP TABLE IF EXISTS `daily_recommendations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `daily_recommendations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `restaurant_id` int unsigned NOT NULL,
  `recommendation_date` date NOT NULL,
  `display_order` tinyint unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `daily_rec_user_date_order_unique` (`user_id`,`recommendation_date`,`display_order`),
  UNIQUE KEY `daily_rec_user_date_restaurant_unique` (`user_id`,`recommendation_date`,`restaurant_id`),
  KEY `daily_recommendations_restaurant_id_foreign` (`restaurant_id`),
  CONSTRAINT `daily_recommendations_restaurant_id_foreign` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`),
  CONSTRAINT `daily_recommendations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daily_recommendations`
--

LOCK TABLES `daily_recommendations` WRITE;
/*!40000 ALTER TABLE `daily_recommendations` DISABLE KEYS */;
INSERT INTO `daily_recommendations` VALUES (1,2,3,'2026-12-14',1,'2026-12-14 01:55:02'),(2,2,5,'2026-12-14',2,'2026-12-14 01:55:02'),(3,2,7,'2026-12-14',3,'2026-12-14 01:55:02'),(4,4,5,'2026-12-14',1,'2026-12-14 01:55:02'),(5,4,7,'2026-12-14',2,'2026-12-14 01:55:02'),(6,4,3,'2026-12-14',3,'2026-12-14 01:55:02'),(7,5,7,'2026-12-14',1,'2026-12-14 01:55:02'),(8,5,3,'2026-12-14',2,'2026-12-14 01:55:02'),(9,5,5,'2026-12-14',3,'2026-12-14 01:55:02'),(10,6,3,'2026-12-14',1,'2026-12-14 01:55:02'),(11,6,5,'2026-12-14',2,'2026-12-14 01:55:02'),(12,6,7,'2026-12-14',3,'2026-12-14 01:55:02'),(13,8,5,'2026-12-14',1,'2026-12-14 01:55:02'),(14,8,7,'2026-12-14',2,'2026-12-14 01:55:02'),(15,8,3,'2026-12-14',3,'2026-12-14 01:55:02'),(16,9,7,'2026-12-14',1,'2026-12-14 01:55:02'),(17,9,3,'2026-12-14',2,'2026-12-14 01:55:02'),(18,9,5,'2026-12-14',3,'2026-12-14 01:55:02'),(19,10,3,'2026-12-14',1,'2026-12-14 01:55:02'),(20,10,5,'2026-12-14',2,'2026-12-14 01:55:02'),(21,10,7,'2026-12-14',3,'2026-12-14 01:55:02'),(22,12,5,'2026-12-14',1,'2026-12-14 01:55:02'),(23,12,7,'2026-12-14',2,'2026-12-14 01:55:02'),(24,12,3,'2026-12-14',3,'2026-12-14 01:55:02'),(25,13,7,'2026-12-14',1,'2026-12-14 01:55:02'),(26,13,3,'2026-12-14',2,'2026-12-14 01:55:02'),(27,13,5,'2026-12-14',3,'2026-12-14 01:55:02'),(28,14,3,'2026-12-14',1,'2026-12-14 01:55:02'),(29,14,5,'2026-12-14',2,'2026-12-14 01:55:02'),(30,14,7,'2026-12-14',3,'2026-12-14 01:55:02'),(31,16,5,'2026-12-14',1,'2026-12-14 01:55:02'),(32,16,7,'2026-12-14',2,'2026-12-14 01:55:02'),(33,16,3,'2026-12-14',3,'2026-12-14 01:55:02');
/*!40000 ALTER TABLE `daily_recommendations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14 10:56:51
