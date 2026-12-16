-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `seawork_db`
--




--
-- Table structure for table `iadmins`
--

DROP TABLE IF EXISTS `iadmins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iadmins` (
  `admin_id` int(100) NOT NULL AUTO_INCREMENT,
  `username` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `perm_applications` tinyint(1) DEFAULT 1,
  `perm_users` tinyint(1) DEFAULT 1,
  `perm_companies` tinyint(1) DEFAULT 1,
  `perm_jobs` tinyint(1) DEFAULT 1,
  `perm_posts` tinyint(1) DEFAULT 1,
  `perm_export_backup` tinyint(1) DEFAULT 1,
  `perm_admins` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iannouncements`
--

DROP TABLE IF EXISTS `iannouncements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iannouncements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) DEFAULT '',
  `content` text NOT NULL,
  `badge_text` varchar(100) DEFAULT '',
  `bg_color` varchar(50) DEFAULT '#ffffff',
  `text_color` varchar(50) DEFAULT '#1e293b',
  `button_text` varchar(100) DEFAULT '',
  `button_url` varchar(255) DEFAULT '',
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iapplications`
--

DROP TABLE IF EXISTS `iapplications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iapplications` (
  `app_id` int(100) NOT NULL AUTO_INCREMENT,
  `applicant_name` varchar(100) NOT NULL,
  `applicant_email` varchar(100) NOT NULL,
  `applicant_experience` varchar(255) NOT NULL,
  `applicant_message` varchar(255) NOT NULL,
  `cv` varchar(255) NOT NULL,
  `user_id` int(100) NOT NULL,
  `job_id` int(100) NOT NULL,
  `owner_admin_id` int DEFAULT NULL,
  `manager_notes` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`app_id`),
  KEY `user_id` (`user_id`),
  KEY `job_id` (`job_id`),
  KEY `idx_iapplications_user_job` (`user_id`,`job_id`),
  CONSTRAINT `iapplications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `iuesrs` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `iapplications_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `ijobs` (`job_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iemployers`
--

DROP TABLE IF EXISTS `iemployers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iemployers` (
  `employer_id` int(100) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(100) NOT NULL,
  `industry` varchar(255) NOT NULL,
  `company_email` varchar(255) NOT NULL,
  `job_title` varchar(100) NOT NULL,
  `job_requiremnt` varchar(255) NOT NULL,
  `salary_range` varchar(200) NOT NULL,
  `company_phone` varchar(30) NOT NULL,
  `official_document` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`employer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `ijobs`
--

DROP TABLE IF EXISTS `ijobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ijobs` (
  `job_id` int(100) NOT NULL AUTO_INCREMENT,
  `job_title` varchar(150) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `salary` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `employer_id` int(100) NOT NULL,
  `description` text DEFAULT NULL,
  `owner_admin_id` int DEFAULT NULL,
  PRIMARY KEY (`job_id`),
  KEY `employer_id` (`employer_id`),
  CONSTRAINT `ijobs_ibfk_1` FOREIGN KEY (`employer_id`) REFERENCES `iemployers` (`employer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iposts`
--

DROP TABLE IF EXISTS `iposts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iposts` (
  `post_id` int(100) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `author` int(255) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_visible` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`post_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Table structure for table `iuesrs`
--

DROP TABLE IF EXISTS `iuesrs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iuesrs` (
  `user_id` int(100) NOT NULL AUTO_INCREMENT,
  `username` varchar(30) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password` varchar(255) NOT NULL,
  `gender` varchar(30) NOT NULL,
  `age` varchar(30) NOT NULL,
  `cv` varchar(1000) NOT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `test_results` text DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data omitted from public schema.

--
-- Dumping routines for database 'seawork_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-09-08 11:47:07
