-- MySQL dump 10.13  Distrib 8.4.8, for Win64 (x86_64)
--
-- Host: 127.0.1.31    Database: admin_polls
-- ------------------------------------------------------
-- Server version	8.4.8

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
-- Table structure for table `api_tokens`
--

DROP TABLE IF EXISTS `api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  KEY `api_tokens_user_id_foreign` (`user_id`),
  CONSTRAINT `api_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_tokens`
--

LOCK TABLES `api_tokens` WRITE;
/*!40000 ALTER TABLE `api_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_entity_type_index` (`entity_type`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_normalized_title_unique` (`normalized_title`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Образование','образование','2026-12-03 04:35:59','2026-12-03 04:35:59'),(2,'IT и технологии','it и технологии','2026-12-03 04:35:59','2026-12-03 04:35:59'),(3,'Студенческая жизнь','студенческая жизнь','2026-12-03 04:35:59','2026-12-03 04:35:59'),(4,'Спорт и здоровье','спорт и здоровье','2026-12-03 04:35:59','2026-12-03 04:35:59'),(5,'Питание','питание','2026-12-03 04:35:59','2026-12-03 04:35:59'),(6,'Культура и досуг','культура и досуг','2026-12-03 04:35:59','2026-12-03 04:35:59'),(7,'Карьера и трудоустройство','карьера и трудоустройство','2026-12-03 04:35:59','2026-12-03 04:35:59');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `form_tokens`
--

DROP TABLE IF EXISTS `form_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_tokens` (
  `token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `short_link_id` bigint unsigned NOT NULL,
  `issued_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`token`),
  KEY `form_tokens_short_link_id_foreign` (`short_link_id`),
  CONSTRAINT `form_tokens_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `form_tokens`
--

LOCK TABLES `form_tokens` WRITE;
/*!40000 ALTER TABLE `form_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `form_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_create_categories_table',1),(5,'2026_01_01_000002_create_polls_table',1),(6,'2026_01_01_000003_create_questions_table',1),(7,'2026_01_01_000004_create_question_options_table',1),(8,'2026_01_01_000005_create_short_links_table',1),(9,'2026_01_01_000006_create_form_tokens_table',1),(10,'2026_01_01_000007_create_responses_table',1),(11,'2026_01_01_000008_create_response_answers_table',1),(12,'2026_01_01_000009_create_audit_logs_table',1),(13,'2026_01_01_000010_create_api_tokens_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `polls`
--

DROP TABLE IF EXISTS `polls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `polls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `polls_created_at_index` (`created_at`),
  KEY `polls_category_id_status_deleted_at_index` (`category_id`,`status`,`deleted_at`),
  KEY `polls_title_index` (`title`),
  KEY `polls_status_index` (`status`),
  KEY `polls_deleted_at_index` (`deleted_at`),
  CONSTRAINT `polls_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `polls`
--

LOCK TABLES `polls` WRITE;
/*!40000 ALTER TABLE `polls` DISABLE KEYS */;
INSERT INTO `polls` VALUES (1,'Оценка курса «Основы backend-разработки»','Помогите сделать курс лучше: оцените лекции, практические занятия и нагрузку. Опрос анонимный и займёт около 3 минут.',1,'published',NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(2,'Языки программирования и инструменты студентов','Опрос о том, какими языками и инструментами разработки пользуются студенты IT-специальностей.',2,'published','2026-08-31 19:00:00',NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(3,'Условия проживания в общежитии','Опрос для студентов, проживающих в общежитии. Результаты будут переданы в студенческий совет.',3,'published','2026-11-01 01:00:00','2027-01-31 13:00:00',NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(4,'Физическая активность студентов','Узнаем, как часто студенты занимаются спортом и какие секции стоит открыть в университете.',4,'published',NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(5,'Качество питания в столовой','Оцените работу университетской столовой и буфетов. Опрос завершён, результаты переданы администрации.',5,'closed','2026-03-01 00:00:00','2026-06-30 13:00:00',NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(6,'Мероприятия на весенний семестр','Выберите мероприятия, которые студенческий совет проведёт весной. Опрос начнётся после зимней сессии.',6,'published','2027-01-31 23:00:00','2027-02-28 13:00:00',NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(7,'Планы после выпуска','Опрос для студентов старших курсов о планах на трудоустройство. Опрос ещё готовится и не опубликован.',7,'draft',NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59');
/*!40000 ALTER TABLE `polls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `question_options`
--

DROP TABLE IF EXISTS `question_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `question_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `question_options_question_id_normalized_text_unique` (`question_id`,`normalized_text`),
  KEY `question_options_question_id_sort_order_index` (`question_id`,`sort_order`),
  CONSTRAINT `question_options_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `question_options`
--

LOCK TABLES `question_options` WRITE;
/*!40000 ALTER TABLE `question_options` DISABLE KEYS */;
INSERT INTO `question_options` VALUES (1,2,'Слишком простые','слишком простые',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(2,2,'Оптимальные','оптимальные',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(3,2,'Сложные, но выполнимые','сложные, но выполнимые',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(4,2,'Слишком сложные','слишком сложные',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(5,3,'Маршрутизация и контроллеры','маршрутизация и контроллеры',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(6,3,'Eloquent ORM','eloquent orm',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(7,3,'Миграции и сидеры','миграции и сидеры',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(8,3,'Валидация и Form Request','валидация и form request',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(9,3,'Аутентификация и авторизация','аутентификация и авторизация',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(10,3,'Тестирование','тестирование',6,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(11,4,'Меньше 2 часов','меньше 2 часов',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(12,4,'2–4 часа','2–4 часа',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(13,4,'5–8 часов','5–8 часов',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(14,4,'Больше 8 часов','больше 8 часов',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(15,6,'PHP','php',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(16,6,'Python','python',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(17,6,'JavaScript / TypeScript','javascript / typescript',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(18,6,'C# / .NET','c# / .net',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(19,6,'Java / Kotlin','java / kotlin',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(20,6,'C / C++','c / c++',6,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(21,7,'VS Code','vs code',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(22,7,'PhpStorm','phpstorm',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(23,7,'Visual Studio','visual studio',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(24,7,'IntelliJ IDEA','intellij idea',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(25,7,'Vim / Neovim','vim / neovim',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(26,7,'Sublime Text','sublime text',6,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(27,8,'Да, постоянно','да, постоянно',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(28,8,'Иногда','иногда',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(29,8,'Пробовал(а), но отказался(-ась)','пробовал(а), но отказался(-ась)',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(30,8,'Нет, никогда','нет, никогда',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(31,9,'Генерация кода','генерация кода',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(32,9,'Поиск ошибок','поиск ошибок',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(33,9,'Объяснение чужого кода','объяснение чужого кода',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(34,9,'Написание тестов','написание тестов',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(35,9,'Документация и комментарии','документация и комментарии',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(36,11,'MySQL / MariaDB','mysql / mariadb',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(37,11,'PostgreSQL','postgresql',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(38,11,'SQLite','sqlite',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(39,11,'MS SQL Server','ms sql server',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(40,11,'MongoDB','mongodb',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(41,12,'1','1',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(42,12,'2','2',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(43,12,'3','3',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(44,12,'4 и более','4 и более',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(45,15,'Кухни','кухни',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(46,15,'Душевые','душевые',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(47,15,'Интернет','интернет',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(48,15,'Прачечная','прачечная',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(49,15,'Учебные комнаты','учебные комнаты',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(50,15,'Охрана и пропускной режим','охрана и пропускной режим',6,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(51,17,'Каждый день','каждый день',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(52,17,'2–3 раза в неделю','2–3 раза в неделю',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(53,17,'Раз в неделю','раз в неделю',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(54,17,'Реже раза в неделю','реже раза в неделю',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(55,17,'Не занимаюсь','не занимаюсь',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(56,18,'Футбол','футбол',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(57,18,'Волейбол','волейбол',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(58,18,'Баскетбол','баскетбол',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(59,18,'Плавание','плавание',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(60,18,'Настольный теннис','настольный теннис',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(61,18,'Киберспорт','киберспорт',6,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(62,19,'Меньше 5','меньше 5',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(63,19,'5–6','5–6',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(64,19,'7–8','7–8',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(65,19,'Больше 8','больше 8',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(66,21,'Каждый учебный день','каждый учебный день',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(67,21,'Несколько раз в неделю','несколько раз в неделю',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(68,21,'Редко','редко',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(69,21,'Никогда','никогда',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(70,24,'Вегетарианские блюда','вегетарианские блюда',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(71,24,'Бизнес-ланчи','бизнес-ланчи',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(72,24,'Выпечку и десерты','выпечку и десерты',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(73,24,'Кофе «с собой»','кофе «с собой»',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(74,24,'Полезные перекусы','полезные перекусы',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(75,26,'Хакатон','хакатон',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(76,26,'Квиз','квиз',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(77,26,'Концерт «Студенческая весна»','концерт «студенческая весна»',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(78,26,'Кинопоказ','кинопоказ',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(79,26,'Турнир по настольным играм','турнир по настольным играм',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(80,26,'Экскурсия на IT-предприятие','экскурсия на it-предприятие',6,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(81,27,'Будни, после пар','будни, после пар',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(82,27,'Суббота, днём','суббота, днём',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(83,27,'Воскресенье, днём','воскресенье, днём',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(84,28,'Да','да',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(85,28,'Нет','нет',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(86,30,'Да, по специальности','да, по специальности',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(87,30,'Да, не по специальности','да, не по специальности',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(88,30,'Нет, но ищу работу','нет, но ищу работу',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(89,30,'Нет и не ищу','нет и не ищу',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(90,31,'Backend-разработка','backend-разработка',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(91,31,'Frontend-разработка','frontend-разработка',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(92,31,'Мобильная разработка','мобильная разработка',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(93,31,'Тестирование (QA)','тестирование (qa)',4,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(94,31,'DevOps','devops',5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(95,31,'Анализ данных','анализ данных',6,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(96,32,'До 300 000 ₸','до 300 000 ₸',1,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(97,32,'300 000 – 500 000 ₸','300 000 – 500 000 ₸',2,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(98,32,'500 000 – 800 000 ₸','500 000 – 800 000 ₸',3,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(99,32,'Больше 800 000 ₸','больше 800 000 ₸',4,'2026-12-03 04:35:59','2026-12-03 04:35:59');
/*!40000 ALTER TABLE `question_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '1',
  `min_choices` tinyint unsigned DEFAULT NULL,
  `max_choices` tinyint unsigned DEFAULT NULL,
  `scale_max` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_poll_id_sort_order_index` (`poll_id`,`sort_order`),
  CONSTRAINT `questions_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,1,'scale','Насколько в целом вы довольны курсом?',1,1,NULL,NULL,10,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(2,1,'single','Как вы оцениваете сложность практических заданий?',1,2,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(3,1,'multiple','Какие темы курса оказались для вас наиболее полезными?',1,3,1,3,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(4,1,'single','Сколько часов в неделю вы тратите на самостоятельную работу по курсу?',1,4,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(5,1,'text','Что бы вы изменили в курсе?',0,5,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(6,2,'single','Какой язык программирования вы считаете для себя основным?',1,1,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(7,2,'multiple','Какими редакторами кода и IDE вы пользуетесь?',1,2,1,4,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(8,2,'single','Пользуетесь ли вы ИИ-ассистентами при написании кода?',1,3,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(9,2,'multiple','Для каких задач вы применяете ИИ-ассистентов?',0,4,1,5,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(10,2,'scale','Насколько уверенно вы работаете с Git?',1,5,NULL,NULL,5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(11,2,'single','Какую СУБД вы используете чаще всего?',1,6,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(12,3,'single','Сколько человек проживает в вашей комнате?',1,1,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(13,3,'scale','Оцените чистоту мест общего пользования',1,2,NULL,NULL,5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(14,3,'scale','Оцените качество Wi-Fi в общежитии',1,3,NULL,NULL,5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(15,3,'multiple','Что нужно улучшить в первую очередь?',1,4,1,2,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(16,3,'text','Опишите проблему, с которой вы столкнулись (если есть)',0,5,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(17,4,'single','Как часто вы занимаетесь спортом?',1,1,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(18,4,'multiple','Какие секции вы хотели бы посещать?',1,2,1,3,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(19,4,'single','Сколько часов вы обычно спите в будние дни?',1,3,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(20,4,'scale','Оцените своё самочувствие во время сессии',0,4,NULL,NULL,10,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(21,5,'single','Как часто вы обедаете в столовой университета?',1,1,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(22,5,'scale','Оцените вкус блюд',1,2,NULL,NULL,5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(23,5,'scale','Оцените соотношение цены и качества',1,3,NULL,NULL,5,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(24,5,'multiple','Что бы вы хотели видеть в меню?',0,4,1,4,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(25,5,'text','Ваши пожелания столовой',0,5,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(26,6,'multiple','Какие мероприятия вы готовы посетить?',1,1,2,4,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(27,6,'single','Какое время проведения вам удобнее?',1,2,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(28,6,'single','Готовы ли вы помочь в организации?',1,3,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(29,6,'text','Предложите своё мероприятие',0,4,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(30,7,'single','Работаете ли вы сейчас?',1,1,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(31,7,'multiple','Какие направления вам интересны?',1,2,1,3,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(32,7,'single','Какую зарплату вы ожидаете на первой работе?',1,3,NULL,NULL,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(33,7,'scale','Насколько вы готовы к техническому собеседованию?',1,4,NULL,NULL,10,'2026-12-03 04:35:59','2026-12-03 04:35:59');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `response_answers`
--

DROP TABLE IF EXISTS `response_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `response_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `response_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `question_option_id` bigint unsigned DEFAULT NULL,
  `question_text_snapshot` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_text_snapshot` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scale_value` tinyint unsigned DEFAULT NULL,
  `text_value` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `response_answers_question_option_id_foreign` (`question_option_id`),
  KEY `response_answers_response_id_question_id_index` (`response_id`,`question_id`),
  KEY `response_answers_question_id_question_option_id_index` (`question_id`,`question_option_id`),
  KEY `response_answers_question_id_scale_value_index` (`question_id`,`scale_value`),
  CONSTRAINT `response_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `response_answers_question_option_id_foreign` FOREIGN KEY (`question_option_id`) REFERENCES `question_options` (`id`) ON DELETE SET NULL,
  CONSTRAINT `response_answers_response_id_foreign` FOREIGN KEY (`response_id`) REFERENCES `responses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `response_answers`
--

LOCK TABLES `response_answers` WRITE;
/*!40000 ALTER TABLE `response_answers` DISABLE KEYS */;
/*!40000 ALTER TABLE `response_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `responses`
--

DROP TABLE IF EXISTS `responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `short_link_id` bigint unsigned NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `started_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NOT NULL,
  `duration_seconds` int unsigned NOT NULL DEFAULT '0',
  `is_suspicious` tinyint(1) NOT NULL DEFAULT '0',
  `is_excluded` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `responses_short_link_id_foreign` (`short_link_id`),
  KEY `responses_poll_id_submitted_at_index` (`poll_id`,`submitted_at`),
  KEY `responses_poll_id_short_link_id_submitted_at_index` (`poll_id`,`short_link_id`,`submitted_at`),
  KEY `responses_poll_id_is_suspicious_index` (`poll_id`,`is_suspicious`),
  KEY `responses_poll_id_is_excluded_index` (`poll_id`,`is_excluded`),
  CONSTRAINT `responses_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `responses_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `responses`
--

LOCK TABLES `responses` WRITE;
/*!40000 ALTER TABLE `responses` DISABLE KEYS */;
/*!40000 ALTER TABLE `responses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `short_links`
--

DROP TABLE IF EXISTS `short_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `short_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `code` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_responses` int unsigned DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visits_count` int unsigned NOT NULL DEFAULT '0',
  `completions_count` int unsigned NOT NULL DEFAULT '0',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `short_links_code_unique` (`code`),
  KEY `short_links_poll_id_deleted_at_index` (`poll_id`,`deleted_at`),
  CONSTRAINT `short_links_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `short_links`
--

LOCK TABLES `short_links` WRITE;
/*!40000 ALTER TABLE `short_links` DISABLE KEYS */;
INSERT INTO `short_links` VALUES (1,1,'DwTcVFL','Основная ссылка',NULL,NULL,1,NULL,0,0,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(2,2,'6HdK5xh','Основная ссылка',NULL,NULL,1,NULL,0,0,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(3,3,'F7pbryG','Основная ссылка',NULL,NULL,1,NULL,0,0,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(4,4,'kT4EwKZ','Основная ссылка',NULL,NULL,1,NULL,0,0,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(5,5,'qJfSgwp','Основная ссылка',NULL,NULL,1,NULL,0,0,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59'),(6,6,'VCQ4P5F','Основная ссылка',NULL,NULL,1,NULL,0,0,NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59');
/*!40000 ALTER TABLE `short_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `login` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'analyst',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_login_unique` (`login`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор','admin','admin@example.com','admin',NULL,'$2y$12$m83rFxNczdIgfhufj735DOvLFCyS43D940o8A8AlGlRhzzZotqPi6',NULL,'2026-12-03 04:35:58','2026-12-03 04:35:58'),(2,'Аналитик','analyst','analyst@example.com','analyst',NULL,'$2y$12$mF1c0xAxp0fCYximWqjNiu0ozXfIC3mK7ZKXvVa2e4NLRo4e4D4sy',NULL,'2026-12-03 04:35:59','2026-12-03 04:35:59');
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

-- Dump completed on 2026-12-03 14:35:59
