-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 03 juil. 2026 à 02:55
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `fitarabia`
--

-- --------------------------------------------------------

--
-- Structure de la table `activities`
--

CREATE TABLE `activities` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `type` enum('achievement','test','attendance','injury','workout','nutrition') DEFAULT 'workout',
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `activities`
--

INSERT INTO `activities` (`id`, `user_id`, `action`, `type`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 3, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 03:38:08'),
(2, 3, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 05:39:49'),
(3, 4, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 05:47:39'),
(4, 4, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 13:44:15'),
(5, 4, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 14:56:42'),
(6, 5, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 16:34:47'),
(7, 4, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 16:34:54'),
(8, 3, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 16:35:08'),
(9, 6, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 16:41:30'),
(10, 3, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 17:36:59'),
(11, 3, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 17:46:15'),
(12, 3, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 22:51:07'),
(13, 4, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 22:57:05'),
(14, 5, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 23:07:42'),
(15, 6, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 23:10:13'),
(16, 4, 'تسجيل الدخول', 'attendance', NULL, '::1', NULL, '2026-06-27 23:12:30');

-- --------------------------------------------------------

--
-- Structure de la table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `grade` varchar(50) DEFAULT NULL,
  `section` varchar(50) DEFAULT NULL,
  `students_count` int(11) DEFAULT 0,
  `schedule` varchar(200) DEFAULT NULL,
  `room` varchar(50) DEFAULT NULL,
  `school_year` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `coaches`
--

CREATE TABLE `coaches` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  `coaching_license` varchar(50) DEFAULT NULL,
  `club` varchar(100) DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `wilaya` varchar(50) DEFAULT NULL,
  `experience_years` int(11) DEFAULT 0,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_available` tinyint(1) DEFAULT 1,
  `rating` decimal(3,2) DEFAULT 0.00,
  `total_sessions` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `coaches`
--

INSERT INTO `coaches` (`id`, `user_id`, `first_name`, `last_name`, `specialization`, `coaching_license`, `club`, `city`, `wilaya`, `experience_years`, `profile_image`, `is_active`, `created_at`, `updated_at`, `is_available`, `rating`, `total_sessions`) VALUES
(1, 4, 'chemsou djroud', '', 'كرة القدم', NULL, 'شبيبة عنابة', 'عنابة', 'عنابة', 5, NULL, 1, '2026-06-27 05:25:06', '2026-06-27 05:25:06', 1, 0.00, 0);

-- --------------------------------------------------------

--
-- Structure de la table `competitions`
--

CREATE TABLE `competitions` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `type` enum('athletics','football','swimming','basketball','other') DEFAULT 'other',
  `date` date NOT NULL,
  `location` varchar(150) NOT NULL,
  `participants` int(11) DEFAULT 0,
  `status` enum('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
  `description` text DEFAULT NULL,
  `results` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `daily_meals`
--

CREATE TABLE `daily_meals` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `meal_id` int(11) NOT NULL,
  `meal_name` varchar(100) NOT NULL,
  `meal_type` enum('breakfast','lunch','dinner','snack') NOT NULL,
  `calories` int(11) DEFAULT 0,
  `protein` int(11) DEFAULT 0,
  `carbs` int(11) DEFAULT 0,
  `fats` int(11) DEFAULT 0,
  `emoji` varchar(10) DEFAULT NULL,
  `meal_date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `daily_meals`
--

INSERT INTO `daily_meals` (`id`, `user_id`, `meal_id`, `meal_name`, `meal_type`, `calories`, `protein`, `carbs`, `fats`, `emoji`, `meal_date`, `created_at`) VALUES
(1, 3, 2, 'محرشة بالدقيق', 'breakfast', 420, 12, 55, 16, '🥞', '2026-06-27', '2026-06-27 03:47:10');

-- --------------------------------------------------------

--
-- Structure de la table `matches`
--

CREATE TABLE `matches` (
  `id` int(11) NOT NULL,
  `coach_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `opponent` varchar(100) NOT NULL,
  `match_type` enum('friendly','league','cup','tournament') DEFAULT 'friendly',
  `match_date` datetime NOT NULL,
  `location` varchar(150) DEFAULT NULL,
  `stadium` varchar(150) DEFAULT NULL,
  `home_away` enum('home','away') DEFAULT 'home',
  `team_score` int(11) DEFAULT 0,
  `opponent_score` int(11) DEFAULT 0,
  `result` enum('win','loss','draw','pending') DEFAULT 'pending',
  `status` enum('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `meals`
--

CREATE TABLE `meals` (
  `id` int(11) NOT NULL,
  `nutrition_plan_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `meal_type` enum('breakfast','lunch','dinner','snack') DEFAULT 'breakfast',
  `description` text DEFAULT NULL,
  `calories` int(11) DEFAULT 0,
  `protein` int(11) DEFAULT 0,
  `carbs` int(11) DEFAULT 0,
  `fats` int(11) DEFAULT 0,
  `ingredients` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `players`
--

CREATE TABLE `players` (
  `id` int(11) NOT NULL,
  `coach_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `jersey_number` int(11) DEFAULT NULL,
  `position` varchar(50) DEFAULT NULL,
  `position_en` varchar(20) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `goals_scored` int(11) DEFAULT 0,
  `assists` int(11) DEFAULT 0,
  `matches_played` int(11) DEFAULT 0,
  `attendance_rate` int(11) DEFAULT 0,
  `fitness_level` int(11) DEFAULT 70,
  `status` enum('active','injured','suspended','inactive') DEFAULT 'active',
  `join_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `players`
--

INSERT INTO `players` (`id`, `coach_id`, `first_name`, `last_name`, `full_name`, `jersey_number`, `position`, `position_en`, `birth_date`, `height`, `weight`, `phone`, `email`, `goals_scored`, `assists`, `matches_played`, `attendance_rate`, `fitness_level`, `status`, `join_date`, `notes`, `created_at`, `updated_at`) VALUES
(2, 1, 'محمد', 'بوعقال', 'محمد بوعقال', 10, 'مهاجم', 'forward', '1999-03-03', 181.00, 78.00, '0554413985', 'mouhamedhoussem813@gmail.com', 0, 0, 0, 70, 70, 'active', '2026-06-27', NULL, '2026-06-27 05:25:06', '2026-06-27 05:25:22');

-- --------------------------------------------------------

--
-- Structure de la table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `description`, `is_public`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'FitArabia', 'general', 'اسم الموقع', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(2, 'site_description', 'منصة اللياقة الذكية', 'general', 'وصف الموقع', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(3, 'site_language', 'ar', 'general', 'لغة الموقع', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(4, 'timezone', 'Africa/Algiers', 'general', 'المنطقة الزمنية', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(5, 'maintenance_mode', '0', 'general', 'وضع الصيانة', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(6, 'registration_enabled', '1', 'general', 'تفعيل التسجيل', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(7, 'default_user_role', 'user', 'general', 'الدور الافتراضي للمستخدمين', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(8, 'free_trial_days', '7', 'subscriptions', 'عدد أيام التجربة المجانية', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(9, 'premium_price', '2999', 'subscriptions', 'سعر الاشتراك المميز', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(10, 'elite_price', '4999', 'subscriptions', 'سعر الاشتراك النخبة', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(11, 'currency', 'DA', 'subscriptions', 'عملة الموقع', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(12, 'paypal_enabled', '0', 'payment', 'تفعيل PayPal', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(13, 'paypal_client_id', '', 'payment', 'PayPal Client ID', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(14, 'paypal_secret', '', 'payment', 'PayPal Secret', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(15, 'cib_enabled', '0', 'payment', 'تفعيل CIB', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(16, 'edahabia_enabled', '0', 'payment', 'تفعيل إدahabia', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(17, 'max_upload_size', '5', 'general', 'الحد الأقصى لحجم الملفات (MB)', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45'),
(18, 'allowed_file_types', 'jpg,jpeg,png,gif,pdf,doc,docx', 'general', 'أنواع الملفات المسموحة', 1, '2026-06-27 23:11:45', '2026-06-27 23:11:45');

-- --------------------------------------------------------

--
-- Structure de la table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` enum('male','female') DEFAULT 'male',
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `fitness_level` int(11) DEFAULT 0,
  `speed` int(11) DEFAULT 0,
  `strength` int(11) DEFAULT 0,
  `endurance` int(11) DEFAULT 0,
  `flexibility` int(11) DEFAULT 0,
  `attendance` int(11) DEFAULT 0,
  `status` enum('active','injured','inactive') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan` enum('free','premium','elite') DEFAULT 'free',
  `price` decimal(10,2) DEFAULT 0.00,
  `start_date` datetime DEFAULT current_timestamp(),
  `end_date` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `specialization` varchar(100) NOT NULL,
  `school` varchar(150) NOT NULL,
  `experience_years` int(11) DEFAULT 0,
  `city` varchar(50) DEFAULT NULL,
  `wilaya` varchar(50) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_available` tinyint(1) DEFAULT 1,
  `rating` decimal(3,2) DEFAULT 0.00,
  `total_students` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `teachers`
--

INSERT INTO `teachers` (`id`, `user_id`, `first_name`, `last_name`, `specialization`, `school`, `experience_years`, `city`, `wilaya`, `profile_image`, `is_active`, `created_at`, `updated_at`, `is_available`, `rating`, `total_students`) VALUES
(1, 5, 'mouhamedbou', '', 'التربية البدنية', 'مدرسة ابتدائية', 0, NULL, NULL, NULL, 1, '2026-06-27 15:58:30', '2026-06-27 15:58:30', 1, 0.00, 0);

-- --------------------------------------------------------

--
-- Structure de la table `teams`
--

CREATE TABLE `teams` (
  `id` int(11) NOT NULL,
  `coach_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `sport_type` varchar(50) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `wilaya` varchar(50) DEFAULT NULL,
  `club` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `founded_year` year(4) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `tests`
--

CREATE TABLE `tests` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('fitness','running','flexibility','strength','speed','endurance') DEFAULT 'fitness',
  `date` date NOT NULL,
  `location` varchar(150) DEFAULT NULL,
  `status` enum('upcoming','completed','cancelled') DEFAULT 'upcoming',
  `max_score` int(11) DEFAULT 100,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `test_results`
--

CREATE TABLE `test_results` (
  `id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `score` int(11) DEFAULT 0,
  `grade` varchar(5) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `training_plans`
--

CREATE TABLE `training_plans` (
  `id` int(11) NOT NULL,
  `coach_id` int(11) NOT NULL,
  `team_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `objective` text DEFAULT NULL,
  `difficulty` enum('beginner','intermediate','advanced') DEFAULT 'intermediate',
  `duration_weeks` int(11) DEFAULT 4,
  `sessions_per_week` int(11) DEFAULT 3,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gender` enum('male','female') DEFAULT 'male',
  `role` enum('user','coach','teacher','admin') DEFAULT 'user',
  `is_active` tinyint(1) DEFAULT 1,
  `birth_date` date DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `current_weight` decimal(5,2) DEFAULT NULL,
  `target_weight` decimal(5,2) DEFAULT NULL,
  `fitness_level` enum('beginner','intermediate','advanced') DEFAULT 'beginner',
  `fitness_goal` enum('weight_loss','muscle_gain','fitness','health','performance') DEFAULT 'fitness',
  `injuries` text DEFAULT NULL,
  `experience` enum('beginner','intermediate','advanced') DEFAULT 'beginner',
  `workout_days` varchar(50) DEFAULT NULL,
  `available_equipment` text DEFAULT NULL,
  `total_workouts` int(11) DEFAULT 0,
  `total_calories` int(11) DEFAULT 0,
  `total_minutes` int(11) DEFAULT 0,
  `streak` int(11) DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `full_name`, `first_name`, `last_name`, `email`, `password`, `phone`, `gender`, `role`, `is_active`, `birth_date`, `height`, `current_weight`, `target_weight`, `fitness_level`, `fitness_goal`, `injuries`, `experience`, `workout_days`, `available_equipment`, `total_workouts`, `total_calories`, `total_minutes`, `streak`, `remember_token`, `reset_token`, `reset_token_expires`, `last_login`, `created_at`, `updated_at`) VALUES
(3, 'houssem bouagal', NULL, NULL, 'mouhamedbou813@gmail.com', '$2y$10$/k5ezM7hYBt.zhC7N4yH2e7WTmj7dJSYhnhR3YkhjaIDrXPGqd8V2', '0660876991', 'male', 'user', 1, '1999-08-05', 181.00, 109.00, 80.00, 'intermediate', 'fitness', 'ركبتي', 'intermediate', '5', 'بار', 0, 0, 0, 0, NULL, NULL, NULL, '2026-06-27 22:51:07', '2026-06-27 03:33:21', '2026-06-27 22:51:07'),
(4, 'chemsou djroud', NULL, NULL, 'mouhamedbou812@gmail.com', '$2y$10$pqKUpFobdYnFHUz7SXoD.uBaF0YWuNQbFU23v/NFDFDDpyHVztZvG', '0557813993', 'male', 'coach', 1, NULL, NULL, NULL, NULL, 'beginner', 'fitness', NULL, 'beginner', NULL, NULL, 0, 0, 0, 0, 'c91a327d2a0976f5da8aa13c1226a51b612084a8947f4906956b05ed8fc9cc2d', NULL, NULL, '2026-06-27 23:12:30', '2026-06-27 04:52:04', '2026-06-27 23:12:30'),
(5, 'mouhamedbou', NULL, NULL, 'mouhamedbou811@gmail.com', '$2y$10$8x/NgPvrY/FSovuJfRMytOmR6peMty9nXDlsUBfGuWvxiNY33go6K', '0667413993', 'male', 'teacher', 1, NULL, NULL, NULL, NULL, 'beginner', 'fitness', NULL, 'beginner', NULL, NULL, 0, 0, 0, 0, NULL, NULL, NULL, '2026-06-27 23:07:42', '2026-06-27 15:39:12', '2026-06-27 23:07:42'),
(6, 'admin', NULL, NULL, 'admin@gmail.com', '$2y$10$GnN/cZ6f6JlSyYuqYuHj7OUhG.q/5Wa49xZIXXiqxyV7CHEUeLLPi', '0557413993', 'male', 'admin', 1, NULL, NULL, NULL, NULL, 'beginner', 'fitness', NULL, 'beginner', NULL, NULL, 0, 0, 0, 0, NULL, NULL, NULL, '2026-06-27 23:10:13', '2026-06-27 16:40:47', '2026-06-27 23:10:13');

-- --------------------------------------------------------

--
-- Structure de la table `user_progress`
--

CREATE TABLE `user_progress` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `body_fat_percentage` decimal(5,2) DEFAULT NULL,
  `muscle_mass` decimal(5,2) DEFAULT NULL,
  `bmi` decimal(5,2) DEFAULT NULL,
  `water_percentage` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_settings`
--

CREATE TABLE `user_settings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `language` varchar(10) DEFAULT 'ar',
  `notifications` varchar(20) DEFAULT 'all',
  `privacy` varchar(20) DEFAULT 'private',
  `theme` varchar(20) DEFAULT 'dark',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `user_settings`
--

INSERT INTO `user_settings` (`id`, `user_id`, `language`, `notifications`, `privacy`, `theme`, `created_at`, `updated_at`) VALUES
(1, 5, 'ar', 'all', 'private', 'light', '2026-06-27 16:28:38', '2026-06-27 16:28:38');

-- --------------------------------------------------------

--
-- Structure de la table `user_workouts`
--

CREATE TABLE `user_workouts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `category` enum('strength','cardio','flexibility','hiit','yoga') DEFAULT 'strength',
  `duration_minutes` int(11) DEFAULT 30,
  `calories_burned` int(11) DEFAULT 0,
  `difficulty` enum('beginner','intermediate','advanced') DEFAULT 'beginner',
  `video_url` varchar(255) DEFAULT NULL,
  `is_completed` tinyint(1) DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `user_workouts`
--

INSERT INTO `user_workouts` (`id`, `user_id`, `title`, `description`, `category`, `duration_minutes`, `calories_burned`, `difficulty`, `video_url`, `is_completed`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 3, 'الجري', NULL, 'strength', 30, 276, 'beginner', NULL, 1, '2026-06-27 03:51:03', '2026-06-27 03:51:03', '2026-06-27 03:51:03'),
(2, 3, 'الجري', NULL, 'strength', 30, 276, 'beginner', NULL, 1, '2026-06-27 03:53:44', '2026-06-27 03:53:44', '2026-06-27 03:53:44');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Index pour la table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_id` (`teacher_id`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Index pour la table `coaches`
--
ALTER TABLE `coaches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Index pour la table `competitions`
--
ALTER TABLE `competitions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_id` (`teacher_id`),
  ADD KEY `idx_status` (`status`);

--
-- Index pour la table `daily_meals`
--
ALTER TABLE `daily_meals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_date` (`user_id`,`meal_date`);

--
-- Index pour la table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_coach_id` (`coach_id`),
  ADD KEY `idx_team_id` (`team_id`),
  ADD KEY `idx_status` (`status`);

--
-- Index pour la table `meals`
--
ALTER TABLE `meals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nutrition_plan_id` (`nutrition_plan_id`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Index pour la table `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_coach_id` (`coach_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_position` (`position_en`);

--
-- Index pour la table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_setting_key` (`setting_key`),
  ADD KEY `idx_setting_group` (`setting_group`);

--
-- Index pour la table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_id` (`teacher_id`),
  ADD KEY `idx_class_id` (`class_id`),
  ADD KEY `idx_status` (`status`);

--
-- Index pour la table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_end_date` (`end_date`);

--
-- Index pour la table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_wilaya` (`wilaya`);

--
-- Index pour la table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_coach_id` (`coach_id`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Index pour la table `tests`
--
ALTER TABLE `tests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_id` (`teacher_id`),
  ADD KEY `idx_class_id` (`class_id`),
  ADD KEY `idx_status` (`status`);

--
-- Index pour la table `test_results`
--
ALTER TABLE `test_results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_result` (`test_id`,`student_id`),
  ADD KEY `idx_test_id` (`test_id`),
  ADD KEY `idx_student_id` (`student_id`);

--
-- Index pour la table `training_plans`
--
ALTER TABLE `training_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_coach_id` (`coach_id`),
  ADD KEY `idx_team_id` (`team_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Index pour la table `user_progress`
--
ALTER TABLE `user_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_progress` (`user_id`,`date`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_date` (`date`);

--
-- Index pour la table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Index pour la table `user_workouts`
--
ALTER TABLE `user_workouts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_completed` (`is_completed`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT pour la table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `coaches`
--
ALTER TABLE `coaches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `competitions`
--
ALTER TABLE `competitions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `daily_meals`
--
ALTER TABLE `daily_meals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `matches`
--
ALTER TABLE `matches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `meals`
--
ALTER TABLE `meals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `players`
--
ALTER TABLE `players`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `tests`
--
ALTER TABLE `tests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `test_results`
--
ALTER TABLE `test_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `training_plans`
--
ALTER TABLE `training_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `user_progress`
--
ALTER TABLE `user_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `user_settings`
--
ALTER TABLE `user_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `user_workouts`
--
ALTER TABLE `user_workouts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `activities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `coaches`
--
ALTER TABLE `coaches`
  ADD CONSTRAINT `coaches_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `competitions`
--
ALTER TABLE `competitions`
  ADD CONSTRAINT `competitions_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `daily_meals`
--
ALTER TABLE `daily_meals`
  ADD CONSTRAINT `daily_meals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`coach_id`) REFERENCES `coaches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `matches_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
