-- --------------------------------------------------------
-- Host:                         localhost
-- Server version:               5.7.39 - MySQL Community Server (GPL)
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table alsuffa2_portal.activity_logs
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entity_id` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `activity_logs_actor_id_foreign` (`actor_id`),
  KEY `activity_logs_created_at_index` (`created_at`),
  CONSTRAINT `activity_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.activity_logs: ~0 rows (approximately)
INSERT INTO `activity_logs` (`id`, `actor_id`, `action`, `entity_type`, `entity_id`, `details`, `ip`, `created_at`) VALUES
	('01ma75bjhzzryw1d7dh69pxbq1', '01ma753hrxken26q871t7b7czd', 'auth.login', NULL, NULL, NULL, '127.0.0.1', '2026-12-19 12:45:16');

-- Dumping structure for table alsuffa2_portal.advance_payments
CREATE TABLE IF NOT EXISTS `advance_payments` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount_cents` int(11) NOT NULL,
  `remaining_cents` int(11) NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `method` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `months` tinyint(3) unsigned DEFAULT NULL,
  `note` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `recorded_by_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` datetime NOT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `refunded_cents` int(11) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `advance_payments_receipt_number_unique` (`receipt_number`),
  KEY `advance_payments_recorded_by_id_foreign` (`recorded_by_id`),
  KEY `advance_payments_student_id_status_index` (`student_id`,`status`),
  CONSTRAINT `advance_payments_recorded_by_id_foreign` FOREIGN KEY (`recorded_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `advance_payments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.advance_payments: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.announcements
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ALL',
  `author_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `announcements_author_id_foreign` (`author_id`),
  CONSTRAINT `announcements_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.announcements: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.attendance
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MANUAL',
  `joined_at` datetime DEFAULT NULL,
  `left_at` datetime DEFAULT NULL,
  `minutes` smallint(5) unsigned DEFAULT NULL,
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marked_by_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_session_id_user_id_unique` (`session_id`,`user_id`),
  KEY `attendance_marked_by_id_foreign` (`marked_by_id`),
  KEY `attendance_user_id_index` (`user_id`),
  CONSTRAINT `attendance_marked_by_id_foreign` FOREIGN KEY (`marked_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.attendance: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.cache: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.cache_locks: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.class_sessions
CREATE TABLE IF NOT EXISTS `class_sessions` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `enrollment_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `series_id` varchar(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_at` datetime NOT NULL,
  `duration_min` smallint(5) unsigned NOT NULL DEFAULT '30',
  `actual_minutes` smallint(5) unsigned DEFAULT NULL,
  `record_source` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SCHEDULED',
  `teacher_status` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `teacher_joined_at` datetime DEFAULT NULL,
  `teacher_minutes` smallint(5) unsigned DEFAULT NULL,
  `is_makeup` tinyint(1) NOT NULL DEFAULT '0',
  `is_trial` tinyint(1) NOT NULL DEFAULT '0',
  `makeup_for_id` varchar(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancel_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outcome_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `calendar_event_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meet_link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meet_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recording_url` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recording_file_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transcript_url` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transcript_text` longtext COLLATE utf8mb4_unicode_ci,
  `notes_url` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ai_summary` longtext COLLATE utf8mb4_unicode_ci,
  `artifacts_synced_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_sessions_course_id_foreign` (`course_id`),
  KEY `class_sessions_enrollment_id_foreign` (`enrollment_id`),
  KEY `class_sessions_teacher_id_start_at_index` (`teacher_id`,`start_at`),
  KEY `class_sessions_status_start_at_index` (`status`,`start_at`),
  KEY `class_sessions_series_id_index` (`series_id`),
  KEY `class_sessions_start_at_index` (`start_at`),
  CONSTRAINT `class_sessions_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `class_sessions_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_sessions_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.class_sessions: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.courses
CREATE TABLE IF NOT EXISTS `courses` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_ur` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `courses_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.courses: ~0 rows (approximately)
INSERT INTO `courses` (`id`, `name`, `name_ur`, `slug`, `kind`, `description`, `active`, `created_at`) VALUES
	('01ma753fy9nzp00fc4t1c9w30j', 'Online Quran Classes', 'آن لائن قرآن کلاسز', 'online-quran', 'QURAN', 'Live one-to-one lessons to read the Quran correctly with a qualified teacher.', 1, '2026-12-19 12:40:51'),
	('01ma753gg2sr7208rd18m067ss', 'Noorani Qaida & Quran Reading', 'نورانی قاعدہ و ناظرہ', 'nazra', 'QURAN', 'The first step to reading the Quran, for young children and adult beginners.', 1, '2026-12-19 12:40:52'),
	('01ma753ggfyce2djy8f4gfn18c', 'Quran with Tajweed', 'تجوید کے ساتھ قرآن', 'tajweed', 'TAJWEED', 'Recite with correct Tajweed, taught by Ijazah-certified male and female teachers.', 1, '2026-12-19 12:40:52'),
	('01ma753ggvkj5ma9wg62x1kg64', 'Online Hifz Program', 'حفظ القرآن', 'hifz', 'HIFZ', 'Structured memorisation with daily Sabaq, Sabqi, Manzil and regular testing.', 1, '2026-12-19 12:40:52'),
	('01ma753gh1hdvrbsqeqnjfyxvq', 'Quran Translation & Tafseer', 'ترجمہ و تفسیر', 'tafseer', 'ISLAMIC_STUDIES', 'Understand the meaning of the Quran with qualified scholars, in English or Urdu.', 1, '2026-12-19 12:40:52'),
	('01ma753gheb17q568rzxrwxm4e', 'Islamic Studies for Kids', 'بچوں کے لیے اسلامیات', 'islamic-studies', 'ISLAMIC_STUDIES', 'Beliefs, worship, Seerah, stories of the Prophets and good character.', 1, '2026-12-19 12:40:52'),
	('01ma753ghs7bb6wbcqb4c2hwxg', 'Arabic Language', 'عربی زبان', 'arabic', 'ARABIC', 'Quranic vocabulary, grammar and reading, for children and adults.', 1, '2026-12-19 12:40:52'),
	('01ma753gj2feavf3zgrhtcnjjw', 'Namaz, Duas & Islamic Manners', 'نماز، دعائیں اور آداب', 'namaz', 'ISLAMIC_STUDIES', 'Wudu, Salah, everyday duas and Muslim manners, step by step.', 1, '2026-12-19 12:40:52');

-- Dumping structure for table alsuffa2_portal.enrollments
CREATE TABLE IF NOT EXISTS `enrollments` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fee_plan_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `schedule` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `enrollments_student_id_foreign` (`student_id`),
  KEY `enrollments_teacher_id_foreign` (`teacher_id`),
  KEY `enrollments_course_id_foreign` (`course_id`),
  KEY `enrollments_fee_plan_id_foreign` (`fee_plan_id`),
  KEY `enrollments_status_index` (`status`),
  CONSTRAINT `enrollments_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `enrollments_fee_plan_id_foreign` FOREIGN KEY (`fee_plan_id`) REFERENCES `fee_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enrollments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollments_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.enrollments: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.fee_plans
CREATE TABLE IF NOT EXISTS `fee_plans` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `billing_type` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MONTHLY',
  `amount_cents` int(10) unsigned NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `classes_per_month` smallint(5) unsigned NOT NULL DEFAULT '12',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `fee_plans_course_id_currency_index` (`course_id`,`currency`),
  CONSTRAINT `fee_plans_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.fee_plans: ~0 rows (approximately)
INSERT INTO `fee_plans` (`id`, `course_id`, `name`, `billing_type`, `amount_cents`, `currency`, `classes_per_month`, `active`) VALUES
	('01ma753gfebdsrkxt7xdjfmyvv', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 4000, 'USD', 12, 1),
	('01ma753gfnypn0k5zhgf0y5cad', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 3200, 'GBP', 12, 1),
	('01ma753gfrp7075ektssa6dvd7', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 3700, 'EUR', 12, 1),
	('01ma753gfwfynzr7efhhyh5k4y', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 5400, 'CAD', 12, 1),
	('01ma753gfxf0mhjmg2nd7rx7pt', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 6000, 'AUD', 12, 1),
	('01ma753gfyxg3e16ky4eeecwdr', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 14500, 'AED', 12, 1),
	('01ma753gfza2ck89vjs76nq9eh', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 15000, 'SAR', 12, 1),
	('01ma753gg1c9eqkqe63pz1esrm', '01ma753fy9nzp00fc4t1c9w30j', '3 classes / week', 'MONTHLY', 1100000, 'PKR', 12, 1),
	('01ma753gg5wk5sz2w6f8v7mf9k', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 4000, 'USD', 12, 1),
	('01ma753gg7nxc3dhx655q9btww', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 3200, 'GBP', 12, 1),
	('01ma753gg90cyzqg35xbvzwsxv', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 3700, 'EUR', 12, 1),
	('01ma753ggb7swcrm0s6w6htgeg', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 5400, 'CAD', 12, 1),
	('01ma753ggccqawbcehgqtrkd8t', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 6000, 'AUD', 12, 1),
	('01ma753ggd9336j79nmvxzt832', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 14500, 'AED', 12, 1),
	('01ma753ggd9336j79nmvxzt833', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 15000, 'SAR', 12, 1),
	('01ma753ggend8advypn47e5ad5', '01ma753gg2sr7208rd18m067ss', '3 classes / week', 'MONTHLY', 1100000, 'PKR', 12, 1),
	('01ma753gggs9aax4w5qb7707xy', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 4500, 'USD', 12, 1),
	('01ma753gggs9aax4w5qb7707xz', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 3600, 'GBP', 12, 1),
	('01ma753gghgdgxtxcpdcw93z5v', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 4100, 'EUR', 12, 1),
	('01ma753ggjtqyejtr8sezm4sbf', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 6100, 'CAD', 12, 1),
	('01ma753ggk1ttqt2z9wyy53kmh', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 6800, 'AUD', 12, 1),
	('01ma753ggnqyhfsvj55dkdna7x', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 16500, 'AED', 12, 1),
	('01ma753ggrb2m7476nfd0sftas', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 17000, 'SAR', 12, 1),
	('01ma753ggtrmz0fdwb1y8zvx70', '01ma753ggfyce2djy8f4gfn18c', '3 classes / week', 'MONTHLY', 1250000, 'PKR', 12, 1),
	('01ma753ggwp8tm5xx6yteyz77p', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 7000, 'USD', 20, 1),
	('01ma753ggx6m1mahyv97f6x633', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 5600, 'GBP', 20, 1),
	('01ma753ggx6m1mahyv97f6x634', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 6400, 'EUR', 20, 1),
	('01ma753ggy2pz75eymv6pcfkrs', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 9500, 'CAD', 20, 1),
	('01ma753ggz03dc1e9zmby5f7z9', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 10500, 'AUD', 20, 1),
	('01ma753ggz03dc1e9zmby5f7za', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 25500, 'AED', 20, 1),
	('01ma753gh08xrym3cj6bpcdr7b', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 26500, 'SAR', 20, 1),
	('01ma753gh08xrym3cj6bpcdr7c', '01ma753ggvkj5ma9wg62x1kg64', '5 classes / week', 'MONTHLY', 1950000, 'PKR', 20, 1),
	('01ma753gh2gpjqshz1jae3x1yy', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 5000, 'USD', 8, 1),
	('01ma753gh3k8ggkyq8pd3cmyca', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 4000, 'GBP', 8, 1),
	('01ma753gh3k8ggkyq8pd3cmycb', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 4600, 'EUR', 8, 1),
	('01ma753gh672w6v07r5n1yccqq', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 6800, 'CAD', 8, 1),
	('01ma753gh8xxy0r44qatykn7d1', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 7500, 'AUD', 8, 1),
	('01ma753ghbhw7y0ys6j7qpjbn2', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 18500, 'AED', 8, 1),
	('01ma753ghcqstbfexmxtrav3v3', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 19000, 'SAR', 8, 1),
	('01ma753ghdzkrs3hvpy42a8mfe', '01ma753gh1hdvrbsqeqnjfyxvq', '2 classes / week', 'MONTHLY', 1400000, 'PKR', 8, 1),
	('01ma753ghf6mb8fa7564em3v9f', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 1000, 'USD', 4, 1),
	('01ma753ghggw158e0042bc7sex', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 800, 'GBP', 4, 1),
	('01ma753ghggw158e0042bc7sey', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 900, 'EUR', 4, 1),
	('01ma753ghhxqp3tpabnagpkmw1', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 1400, 'CAD', 4, 1),
	('01ma753ghjcrp301d7m24yk619', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 1500, 'AUD', 4, 1),
	('01ma753ghkq07dhqvt9ga7mrfm', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 3500, 'AED', 4, 1),
	('01ma753ghkq07dhqvt9ga7mrfn', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 4000, 'SAR', 4, 1),
	('01ma753ghp6ab4m4gq1ph0na1e', '01ma753gheb17q568rzxrwxm4e', 'Pay per class', 'PER_CLASS', 300000, 'PKR', 4, 1),
	('01ma753ghvnzr35pg5t4am3fj1', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 5000, 'USD', 8, 1),
	('01ma753ghxyzwbsq7kctztrdwt', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 4000, 'GBP', 8, 1),
	('01ma753ghysq3q9kwgzd1tvcdb', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 4600, 'EUR', 8, 1),
	('01ma753ghysq3q9kwgzd1tvcdc', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 6800, 'CAD', 8, 1),
	('01ma753ghzc2fwyk2x5nddkqrf', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 7500, 'AUD', 8, 1),
	('01ma753gj0jv3tjy9964qkcrz6', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 18500, 'AED', 8, 1),
	('01ma753gj0jv3tjy9964qkcrz7', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 19000, 'SAR', 8, 1),
	('01ma753gj1526w12qs31a5pwdk', '01ma753ghs7bb6wbcqb4c2hwxg', '2 classes / week', 'MONTHLY', 1400000, 'PKR', 8, 1),
	('01ma753gj2feavf3zgrhtcnjjx', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 3000, 'USD', 8, 1),
	('01ma753gj3m9jvm9p5d9qvtt1x', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 2400, 'GBP', 8, 1),
	('01ma753gj4s2knjrga0v8hh6g8', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 2800, 'EUR', 8, 1),
	('01ma753gj5xckwanezkgq484af', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 4100, 'CAD', 8, 1),
	('01ma753gj79vkyvwhedxqjdmc4', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 4500, 'AUD', 8, 1),
	('01ma753gj9xhq248prj6fv5g64', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 11000, 'AED', 8, 1),
	('01ma753gjbg3462zsbqt9sc5ys', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 11500, 'SAR', 8, 1),
	('01ma753gjdgw8ds96ynnykqt2v', '01ma753gj2feavf3zgrhtcnjjw', '2 classes / week', 'MONTHLY', 850000, 'PKR', 8, 1);

-- Dumping structure for table alsuffa2_portal.invoices
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UNPAID',
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `subtotal_cents` int(11) NOT NULL,
  `discount_cents` int(11) NOT NULL DEFAULT '0',
  `total_cents` int(11) NOT NULL,
  `paid_cents` int(11) NOT NULL DEFAULT '0',
  `issued_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `due_date` datetime NOT NULL,
  `notes` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_reminder_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  UNIQUE KEY `invoices_student_id_period_unique` (`student_id`,`period`),
  KEY `invoices_student_id_status_index` (`student_id`,`status`),
  KEY `invoices_status_index` (`status`),
  KEY `invoices_due_date_index` (`due_date`),
  CONSTRAINT `invoices_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.invoices: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.invoice_items
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT '1',
  `unit_cents` int(11) NOT NULL,
  `amount_cents` int(11) NOT NULL,
  `enrollment_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  KEY `invoice_items_enrollment_id_foreign` (`enrollment_id`),
  CONSTRAINT `invoice_items_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.invoice_items: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.lesson_reports
CREATE TABLE IF NOT EXISTS `lesson_reports` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `student_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `covered` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `homework` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating` tinyint(3) unsigned NOT NULL DEFAULT '3',
  `surah` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_from` smallint(5) unsigned DEFAULT NULL,
  `ayah_to` smallint(5) unsigned DEFAULT NULL,
  `juz` tinyint(3) unsigned DEFAULT NULL,
  `pages_memorized` double DEFAULT NULL,
  `sabaq` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sabqi` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manzil` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lesson_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grade` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `lesson_reports_session_id_foreign` (`session_id`),
  KEY `lesson_reports_course_id_foreign` (`course_id`),
  KEY `lesson_reports_student_id_date_index` (`student_id`,`date`),
  KEY `lesson_reports_teacher_id_date_index` (`teacher_id`,`date`),
  CONSTRAINT `lesson_reports_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `lesson_reports_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lesson_reports_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lesson_reports_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.lesson_reports: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.messages
CREATE TABLE IF NOT EXISTS `messages` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sender_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `messages_sender_id_recipient_id_index` (`sender_id`,`recipient_id`),
  KEY `messages_recipient_id_read_at_index` (`recipient_id`,`read_at`),
  CONSTRAINT `messages_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.messages: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.migrations: ~7 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '2026_10_22_000001_create_academy_tables', 1),
	(2, '2026_10_23_000001_create_advance_payments', 1),
	(3, '2026_12_08_000001_add_region_and_password_flag_to_users', 1),
	(4, '2026_12_08_000002_add_class_delivery_record', 1),
	(5, '2026_12_08_000003_add_teacher_application_fields', 1),
	(6, '2026_12_08_000004_create_report_approvals', 1),
	(7, '2026_12_08_000005_add_teacher_meet_room', 1);

-- Dumping structure for table alsuffa2_portal.notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_read_at_index` (`user_id`,`read_at`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.notifications: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.payments
CREATE TABLE IF NOT EXISTS `payments` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `advance_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount_cents` int(11) NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `method` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `receipt_upload_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recorded_by_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_receipt_number_unique` (`receipt_number`),
  KEY `payments_invoice_id_foreign` (`invoice_id`),
  KEY `payments_receipt_upload_id_foreign` (`receipt_upload_id`),
  KEY `payments_recorded_by_id_foreign` (`recorded_by_id`),
  KEY `payments_status_index` (`status`),
  KEY `payments_reference_index` (`reference`),
  KEY `payments_advance_id_foreign` (`advance_id`),
  CONSTRAINT `payments_advance_id_foreign` FOREIGN KEY (`advance_id`) REFERENCES `advance_payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_receipt_upload_id_foreign` FOREIGN KEY (`receipt_upload_id`) REFERENCES `uploads` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_recorded_by_id_foreign` FOREIGN KEY (`recorded_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.payments: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.payouts
CREATE TABLE IF NOT EXISTS `payouts` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `classes_count` int(10) unsigned NOT NULL,
  `minutes` int(10) unsigned NOT NULL,
  `amount_cents` int(11) NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PKR',
  `status` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payouts_teacher_id_period_unique` (`teacher_id`,`period`),
  CONSTRAINT `payouts_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.payouts: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.rate_limits
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `count` int(10) unsigned NOT NULL,
  `window_start` datetime NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.rate_limits: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.recording_consents
CREATE TABLE IF NOT EXISTS `recording_consents` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `on_behalf_of` varchar(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accepted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `recording_consents_session_id_foreign` (`session_id`),
  KEY `recording_consents_user_id_version_index` (`user_id`,`version`),
  CONSTRAINT `recording_consents_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `recording_consents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.recording_consents: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.report_approvals
CREATE TABLE IF NOT EXISTS `report_approvals` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `approved_by` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `report_approvals_student_id_period_unique` (`student_id`,`period`),
  KEY `report_approvals_approved_by_foreign` (`approved_by`),
  CONSTRAINT `report_approvals_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `report_approvals_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.report_approvals: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.schedule_changes
CREATE TABLE IF NOT EXISTS `schedule_changes` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_start` datetime DEFAULT NULL,
  `to_start` datetime DEFAULT NULL,
  `by_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `schedule_changes_session_id_foreign` (`session_id`),
  KEY `schedule_changes_by_id_foreign` (`by_id`),
  CONSTRAINT `schedule_changes_by_id_foreign` FOREIGN KEY (`by_id`) REFERENCES `users` (`id`),
  CONSTRAINT `schedule_changes_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.schedule_changes: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` varchar(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.sessions: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.session_audits
CREATE TABLE IF NOT EXISTS `session_audits` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewer_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `flagged` tinyint(1) NOT NULL DEFAULT '0',
  `flag_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `punctuality` tinyint(3) unsigned DEFAULT NULL,
  `teaching_quality` tinyint(3) unsigned DEFAULT NULL,
  `conduct` tinyint(3) unsigned DEFAULT NULL,
  `engagement` tinyint(3) unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `reviewed_at` datetime DEFAULT NULL,
  `teacher_notified_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_audits_session_id_unique` (`session_id`),
  KEY `session_audits_reviewer_id_foreign` (`reviewer_id`),
  KEY `session_audits_flagged_index` (`flagged`),
  CONSTRAINT `session_audits_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `session_audits_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.session_audits: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.session_students
CREATE TABLE IF NOT EXISTS `session_students` (
  `session_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`session_id`,`student_id`),
  KEY `session_students_student_id_index` (`student_id`),
  CONSTRAINT `session_students_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `session_students_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.session_students: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.settings
CREATE TABLE IF NOT EXISTS `settings` (
  `key` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.settings: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.student_profiles
CREATE TABLE IF NOT EXISTS `student_profiles` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `age` smallint(5) unsigned DEFAULT NULL,
  `gender` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guardian_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guardian_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guardian_phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guardian_relation` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_level` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_course_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferred_days` json DEFAULT NULL,
  `preferred_times` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `parent_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `family_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scholarship_percent` tinyint(3) unsigned NOT NULL DEFAULT '0',
  `guardian_consent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_profiles_user_id_unique` (`user_id`),
  KEY `student_profiles_requested_course_id_foreign` (`requested_course_id`),
  KEY `student_profiles_parent_id_foreign` (`parent_id`),
  KEY `student_profiles_family_code_index` (`family_code`),
  CONSTRAINT `student_profiles_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_profiles_requested_course_id_foreign` FOREIGN KEY (`requested_course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.student_profiles: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.teacher_profiles
CREATE TABLE IF NOT EXISTS `teacher_profiles` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qualifications` text COLLATE utf8mb4_unicode_ci,
  `education_level` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `education` text COLLATE utf8mb4_unicode_ci,
  `experience_years` tinyint(3) unsigned DEFAULT NULL,
  `experience` text COLLATE utf8mb4_unicode_ci,
  `english_level` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ijazah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `course_ids` json DEFAULT NULL,
  `availability` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cv_upload_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qirat_upload_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rate_cents_per_hour` int(10) unsigned NOT NULL DEFAULT '150000',
  `pay_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'HOURLY',
  `monthly_salary_cents` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `meet_room` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teacher_profiles_user_id_unique` (`user_id`),
  KEY `teacher_profiles_cv_upload_id_foreign` (`cv_upload_id`),
  KEY `teacher_profiles_qirat_upload_id_foreign` (`qirat_upload_id`),
  CONSTRAINT `teacher_profiles_cv_upload_id_foreign` FOREIGN KEY (`cv_upload_id`) REFERENCES `uploads` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_profiles_qirat_upload_id_foreign` FOREIGN KEY (`qirat_upload_id`) REFERENCES `uploads` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.teacher_profiles: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.trial_requests
CREATE TABLE IF NOT EXISTS `trial_requests` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'REQUESTED',
  `prefer_female_teacher` tinyint(1) NOT NULL DEFAULT '0',
  `teacher_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `session_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_found` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recommendation` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `interest` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `teacher_notes` text COLLATE utf8mb4_unicode_ci,
  `outcome_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `decided_by_id` varchar(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `scheduled_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trial_requests_session_id_unique` (`session_id`),
  KEY `trial_requests_student_id_foreign` (`student_id`),
  KEY `trial_requests_course_id_foreign` (`course_id`),
  KEY `trial_requests_teacher_id_created_at_index` (`teacher_id`,`created_at`),
  KEY `trial_requests_status_index` (`status`),
  CONSTRAINT `trial_requests_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `trial_requests_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trial_requests_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `trial_requests_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.trial_requests: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.uploads
CREATE TABLE IF NOT EXISTS `uploads` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `filename` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` int(10) unsigned NOT NULL,
  `data` mediumblob NOT NULL,
  `purpose` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `uploads_owner_id_foreign` (`owner_id`),
  CONSTRAINT `uploads_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.uploads: ~0 rows (approximately)

-- Dumping structure for table alsuffa2_portal.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'STUDENT',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `region` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timezone` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Karachi',
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `rejection_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  KEY `users_role_status_index` (`role`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table alsuffa2_portal.users: ~1 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `must_change_password`, `google_id`, `role`, `status`, `phone`, `country`, `region`, `timezone`, `locale`, `rejection_note`, `approved_at`, `remember_token`, `created_at`, `updated_at`) VALUES
	('01ma753hrxken26q871t7b7czd', 'Admin', 'admin@example.com', '$2y$12$eVBLZvXiyiNMAULh3QI6v.pNTp2oOpIvMHMdWhI6hy5WjKWLLO6J2', 0, NULL, 'SUPER_ADMIN', 'ACTIVE', NULL, 'Pakistan', NULL, 'Asia/Karachi', 'en', NULL, '2026-12-19 12:40:53', 'FMB1e0bGjzwFGwENxS0bTAHtL37L8LLKx1sOoqBYFUQ5qADB3rPxWpqsActq', '2026-12-19 12:40:53', '2026-12-19 12:40:53');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
