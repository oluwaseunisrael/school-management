-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Feb 23, 2026 at 01:09 PM
-- Server version: 11.4.9-MariaDB-cll-lve
-- PHP Version: 8.3.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `adiniqpo_primary`
--

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `title` varchar(10) NOT NULL,
  `forename` varchar(100) NOT NULL,
  `surname` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `alternative_number` varchar(20) DEFAULT NULL,
  `relation_to_child` varchar(50) NOT NULL,
  `country` varchar(100) NOT NULL,
  `city` varchar(100) NOT NULL,
  `postcode` varchar(20) NOT NULL,
  `address1` varchar(255) NOT NULL,
  `address2` varchar(255) DEFAULT NULL,
  `address3` varchar(255) DEFAULT NULL,
  `profession` varchar(100) NOT NULL,
  `employer` varchar(100) NOT NULL,
  `job_title` varchar(100) NOT NULL,
  `nationality` varchar(100) NOT NULL,
  `language` varchar(100) DEFAULT 'English',
  `hear_about` varchar(100) NOT NULL,
  `referral_name` varchar(255) DEFAULT NULL,
  `child_title` varchar(10) NOT NULL,
  `child_forename` varchar(100) NOT NULL,
  `child_surname` varchar(100) NOT NULL,
  `child_dob` date NOT NULL,
  `child_gender` enum('Male','Female') NOT NULL,
  `child_nationality` varchar(100) NOT NULL,
  `passport_number` varchar(50) NOT NULL,
  `passport_country` varchar(100) NOT NULL,
  `passport_issue_date` date NOT NULL,
  `passport_expiry_date` date NOT NULL,
  `parent2_title` varchar(10) DEFAULT NULL,
  `parent2_forename` varchar(100) DEFAULT NULL,
  `parent2_surname` varchar(100) DEFAULT NULL,
  `parent2_email` varchar(255) DEFAULT NULL,
  `parent2_mobile` varchar(20) DEFAULT NULL,
  `parent2_relation` varchar(50) DEFAULT NULL,
  `birth_certificate` varchar(500) DEFAULT NULL,
  `passport_bio` varchar(500) DEFAULT NULL,
  `passport_photo` varchar(500) DEFAULT NULL,
  `school_report` varchar(500) DEFAULT NULL,
  `additional_docs` text DEFAULT NULL,
  `status` enum('pending','reviewed','accepted','rejected') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `term_id` int(11) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `due_date` datetime NOT NULL,
  `max_marks` float DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignment_submissions`
--

CREATE TABLE `assignment_submissions` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submission_text` text DEFAULT NULL,
  `submission_file` varchar(255) DEFAULT NULL,
  `submitted_at` datetime DEFAULT current_timestamp(),
  `grade` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `graded_at` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent','late','half_day') NOT NULL,
  `recorded_by` int(11) NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `class_id`, `section_id`, `term_id`, `attendance_date`, `status`, `recorded_by`, `recorded_at`) VALUES
(422, 35, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(423, 50, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(424, 38, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(425, 39, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(426, 40, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(427, 42, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(428, 43, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(429, 46, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(430, 47, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(431, 49, 13, 18, 8, '2026-02-05', 'present', 8, '2026-02-05 06:48:20'),
(432, 29, 20, 11, 8, '2026-02-06', 'present', 8, '2026-02-06 09:09:58'),
(433, 30, 20, 11, 8, '2026-02-06', 'present', 8, '2026-02-06 09:09:58'),
(434, 31, 20, 11, 8, '2026-02-06', 'present', 8, '2026-02-06 09:09:58'),
(435, 32, 20, 11, 8, '2026-02-06', 'present', 8, '2026-02-06 09:09:58'),
(436, 33, 20, 11, 8, '2026-02-06', 'present', 8, '2026-02-06 09:09:58'),
(437, 34, 20, 11, 8, '2026-02-06', 'present', 8, '2026-02-06 09:09:58'),
(438, 41, 15, 17, 9, '2026-02-06', 'present', 1014, '2026-02-06 12:35:38'),
(439, 48, 15, 17, 9, '2026-02-06', 'present', 1014, '2026-02-06 12:35:38'),
(440, 84, 15, 17, 9, '2026-02-06', 'present', 1014, '2026-02-06 12:35:38'),
(441, 35, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(442, 38, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(443, 39, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(444, 40, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(445, 42, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(446, 43, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(447, 46, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(448, 47, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(449, 49, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(450, 50, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(451, 57, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(452, 58, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(453, 59, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(454, 60, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(455, 71, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(456, 72, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(457, 75, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(458, 76, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(459, 77, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(460, 99, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(461, 100, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(462, 101, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(463, 102, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(464, 104, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(465, 123, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(466, 124, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(467, 125, 13, 18, 9, '2026-02-12', 'present', 1008, '2026-02-12 09:49:36'),
(483, 139, 17, 15, 9, '2026-02-20', 'late', 99, '2026-02-20 21:40:28'),
(484, 132, 17, 15, 9, '2026-02-20', 'late', 8, '2026-02-20 21:51:14');

-- --------------------------------------------------------

--
-- Table structure for table `behavioral_traits`
--

CREATE TABLE `behavioral_traits` (
  `id` int(11) NOT NULL,
  `trait_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `max_score` int(11) DEFAULT 5,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `behavioral_traits`
--

INSERT INTO `behavioral_traits` (`id`, `trait_name`, `description`, `max_score`, `status`, `created_at`) VALUES
(1, 'Punctuality', 'Regular and timely attendance to class and submission of work', 5, 'active', '2026-01-18 05:24:41'),
(2, 'Discipline', 'Adherence to school rules and regulations', 5, 'active', '2026-01-18 05:24:41'),
(3, 'Neatness', 'Cleanliness and organization in work and appearance', 5, 'active', '2026-01-18 05:24:41'),
(4, 'Respect', 'Respect for teachers, staff, and fellow students', 5, 'active', '2026-01-18 05:24:41'),
(5, 'Participation', 'Active participation in class discussions and activities', 5, 'active', '2026-01-18 05:24:41'),
(6, 'Homework', 'Regular completion and submission of assignments', 5, 'active', '2026-01-18 05:24:41'),
(7, 'Cooperation', 'Ability to work well with others in group activities', 5, 'active', '2026-01-18 05:24:41'),
(8, 'Responsibility', 'Taking responsibility for actions and learning', 5, 'active', '2026-01-18 05:24:41'),
(9, 'Initiative', 'Taking initiative in learning and problem-solving', 5, 'active', '2026-01-18 05:24:41'),
(10, 'Perseverance', 'Persisting in the face of challenges and difficulties', 5, 'active', '2026-01-18 05:24:41');

-- --------------------------------------------------------

--
-- Table structure for table `blog_categories`
--

CREATE TABLE `blog_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT 0,
  `color` varchar(20) DEFAULT '#3B82F6',
  `icon` varchar(50) DEFAULT 'fas fa-folder',
  `sort_order` int(11) DEFAULT 0,
  `post_count` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `blog_categories`
--

INSERT INTO `blog_categories` (`id`, `name`, `slug`, `description`, `parent_id`, `color`, `icon`, `sort_order`, `post_count`, `status`, `created_at`, `updated_at`) VALUES
(2, 'Announcement', 'announcement', 'Important announcements', 0, '#3B82F6', 'fas fa-bullhorn', 0, 0, 'active', '2026-02-06 16:46:04', '2026-02-06 16:46:04'),
(3, 'Event', 'event', 'School events and activities', 0, '#EF4444', 'fas fa-calendar', 0, 0, 'active', '2026-02-06 16:46:04', '2026-02-06 16:46:04'),
(4, 'General', 'general', 'General news and updates', 0, '#6B7280', 'fas fa-newspaper', 0, 0, 'active', '2026-02-06 16:46:04', '2026-02-06 16:46:04'),
(5, 'Academic', 'academic', 'Academic news and updates', 0, '#8B5CF6', 'fas fa-graduation-cap', 0, 0, 'active', '2026-02-06 16:46:04', '2026-02-06 16:46:04'),
(6, 'Sports', 'sports', 'Sports and athletics', 0, '#F59E0B', 'fas fa-running', 0, 0, 'active', '2026-02-06 16:46:04', '2026-02-06 16:46:04'),
(7, 'School', 'school', '', 5, '#ffff00', 'fas fa-folder', 0, 0, 'active', '2026-02-06 17:10:16', '2026-02-06 17:10:16');

-- --------------------------------------------------------

--
-- Table structure for table `blog_posts`
--

CREATE TABLE `blog_posts` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `featured_image` varchar(500) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `tags` text DEFAULT NULL,
  `author_id` int(11) NOT NULL,
  `views` int(11) DEFAULT 0,
  `status` enum('published','draft','archived') DEFAULT 'draft',
  `featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `published_at` datetime DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cctv_cameras`
--

CREATE TABLE `cctv_cameras` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `stream_url` varchar(500) NOT NULL,
  `rtsp_url` varchar(500) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `port` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive','maintenance') DEFAULT 'active',
  `is_public` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `class_teacher_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `class_name`, `class_teacher_id`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(11, 'NURSERY ONE', NULL, 'active', 8, '2026-01-16 03:32:14', '2026-01-16 03:32:14'),
(12, 'NURSERY TWO', NULL, 'active', 8, '2026-01-16 05:21:02', '2026-01-16 05:21:02'),
(13, 'BEGINNER', NULL, 'active', 1004, '2026-01-18 18:26:29', '2026-01-18 18:26:29'),
(14, 'RECEPTION ONE', NULL, 'active', 1004, '2026-01-18 18:26:49', '2026-01-18 18:26:49'),
(15, 'RECEPTION TWO', NULL, 'active', 1004, '2026-01-18 18:26:59', '2026-01-18 18:26:59'),
(16, 'BASIC ONE', NULL, 'active', 1004, '2026-01-18 18:27:16', '2026-01-18 18:27:16'),
(17, 'BASIC TWO', NULL, 'active', 1004, '2026-01-18 18:27:27', '2026-01-18 18:27:27'),
(18, 'BASIC THREE', NULL, 'active', 1004, '2026-01-18 18:28:00', '2026-01-18 18:28:00'),
(19, 'BASIC FOUR', NULL, 'active', 1004, '2026-01-18 18:28:23', '2026-01-18 18:28:23'),
(20, 'BASIC FIVE', NULL, 'active', 1004, '2026-01-18 18:28:41', '2026-01-18 18:28:41'),
(21, 'Beginners ', NULL, 'inactive', 1020, '2026-02-06 05:20:54', '2026-02-06 10:45:31');

-- --------------------------------------------------------

--
-- Table structure for table `class_schedules`
--

CREATE TABLE `class_schedules` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `time_slot_id` int(11) DEFAULT NULL,
  `day_of_week` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `term_id` int(11) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `subject_based_on_time` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_schedules`
--

INSERT INTO `class_schedules` (`id`, `class_id`, `section_id`, `subject_id`, `teacher_id`, `time_slot_id`, `day_of_week`, `status`, `created_by`, `created_at`, `updated_at`, `term_id`, `academic_year`, `subject_based_on_time`) VALUES
(593, 14, 16, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 8, NULL, 0),
(594, 14, 16, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 9, NULL, 0),
(595, 14, 16, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 8, NULL, 0),
(596, 14, 16, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 9, NULL, 0),
(597, 14, 16, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 8, NULL, 0),
(598, 14, 16, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 9, NULL, 0),
(599, 14, 16, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 8, NULL, 0),
(600, 14, 16, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 9, NULL, 0),
(601, 14, 16, 40, 1006, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:58:03', 8, NULL, 0),
(602, 14, 16, 40, 1006, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:58:03', 9, NULL, 0),
(603, 14, 16, 58, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 8, NULL, 0),
(604, 14, 16, 58, NULL, NULL, NULL, 'active', 8, '2026-02-22 04:51:28', '2026-02-22 04:51:28', 9, NULL, 0),
(605, 14, 16, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 05:08:17', '2026-02-22 05:08:17', 8, NULL, 0),
(606, 14, 16, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 05:08:17', '2026-02-22 05:08:17', 9, NULL, 0),
(607, 14, 16, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 05:08:17', '2026-02-22 05:08:17', 8, NULL, 0),
(608, 14, 16, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 05:08:17', '2026-02-22 05:08:17', 9, NULL, 0),
(609, 14, 16, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 05:10:16', '2026-02-22 05:10:16', NULL, NULL, 0),
(610, 14, 16, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 05:10:16', '2026-02-22 05:10:16', NULL, NULL, 0),
(611, 14, 16, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 05:59:50', '2026-02-22 05:59:50', NULL, NULL, 0),
(612, 14, 16, 40, 1006, NULL, NULL, 'active', 8, '2026-02-22 06:00:32', '2026-02-22 06:26:21', NULL, NULL, 0),
(613, 14, 16, 40, 1006, NULL, NULL, 'active', 8, '2026-02-22 06:03:14', '2026-02-22 06:26:21', NULL, NULL, 0),
(614, 15, 17, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(615, 15, 17, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(616, 15, 17, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(617, 15, 17, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(618, 15, 17, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(619, 15, 17, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(620, 15, 17, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(621, 15, 17, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(622, 15, 17, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(623, 15, 17, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(624, 15, 17, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(625, 15, 17, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(626, 15, 17, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(627, 15, 17, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(628, 15, 17, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(629, 15, 17, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(630, 15, 17, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(631, 15, 17, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(632, 15, 17, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(633, 15, 17, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(634, 15, 17, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(635, 15, 17, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(636, 15, 17, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(637, 15, 17, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(638, 15, 17, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(639, 15, 17, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(640, 15, 17, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(641, 15, 17, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(642, 15, 17, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(643, 15, 17, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(644, 15, 17, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(645, 15, 17, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(646, 15, 17, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 8, NULL, 0),
(647, 15, 17, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', 9, NULL, 0),
(648, 15, 17, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(649, 15, 17, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:53:31', '2026-02-22 16:53:31', NULL, NULL, 0),
(650, 14, 16, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:54:21', '2026-02-22 16:54:21', 8, NULL, 0),
(651, 14, 16, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:54:21', '2026-02-22 16:54:21', 9, NULL, 0),
(652, 14, 16, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:54:21', '2026-02-22 16:54:21', NULL, NULL, 0),
(653, 14, 16, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:54:21', '2026-02-22 16:54:21', NULL, NULL, 0),
(654, 11, 8, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(655, 11, 8, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(656, 11, 8, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(657, 11, 8, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(658, 11, 8, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(659, 11, 8, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(660, 11, 8, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(661, 11, 8, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(662, 11, 8, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(663, 11, 8, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(664, 11, 8, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(665, 11, 8, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(666, 11, 8, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(667, 11, 8, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(668, 11, 8, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(669, 11, 8, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(670, 11, 8, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(671, 11, 8, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(672, 11, 8, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(673, 11, 8, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(674, 11, 8, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(675, 11, 8, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(676, 11, 8, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(677, 11, 8, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(678, 11, 8, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(679, 11, 8, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(680, 11, 8, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(681, 11, 8, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(682, 11, 8, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(683, 11, 8, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(684, 11, 8, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(685, 11, 8, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(686, 11, 8, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 8, NULL, 0),
(687, 11, 8, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', 9, NULL, 0),
(688, 11, 8, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(689, 11, 8, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:55:36', '2026-02-22 16:55:36', NULL, NULL, 0),
(694, 13, 18, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 8, NULL, 0),
(695, 13, 18, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 9, NULL, 0),
(696, 13, 18, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(697, 13, 18, 55, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(698, 13, 18, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 8, NULL, 0),
(699, 13, 18, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 9, NULL, 0),
(700, 13, 18, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(701, 13, 18, 64, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(702, 13, 18, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 8, NULL, 0),
(703, 13, 18, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 9, NULL, 0),
(704, 13, 18, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(705, 13, 18, 52, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(706, 13, 18, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 8, NULL, 0),
(707, 13, 18, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 9, NULL, 0),
(708, 13, 18, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(709, 13, 18, 53, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(710, 13, 18, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 8, NULL, 0),
(711, 13, 18, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 9, NULL, 0),
(712, 13, 18, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(713, 13, 18, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(714, 13, 18, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 8, NULL, 0),
(715, 13, 18, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 9, NULL, 0),
(716, 13, 18, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(717, 13, 18, 50, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(718, 13, 18, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 8, NULL, 0),
(719, 13, 18, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', 9, NULL, 0),
(720, 13, 18, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(721, 13, 18, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 16:56:59', '2026-02-22 16:56:59', NULL, NULL, 0),
(722, 13, 18, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:01:12', '2026-02-22 17:01:12', 8, NULL, 0),
(723, 13, 18, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:01:12', '2026-02-22 17:01:12', 9, NULL, 0),
(724, 13, 18, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:01:12', '2026-02-22 17:01:12', NULL, NULL, 0),
(725, 13, 18, 65, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:01:12', '2026-02-22 17:01:12', NULL, NULL, 0),
(726, 18, 14, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(727, 18, 14, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(728, 18, 14, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(729, 18, 14, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(730, 18, 14, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(731, 18, 14, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(732, 18, 14, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(733, 18, 14, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(734, 18, 14, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(735, 18, 14, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(736, 18, 14, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(737, 18, 14, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(738, 18, 14, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(739, 18, 14, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(740, 18, 14, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(741, 18, 14, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(742, 18, 14, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(743, 18, 14, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(744, 18, 14, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(745, 18, 14, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(746, 18, 14, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(747, 18, 14, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(748, 18, 14, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(749, 18, 14, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(750, 18, 14, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(751, 18, 14, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(752, 18, 14, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(753, 18, 14, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(754, 18, 14, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(755, 18, 14, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(756, 18, 14, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(757, 18, 14, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(758, 18, 14, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(759, 18, 14, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(760, 18, 14, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(761, 18, 14, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(762, 18, 14, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(763, 18, 14, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(764, 18, 14, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(765, 18, 14, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(766, 18, 14, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(767, 18, 14, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(768, 18, 14, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(769, 18, 14, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(770, 18, 14, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(771, 18, 14, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(772, 18, 14, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(773, 18, 14, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(774, 18, 14, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 8, NULL, 0),
(775, 18, 14, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', 9, NULL, 0),
(776, 18, 14, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(777, 18, 14, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:18:28', '2026-02-22 17:18:28', NULL, NULL, 0),
(778, 18, 14, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:38:16', '2026-02-22 17:38:16', 8, NULL, 0),
(779, 18, 14, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:38:16', '2026-02-22 17:38:16', 9, NULL, 0),
(780, 18, 14, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:38:16', '2026-02-22 17:38:16', NULL, NULL, 0),
(781, 18, 14, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:38:16', '2026-02-22 17:38:16', NULL, NULL, 0),
(782, 19, 12, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(783, 19, 12, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(784, 19, 12, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(785, 19, 12, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(786, 19, 12, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(787, 19, 12, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(788, 19, 12, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(789, 19, 12, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(790, 19, 12, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(791, 19, 12, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(792, 19, 12, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(793, 19, 12, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(794, 19, 12, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(795, 19, 12, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(796, 19, 12, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(797, 19, 12, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(798, 19, 12, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(799, 19, 12, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(800, 19, 12, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(801, 19, 12, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(802, 19, 12, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(803, 19, 12, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(804, 19, 12, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(805, 19, 12, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(806, 19, 12, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(807, 19, 12, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(808, 19, 12, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(809, 19, 12, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(810, 19, 12, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(811, 19, 12, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(812, 19, 12, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(813, 19, 12, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(814, 19, 12, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(815, 19, 12, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(816, 19, 12, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(817, 19, 12, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(818, 19, 12, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(819, 19, 12, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(820, 19, 12, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(821, 19, 12, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(822, 19, 12, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 8, NULL, 0),
(823, 19, 12, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', 9, NULL, 0),
(824, 19, 12, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(825, 19, 12, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:46:21', '2026-02-22 17:46:21', NULL, NULL, 0),
(826, 13, 18, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:50:16', '2026-02-22 17:50:16', 8, NULL, 0),
(827, 13, 18, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:50:16', '2026-02-22 17:50:16', 9, NULL, 0),
(828, 13, 18, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:50:16', '2026-02-22 17:50:16', NULL, NULL, 0),
(829, 13, 18, 51, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:50:16', '2026-02-22 17:50:16', NULL, NULL, 0),
(830, 19, 12, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', 8, NULL, 0),
(831, 19, 12, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', 9, NULL, 0),
(832, 19, 12, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', NULL, NULL, 0),
(833, 19, 12, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', NULL, NULL, 0),
(834, 19, 12, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', 8, NULL, 0),
(835, 19, 12, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', 9, NULL, 0),
(836, 19, 12, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', NULL, NULL, 0),
(837, 19, 12, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', NULL, NULL, 0),
(838, 19, 12, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', 8, NULL, 0),
(839, 19, 12, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', 9, NULL, 0),
(840, 19, 12, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', NULL, NULL, 0),
(841, 19, 12, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:11', '2026-02-22 17:53:11', NULL, NULL, 0),
(842, 20, 11, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(843, 20, 11, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(844, 20, 11, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(845, 20, 11, 41, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(846, 20, 11, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(847, 20, 11, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(848, 20, 11, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(849, 20, 11, 46, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(850, 20, 11, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(851, 20, 11, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(852, 20, 11, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(853, 20, 11, 40, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(854, 20, 11, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(855, 20, 11, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(856, 20, 11, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(857, 20, 11, 38, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(858, 20, 11, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(859, 20, 11, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(860, 20, 11, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(861, 20, 11, 48, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(862, 20, 11, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(863, 20, 11, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(864, 20, 11, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(865, 20, 11, 68, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(866, 20, 11, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(867, 20, 11, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(868, 20, 11, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(869, 20, 11, 66, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(870, 20, 11, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(871, 20, 11, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(872, 20, 11, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(873, 20, 11, 37, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(874, 20, 11, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(875, 20, 11, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(876, 20, 11, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(877, 20, 11, 39, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(878, 20, 11, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(879, 20, 11, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(880, 20, 11, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(881, 20, 11, 44, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(882, 20, 11, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(883, 20, 11, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(884, 20, 11, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(885, 20, 11, 47, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(886, 20, 11, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(887, 20, 11, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(888, 20, 11, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(889, 20, 11, 61, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(890, 20, 11, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(891, 20, 11, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(892, 20, 11, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(893, 20, 11, 43, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(894, 20, 11, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 8, NULL, 0),
(895, 20, 11, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', 9, NULL, 0),
(896, 20, 11, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0),
(897, 20, 11, 49, NULL, NULL, NULL, 'active', 8, '2026-02-22 17:53:51', '2026-02-22 17:53:51', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` enum('new','read','replied','archived') DEFAULT 'new',
  `admin_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `ip_address`, `user_agent`, `created_at`, `status`, `admin_notes`) VALUES
(1, 'OLORODE MICHEAL', 'olorodemicheal2274@gmail.com', '08116546185', 'Upcoming Event', 'cacsfgvhbjnkm', NULL, NULL, '2026-02-07 13:57:52', 'new', NULL),
(2, 'Ab Y', 'info@bestaiseocompany.com', '(949)Â 508-0277', 'Re: The visibility and SEO of your website', 'Hey team adinoheightschools.com,\r\n\r\nHope your doing well!\r\n\r\nI just following your website and realized that despite having a good design; but it was not ranking high on any of the Search Engines (Google, Yahoo & Bing) for most of the keywords related to your business.\r\n\r\nWe can place your website on Google\'s 1st page.\r\n\r\n*  Top ranking on Google search!\r\n*  Improve website clicks and views!\r\n*  Increase Your Leads, clients & Revenue!\r\n\r\nInterested? Please provide your name, contact information, and email.\r\n\r\nBests Regards,\r\nAby\r\nBest AI SEO Company\r\nAccounts Manager\r\nwww.bestaiseocompany.com\r\nPhone No: +1Â (949)Â 508-0277', NULL, NULL, '2026-02-10 17:29:37', 'new', NULL),
(3, 'Ab y', 'info@bestaiseocompany.com', '(949)Â 508-0277', 'Re: Affordable SEO Packages', 'Hey team adinoheightschools.com,\r\n\r\nHope your doing well!\r\n\r\nI just following your website and realized that despite having a good design; but itâ€™s not achieving competitive rankings for your target keywords.\r\n\r\nWe work to position your website on Googleâ€™s first page.\r\n\r\n*  Top ranking on Google search!\r\n*  Improve website clicks and views!\r\n*  Increase Your Leads, clients & Revenue!\r\n\r\nInterested? Please provide your name, contact information, and email.\r\n\r\nBests Regards,\r\nAby\r\nBest AI SEO Company\r\nAccounts Manager\r\nwww.bestaiseocompany.com\r\nPhone No: +1Â (949)Â 508-0277', NULL, NULL, '2026-02-13 23:12:08', 'new', NULL),
(4, 'Raymondslurl', 'no.reply.Jan-OlofSchulz@gmail.com', '87493867375', 'A remarkable new method of advertising.', 'Whatâ€™s up? adinoheightschools.com \r\n \r\nDid you know that it is possible to send appeal accurately and legally? \r\nWhen such messages are sent, no personal data is used, and messages are sent to forms specifically designed to receive, process, and respond to messages and appeals. Contact Forms messages are usually considered to be important, so they don\'t tend to be sent to spam. \r\nWe offer you the chance to try out our service for free. \r\nWe are able to transmit up to 50,000 messages to you. \r\n \r\nThe cost of sending one million messages is $59. \r\n \r\nThis message was automatically generated. \r\n \r\nContact us. \r\nTelegram - https://t.me/FeedbackFormEU \r\nWhatsApp - +375259112693 \r\nWhatsApp  https://wa.me/+375259112693 \r\nWe only use chat for communication.', NULL, NULL, '2026-02-16 10:52:12', 'new', NULL),
(5, 'Ab Y', 'info@bestaiseocompany.com', '(949)Â 508-0277', 'Re: SEO Packages', 'Hey team adinoheightschools.com,\r\n\r\nHope your doing well!\r\n\r\nI just following your website and realized that despite having a good design; but it was not ranking high on any of the Search Engines (Google, Yahoo & Bing) for most of the keywords related to your business.\r\n\r\nWe can place your website on Google\'s 1st page.\r\n\r\n*  Top ranking on Google search!\r\n*  Improve website clicks and views!\r\n*  Increase Your Leads, clients & Revenue!\r\n\r\nInterested? Please provide your name, contact information, and email.\r\n\r\nBests Regards,\r\nAby\r\nBest AI SEO Company\r\nAccounts Manager\r\nwww.bestaiseocompany.com\r\nPhone No: +1Â (949)Â 508-0277', NULL, NULL, '2026-02-17 17:34:31', 'new', NULL),
(6, 'Rishabh', 'rishabh.trumarketers@gmail.com', '9211788052', 'Letâ€™s strengthen your search presence', 'Hello http://adinoheightschools.com,\r\n \r\nI wanted to reach out to see if youâ€™re open to exploring ways to grow your website traffic and boost online performance.\r\n \r\nWe offer customized SEO services that deliver measurable improvements.\r\n \r\nOnce you share your target keywords and target market, Iâ€™ll send a full proposal.\r\n \r\nBest Regards,\r\nRishabh', NULL, NULL, '2026-02-17 18:02:43', 'new', NULL),
(7, 'Andrewdof', 'no.reply.Lars-OlofDeSmet@gmail.com', '85967413924', 'A game-changing new way of advertising.', 'Howdy-ho! adinoheightschools.com \r\n \r\nDid you know that it is possible to send appeal completely legal? \r\nWhen such proposals are sent, no personal data is used and messages are directed to specially designed forms in order to receive messages and appeals. Messages sent via Communication Forms are unlikely to end up as spam, as they are viewed as essential. \r\nCome and sample our service without any cost! \r\nYou can benefit from our service of sending up to 50,000 messages. \r\n \r\nThe cost of sending one million messages is $59. \r\n \r\nThis offer is automatically generated. \r\n \r\nContact us. \r\nTelegram - https://t.me/FeedbackFormEU \r\nWhatsApp - +375259112693 \r\nWhatsApp  https://wa.me/+375259112693 \r\nWe only use chat for communication.', NULL, NULL, '2026-02-20 15:03:10', 'new', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `audience_type` enum('all','class','section','student') NOT NULL DEFAULT 'all',
  `target_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `image_path` text NOT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `exam_name` varchar(255) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `total_marks` int(11) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_results`
--

CREATE TABLE `exam_results` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `exam_score` decimal(5,2) DEFAULT 0.00,
  `ca_score1` decimal(5,2) DEFAULT 0.00,
  `ca_score2` decimal(5,2) DEFAULT 0.00,
  `ca_score3` decimal(5,2) DEFAULT 0.00,
  `ca_score4` decimal(5,2) DEFAULT 0.00,
  `total_score` decimal(5,2) DEFAULT 0.00,
  `percentage` decimal(5,2) DEFAULT 0.00,
  `grade` varchar(5) DEFAULT '',
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_released` tinyint(1) DEFAULT 0,
  `cumulative_score` decimal(5,2) DEFAULT 0.00,
  `cumulative_grade` varchar(10) DEFAULT '',
  `affective_trait` int(11) DEFAULT 0,
  `psychomotor_skill` int(11) DEFAULT 0,
  `teacher_comment` text DEFAULT NULL,
  `headmaster_comment` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `exam_results`
--

INSERT INTO `exam_results` (`id`, `student_id`, `term_id`, `academic_year`, `subject_id`, `class_id`, `section_id`, `exam_score`, `ca_score1`, `ca_score2`, `ca_score3`, `ca_score4`, `total_score`, `percentage`, `grade`, `recorded_by`, `created_at`, `updated_at`, `is_released`, `cumulative_score`, `cumulative_grade`, `affective_trait`, `psychomotor_skill`, `teacher_comment`, `headmaster_comment`, `created_by`, `updated_by`) VALUES
(41, 48, 9, NULL, 41, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:40', '2026-02-15 10:58:00', 0, 20.00, '', 0, 0, NULL, NULL, NULL, NULL),
(42, 48, 9, NULL, 46, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:40', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(43, 48, 9, NULL, 62, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:47', '2026-02-15 10:22:03', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(44, 48, 9, NULL, 42, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:48', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(45, 48, 9, NULL, 40, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:49', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(46, 48, 9, NULL, 60, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:49', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(47, 48, 9, NULL, 53, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:49', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(48, 48, 9, NULL, 48, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:50', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(49, 48, 9, NULL, 38, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:50', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(50, 48, 9, NULL, 59, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:51', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(51, 48, 9, NULL, 52, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:18:52', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(52, 48, 9, NULL, 51, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:17', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(53, 48, 9, NULL, 37, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:17', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(54, 48, 9, NULL, 63, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:18', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(55, 48, 9, NULL, 45, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:18', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(56, 48, 9, NULL, 55, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:19', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(57, 48, 9, NULL, 54, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:19', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(58, 48, 9, NULL, 39, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:20', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(59, 48, 9, NULL, 56, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:20', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(60, 48, 9, NULL, 44, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:21', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(61, 48, 9, NULL, 47, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:21', '2026-02-15 10:58:00', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(62, 48, 9, NULL, 58, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:22', '2026-02-15 10:58:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(63, 48, 9, NULL, 57, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:22', '2026-02-15 10:58:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(64, 48, 9, NULL, 50, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:23', '2026-02-15 10:58:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(65, 48, 9, NULL, 61, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:23', '2026-02-15 10:58:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(66, 48, 9, NULL, 49, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:30', '2026-02-15 10:58:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(67, 48, 9, NULL, 43, 15, 17, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', NULL, '2026-02-15 10:19:31', '2026-02-15 10:58:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(68, 118, 9, '2025/2026', 41, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(69, 118, 9, '2025/2026', 46, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(70, 118, 9, '2025/2026', 62, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(71, 118, 9, '2025/2026', 42, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(72, 118, 9, '2025/2026', 40, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(73, 118, 9, '2025/2026', 60, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(74, 118, 9, '2025/2026', 53, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(75, 118, 9, '2025/2026', 48, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(76, 118, 9, '2025/2026', 38, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(77, 118, 9, '2025/2026', 59, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(78, 118, 9, '2025/2026', 52, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(79, 118, 9, '2025/2026', 51, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(80, 118, 9, '2025/2026', 37, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(81, 118, 9, '2025/2026', 63, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(82, 118, 9, '2025/2026', 45, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(83, 118, 9, '2025/2026', 55, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(84, 118, 9, '2025/2026', 54, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(85, 118, 9, '2025/2026', 39, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(86, 118, 9, '2025/2026', 56, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(87, 118, 9, '2025/2026', 44, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(88, 118, 9, '2025/2026', 47, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(89, 118, 9, '2025/2026', 58, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(90, 118, 9, '2025/2026', 57, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(91, 118, 9, '2025/2026', 50, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(92, 118, 9, '2025/2026', 61, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(93, 118, 9, '2025/2026', 49, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(94, 118, 9, '2025/2026', 43, 18, 14, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:19:45', '2026-02-15 22:22:01', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(95, 88, 9, '2025/2026', 46, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(96, 88, 9, '2025/2026', 62, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(97, 88, 9, '2025/2026', 42, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(98, 88, 9, '2025/2026', 38, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(99, 88, 9, '2025/2026', 45, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(100, 88, 9, '2025/2026', 44, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(101, 88, 9, '2025/2026', 61, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(102, 88, 9, '2025/2026', 43, 19, 12, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '0', 1005, '2026-02-15 22:22:34', '2026-02-15 22:22:55', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(103, 80, 8, '2025/2026', 40, 14, 16, 8.00, 10.00, 10.00, 5.00, 5.00, 38.00, 20.00, 'F', 1019, '2026-02-22 04:52:47', '2026-02-22 06:50:58', 0, 10.00, '', 0, 0, NULL, NULL, NULL, NULL),
(104, 80, 8, '2025/2026', 52, 14, 16, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', 1019, '2026-02-22 04:52:47', '2026-02-22 06:50:58', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(105, 80, 8, '2025/2026', 51, 14, 16, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', 1019, '2026-02-22 04:52:48', '2026-02-22 06:50:58', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(106, 80, 8, '2025/2026', 55, 14, 16, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', 1019, '2026-02-22 04:52:48', '2026-02-22 06:50:58', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(107, 80, 8, '2025/2026', 58, 14, 16, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', 1019, '2026-02-22 04:52:48', '2026-02-22 06:50:58', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(108, 80, 8, '2025/2026', 50, 14, 16, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', 1019, '2026-02-22 04:52:49', '2026-02-22 06:50:58', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(109, 80, 8, '2025', 64, 14, 16, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', 1019, '2026-02-22 05:30:16', '2026-02-22 06:50:58', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(110, 80, 8, '2025', 65, 14, 16, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'F', 1019, '2026-02-22 05:30:16', '2026-02-22 06:50:58', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(111, 29, 8, NULL, 41, 20, 11, 65.00, 9.00, 9.00, 5.00, 5.00, 93.00, 0.00, 'A+', NULL, '2026-02-23 09:36:22', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(112, 29, 8, NULL, 46, 20, 11, 70.00, 10.00, 9.00, 5.00, 5.00, 99.00, 0.00, 'A+', NULL, '2026-02-23 09:36:23', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(113, 29, 8, NULL, 40, 20, 11, 63.00, 9.00, 8.00, 5.00, 5.00, 90.00, 0.00, 'A+', NULL, '2026-02-23 09:36:23', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(114, 29, 8, NULL, 48, 20, 11, 65.00, 10.00, 9.00, 5.00, 5.00, 94.00, 0.00, 'A+', NULL, '2026-02-23 09:36:23', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(115, 29, 8, NULL, 38, 20, 11, 55.00, 8.00, 8.00, 5.00, 3.00, 79.00, 0.00, 'B+', NULL, '2026-02-23 09:36:24', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(116, 29, 8, NULL, 68, 20, 11, 67.00, 10.00, 10.00, 4.00, 5.00, 96.00, 0.00, 'A+', NULL, '2026-02-23 09:36:24', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(117, 29, 8, NULL, 66, 20, 11, 64.00, 9.00, 7.00, 5.00, 5.00, 90.00, 0.00, 'A+', NULL, '2026-02-23 09:36:24', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(118, 29, 8, NULL, 37, 20, 11, 60.00, 9.50, 10.00, 5.00, 5.00, 89.50, 0.00, 'A', NULL, '2026-02-23 09:36:25', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(119, 29, 8, NULL, 39, 20, 11, 61.00, 9.00, 10.00, 5.00, 5.00, 90.00, 0.00, 'A+', NULL, '2026-02-23 09:36:26', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(120, 29, 8, NULL, 44, 20, 11, 66.00, 10.00, 10.00, 5.00, 5.00, 96.00, 0.00, 'A+', NULL, '2026-02-23 09:36:28', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(121, 29, 8, NULL, 47, 20, 11, 64.40, 9.50, 8.50, 5.00, 5.00, 92.40, 0.00, 'A+', NULL, '2026-02-23 10:40:02', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(122, 29, 8, NULL, 61, 20, 11, 70.00, 10.00, 10.00, 5.00, 5.00, 100.00, 0.00, 'A+', NULL, '2026-02-23 10:40:02', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(123, 29, 8, NULL, 49, 20, 11, 70.00, 10.00, 10.00, 5.00, 5.00, 100.00, 0.00, 'A+', NULL, '2026-02-23 10:40:02', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(124, 29, 8, NULL, 43, 20, 11, 34.00, 5.00, 10.00, 4.00, 5.00, 58.00, 0.00, 'C', NULL, '2026-02-23 10:40:02', '2026-02-23 16:50:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(125, 32, 8, NULL, 41, 20, 11, 61.00, 9.00, 8.00, 5.00, 1.00, 84.00, 0.00, 'A', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(126, 32, 8, NULL, 46, 20, 11, 69.00, 10.00, 10.00, 5.00, 4.00, 98.00, 0.00, 'A+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(127, 32, 8, NULL, 40, 20, 11, 57.00, 9.00, 6.00, 5.00, 1.00, 78.00, 0.00, 'B+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(128, 32, 8, NULL, 48, 20, 11, 55.00, 8.00, 8.00, 5.00, 0.00, 76.00, 0.00, 'B+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(129, 32, 8, NULL, 38, 20, 11, 40.00, 7.00, 6.00, 5.00, 3.00, 61.00, 0.00, 'B', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(130, 32, 8, NULL, 68, 20, 11, 68.00, 10.00, 9.00, 4.00, 4.00, 95.00, 0.00, 'A+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(131, 32, 8, NULL, 66, 20, 11, 68.00, 6.00, 10.00, 5.00, 0.00, 89.00, 0.00, 'A', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(132, 32, 8, NULL, 37, 20, 11, 28.00, 6.00, 5.00, 3.00, 2.50, 44.50, 0.00, 'D', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(133, 32, 8, NULL, 39, 20, 11, 46.00, 9.00, 5.00, 5.00, 1.00, 66.00, 0.00, 'B', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(134, 32, 8, NULL, 44, 20, 11, 65.00, 10.00, 9.00, 5.00, 4.00, 93.00, 0.00, 'A+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(135, 32, 8, NULL, 47, 20, 11, 33.60, 5.50, 5.00, 3.00, 5.00, 52.10, 0.00, 'C', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(136, 32, 8, NULL, 61, 20, 11, 67.00, 10.00, 8.00, 5.00, 4.00, 94.00, 0.00, 'A+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(137, 32, 8, NULL, 49, 20, 11, 68.00, 10.00, 10.00, 5.00, 2.00, 95.00, 0.00, 'A+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(138, 32, 8, NULL, 43, 20, 11, 45.00, 10.00, 10.00, 5.00, 0.00, 70.00, 0.00, 'B+', NULL, '2026-02-23 15:45:11', '2026-02-23 15:54:29', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(139, 34, 8, NULL, 41, 20, 11, 56.00, 7.00, 7.00, 5.00, 5.00, 80.00, 0.00, 'A', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(140, 34, 8, NULL, 46, 20, 11, 69.00, 9.00, 6.00, 4.00, 3.00, 91.00, 0.00, 'A+', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(141, 34, 8, NULL, 40, 20, 11, 54.00, 9.00, 4.00, 5.00, 5.00, 77.00, 0.00, 'B+', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(142, 34, 8, NULL, 48, 20, 11, 60.00, 10.00, 9.00, 5.00, 5.00, 89.00, 0.00, 'A', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(143, 34, 8, NULL, 38, 20, 11, 35.00, 7.00, 7.00, 5.00, 5.00, 59.00, 0.00, 'C', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(144, 34, 8, NULL, 68, 20, 11, 69.00, 10.00, 8.00, 3.00, 0.00, 90.00, 0.00, 'A+', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(145, 34, 8, NULL, 66, 20, 11, 56.00, 5.00, 6.00, 5.00, 0.00, 72.00, 0.00, 'B+', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(146, 34, 8, NULL, 37, 20, 11, 50.50, 4.00, 7.00, 5.00, 3.00, 69.50, 0.00, 'B', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(147, 34, 8, NULL, 39, 20, 11, 62.00, 10.00, 7.00, 5.00, 5.00, 89.00, 0.00, 'A', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(148, 34, 8, NULL, 44, 20, 11, 66.00, 10.00, 6.00, 4.00, 3.00, 89.00, 0.00, 'A', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(149, 34, 8, NULL, 47, 20, 11, 42.00, 8.50, 4.50, 3.00, 5.00, 63.00, 0.00, 'B', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(150, 34, 8, NULL, 61, 20, 11, 65.00, 9.00, 5.00, 4.00, 3.00, 86.00, 0.00, 'A', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(151, 34, 8, NULL, 49, 20, 11, 69.00, 9.00, 9.00, 5.00, 5.00, 97.00, 0.00, 'A+', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(152, 34, 8, NULL, 43, 20, 11, 49.00, 5.00, 10.00, 5.00, 5.00, 74.00, 0.00, 'B+', NULL, '2026-02-23 16:04:44', '2026-02-23 16:04:44', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(153, 93, 8, NULL, 41, 20, 11, 61.00, 7.00, 5.00, 5.00, 1.00, 79.00, 0.00, 'B+', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(154, 93, 8, NULL, 46, 20, 11, 65.00, 10.00, 8.00, 3.00, 0.00, 86.00, 0.00, 'A', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(155, 93, 8, NULL, 40, 20, 11, 52.00, 7.00, 7.00, 5.00, 5.00, 76.00, 0.00, 'B+', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(156, 93, 8, NULL, 48, 20, 11, 45.00, 7.00, 6.00, 4.00, 3.00, 65.00, 0.00, 'B', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(157, 93, 8, NULL, 38, 20, 11, 35.00, 6.00, 6.00, 5.00, 3.00, 55.00, 0.00, 'C', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(158, 93, 8, NULL, 68, 20, 11, 54.00, 10.00, 8.00, 3.00, 3.00, 78.00, 0.00, 'B+', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(159, 93, 8, NULL, 66, 20, 11, 56.00, 4.00, 5.00, 5.00, 0.00, 70.00, 0.00, 'B+', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(160, 93, 8, NULL, 37, 20, 11, 19.00, 4.00, 5.00, 3.00, 0.00, 31.00, 0.00, 'F', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(161, 93, 8, NULL, 39, 20, 11, 37.00, 9.00, 9.00, 5.00, 1.00, 61.00, 0.00, 'B', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(162, 93, 8, NULL, 44, 20, 11, 52.00, 8.00, 6.00, 5.00, 0.00, 71.00, 0.00, 'B+', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(163, 93, 8, NULL, 47, 20, 11, 36.40, 5.00, 4.00, 2.00, 5.00, 52.40, 0.00, 'C', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(164, 93, 8, NULL, 61, 20, 11, 61.00, 8.00, 5.00, 4.00, 0.00, 78.00, 0.00, 'B+', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(165, 93, 8, NULL, 49, 20, 11, 70.00, 9.00, 9.00, 4.00, 2.00, 94.00, 0.00, 'A+', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(166, 93, 8, NULL, 43, 20, 11, 27.00, 5.00, 5.00, 4.00, 0.00, 41.00, 0.00, 'D', NULL, '2026-02-23 16:13:45', '2026-02-23 16:13:45', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(167, 30, 8, NULL, 41, 20, 11, 68.00, 10.00, 8.00, 5.00, 5.00, 96.00, 0.00, 'A+', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(168, 30, 8, NULL, 46, 20, 11, 60.00, 0.00, 8.00, 3.00, 3.00, 74.00, 0.00, 'B+', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(169, 30, 8, NULL, 40, 20, 11, 61.00, 8.00, 8.00, 5.00, 1.00, 83.00, 0.00, 'A', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(170, 30, 8, NULL, 48, 20, 11, 56.00, 8.00, 8.00, 5.00, 0.00, 77.00, 0.00, 'B+', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(171, 30, 8, NULL, 38, 20, 11, 30.00, 5.00, 6.00, 5.00, 3.00, 49.00, 0.00, 'D', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(172, 30, 8, NULL, 68, 20, 11, 58.00, 10.00, 10.00, 5.00, 0.00, 83.00, 0.00, 'A', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(173, 30, 8, NULL, 66, 20, 11, 53.00, 8.00, 5.00, 5.00, 5.00, 76.00, 0.00, 'B+', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(174, 30, 8, NULL, 37, 20, 11, 57.00, 9.50, 10.00, 5.00, 4.00, 85.50, 0.00, 'A', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(175, 30, 8, NULL, 39, 20, 11, 58.00, 9.00, 9.00, 5.00, 5.00, 86.00, 0.00, 'A', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(176, 30, 8, NULL, 44, 20, 11, 65.00, 10.00, 7.00, 4.00, 3.00, 89.00, 0.00, 'A', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(177, 30, 8, NULL, 47, 20, 11, 50.40, 6.50, 6.50, 5.00, 5.00, 73.40, 0.00, 'B+', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(178, 30, 8, NULL, 61, 20, 11, 66.00, 8.00, 8.00, 4.00, 3.00, 89.00, 0.00, 'A', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(179, 30, 8, NULL, 49, 20, 11, 65.00, 10.00, 10.00, 5.00, 2.00, 92.00, 0.00, 'A+', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(180, 30, 8, NULL, 43, 20, 11, 38.00, 10.00, 10.00, 4.00, 0.00, 62.00, 0.00, 'B', NULL, '2026-02-23 16:23:45', '2026-02-23 16:29:21', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(181, 31, 8, NULL, 41, 20, 11, 50.00, 10.00, 8.00, 5.00, 5.00, 78.00, 0.00, 'B+', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(182, 31, 8, NULL, 46, 20, 11, 69.00, 0.00, 8.00, 4.00, 4.00, 85.00, 0.00, 'A', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(183, 31, 8, NULL, 40, 20, 11, 46.00, 6.00, 8.00, 5.00, 1.00, 66.00, 0.00, 'B', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(184, 31, 8, NULL, 48, 20, 11, 56.00, 7.00, 7.00, 5.00, 3.00, 78.00, 0.00, 'B+', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(185, 31, 8, NULL, 38, 20, 11, 35.00, 7.00, 6.00, 5.00, 3.00, 56.00, 0.00, 'C', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(186, 31, 8, NULL, 68, 20, 11, 48.00, 10.00, 7.00, 3.00, 0.00, 68.00, 0.00, 'B', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(187, 31, 8, NULL, 66, 20, 11, 57.00, 10.00, 6.00, 5.00, 5.00, 83.00, 0.00, 'A', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(188, 31, 8, NULL, 37, 20, 11, 36.00, 9.00, 8.00, 4.00, 2.50, 59.50, 0.00, 'C', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(189, 31, 8, NULL, 39, 20, 11, 42.00, 6.00, 9.00, 5.00, 5.00, 67.00, 0.00, 'B', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(190, 31, 8, NULL, 44, 20, 11, 48.00, 10.00, 10.00, 4.00, 4.00, 76.00, 0.00, 'B+', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(191, 31, 8, NULL, 47, 20, 11, 25.20, 4.00, 4.00, 4.00, 5.00, 42.20, 0.00, 'D', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(192, 31, 8, NULL, 61, 20, 11, 63.00, 10.00, 7.00, 4.00, 4.00, 88.00, 0.00, 'A', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(193, 31, 8, NULL, 49, 20, 11, 69.00, 10.00, 10.00, 5.00, 2.00, 96.00, 0.00, 'A+', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL),
(194, 31, 8, NULL, 43, 20, 11, 19.00, 5.00, 3.00, 3.00, 0.00, 30.00, 0.00, 'F', NULL, '2026-02-23 16:37:57', '2026-02-23 16:37:57', 0, 0.00, '', 0, 0, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fee_structure`
--

CREATE TABLE `fee_structure` (
  `id` int(11) NOT NULL,
  `class` varchar(50) NOT NULL,
  `term` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `groups`
--

CREATE TABLE `groups` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fas fa-users',
  `member_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `groups`
--

INSERT INTO `groups` (`id`, `name`, `description`, `icon`, `member_count`, `created_at`) VALUES
(1, 'Music', 'For students interested in music, singing, and instruments', 'fas fa-music', 0, '2025-08-27 14:19:48'),
(2, 'Coding', 'For students who love programming and technology', 'fas fa-code', 0, '2025-08-27 14:19:48'),
(3, 'Sports', 'For athletes and sports enthusiasts', 'fas fa-running', 0, '2025-08-27 14:19:48'),
(4, 'Art', 'For creative minds interested in drawing and painting', 'fas fa-paint-brush', 0, '2025-08-27 14:19:48'),
(5, 'Dance', 'For students passionate about various dance forms', 'fas fa-child', 0, '2025-08-27 14:19:48'),
(6, 'Debate', 'For students who enjoy public speaking and debates', 'fas fa-microphone', 0, '2025-08-27 14:19:48'),
(7, 'Science', 'For curious minds interested in experiments and discovery', 'fas fa-flask', 0, '2025-08-27 14:19:48');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('unpaid','paid') DEFAULT 'unpaid',
  `reference` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `due_date` date NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'paystack'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `student_id`, `description`, `amount`, `status`, `reference`, `created_at`, `due_date`, `created_by`, `payment_method`) VALUES
(31, 23, '500', 5000.00, 'unpaid', NULL, '2026-01-17 13:15:51', '2026-02-16', 8, 'paystack'),
(32, 29, 'wwwwww', 2344555.00, 'unpaid', NULL, '2026-02-08 12:30:05', '2026-03-10', 1015, 'paystack'),
(33, 30, 'wwwwww', 2344555.00, 'unpaid', NULL, '2026-02-08 12:30:05', '2026-03-10', 1015, 'paystack'),
(34, 31, 'wwwwww', 2344555.00, 'unpaid', NULL, '2026-02-08 12:30:05', '2026-03-10', 1015, 'paystack'),
(35, 33, 'wwwwww', 2344555.00, 'unpaid', NULL, '2026-02-08 12:30:05', '2026-03-10', 1015, 'paystack'),
(36, 34, 'wwwwww', 2344555.00, 'unpaid', NULL, '2026-02-08 12:30:05', '2026-03-10', 1015, 'paystack'),
(37, 29, 'eeeeeee', 232444.00, 'unpaid', NULL, '2026-02-08 12:30:16', '2026-03-10', 1015, 'paystack'),
(38, 30, 'eeeeeee', 232444.00, 'unpaid', NULL, '2026-02-08 12:30:16', '2026-03-10', 1015, 'paystack'),
(39, 31, 'eeeeeee', 232444.00, 'unpaid', NULL, '2026-02-08 12:30:16', '2026-03-10', 1015, 'paystack'),
(40, 32, 'eeeeeee', 232444.00, 'unpaid', NULL, '2026-02-08 12:30:16', '2026-03-10', 1015, 'paystack'),
(41, 33, 'eeeeeee', 232444.00, 'unpaid', NULL, '2026-02-08 12:30:16', '2026-03-10', 1015, 'paystack'),
(42, 34, 'eeeeeee', 232444.00, 'unpaid', NULL, '2026-02-08 12:30:16', '2026-03-10', 1015, 'paystack'),
(43, 29, '44444fff', 3456.00, 'unpaid', NULL, '2026-02-08 12:31:06', '2026-03-10', 1015, 'paystack'),
(44, 30, '44444fff', 3456.00, 'unpaid', 'INV_44_69888224a154e', '2026-02-08 12:31:06', '2026-03-10', 1015, 'paystack'),
(45, 31, '44444fff', 3456.00, 'unpaid', NULL, '2026-02-08 12:31:06', '2026-03-10', 1015, 'paystack'),
(46, 32, '44444fff', 3456.00, 'unpaid', NULL, '2026-02-08 12:31:06', '2026-03-10', 1015, 'paystack'),
(47, 33, '44444fff', 3456.00, 'unpaid', NULL, '2026-02-08 12:31:06', '2026-03-10', 1015, 'paystack'),
(48, 34, '44444fff', 3456.00, 'unpaid', NULL, '2026-02-08 12:31:06', '2026-03-10', 1015, 'paystack');

-- --------------------------------------------------------

--
-- Table structure for table `leave_applications`
--

CREATE TABLE `leave_applications` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `leave_type_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `working_days` int(11) NOT NULL,
  `reason` text NOT NULL,
  `emergency_contact` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

CREATE TABLE `leave_types` (
  `id` int(11) NOT NULL,
  `type_code` varchar(20) NOT NULL,
  `type_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_types`
--

INSERT INTO `leave_types` (`id`, `type_code`, `type_name`, `description`, `status`, `created_at`, `updated_at`) VALUES
(31, 'AL', 'Annual Leave', 'Paid time off work granted by employers to employees to be used for whatever the employee wishes', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(32, 'SL', 'Sick Leave', 'Time off from work that workers can use to stay home to address their health and safety needs without losing pay', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(33, 'ML', 'Maternity Leave', 'Leave of absence from employment for expecting mothers around the time of childbirth', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(34, 'PL', 'Paternity Leave', 'Leave of absence from employment for fathers around the time of childbirth', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(35, 'CL', 'Casual Leave', 'Short-term leave for personal reasons or emergencies', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(36, 'EL', 'Earned Leave', 'Leave earned by employees based on their period of service', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(37, 'LWP', 'Leave Without Pay', 'Unpaid leave granted to employees for various reasons', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(38, 'CPL', 'Compensatory Leave', 'Leave granted in lieu of overtime work', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(39, 'STL', 'Study Leave', 'Leave granted for educational purposes or professional development', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39'),
(40, 'BL', 'Bereavement Leave', 'Leave granted due to death of a family member', 'active', '2025-09-10 04:21:39', '2025-09-10 04:21:39');

-- --------------------------------------------------------

--
-- Table structure for table `lesson_notes`
--

CREATE TABLE `lesson_notes` (
  `id` int(11) NOT NULL,
  `topic` varchar(255) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `date_taught` date NOT NULL,
  `duration` int(11) NOT NULL DEFAULT 40,
  `objectives` text DEFAULT NULL,
  `materials` text DEFAULT NULL,
  `introduction` text DEFAULT NULL,
  `presentation` text DEFAULT NULL,
  `practice` text DEFAULT NULL,
  `evaluation` text DEFAULT NULL,
  `conclusion` text DEFAULT NULL,
  `homework` text DEFAULT NULL,
  `status` enum('draft','completed') NOT NULL DEFAULT 'draft',
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subscribed_at` datetime DEFAULT current_timestamp(),
  `status` enum('active','unsubscribed') DEFAULT 'active',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `confirmed` tinyint(1) DEFAULT 0,
  `confirmation_token` varchar(100) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`id`, `email`, `subscribed_at`, `status`, `ip_address`, `user_agent`, `confirmed`, `confirmation_token`, `confirmed_at`) VALUES
(1, 'holuwaseunisrael@gmail.com', '2026-02-07 13:55:11', 'active', '197.211.59.128', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', 0, '38a0238f45d0b3e80ecefea70bcf5f6f3f6374a18a115725669721540e93e012', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `audience_type` enum('all','class','section','student') NOT NULL DEFAULT 'all',
  `target_id` int(11) DEFAULT NULL,
  `priority` enum('normal','high','urgent') NOT NULL DEFAULT 'normal',
  `expiry_date` date DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notice_views`
--

CREATE TABLE `notice_views` (
  `id` int(11) NOT NULL,
  `notice_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `viewed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('student','parent','teacher') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_id` int(11) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `user_type`, `title`, `message`, `related_id`, `type`, `is_read`, `created_at`) VALUES
(1, 6, 'student', 'New Assignment', 'New assignment: cool. Due: 2025-09-17T01:17', 6, 'assignment', 1, '2025-09-12 03:13:21'),
(2, 6, 'student', 'New Assignment', 'New assignment: cool. Due: 2025-09-17T01:17', 7, 'assignment', 1, '2025-09-12 03:13:34'),
(3, 6, 'student', 'New Assignment', 'New assignment: cool. Due: 2025-09-17T01:17', 8, 'assignment', 1, '2025-09-12 03:27:35'),
(4, 6, 'student', 'New Assignment', 'New assignment: cool. Due: 2025-09-17T01:17', 9, 'assignment', 1, '2025-09-12 03:33:52'),
(5, 6, 'student', 'New Assignment', 'New assignment: cool. Due: 2025-09-17T01:17', 10, 'assignment', 1, '2025-09-12 06:35:12'),
(6, 1, 'student', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(7, 3, 'student', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(8, 4, 'student', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(9, 5, 'student', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(10, 6, 'student', 'house', 'xxx', 5, 'notice', 1, '2025-09-13 12:03:32'),
(11, 1, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(12, 2, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(13, 3, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(14, 4, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(15, 5, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(16, 6, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(17, 7, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(18, 8, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(19, 10, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(20, 17, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(21, 18, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(22, 19, 'teacher', 'house', 'xxx', 5, 'notice', 0, '2025-09-13 12:03:32'),
(23, 1, 'student', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(24, 3, 'student', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(25, 4, 'student', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(26, 5, 'student', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(27, 6, 'student', 'house', 'xxx', 6, 'notice', 1, '2025-09-13 12:05:31'),
(28, 1, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(29, 2, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(30, 3, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(31, 4, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(32, 5, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(33, 6, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(34, 7, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(35, 8, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(36, 10, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(37, 17, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(38, 18, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(39, 19, 'teacher', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(40, 2, 'parent', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(41, 1, 'parent', 'house', 'xxx', 6, 'notice', 0, '2025-09-13 12:05:31'),
(42, 4, 'student', 'New Assignment', 'New assignment: ggg. Due: 2025-09-24T22:47', 11, 'assignment', 0, '2025-09-21 18:48:17'),
(43, 6, 'student', 'New Assignment', 'New assignment: ggg. Due: 2025-09-24T22:47', 11, 'assignment', 1, '2025-09-21 18:48:17'),
(44, 4, 'student', 'New Assignment', 'New assignment: rtt. Due: 2025-09-25T19:45', 12, 'assignment', 0, '2025-09-21 19:45:31'),
(45, 6, 'student', 'New Assignment', 'New assignment: rtt. Due: 2025-09-25T19:45', 12, 'assignment', 1, '2025-09-21 19:45:31'),
(46, 1, 'student', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(47, 4, 'student', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(48, 5, 'student', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(49, 6, 'student', 'ggg', 'bbb', 7, 'notice', 1, '2025-09-22 01:49:12'),
(50, 1, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(51, 2, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(52, 3, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(53, 4, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(54, 5, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(55, 6, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(56, 7, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(57, 8, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(58, 10, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(59, 17, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(60, 18, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(61, 19, 'teacher', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(62, 2, 'parent', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(63, 1, 'parent', 'ggg', 'bbb', 7, 'notice', 0, '2025-09-22 01:49:12'),
(64, 4, 'student', 'New Assignment', 'New assignment: how . Due: 2025-09-25T06:53', 13, 'assignment', 0, '2025-09-23 06:53:18'),
(65, 6, 'student', 'New Assignment', 'New assignment: how . Due: 2025-09-25T06:53', 13, 'assignment', 1, '2025-09-23 06:53:18'),
(66, 4, 'student', 'New Assignment', 'New assignment: ddd. Due: 2025-11-14T05:44', 14, 'assignment', 0, '2025-11-11 05:44:35'),
(67, 6, 'student', 'New Assignment', 'New assignment: ddd. Due: 2025-11-14T05:44', 14, 'assignment', 1, '2025-11-11 05:44:35'),
(68, 6, 'student', 'New Assignment', 'New assignment: ddd. Due: 2025-11-27T21:34', 15, 'assignment', 0, '2025-11-17 18:35:06'),
(69, 6, 'student', 'New Assignment', 'New assignment: ss. Due: 2026-01-10T16:27', 16, 'assignment', 0, '2026-01-09 16:27:37'),
(70, 12, 'student', 'New Assignment', 'New assignment: ss. Due: 2026-01-10T16:27', 16, 'assignment', 0, '2026-01-09 16:27:37'),
(71, 15, 'student', 'New Assignment', 'New assignment: ss. Due: 2026-01-10T16:27', 16, 'assignment', 0, '2026-01-09 16:27:37'),
(72, 17, 'student', 'New Assignment', 'New assignment: ss. Due: 2026-01-10T16:27', 16, 'assignment', 0, '2026-01-09 16:27:37'),
(73, 20, 'student', 'New Assignment', 'New assignment: ss. Due: 2026-01-10T16:27', 16, 'assignment', 0, '2026-01-09 16:27:37'),
(74, 23, 'student', 'rrr', 'nnn', 10, 'notice', 0, '2026-01-17 11:56:25');

-- --------------------------------------------------------

--
-- Table structure for table `offline_attendance`
--

CREATE TABLE `offline_attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` varchar(10) NOT NULL,
  `device_info` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `is_synced` tinyint(1) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parents`
--

CREATE TABLE `parents` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `birth` date NOT NULL,
  `address` text NOT NULL,
  `contact` varchar(20) NOT NULL,
  `push_subscription` text DEFAULT NULL,
  `push_enabled` tinyint(4) DEFAULT 1,
  `picture` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parents`
--

INSERT INTO `parents` (`id`, `fullname`, `username`, `email`, `gender`, `birth`, `address`, `contact`, `push_subscription`, `push_enabled`, `picture`, `password`, `created_at`) VALUES
(6, 'OLORODE MICHEAL', 'holuwaseunisrael@gmail.com', 'olorodemicheal2274@gmail.com', '', '2000-01-22', '9, Kajola Street Oko Oba Agege Lagos\r\ngggggg', '09028622243', NULL, 1, 'parent_6_1769867614.png', '$2y$12$2GoSldVNCboDkP6wL9vOSOv41Jn8Fa.hcYD4LLNoVwt/GDZ4BmlhC', '2026-01-21 06:25:01'),
(10, 'Mr & Mrs Ogundele', 'Ogundele Oluwatomi', 'oluolubukolaibukun3@gmail.com', 'Female', '2016-04-09', 'Ayepe', '08035793634', NULL, 1, '', '$2y$12$r/CjR9RrY1UV0TTsD8tfaesx.3C6fdddk4A9fFEu1m22wiPfAw3X.', '2026-02-02 11:02:54'),
(11, 'Mr &Mrs Oyediran', 'Oyediran Mary', 'Oyediranadeyemi1986@gmail.com', 'Female', '2016-05-30', 'High court Makun', '07066596020', NULL, 1, '', '$2y$12$w.FAtMMmpp8iiFfKeOj1oedgFXuyiuJA7mvb3BlWJQ94IC7KJRXAi', '2026-02-02 11:05:58'),
(12, 'Mr & Mrs Bello', 'Bello Abdulsamad', 'kbbellosqure@yahoo.com', 'Male', '2015-10-26', 'Highpoint, Makun', '08039102732', NULL, 1, '', '$2y$12$rtZbPVWLGhv4kvII.0GwgejN4ZJGNP.o.LOiuZ75zjGZxZNvLdP/6', '2026-02-02 12:29:18'),
(13, 'Mr &Mrs Agboola Bright', 'Agboola Bright', 'voshukunofa@gmail.com', 'Male', '2015-07-08', 'Blue roof, Stadium', '07032657292', NULL, 1, '', '$2y$12$zGK4fGwzhRPw0w2aFXAWbeJAUlEK8tcOKwtkG7eIiNYd4uoB7w1BS', '2026-02-03 05:16:20'),
(14, 'Mr & Mrs Odusanya', 'Odusanya Tadefunmi', 'tunrayoforjesus88@gmail.com', 'Male', '2017-02-27', 'Ayepe', '08062928084', NULL, 1, '', '$2y$12$r/NerpEH8BPUVFJJCnbhe.ski8GXpg69s4bGbdLRDu4mY4mCHVSPK', '2026-02-03 06:59:37'),
(15, 'Mr & Mrs Balogun ( Fola)', 'Balogun Ramadan Folabomi', 'adeboyeaderonke6@gmail.com', 'Male', '2016-05-22', 'Ikenne Road', '08061228798', NULL, 1, '', '$2y$12$R5mMdyiCH4llwZr3sO.hVO.zIOQQshIQXdpQyYaGZqh59/..mZmVy', '2026-02-03 18:14:22'),
(16, 'Mr & Mrs Tijani Ihsan', 'Tijani Ihsan Folawe', 'tijaniquadri1438@gmail.com', 'Male', '2024-04-21', '25,bukkybee Avenue Elimar, Hon. Adewale Osho crescent street.', '08156240134', NULL, 1, '', '$2y$12$tN1cbA4HntcCToveA6x1mOWLUWt434DSg37elu3u84ucDe/hYlfWi', '2026-02-04 10:00:53'),
(17, 'Mr &Mrs Adeniyi', 'Adeniyi  Fatima ololade', 'okediranfatimah@gmail.com', 'Female', '2024-04-21', '8,selimot adeniji crescent off SAJ water  factory,  Ayepe  road', '08163218457', NULL, 1, '', '$2y$12$QFlkWHecI2OVEzFJ2dYXTeF9ZuDtKSCx7JrlntYGPQdQPRrXqTAn6', '2026-02-04 10:04:09'),
(18, 'Mr &Mrs Ganihu', 'Ganihu Eden', 'ogunbaanuoluwapo@gmail.com', 'Male', '2021-12-21', '42,ogunba street, ijebu ode', '08026935176', NULL, 1, '', '$2y$12$YsSfrl8dJ6Cyq2q.NR8sXexcgsRhy2xI0VcVWlWciKrG28Uqx0JW2', '2026-02-04 10:07:31'),
(19, 'Mr & Mrs Osinowo Dominion', 'Osinowo Dominion Araoluwa', 'matthewbukky@gmail.com', 'Male', '2023-08-03', 'Calvary church Eyingbeti', '08063678459', NULL, 1, '', '$2y$12$.19yiOwkOkzw4OZr6z3feeMS7NqFju/ApFynfkVz5IXP9qQNtF2d6', '2026-02-04 10:11:01'),
(20, 'Mr &Mrs Osinowo', 'Osinowo Elisha Newglory', 'abiolazme@gmail.com', 'Male', '2023-08-04', '30, sosanwo street aiyepe road', '08165190069', NULL, 1, '', '$2y$12$ORpEb5VNAo0D.61enJeLKuoXLd/QWkKKhm3sKOq0jfetZoVUOtE9S', '2026-02-04 10:14:01'),
(21, 'Mr &Mrs Ogungbe', 'Ogungbe Oluwatimisire Gem', 'cokermercy@gmail.com', 'Male', '2017-12-26', '5,sofola street sabo', '08139376979', NULL, 1, '', '$2y$12$V1G94fRlArc/U4Fb5ZaXZeYmw55bDePd19wg1o/Ucqwsz9Sms7/0W', '2026-02-04 10:20:59'),
(22, 'Mr &Mrs Salami', 'Salami Grace Omowonuola', 'salamiabisola@gmail.com', 'Female', '2017-10-30', '22,Ashimolowo street, ayepe', '07030407036', NULL, 1, '', '$2y$12$TnZQ.w0m5Li0DhAsxgcfsuiuyvCpitkKxod4MZzPx8kZmhHW8R.Re', '2026-02-04 10:24:43'),
(23, 'Mr & Mrs Adegbesan', 'Adegbesan Tomisin Sarah', 'rebeccadediran@gmail.com', 'Female', '2023-11-08', '5,lalu estate,off Mama K school, Ayepe', '09011961612', NULL, 1, '', '$2y$12$rXd9E3ph8EnxKP7/X.O/O.AfVD8vn7g1i6tdPo1YqD31AnxBqKLu2', '2026-02-04 10:37:36'),
(24, 'Mr & Mrs Tijani Gold', 'Tijani Rokeebat Gold', 'adedoyinoluyemi@gmail.com', 'Female', '2021-06-23', '11,lalu street, Ayepe', '07033206445', NULL, 1, '', '$2y$12$PdDultjd.bugHQp4jP8kn.ZJtdPZKHjvEnWHkg615EMrfcCZpzr3.', '2026-02-04 10:44:35'),
(25, 'Mr & Mrs Akinyemi', 'Akinyemi Elizabeth  Aderinsola', 'fumzysofola@gmail.com', 'Female', '2024-06-19', 'LA Lisa lane Ijokun', '08061228647', NULL, 1, '', '$2y$12$usHyAF.67zFmmsHUcFkMdOhMpWoH/Nunsl5ZiYdfqOHV1HR4.bwsK', '2026-02-04 10:47:48'),
(26, 'Mr&Mrs Owodunni', 'Owodunni Success  Iremide', 'adefuyesarah52@gmail.com', 'Female', '2022-12-01', '7,ogunnubi street, soyinbo, makun', '08036375219', NULL, 1, '', '$2y$12$PxINiObRkFVo6cEvOBS5EuEO/PtbCDCwhGQodmEgD0qr/A3nGMk/e', '2026-02-04 10:56:23'),
(27, 'Mr &Mrs Daniel', 'Daniel Iyanuloluwa Zion', 'yayodaniel12345@gmail.com', 'Male', '2023-07-22', '6,aranseolu estate fowoseje aiyegbami', '08034016117', NULL, 1, '', '$2y$12$hcbirynDL97zTl/VdJXW1Orw2CneOGoGTkCSeSttVM5t2Nd5rG/Za', '2026-02-04 11:03:25'),
(28, 'Mr & Mrs Omole', 'Omole Oyeyemi Israel', 'odunrach@gmail.com', 'Male', '2021-04-22', '17,lowa ibu estate  down adie wo coat', '08132059525', NULL, 1, '', '$2y$12$gYWJQHNMA2tS6R1xoBHEp.UDNwI.gePXNaa6Qgm6e5fwU6tdTUcxq', '2026-02-04 11:43:27'),
(29, 'Mr &Mrs Ajayi', 'Ajayi Fiyinfoluwa Rachael', 'ajayiolalekan64@gmail.com', 'Male', '2022-05-03', '10, standard  street opposite Dalido, aiyepe road', '08034595669', NULL, 1, '', '$2y$12$1pvsbLC5Odda51I5TjrQYu2FUsPDLe.zkq0SvP8MuvIs7/zUXk/4m', '2026-02-04 11:46:09'),
(30, 'Mr & Mrs Shoda', 'Shoda  Rihanat Omowonuola', 'balikisopeyemi922@gmail.com', 'Female', '2023-07-13', '68,gbadebo, street, ayegbami ofin', '08060744913', NULL, 1, '', '$2y$12$AguZC0YhOO6lLVCfPZBdWez4vx1qxpCG87C3BhvWXM/3IZTNnoKpW', '2026-02-04 11:49:01'),
(31, 'Mr &Mrs Solaja', 'Solaja Adun-Ade Adebukolami', 'solajaa.adeniyi@yahoo.com', 'Female', '2024-12-13', '16, ipoji street off hospital  road', '08062748458', NULL, 1, '', '$2y$12$Zcy51lAzEHCZoDTVFDdhwuIAdjlWG7oE9PPb4eBVfflGL6T1rd27G', '2026-02-04 12:32:37'),
(32, 'Mr& Mrs Sadiku', 'Sadiku Elizabeth  Ebunoluwa', 'femisadiku2@gmail.com', 'Female', '2019-03-02', 'Ayepe', '08134393885', NULL, 1, '', '$2y$12$WPvKizvhNEAuQct5vb63euEgaqbC2B0djPskPpa/pDENO7DFOFNxm', '2026-02-05 11:07:22'),
(33, 'Mr & Mrs Awosile', 'Awosile Eeman Clara', 'latorahcakes@gmail.com', 'Female', '2019-02-13', 'Ijokun', '08031978799', NULL, 1, '', '$2y$12$0lXspZ1Yln0xuoDMyf5DtexiUb5lrwBB1ZjiNRfy5nKWLsLO7DGp.', '2026-02-05 12:01:42'),
(34, 'Mr & Mrs Olanipekun', 'Olanipekun Iremide Oba', 'Mufutauyetunde260@gmail.com', 'Male', '2023-09-18', 'Katasowo, Ayepe', '09065533217', NULL, 1, '', '$2y$12$tqThLM0AqJ1tfJ..ZzmUDeel0gL0GXvr9vVLiFnV6jhZCcIDoGhX.', '2026-02-05 12:51:33'),
(35, 'Mr & Mrs  Adedoyin', 'Adedoyin Adetunmininu Emmanuel', 'ayodelefunke53@gmail.com', 'Male', '2023-12-18', 'Ayepe', '08066992127', NULL, 1, '', '$2y$12$Imi/4NmQwLdLc2Rk48F4RuPAOKrHTXmO/6k2DNajtz27IJOa.uLf2', '2026-02-05 12:55:57'),
(36, 'Mr &Mrs Orina', 'Adorable  Rereloluwa Orina', 'sosanwoadesewaoke@gmail.com', 'Female', '2024-02-24', 'Ayepe', '08168071361', NULL, 1, '', '$2y$12$EIIDasvGTW9BfijMRY7xq.KoJBbbhwaC1vhtKM2PW4Rk8mCO4.MLS', '2026-02-05 13:11:32'),
(37, 'Mr & Mrs Adeniyi Nat', 'Adeniyi Nathaniel Oluwapamilerin', 'esther.adeniyi@oouagoiwoye.edu.ng', 'Male', '2023-10-27', 'Ayepe', '08160161374', NULL, 1, '', '$2y$12$aznLdHyPS/kYtOwNuKhReOI8SLnF/lKuLeXaZGaj58qn6YxneUHae', '2026-02-05 13:18:27'),
(38, 'Mr & Mrs Akande', 'Akande Bamikale Ayoolamiposi', 'adekoya908@gmail.com', 'Male', '2018-08-05', 'Orilemo', '08107418332', NULL, 1, '', '$2y$12$H9eL7rQfMkWA2wdBnFW3KOgOrdTLTbDm6B3JgmEa6H1RrsVgxSJa6', '2026-02-05 13:32:04'),
(39, 'Mr & Mrs Boyejo', 'Boyejo Ewaade Moridiyan', 'boyejodamilola272@gmail.com', 'Female', '2018-08-26', 'GRA', '07062597133', NULL, 1, '', '$2y$12$VjuJ8zGd8weZDBgjL13W/O8KUTPy.uL5rGSEqiHHCSEVMFmA8.CW.', '2026-02-05 13:44:34'),
(40, 'Mr & Mrs Adebanjo', 'Adebanjo Olamide Victor', 'yemisibabe2014@gmail.com', 'Male', '2018-03-17', 'Ayepe', '08028083258', NULL, 1, '', '$2y$12$6L/K9tkb5P/K/6JzPH3uxumCGVUQVgd0YMwTbdiye2rBt0sY2JyZy', '2026-02-05 13:54:14'),
(41, 'Mr & Mrs Akinyemi Ajifolape', 'Akinyemi Ajifolape Daniella', 'akinbamicaroline19@gmail.com', 'Female', '2021-12-10', 'Ayepe', '07061360668', NULL, 1, '', '$2y$12$gYnyjnpjyad/joSRoZ2jZO9fdpGBtz5om8fY2y7HcxFjl1.LE7KrW', '2026-02-05 14:10:40'),
(42, 'Mr & Mrs Oguntuga', 'Oguntuga Daniel', 'teeteelorlah14@gmail.com', 'Male', '2022-05-30', 'Ayepe', '07039319748', NULL, 1, '', '$2y$12$zDXWriDUADkYWCh1dKqJnO59t9X2Q5.X6S51VZIMRrU1l3G3SufUa', '2026-02-05 14:20:34'),
(43, 'Mr & Mrs Tijani Iqbal', 'Tijani Iqbal Ayomide', 'tijaniolalekan33@yahoo.com', 'Male', '2022-09-28', 'Ayepe', '08130601994', NULL, 1, '', '$2y$12$whr5pleBciIukeOWQI35MOw0UXBM.Tc5vIqPt1xpuY71fG0h4oKzS', '2026-02-05 14:22:55'),
(44, 'Mr & Mrs Odumuyiwa', 'Odumuyiwa  Kamaldeen Oluwashinayomi', 'horlatunde@gmail.com', 'Male', '2021-10-25', 'Ayepe', '09036656255', NULL, 1, '', '$2y$12$BNVi4Mnq2oIqVmzAAFRLQ.fpn16Nm2JqveOdXYsPQfctCfCLGpAAa', '2026-02-05 14:40:05'),
(45, 'Mr & Mrs Adewusi', 'Adewusi Gideon  Adedayo', 'lydiaakinode@gmail.com', 'Male', '2022-01-17', 'Hospital road', '08037829993', NULL, 1, '', '$2y$12$PD5UB7PuVV.zEouuZwK.4ufmeTabU9AqoRtCjUc7xVyBmJzdzpYdi', '2026-02-05 14:42:35'),
(46, 'Mr & Mrs Kasali', 'Kasali Zaoban Olamiji', 'haryourmidey3030@gmail.com', 'Male', '2020-05-16', 'Ayepe', '08036076167', NULL, 1, '', '$2y$12$EU0COwgug3LMeZ/MfpDA9eflyC0v47o1m/SKPlos1Y7Btg2E37ydS', '2026-02-05 14:45:20'),
(47, 'Mr & Mrs Adekunle', 'Adekunle Hamzat Olamilekan', 'Uzomafaith297@gmail.com', 'Male', '2021-01-11', 'Ayepe', '08141345493', NULL, 1, '', '$2y$12$u9c08UrEibww2NHVaKggGesMg7hPj5lTAvSoNGWZM7kLo7rsRS3sq', '2026-02-05 15:12:29'),
(48, 'Mr & Mrs Ogunjobi', 'Ogunjobi Samuel  Adebowale', 'morenikeji893@gmail.com', 'Male', '2023-04-30', 'Ayepe', '08138157333', NULL, 1, '', '$2y$12$biAHG6BDu63OaMJkYF/y0.LAeqJaIEPaZQSvLMue11Dv7dKOQBFNy', '2026-02-06 04:54:33'),
(49, 'Mr & Mrs Hassan', 'Hassan David Akorede', 'hassanolajumoke96@gmail.com', 'Male', '2023-05-30', 'Ayepe', '08132983909', NULL, 1, '', '$2y$12$sr9f3wUHmCamvQvyT6BHPep4O080FVFTtX0teD93dOyk21Ab54vF2', '2026-02-06 05:02:56'),
(50, 'Mr & Mrs Ajayi Ini', 'Ajayi Inioluwas Grace', 'odutemowofolasayo@gmail.com', 'Female', '2019-05-28', 'Shakura', '09093322506', NULL, 1, '', '$2y$12$afDUcQIjyy8WB1HchsHRHOx.9b6Mk1P7D.VcIuhPrwRE3UqpSUHuO', '2026-02-06 09:12:19'),
(51, 'Mr & Mrs Oladele Z', 'Oladele Blossom Jedidiah', 'oladeleadetutumary@gmail.com', 'Female', '2023-08-29', 'Ayegbami', '07061949404', NULL, 1, '', '$2y$12$MtYfxhHdTDgPxUhwe82G6efMgDT.dr7NvyssHyM0NxN7nP5R/PL7G', '2026-02-06 09:29:59'),
(52, 'Mr & Mrs Kolawole', 'Kolawole Gbemisola Moyosore', 'kolawoleyetundegrace@gmail.com', 'Female', '2017-04-07', 'Ayepe', '07039091728', NULL, 1, '', '$2y$12$GZDfDyzA0Vz2kldmvC1A4./Nc/1Bd6WPF1cpCQOnSOXzWYb9O1dR.', '2026-02-06 10:03:56'),
(53, 'Mr & Mrs  Ejembi', 'Ejembi Dorathy Oluwasemilore', 'odupitanopeoluwa@gmail.com', 'Female', '2021-06-03', '12, Taiwo Street, off Babsolo Surulere, Saganu', '7059982400', NULL, 1, '', '$2y$12$ZCHq1GmZ7YihEXBkdKtbxeuaCR1dPbaZ3iHjf8UnX1fwPYgdLSG16', '2026-02-06 10:20:09'),
(54, 'Mr & Mrs Zakariyah', 'Zakariyah Abdulmujeeb Moyinoluwa', 'zakariyahkhadijahadeola@gmail.com', 'Male', '2017-08-20', 'Ayepe', '08135769777', NULL, 1, '', '$2y$12$HU7IQX2jAN2d8CfmQfi2AeJyTsB9E2hnwLfP2ScvNsI9vPMVHDspS', '2026-02-06 10:24:11'),
(55, 'Mr& Mrs Muniru', 'Muniru Adesola Hanna', 'siresola01@gmail.com', 'Female', '2017-09-29', 'Oritameri', '08141698701', NULL, 1, '', '$2y$12$ugjRMebTu3iEtStKIqSbP.zwWhpuv1XwRqv2pTrznuPX4R8QL8yjS', '2026-02-06 10:27:24'),
(56, 'Mr & Mrs Alayo', 'Alayo Muiz Adebola', 'alayooluwatosin685@gmail.com', 'Male', '2016-09-20', 'Shakura', '08039424253', NULL, 1, '', '$2y$12$ePOzJqmZ9W4K.tCKzJEXYeVMoPFyp/Deh7zdEJ1.KMsk5OuohM2l6', '2026-02-06 10:56:50'),
(57, 'Mr & Mrs Sokoya', 'Sokoya Itesiwaju', 'olaosunolalade8@gmail.com', 'Female', '2016-09-01', 'Dalido', '07066239749', NULL, 1, '', '$2y$12$/0ZuZOxSUmcSXYECit8a6eKI51a5BYBh0kILxOded/6epEJHKDufS', '2026-02-06 11:09:34'),
(58, 'Mr & Mrs Allison', 'Allison  Abdulmaleek Adedamola', 'tdame35@gmail.com', 'Male', '2016-06-06', 'Shakura', '07038322816', NULL, 1, '', '$2y$12$4bgq3mMXPL5pHREouBpxbOhSeT.GMe.I63An.DSYB0wySGKDDOXw6', '2026-02-06 11:15:04'),
(59, 'Mr & Mrs Osinubi (Akorede)', 'Osinubi Akorede Abdulraman', 'osinubirashidat236@gmail.com', 'Male', '2017-09-02', 'Ayepe', '08068246106', NULL, 1, '', '$2y$12$YVyeQiluYlFZhsL0N/upHOAZszVtBoYz5X7lGXI.h5iRG6v/IA5U2', '2026-02-07 16:29:15'),
(60, 'Mr & Mrs Akinsanya', 'Akinsanya Fathia', 'adekoyamaria45@gmail.com', 'Female', '2015-06-05', 'Stubborn, Sagamu', '07042990306', NULL, 1, '', '$2y$12$G9MVtIDkA61XTY33RlY6RuoNXCmWqTLHCweo9qePOSZFRPP0IcJJe', '2026-02-10 07:40:44'),
(61, 'Mr &Mrs Adeniyi  R', 'Adeniyi Rhoda', 'adeniyiabosede015@gmail.com', 'Female', '2020-09-09', 'Awolowo', '08143264645', NULL, 1, '', '$2y$12$JJLxbOn2Pw8HzG6elxHFReIdA/D9BPtM1sNI3wmZYJvYgpGDWmHtC', '2026-02-11 08:29:50'),
(62, 'Mr & Mrs Kolawole M', 'Kolawole  Mercy Tolu', 'justosino@gmail.com', 'Female', '2020-06-06', '4,Aiyepe  road, Lalu Sagamu', '07060635460', NULL, 1, '', '$2y$12$TY3gLfhIXE2MniZVpE4rwOgearP5l/XRF4eNjQjjxJBAtwfSgNuEa', '2026-02-11 09:12:27'),
(63, 'Mr &Mrs Solarin', 'Solaris Habeeb Anuoluwapo', 'alayoabolore@gmail.com', 'Male', '2020-02-11', '4, ayegbami, kamiyo street, sagamu', '08158457989', NULL, 1, '', '$2y$12$J75lLtb9.L6XU.jp3wyOw.IYItm/EyFrQpFyuAyl7ygqryraOWx1u', '2026-02-11 09:50:25'),
(64, 'Mr & Mrs Solanke Im', 'Solanke Imran Adedeji', 'aishasolanke123@gmail.com', 'Male', '2024-05-26', 'Aiyegbami', '09128007716', NULL, 1, '', '$2y$12$M3CAIBMX5leY9zTlaH.xe.pttRxBWU4mCwe4vObkcOyCoFDs8nkWm', '2026-02-11 11:25:25'),
(65, 'Mr & Mrs Solaja A', 'Solaja Asake Blessing', 'williamword25@gmail.com', 'Female', '2023-11-16', 'Ayepe road opposite  Dalido Hotel', '0801111111', NULL, 1, '', '$2y$12$oENV0AoF8zLcI4vdSqthi.5QfK5xshTQGct1JHnfiUBAoEBxoy5sW', '2026-02-11 12:37:50'),
(66, 'Mr &Mrs Emeka-John', 'Emeka-John Chinaza Faithful', 'overco77@gmail.com', 'Male', '2023-07-18', 'Ayepe', '08038171635', NULL, 1, '', '$2y$12$p4dn8VNBeRMEMh7bT.Gw2uHipLBtx55dS4RmKTh7CX5bekOCycILO', '2026-02-11 12:40:27'),
(67, 'Mr & Mrs Umukuafe', 'Umukuafe Ogheneruno Prefection', 'enifomejuliet01@gmail.com', 'Female', '2020-01-29', 'Shakura', '08134513044', NULL, 1, '', '$2y$12$lRmLQ0sCMXxy1rIERU8iFO5lb2nltosRKYdym5mgi.s4RegWYURxu', '2026-02-11 12:50:51'),
(68, 'Mr & Mrs Odumabo', 'Odumabo Deborah', 'odumaboa@yahoo.com', 'Female', '2022-02-14', 'Ayepe', '081111111111', NULL, 1, '', '$2y$12$Odo0d9rAIQUq9eR3HGnjguTwhW9x042hqGNonDf4FQo4DJHL9Izg6', '2026-02-11 12:52:50'),
(69, 'Mr & Mrs Nwobodo', 'Nwobodo Charis Chinagorom', 'victoryvictory959@gmail.com', 'Female', '2022-03-14', 'Alekunjino junction, Ayepe road', '08162197666', NULL, 1, '', '$2y$12$URksRcgr9MZrDX5IQIZzNOIJ0YUEorxECI3uZBxo/7RUDeX60z2Cu', '2026-02-11 12:57:47'),
(70, 'Mr& Mrs Banjo', 'Banjo Morddiyyah Opeyemi', 'banjoanuoluwapo22@gmail.com', 'Female', '2017-05-04', '7,Oke Odo street, Sabo', '07035926414', NULL, 1, '', '$2y$12$yXCqk.lNtC8M6mxJIzHaWOFQVgWiyjlGKwKwRRF8KrqwPHfeFRpV6', '2026-02-11 13:04:48'),
(71, 'Mr & Mrs  Yusuf', 'Yusuf Enoch Eriaanuoluwa', 'yusufmopelola79@gmail.com', 'Male', '2018-10-05', '1, Baale street,  Araromi Sagamu', '08055453298', NULL, 1, '', '$2y$12$OzKwZ/ZktBHhJtrEyuxn6.9edKEdoMh2RqQFkULZKXlM5/GIdc.qa', '2026-02-11 13:50:51'),
(72, 'Mr & Mrs Osho', 'Osho Enoch Ayodele', 'adebolaosho326@gmail.com', 'Male', '2018-07-10', 'Lalu estate, ayepe road', '08032931013', NULL, 1, '', '$2y$12$C.V9jPyprhA9yCkaI.niwOBPaoyx1yMkXC20t914FgaDQzyz7Vioy', '2026-02-11 13:58:49'),
(73, 'Mr & Mrs Okunzuwa', 'Okunzuwa Flourish Iyobosa', 'choiceidiakheua@gmail.com', 'Female', '2020-11-14', '82, Idera Street, Aiyegbami', '08165327533', NULL, 1, '', '$2y$12$QFelC4xXx62ae2a2m1AibuV.m2lf7Djj4tpQwgVWbZZtGkI169rgy', '2026-02-11 14:54:19'),
(74, 'Mr & Mrs Adeyele', 'Adeyele Jehoshaphat', 'grbracheal@gmail.com', 'Male', '2017-11-08', 'Ayepe', '09035541464', NULL, 1, '', '$2y$12$5PDrBtuoQtUhBUfF5TFnaOjKd/5pxt8dDQrva2ju6yCmiKIjXpGgG', '2026-02-11 15:10:16'),
(75, 'Mr & Mrs Balogun( Muyiwa)', 'Balogun Oluwamuyiwa James', 'adeolaajalabalogun@gmail.com', 'Male', '2018-01-02', '25,Yaya Abijo street Nugadex Junction off Ayepe road', '081111111111', NULL, 1, '', '$2y$12$pqXvfgfj557do0ro78Rbqe3FHj/LmK8Trr399I8Iz2eOh.RikIYN2', '2026-02-11 15:12:31'),
(76, 'Mr & Mrs Adeoye', 'Adeoye Daniel\'s Adetona', 'aanuolu54@gmail.com', 'Male', '2017-06-04', 'Shakura', '07026213900', NULL, 1, '', '$2y$12$tN8mVr1KHPCz2d/6nMgVH.HsNA8d4yszT8duS7DbBStEfBDJsJS/K', '2026-02-12 03:29:43'),
(77, 'Mr & Mrs Animasaun', 'Animasaun  Zakarriyau Oluwatishefunmi', 'Shodayinka654@gamil.com', 'Male', '2018-08-01', '45,Ilado Atoyo Itamerin Sagamu', '08166861720', NULL, 1, '', '$2y$12$0yNlcooHObH3bTTFQ6eGdOjaK8Mb7eQcEAICnzz7vqVQlV/y.rjTS', '2026-02-12 03:56:09'),
(78, 'Mr & Mrs Olagunju', 'Olagunju Mustaqeem Leo', 'fikayomioluwole@gmail.com', 'Male', '2023-08-11', 'Lalu estate powerline ayepe rd', '081111111111', NULL, 1, '', '$2y$12$9.ck2am2a85jXez6TC/XkeYb4FLRIGIfVG4xwogRgSnJWolAeQ2b6', '2026-02-12 04:09:51'),
(79, 'Mr & Mrs Taiwo', 'Taiwo Muhammed-Mukthar Ayinde', 'taiwosulaiman95@gmail.com', 'Male', '2023-12-12', 'Ayepe', '08064546200', NULL, 1, '', '$2y$12$BUswd83JEPiBONv5APLmD.dhjQg3uMSx7sqyXHtGCj.gIiAihZGmG', '2026-02-12 04:13:36'),
(80, 'Mr & Mrs Awolowo', 'Awolowo  Oluwadamilola Olugbenga', 'furniturecare01@yahoo.com', 'Male', '2016-03-01', 'Ayepe', '07035252373', NULL, 1, '', '$2y$12$R4HL3j/.xODgMxGPtJVbnOIDaPKpcAC6d.ITNIR0GRH3Qf8dzZCWe', '2026-02-12 07:53:56'),
(81, 'Mr & Mrs Musari (Fawaz)', 'Musari Fawaz Adebayo', 'mufaaz222@gmail.com', 'Male', '2018-06-21', '5, Obisesun street, ayepe road', '08147821590', NULL, 1, '', '$2y$12$DFGaD7bEJeb2P375aFum0OWaMIiA9hmmohm/OryKOKNc3gK79zypa', '2026-02-12 07:59:40'),
(82, 'Mr & Mrs Ubi', 'Ubi Bryant Divino', 'crosssammy4@gmail.com', 'Male', '2016-11-29', 'Teeboy shakura', '09017522832', NULL, 1, '', '$2y$12$n/4ptG7ZogxrNO5pIkwsBuLmL7Y3l/9kPZsl0H5aVLk0lXaroUXD2', '2026-02-12 08:03:45'),
(83, 'Mr & Mrs Soboyejo', 'Soboyejo Muhammed Adefolarin', 'soboyejofatimo@gmail.com', 'Male', '2016-08-06', 'Oyemade street off ayepe rd', '08062235396', NULL, 1, '', '$2y$12$JY8ZJtmoLDd2x.LYAIgZK.fdejewCkp.cTfcQlgxEZrZ6ok2VEUN6', '2026-02-12 08:08:22'),
(84, 'Mr & Mrs Olukokun', 'Olukokun Chelsea  Hazeemat', 'olukokunolamilekan@gmail.com', 'Female', '2019-02-04', 'Ayegbami', '08137492252', NULL, 1, '', '$2y$12$aHo16l.E1WTAjE4lTn9lK.edKpy0F59poAFXu7dvQMy4K1pTidrfC', '2026-02-12 08:44:24'),
(85, 'Mr & Mrs Ajetunmobi', 'Ajetunmobi Mariam Olayemi', 'ajetanifat05@gmail.com', 'Female', '2019-07-30', '40, Ajetunmobi compound off ayepe  road', '081111111111', NULL, 1, '', '$2y$12$jy7GiHXP6MWWISpxzUzfSeHOmVWlLOVAuAwcetqZs5xxs1/5DpFpm', '2026-02-12 08:52:14'),
(86, 'Mr & Mrs Adelowo', 'Adelowo Elizabeth  Dammy', 'adelowokenny58@gmail.com', 'Female', '2016-03-11', 'Lalu delight secondary  school,  ayepe  road', '08062101648', NULL, 1, '', '$2y$12$p2i/akkPmVihKTH4rCdjF.JBnoaXK.lFcupNB/dThIYZDw.n3hQ4u', '2026-02-12 09:13:46'),
(87, 'Mr & Mr Awoniyi', 'Awoniyi Gold Oyin', 'awoniyiajarat@gmail.com', 'Female', '2016-06-02', '2. Adekoya Adewale  street, ayepe road', '08134043182', NULL, 1, '', '$2y$12$7mmyypFxJMHANiEDJCdt8Oj8BYI3OW21ajyryOzY8.bu9JkSZgluG', '2026-02-12 09:17:23'),
(88, 'Mr & Mrs Owolabi', 'Owolabi Christiano Oluwashindara', 'maboadedoyinabosede@gmail.com', 'Male', '2019-05-25', '13, lomirin street off ayepe road', '08166747145', NULL, 1, '', '$2y$12$.wkuzzo6kWUBjSEWujxcWOSdDpJoqti.8nW/mhxH6nMph2D08yB3G', '2026-02-12 11:47:59'),
(89, 'Mr & Mrs Okuneye', 'Okuneye  Moriregba Elizabeth', 'awosanyaflorence1975@gmail.com', 'Female', '2017-04-12', 'GRA', '07073262262', NULL, 1, '', '$2y$12$L53HwrbTroZmFLXWsz70zOyQ/HrE8eEFX2nVA6GEdt4VR2H7KYPtu', '2026-02-13 06:57:59'),
(90, 'Mr & Mrs Shosanwo', 'Shosanwo Olasukanmi Samad', 'kafilatabiodun59@gmail.com', 'Male', '2015-05-31', 'Ayepe', '8125906071', NULL, 1, '', '$2y$12$8kUxB4WjHXfw9t/S.WyjqOQS3dVbHh0W55e7HSq3wxhnXSVx02ME2', '2026-02-13 07:04:43'),
(91, 'Mr & Mrs Taiwo ( Al-ameen)', 'Taiwo Al-ameen Eniola', 'yusuftaiwoolatunji@gmail.com', 'Male', '2020-01-28', 'Ayepe', '07060600363', NULL, 1, '', '$2y$12$rCjaGsf4.L7b2kudrijwYeUrmYqZp365Z73EY/z7WE2NeOE0w0joC', '2026-02-16 14:39:35'),
(92, 'Mr & Mrs Adebayo', 'Adebayo Khalidah Iremide', 'oyindamolamisturaatunde@gmail.com', 'Female', '2026-02-18', 'Dalido,Ayepe', '08160594003', NULL, 1, '', '$2y$12$f7CFeeeQkdNBh6qYTdyskObgDKpV6.NpVBpYpJfL1Bu.FjLIyl8BS', '2026-02-18 07:59:29');

-- --------------------------------------------------------

--
-- Table structure for table `parent_notifications`
--

CREATE TABLE `parent_notifications` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('attendance','academic','financial','general') DEFAULT 'general',
  `is_read` tinyint(4) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parent_students`
--

CREATE TABLE `parent_students` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'paystack',
  `transaction_id` varchar(100) NOT NULL,
  `recorded_by` int(11) NOT NULL,
  `payment_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `push_notification_logs`
--

CREATE TABLE `push_notification_logs` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `sent_at` timestamp NULL DEFAULT current_timestamp(),
  `delivered` tinyint(4) DEFAULT 0,
  `opened` tinyint(4) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `push_subscriptions`
--

CREATE TABLE `push_subscriptions` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `endpoint` text NOT NULL,
  `p256dh` varchar(255) NOT NULL,
  `auth` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qr_attendance_tokens`
--

CREATE TABLE `qr_attendance_tokens` (
  `id` int(11) NOT NULL,
  `token` varchar(32) NOT NULL,
  `attendance_year` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `term_id` int(11) DEFAULT NULL,
  `expiry_time` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `is_teacher` tinyint(1) DEFAULT 0,
  `is_yearly` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `qr_attendance_tokens`
--

INSERT INTO `qr_attendance_tokens` (`id`, `token`, `attendance_year`, `attendance_date`, `class_id`, `section_id`, `term_id`, `expiry_time`, `used`, `created_by`, `is_teacher`, `is_yearly`, `is_active`, `created_at`) VALUES
(169, '914a1841b7c89d3cc561612f5e6f10af', 0, '0000-00-00', 0, NULL, NULL, '2027-01-17 05:48:34', 0, 8, 1, 0, 1, '2026-01-17 05:48:34'),
(170, '8b0e3726997fca35a362258b91122c21', 0, '0000-00-00', 0, NULL, NULL, '2027-01-17 05:50:08', 0, 8, 1, 0, 1, '2026-01-17 05:50:08'),
(172, 'ff5ef2047bd9321cd7ae128cb93d073f', 0, '0000-00-00', 0, NULL, NULL, '2027-01-18 19:51:00', 0, 8, 1, 0, 1, '2026-01-18 19:51:00'),
(174, '516a5800ca11e0d73b071b953fc3752a', 0, '0000-00-00', 0, NULL, NULL, '2027-02-05 06:47:12', 0, 8, 1, 0, 1, '2026-02-05 06:47:12'),
(175, '8c9f23030343e63c642b667ee1d21653', 2026, '2026-02-05', 17, 15, 8, '2027-02-05 07:47:39', 0, 8, 0, 1, 1, '2026-02-05 06:47:39'),
(176, 'c1abe890b962fb14381ee22df62de6b5', 2026, '2026-02-06', 18, 14, 8, '2027-02-06 10:09:21', 0, 8, 0, 1, 1, '2026-02-06 09:09:21'),
(177, 'c223063d826d85632a26e7521fb2f715', 2026, '2026-02-08', 20, 11, 9, '2027-02-08 05:40:29', 0, 8, 0, 1, 1, '2026-02-08 04:40:29'),
(178, '7761aa70cf4ef7b1d1027d73afc9fb4c', 2026, '2026-02-15', 20, 11, 9, '2027-02-15 23:32:29', 0, 8, 0, 1, 1, '2026-02-15 22:32:29'),
(179, 'a2dbe9e6528477b3eb37a581e9c59fb5', 2026, '2026-02-20', 17, 15, 9, '2027-02-20 21:54:44', 0, 8, 0, 1, 1, '2026-02-20 20:54:44'),
(180, 'f536447b0c1f6eb183a9040320ab3291', 2026, '2026-02-20', 17, 15, 9, '2027-02-20 22:22:34', 0, 8, 0, 1, 1, '2026-02-20 21:22:34');

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `quiz_title` varchar(255) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `time_limit` int(11) DEFAULT 30,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `status` enum('draft','active','archived') DEFAULT 'draft',
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `academic_year` varchar(20) DEFAULT NULL,
  `term_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_answers`
--

CREATE TABLE `quiz_answers` (
  `id` int(11) NOT NULL,
  `result_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `option_id` int(11) DEFAULT NULL,
  `answer_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `needs_grading` tinyint(1) DEFAULT 0,
  `manual_score` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_attempts`
--

CREATE TABLE `quiz_attempts` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `attempt_date` datetime NOT NULL,
  `status` enum('in_progress','completed') DEFAULT 'in_progress',
  `time_taken` int(11) DEFAULT 0 COMMENT 'Time taken in seconds',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple_choice','true_false','short_answer','essay') DEFAULT 'multiple_choice',
  `correct_answer` text DEFAULT NULL,
  `marks` decimal(5,2) DEFAULT 1.00,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_question_options`
--

CREATE TABLE `quiz_question_options` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `option_text` text NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_results`
--

CREATE TABLE `quiz_results` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `score` decimal(5,2) DEFAULT 0.00,
  `total_marks` decimal(5,2) DEFAULT 0.00,
  `percentage` decimal(5,2) DEFAULT 0.00,
  `time_taken` int(11) DEFAULT 0,
  `result_released` tinyint(1) DEFAULT 0,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `realtime_events`
--

CREATE TABLE `realtime_events` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `event_type` varchar(50) NOT NULL,
  `event_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`event_data`)),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `result_comments`
--

CREATE TABLE `result_comments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `term_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `comment_type` enum('general','improvement','recommendation') DEFAULT 'general',
  `comment` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_info`
--

CREATE TABLE `school_info` (
  `id` int(11) NOT NULL,
  `school_name` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `motto` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_info`
--

INSERT INTO `school_info` (`id`, `school_name`, `address`, `phone`, `email`, `logo`, `motto`, `created_at`, `updated_at`) VALUES
(2, 'Adino Height School', 'Shagamu', '+1234567890', 'info@adinoheight.edu', 'school_logo_1771151130.png', 'Raising Role Model', '2026-01-17 10:48:11', '2026-02-15 10:25:30');

-- --------------------------------------------------------

--
-- Table structure for table `school_settings`
--

CREATE TABLE `school_settings` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_settings`
--

INSERT INTO `school_settings` (`id`, `name`, `address`, `phone`, `logo`, `created_at`, `updated_at`) VALUES
(1, 'Adinoheight School', 'School Address', 'Phone Number', '', '2025-08-27 16:52:03', '2025-08-27 16:52:03');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `class_id` int(11) NOT NULL,
  `capacity` int(11) NOT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `section_teacher_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `section_name`, `class_id`, `capacity`, `room_number`, `section_teacher_id`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(8, 'A', 11, 50, '', 1017, 'active', 8, '2026-01-16 03:32:45', '2026-02-06 12:07:05'),
(9, 'A', 12, 50, '', 1010, 'active', 8, '2026-01-16 05:21:22', '2026-02-06 12:07:58'),
(10, 'B', 11, 50, '', 1002, 'inactive', 8, '2026-01-17 12:22:13', '2026-01-18 18:26:15'),
(11, 'A', 20, 50, '', 1007, 'active', 1004, '2026-01-18 18:29:21', '2026-02-06 11:56:51'),
(12, 'A', 19, 50, '', 1012, 'active', 1004, '2026-01-18 18:29:34', '2026-01-19 01:30:09'),
(13, 'A', 16, 50, '', 1011, 'active', 1004, '2026-01-18 18:29:50', '2026-02-06 12:00:30'),
(14, 'A', 18, 50, '', 1005, 'active', 1004, '2026-01-18 18:31:09', '2026-02-06 12:01:58'),
(15, 'A', 17, 50, '', 1018, 'active', 1004, '2026-01-18 18:31:33', '2026-02-06 12:02:46'),
(16, 'A', 14, 50, '', 1019, 'active', 1004, '2026-01-18 18:35:01', '2026-02-06 12:09:33'),
(17, 'A', 15, 50, '', 1014, 'active', 1004, '2026-01-18 18:35:32', '2026-02-06 12:10:13'),
(18, 'A', 13, 50, '', 1008, 'active', 1004, '2026-01-18 18:36:20', '2026-02-06 12:05:07');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `value` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `name`, `value`, `created_at`, `updated_at`) VALUES
(1, 'school_logo', '', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(2, 'authorized_signature', '', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(3, 'school_name', 'Adino Height School', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(4, 'school_motto', 'Excellence in Education', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(5, 'school_address', '123 School Street, City', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(6, 'school_phone', '(123) 456-7890', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(7, 'school_email', 'info@school.edu', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(8, 'school_website', 'www.school.edu', '2025-08-31 11:08:43', '2025-08-31 11:08:43'),
(9, 'emergency_contact', '(999) 123-4567', '2025-08-31 11:08:43', '2025-08-31 11:08:43');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `username` varchar(50) NOT NULL DEFAULT 'temp_username',
  `password` varchar(255) NOT NULL DEFAULT '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  `full_name` varchar(100) NOT NULL,
  `dob` date NOT NULL,
  `gender` enum('male','female','other') NOT NULL,
  `nationality` varchar(50) DEFAULT NULL,
  `id_number` varchar(50) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `emergency_contact` varchar(100) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `admission_date` date NOT NULL,
  `class` varchar(20) NOT NULL,
  `section` varchar(10) NOT NULL,
  `roll_number` varchar(20) NOT NULL,
  `previous_school` varchar(100) DEFAULT NULL,
  `previous_grades` varchar(50) DEFAULT NULL,
  `medical_conditions` text DEFAULT NULL,
  `allergies` varchar(255) DEFAULT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `father_name` varchar(100) NOT NULL,
  `father_occupation` varchar(100) DEFAULT NULL,
  `father_phone` varchar(20) NOT NULL,
  `father_email` varchar(100) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `mother_occupation` varchar(100) DEFAULT NULL,
  `mother_phone` varchar(20) DEFAULT NULL,
  `mother_email` varchar(100) DEFAULT NULL,
  `guardian_name` varchar(100) DEFAULT NULL,
  `guardian_relation` varchar(50) DEFAULT NULL,
  `guardian_phone` varchar(20) DEFAULT NULL,
  `guardian_email` varchar(100) DEFAULT NULL,
  `guardian_address` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive','graduated','transferred') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_id`, `username`, `password`, `full_name`, `dob`, `gender`, `nationality`, `id_number`, `photo`, `address`, `phone`, `email`, `emergency_contact`, `emergency_phone`, `admission_date`, `class`, `section`, `roll_number`, `previous_school`, `previous_grades`, `medical_conditions`, `allergies`, `blood_group`, `parent_id`, `father_name`, `father_occupation`, `father_phone`, `father_email`, `mother_name`, `mother_occupation`, `mother_phone`, `mother_email`, `guardian_name`, `guardian_relation`, `guardian_phone`, `guardian_email`, `guardian_address`, `created_by`, `created_at`, `updated_at`, `deleted_at`, `status`) VALUES
(29, 'ADINO202656234', 'Ogundele Oluwatomi Olaolu ', '$2y$12$k7b1/qTuoECT5SBl7TudjuJDnzkcuNTj61mJ9lMPSCT/RMO8Caz8C', 'Ogundele Oluwatomi Olaolu ', '2016-04-09', 'female', 'Nigerian', '', '', 'Ayepe', '08035793634', 'olubukolaibukun3@gmail.com', '', '', '2026-02-02', '20', '11', '0001', '', '', '', '', '', 10, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-02 11:34:10', '2026-02-02 12:34:10', NULL, 'active'),
(30, 'ADINO202627729', 'Bello Abdulsamad  Toluwalase', '$2y$12$h5w7rZuw3FZouMsQi6MPXef0rHwGCjIy/EkSREzG/9BtzbTk7HxMW', 'Bello Abdulsamad Toluwalase', '2015-10-26', 'male', 'Nigerian', '', '', 'High court, Makun', ' 08039102732', 'kbbellosqure@yahoo.com', '', '', '2026-02-02', '20', '11', '0002', '', '', '', '', '', 12, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-02 11:39:47', '2026-02-02 12:39:47', NULL, 'active'),
(31, 'ADINO202626238', 'Oyediran Mary Iyanuoluwa', '$2y$12$ZLhImt9cnHy2YY3VlEyrfuzFI87LY1YEnDh6eUBgOV0E8IA9oZqQW', 'Oyediran Mary Iyanuoluwa', '2016-05-30', 'female', 'Nigerian', '', '', 'High court, Makun', '07066596020', 'Oyediranadeyemi1986@gmail.com', '', '', '2026-02-02', '20', '11', '0003', '', '', '', '', '', 11, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-02 11:43:03', '2026-02-02 12:43:03', NULL, 'active'),
(32, 'ADINO202602823', 'Agboola Bright Oluwadamilare', '$2y$12$HpempI3Ma.7vgeDb6qIQpuds01erRDL3mn9AkGQoOyQNQIi9PrkQW', 'Agboola Bright Oluwadamilare', '2015-07-08', 'male', 'Nigerian', '', '', 'Blue roof,  stadium ', '07032657292', 'voshukunofa@gmail.com', '', '', '2026-02-03', '20', '11', '0004', '', '', '', '', '', 13, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-03 04:21:25', '2026-02-03 05:21:25', NULL, 'active'),
(33, 'ADINO202613047', 'Odusanya  Oluwatadefunmi Iseoluwa', '$2y$12$GIbdfsa8ovrR2qtmOI1tBeyTEDpE6TOhoRtMkSbhRWf6aAYfw1NHu', 'Odusanya  Oluwatadefunmi Iseoluwa', '2017-02-27', 'male', 'Nigerian', '', '', 'Ayepe', '08062928084', 'tunrayoforjesus88@gmail.com', '', '', '2026-02-03', '20', '11', '0005', '', '', '', '', '', 14, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-03 06:03:59', '2026-02-03 07:03:59', NULL, 'active'),
(34, 'ADINO202600222', 'Balogun Ramadam Folabomi', '$2y$12$1h0s.iul8UZT/iZ9IDMkUOzT34.FM1YmhJPxx.Xml8ozmjBa9GVYW', 'Balogun Ramadan Folabomi', '2016-05-22', 'male', 'Nigerian', '', '', 'Ikenne Road', '08061228798', 'adeboyeaderonke6@gmail.com', '', '', '2026-02-03', '20', '11', '0006', '', '', '', '', '', 15, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-03 17:19:19', '2026-02-03 18:19:19', NULL, 'active'),
(35, 'ADINO202661017', 'Shoda Rihanat Omowonuola ', '$2y$12$v.VoOc6vwp.8z2vRHafYweX.xK9p6F9KD0ZjeTfCc7phr7LbFtria', 'Shoda Rihanat Omowonuola', '2023-07-13', 'female', 'Nigerian', '', '', '8, gbadebo street,  ayegbami ofin', '07072064386', 'balikisopeyemi922@gmail.com', '', '', '2026-02-04', '13', '18', '0001', '', '', '', '', '', 30, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 10:56:20', '2026-02-04 11:56:20', NULL, 'active'),
(36, 'ADINO202673857', 'Ajayi Fiyinfoluwa Rachael', '$2y$12$4evDLy.d4CCJTbUZlLCziuXptNC9FiKZTYoy8BQA40VlukbZ3Cy1K', 'Ajayi Fiyinfoluwa Rachael', '2022-05-03', 'female', 'Nigerian', '', '', '10, standard street opposite Dalido', '08034595669', 'ajayiolalekan64@gmail.com', '', '', '2026-02-04', '14', '16', '0001', '', '', '', '', '', 29, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:00:25', '2026-02-04 12:00:25', NULL, 'active'),
(37, 'ADINO202604447', 'Omole Oyeyemi Israel', '$2y$12$Easdm8sO9U19P3zR8sUVFu9nzSgzH93JIRXySUWkvrTMnK2DJK9I6', 'Omole Omole Oyeyemi Israel', '2021-04-22', 'male', 'Nigerian', '', '', 'Down Adie wo coat', '08132059525', 'odunrach@gmail.com', '', '', '2026-02-04', '11', '8', '0001', 'Toddlerz Tots Nur/ Pry school', '', '', '', '', 28, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:05:44', '2026-02-04 12:05:44', NULL, 'active'),
(38, 'ADINO202609078', 'Daniel Iyanuloluwa Zion', '$2y$12$xkFBHdWweneN.wsUuW0RS.BEhzy0sobYtYF/ehm6XSwGKp733EokS', 'Daniel Iyanuloluwa Zion', '2023-07-22', 'male', 'Nigerian', '', '', '6, Aransas olu estate,  fowoseje, aiyegbami', '08034016117', 'yayodaniel12345@gmail.com', '', '', '2026-02-04', '13', '18', '0002', '', '', '', '', '', 27, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:13:15', '2026-02-04 12:13:15', NULL, 'active'),
(39, 'ADINO202681485', 'Owodunni Success Iremide', '$2y$12$8O2dpa2OUHs.ALz3a8rZrOXW3Xmmn8lahI1OnAG.fz6bXy2b6Yjn2', 'Owodunni Success Iremide', '2022-12-01', 'female', 'Nigerian', '', '', '7,ogunnubi street, soyinbo, makun', '08036395219', 'adefuyesarah52@gmail.com', '', '', '2026-02-04', '13', '18', '0003', 'Strength  Nur/ Pry', '', '', '', '', 26, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:22:26', '2026-02-04 12:22:26', NULL, 'active'),
(40, 'ADINO202680718', 'Akinyemi Elizabeth  Aderinsola', '$2y$12$HViNrDvS9qphzpbngqXPzep9Y4CmX4Txyy7aTgVk7SwSdhrpXBQ5e', 'Akinyemi Elizabeth  Aderinsola', '2024-07-19', 'female', 'Nigerian', '', '', 'LA Lisa lane Ijokun', '08061228647', 'fumzysofola@gmail.com', '', '', '2026-02-04', '13', '18', '0004', '', '', '', '', '', 25, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:25:40', '2026-02-04 12:25:40', NULL, 'active'),
(41, 'ADINO202668599', 'Tijani Rokeebat Gold', '$2y$12$u8oh7z2UIHwnj.gd568Q8Oq5Bz9kdtlPaYnjlseNv8zWKL778RzSG', 'Tijani Rokeebat Gold', '2021-06-23', 'female', 'Nigerian', '', '', '11, lalu street ayepe road', '08082339795', 'adedoyinoluyemi@gmail.com', '', '', '2026-02-04', '15', '17', '0002', '', '', '', '', '', 24, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:28:20', '2026-02-04 13:30:08', NULL, 'active'),
(42, 'ADINO202677645', 'Solaja Adun-Ade Adebukolami', '$2y$12$9ig0LnloTbB.rKu0z7R5subPZWqn8GgJLxuQqqdI/Xyn9gAuG4QI.', 'Solaja Adun-Ade Adebukolami', '2024-12-13', 'female', 'Nigerian', '', '', '16, Ipoji street off hospital road', '08062748458', 'solajaa.adeniyi@yahoo.com', '', '', '2026-02-04', '13', '18', '0005', '', '', '', '', '', 31, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:34:38', '2026-02-04 12:34:38', NULL, 'active'),
(43, 'ADINO202623936', 'Adegbesan Tomisin Sarah', '$2y$12$TwV2p.XDgb4tPsVn1JZEXOrBeO5FA.Hv82g/eytOulbr5eIxP16V2', 'Adegbesan Tomisin Sarah', '2023-11-08', 'female', 'Nigerian', '', '', '5, lalu street estate  off mama k school, ayepe', '09011961612', 'rebeccadediran@gmail.com', '', '', '2026-02-04', '13', '18', '0006', '', '', '', '', '', 23, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:36:56', '2026-02-04 12:36:56', NULL, 'active'),
(44, 'ADINO202687594', 'Salami Grace Omowonuola', '$2y$12$.ZGyX7uTepez2U9RliZQa.FuR8klH9wd70R5REIGUvIoeSYLg5yNq', 'Salami Grace Omowonuola', '2017-10-30', 'female', 'Nigerian', '', '', '22, ashimolowo street, ayepe', '07030407036', 'salamiabisola@gmail.com', '', '', '2026-02-04', '18', '14', '0001', 'Olamirewaju Ideal Nur/Pry school', '', '', '', '', 22, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:40:27', '2026-02-04 12:40:27', NULL, 'active'),
(45, 'ADINO202626317', 'Ogungbe Oluwatimisire Gem', '$2y$12$c3vlPvKuSDuuxrJ6l4IK0OnQ2wqHgY87cPu6HpHo.IHdEgJqi9.Fi', 'Ogungbe  Oluwatimisire Gem', '2017-12-26', 'male', 'Nigerian', '', '', '5, sofola street sabo', '08139376979', 'cokermercy@gmail.com', '', '', '2026-02-04', '17', '15', '0001', 'Livingspring Group of school', '', '', '', '', 21, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 11:56:10', '2026-02-04 12:56:10', NULL, 'active'),
(46, 'ADINO202655986', 'Osinowo Elisha Newglory', '$2y$12$vr/Sd7j8EvpFQD52a1jby.4AvNsQw.M96xjk8AJuu6ncftzuny10e', 'Osinowo Elisha Newglory', '2023-08-04', 'male', 'Nigerian', '', '', '30, sosanwo street, ayepe', '08165190069', 'abiolazme@gmail.com', '', '', '2026-02-04', '13', '18', '0007', '', '', '', '', '', 20, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 12:00:37', '2026-02-04 13:00:37', NULL, 'active'),
(47, 'ADINO202698324', 'Osinowo Dominion Araoluwa', '$2y$12$zplMBBDvWQsfMQtUSZP6se9iHssWjEAaEA..T8/xrdKRlppeOQ8hG', 'Osinowo Dominion Araoluwa', '2023-08-03', 'male', 'Nigerian', '', '', 'Calvary  church  eyingbeti', '08063678459', 'matthewbukky@gmail.com', '', '', '2026-02-04', '13', '18', '0008', '', '', '', '', '', 19, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 12:05:31', '2026-02-04 13:05:31', NULL, 'active'),
(48, 'ADINO202610395', 'Ganihu  Eden', '$2y$12$w4bg3q1aMmCM4IWmNZ8XTeN1mZJBg0vD.ii.iZoRyH4f53K18DvG.', 'Ganihu Eden', '2021-12-21', 'male', 'Nigerian', '', '', '42,ogunba street,  ijebu ode ', '08026935176', 'ogunbaanuoluwapo@gmail.com', '', '', '2026-02-04', '15', '17', '0001', '', '', '', '', '', 18, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 12:10:13', '2026-02-04 13:10:13', NULL, 'active'),
(49, 'ADINO202629130', 'Adeniyi Fatima Ololade', '$2y$12$Y/WMjAE9GLv4KyffZIpk3un2xVqBMzs4Kevf./d2o/8ISJGTV3/qu', 'Adeniyi Fatima Ololade', '2024-04-21', 'female', 'Nigerian', '', '', '8, selimot adeniji crescent off SAJ water factory', '08163218457', 'okediranfatimah@gmail.com', '', '', '2026-02-04', '13', '18', '0009', '', '', '', '', '', 17, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 12:38:30', '2026-02-04 13:38:30', NULL, 'active'),
(50, 'ADINO202686430', 'Tijani Ihsan Folawe', '$2y$12$XLoVobP49oRONit8GxfNAOJ0pUwIL/u5eSxmH5uW6rIdHwx74MrXy', 'Tijani Ihsan Folawe', '2024-04-21', 'male', 'Nigerian', '', '', '25,bukkybee Avenue elimar honorable Adewale osho crescent street', '09048866335', 'tijaniquadri1438@gmail.com', '', '', '2026-02-04', '13', '18', '00010', '', '', '', '', '', 16, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-04 12:48:50', '2026-02-04 13:48:50', NULL, 'active'),
(54, 'ADINO202616141', 'Sadiku Elizabeth  Ebunoluwa', '$2y$12$gDVSZGoFdBH6OaX8SygSR.On9jQ0yXxnPAaVaiyCYzc8LNDQ6pq0u', 'Sadiku Elizabeth Ebunoluwa ', '2019-03-02', 'female', 'Nigerian', '', '', 'Ayepe', '08134393885', 'femisadiku2@gmail.com', '', '', '2026-02-05', '16', '13', '0002', '', '', '', '', '', 32, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 10:20:36', '2026-02-05 11:20:36', NULL, 'active'),
(56, 'ADINO202645378', 'Awosile Eeman Clara', '$2y$12$7aWDPlTPKVunIqAThJiLFe78w4TatuMf5NVojYR8HEqBqwxTAebii', 'Awosile Eeman Clara', '2019-02-13', 'female', 'Nigerian', '', '', 'Ijokun', '08031978799', 'latorahcakes@gmail.com', '', '', '2026-02-05', '16', '13', '0004', '', '', '', '', '', 33, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 11:03:24', '2026-02-05 12:03:24', NULL, 'active'),
(57, 'ADINO202634076', 'Adedoyin Adetunmininu Emmanuel', '$2y$12$NduqKl5BHcpKzvXjheAVmu6dyupJBskMgkk5UbAHClSt5FWm277P.', 'Adedoyin Adetunmininu Emmanuel', '2023-12-18', 'male', 'Nigerian', '', '', 'Ayepe', '08066992127', 'ayodelefunke53@gmail.com', '', '', '2026-02-05', '13', '18', '00011', '', '', '', '', '', 35, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 11:59:40', '2026-02-05 12:59:40', NULL, 'active'),
(58, 'ADINO202613148', 'Olanipekun Iremide Oba', '$2y$12$ZNkK/PqyBLBQlgpl1nmegOMEg1MS9XdMFxTzb1Gmw20dAGF.t9Xr6', 'Olanipekun Iremide  Oba', '2023-09-18', 'male', 'Nigerian', '', '', 'Katasowo, ayepe ', '09065533217', 'Mufutauyetunde260@gmail.com', '', '', '2026-02-05', '13', '18', '00012', '', '', '', '', '', 34, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 12:02:45', '2026-02-05 13:02:45', NULL, 'active'),
(59, 'ADINO202604579', 'Adorable  Rereloluwa Orina', '$2y$12$w98Shs1rF2tP9SBrMoaB1OB0yhlbkiwaAieIRHTOi6i8a4g39.hKa', 'Adorable  Rereloluwa Orina', '2024-02-24', 'female', 'Nigerian', '', '', 'Ayepe ', '08168071361', 'sosanwoadesewaoke@gmail.com', '', '', '2026-02-05', '13', '18', '00013', '', '', '', '', '', 36, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 12:13:55', '2026-02-05 13:13:55', NULL, 'active'),
(60, 'ADINO202603892', 'Adeniyi Nathaniel Oluwapamilerin', '$2y$12$0ZPyjZr8SEFqRzG453zzeujQLdGgQVkru5UEj9bHim0PmTPilJgeG', 'Adeniyi Nathaniel Oluwapamilerin', '2023-10-27', 'male', 'Nigerian', '', '', 'Ayepe ', '08160161374', 'esther.adeniyi@oouagoiwoye.edu.ng', '', '', '2026-02-05', '13', '18', '00014', '', '', '', '', '', 37, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 12:24:06', '2026-02-05 13:24:06', NULL, 'active'),
(61, 'ADINO202603272', 'Akande Bamikale Ayoolamiposi', '$2y$12$ma8ZkvfzOez4c9LoZFHmy.Yav91qBb/csJg9OcpD.Kd2uoS9s9OdO', 'Akande Bamikale Ayoolamiposi', '2018-08-05', 'male', 'Nigerian', '', '', 'Orilemo', '08107418332', 'adekoya908@gmail.com', '', '', '2026-02-05', '17', '15', '0002', '', '', '', '', '', 38, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 12:37:40', '2026-02-11 14:08:46', NULL, 'active'),
(62, 'ADINO202649299', 'Boyejo Ewaade Moridiyan', '$2y$12$38b.yUOduZaMw9ejlvlDAuLVnC0jJJrxnf2b6mBSn2YRCUocEZSDi', 'Boyejo Ewaade Moridiyan', '2018-08-26', 'female', 'Nigerian', '', '', 'GRA', '07062597133', 'boyejodamilola272@gmail.com', '', '', '2026-02-05', '17', '15', '0003', '', '', '', '', '', 39, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 12:46:58', '2026-02-12 09:23:19', NULL, 'active'),
(63, 'ADINO202688238', 'Adebanjo Olamide Victor', '$2y$12$x.xElRXvC9rg6cfY9FbUL.J2TAKTlIkW8iYjQRjCxbvTIGS/TPV5i', 'Adebanjo Olamide Victor', '2018-03-17', 'male', 'Nigerian', '', '', 'Ayepe ', '08028083258', 'yemisibabe2014@gmail.com', '', '', '2026-02-05', '17', '15', '0004', '', '', '', '', '', 40, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 12:59:20', '2026-02-05 13:59:20', NULL, 'active'),
(64, 'ADINO202637254', 'Adekunle Hamzat Olamilekan', '$2y$12$7Il6HZojdczOkp8i8u.ubu5KGIULUQdb4JFDaUh4IfmQWLd7kresy', 'Adekunle Hamzat Olamilekan', '2021-01-11', 'male', 'Nigerian', '', '', 'Ayepe', '08141345493', 'uzomafaith297@gmail.com', '', '', '2026-02-05', '11', '8', '0002', '', '', '', '', '', 47, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 14:16:33', '2026-02-05 15:16:33', NULL, 'active'),
(65, 'ADINO202628521', 'Adewusi Gideon  Adedayo', '$2y$12$n.KlUFOQn5rh7ncPrC9i.edKNjWAF4p3KlPuhyovTx1K5tCTmU.ya', 'Adewusi Gideon  Adedayo', '2021-01-17', 'male', 'Nigerian', '', '', 'Hospital  road', '08037829993', 'lydiaakinode@gmail.com', '', '', '2026-02-05', '14', '16', '0004', '', '', '', '', '', 45, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 14:26:03', '2026-02-05 15:26:03', NULL, 'active'),
(66, 'ADINO202656790', 'Kasali Zaoban Olamiji', '$2y$12$3.JgKmEZQD3Lpcmd2Xp53e/bXn01O8dwtO3nxOgXXWJhAyh.P3EE6', 'Kasali Zaoban Olamiji', '2020-05-16', 'male', 'Nigerian', '', '', 'Ayepe', '08036076167', 'haryourmidey3030@gmail.com', '', '', '2026-02-05', '12', '9', '0003', '', '', '', '', '', 46, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 14:37:59', '2026-02-05 15:37:59', NULL, 'active'),
(67, 'ADINO202642422', 'Akinyemi Ajifolape Daniella', '$2y$12$Gpt4hO.xAwP5NZ62TGUhbOmiUEIc807Q0TDXkwsT57edSwXGj8NBm', 'Akinyemi Ajifolape Daniella', '2021-12-10', 'female', 'Nigerian', '', '', 'Ayepe', '07061360668', 'akinbamicaroline19@gmail.com', '', '', '2026-02-05', '14', '16', '0005', '', '', '', '', '', 41, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 17:30:56', '2026-02-05 18:30:56', NULL, 'active'),
(68, 'ADINO202662885', 'Oguntuga Daniel', '$2y$12$kc/WZZB9G1GVYzrm7PYK2.Hrt7bexZ27mQhmmcLHAAdPZRfaI.tKe', 'Oguntuga Daniel', '2022-05-30', 'male', 'Nigerian', '', '', 'Ayepe', '07039319748', 'teeteelorlah14@gmail.com', '', '', '2026-02-05', '14', '16', '0006', '', '', '', '', '', 42, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 17:33:28', '2026-02-05 18:33:28', NULL, 'active'),
(69, 'ADINO202652951', 'Tijani Iqbal Ayomide', '$2y$12$94ymk93wVWejmLhl2V6v8.BJaiiqZkC9JJpQAmiaId616p8UMK5u6', 'Tijani Iqbal Ayomide', '2022-09-28', 'male', 'Nigerian', '', '', 'Ayepe ', '08130601994', 'tijaniolalekan33@yahoo.com', '', '', '2026-02-05', '14', '16', '0007', '', '', '', '', '', 43, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 17:36:24', '2026-02-05 18:36:24', NULL, 'active'),
(70, 'ADINO202629763', 'Odumuyiwa  Kamaldeen Oluwashinayomi ', '$2y$12$oqgwbQUcVeT0WMNLJ2OuMOo0.4xCtzcfULWsorwAA/3tqBHMyf1Tm', 'Odumuyiwa  Kamaldeen Oluwashinayomi', '2021-10-25', 'male', 'Nigerian', '', '', 'Ayepe', '09036656255', 'horlatunde@gmail.com', '', '', '2026-02-05', '14', '16', '0008', '', '', '', '', '', 44, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-05 17:38:33', '2026-02-05 18:38:33', NULL, 'active'),
(71, 'ADINO202688080', 'Ogunjobi Samuel  Adebowale ', '$2y$12$MVg3WaqonLeb5uNnGOTxseb1W3z0nFtJeLTwH4ZDkVNphmtVHGT0W', 'Ogunjobi Samuel  Adebowale', '2023-04-30', 'male', 'Nigerian', '', '', 'Ayepe', '08138157333', 'morenikeji893@gmail.com', '', '', '2026-02-06', '13', '18', '00015', '', '', '', '', '', 48, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 04:17:28', '2026-02-06 05:17:28', NULL, 'active'),
(72, 'ADINO202649060', 'Hassan David Akorede ', '$2y$12$UJZoKO2X0OX2um5lXmvOe.oWaw9lnOK3.UTHfsSg07/OTKoqVfgPK', 'Hassan David Akorede', '2023-05-30', 'male', 'Nigerian', '', '', 'Ayepe ', '08132983909', 'hassanolajumoke96@gmail.com', '', '', '2026-02-06', '13', '18', '00016', '', '', '', '', '', 49, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 04:20:28', '2026-02-06 05:20:28', NULL, 'active'),
(73, 'ADINO202660006', 'Osinowo Elijah Inioluwa', '$2y$12$FtIE/u7m6LeQZTnzDXeAw.k1HSzTu91l0a0mILi.SDtmjg0S5HFKW', 'Osinowo Elijah Inioluwa', '2019-09-11', 'male', 'Nigerian', '', '', 'Ayepe ', '08065190069', 'abiolazme@gmail.com', '', '', '2026-02-06', '16', '13', '0005', '', '', '', '', '', 20, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:14:42', '2026-02-06 09:14:42', NULL, 'active'),
(74, 'ADINO202634198', 'Ajayi Inioluwa Grace', '$2y$12$cCavjtt.uAvf0efCDAyvnevCi9D2KXuiuBeIdRY/ZJOpMv/3IKrB6', 'Ajayi Inioluwa Grace', '2019-05-28', 'female', 'Nigerian', '', '', 'Shakura', '09093322506', 'odutemowofolasayo@gmail.com', '', '', '2026-02-06', '16', '13', '0006', '', '', '', '', '', 50, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:17:24', '2026-02-06 09:17:24', NULL, 'active'),
(75, 'ADINO202694978', 'Ajayi Kikiope Glory', '$2y$12$imTGhz3Wu5YkFJu3acY2yOjJvvBBZs4mF1n9cBoxc2zF.CmKHYEMq', 'Ajayi Kikiope Glory', '2023-11-07', 'female', 'Nigerian', '', '', 'Shakura', '09093322506', 'odutemowofolasayo@gmail.com', '', '', '2026-02-06', '13', '18', '00017', '', '', '', '', '', 50, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:21:28', '2026-02-06 09:21:28', NULL, 'active'),
(76, 'ADINO202645849', 'Oladele Blossom Jedidiah', '$2y$12$0WPEsT0WcJAvOHQuDicTDOVEYGapSnXjoE5QAw7vJB1wjsupov4ga', 'Oladele Blossom Jedidiah ', '2023-08-29', 'female', 'Nigerian', '', '', 'Ayegbami', '+234 706 194 9404', 'oladeleadetutumary@gmail.com', '', '', '2026-02-06', '13', '18', '00018', '', '', '', '', '', 51, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:33:02', '2026-02-06 09:33:02', NULL, 'active'),
(77, 'ADINO202615032', 'Akande Oladapo Ayaan', '$2y$12$YP6L4PIY3WODlAMlFEDqQu.1Mqu.WLYMyAZIq9eOZaV8kyp7nH8J.', 'Akande Oladapo Ayaan', '2022-12-05', 'male', 'Nigerian', '', '', 'Orilemo', '08107418332', 'adekoya908@gmail.com', '', '', '2026-02-06', '13', '18', '00019', '', '', '', '', '', 38, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:36:23', '2026-02-11 14:07:42', NULL, 'active'),
(78, 'ADINO202652260', 'Adekunle Hazeemat', '$2y$12$7Wix/dMiXpQXlBIhJEOrS.oV78rVITkUo1s4..m/tL42a6bhkx9/u', 'Adekunle Hazeemat', '2023-02-10', 'female', 'Nigerian', '', '', 'Ayepe', '08141345493', 'uzomafaith297@gmail.com', '', '', '2026-02-06', '14', '16', '00010', '', '', '', '', '', 47, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:40:30', '2026-02-06 09:40:30', NULL, 'active'),
(79, 'ADINO202694295', 'Awosile Bilal Philip', '$2y$12$WLfx4uce.1k/TkQfn573qeH46G63zo8MMpKDjd8/vLIrwuyxDQWRy', 'Awosile Bilal Philip', '2022-07-29', 'male', 'Nigerian', '', '', 'Ijokun ', '08031978799', 'latorahcakes@gmail.com', '', '', '2026-02-06', '14', '16', '0009', '', '', '', '', '', 33, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:45:48', '2026-02-06 09:45:48', NULL, 'active'),
(80, 'ADINO202616082', 'Ogundele Oluwatobi Ayoolu', '$2y$12$uELVnh2JzzeqbGduMxdYruibK67w2JQv5GQWBI/dRE5oWyxDK.mq2', 'Ogundele Oluwatobi Ayoolu', '2022-11-05', 'female', 'Nigerian', '', '', 'Ayepe', '08035793634', 'olubukolaibukun3@gmail.com', '', '', '2026-02-06', '14', '16', '00011', '', '', '', '', '', 10, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 08:50:39', '2026-02-06 09:50:39', NULL, 'active'),
(81, 'ADINO202654855', 'Oladele Zenith Iyinoluwa', '$2y$12$9uLzc2ixsruQQdTAiHWQZ.DSEUTCWWQP4cA8ey2FFUSEtaN24iu5O', 'Oladele Zenith Iyinoluwa', '2017-12-12', 'female', 'Nigerian', '', '', 'Ayegbami ', '07061949404', 'oladeleadetutumary@gmail.com', '', '', '2026-02-06', '18', '14', '0002', '', '', '', '', '', 51, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 09:00:37', '2026-02-06 10:00:37', NULL, 'active'),
(82, 'ADINO202621670', 'Solaja Oduduwa Irede', '$2y$12$Fhk/J4WQjPk4Hq/hKzEZsO3EjMNI4nbm4NKtsowqXt4QrSb7MYNIm', 'Solaja Oduduwa Irede', '2016-12-28', 'male', 'Nigerian', '', '', 'Blue roof', '8165592469', 'solajaa.adeniyi@yahoo.com', '', '', '2026-02-06', '18', '14', '0003', '', '', '', '', '', 31, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 09:11:20', '2026-02-06 10:11:20', NULL, 'active'),
(83, 'ADINO202600350', 'Kolawole Gbemisola Moyosore', '$2y$12$cGWXQTWhBESRsmOQOUgmperRdDA9NOcaPI1qe.bE82biGtwhL9zwm', 'Kolawole Gbemisola Moyosore', '2017-04-07', 'female', 'Nigerian', '', '', 'Ayepe', '07039091728', 'kolawoleyetundegrace@gmail.com', '', '', '2026-02-06', '18', '14', '0004', '', '', '', '', '', 52, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 09:16:10', '2026-02-06 10:16:10', NULL, 'active'),
(84, 'ADINO202680279', 'Ejembi Dorathy Oluwasemilore', '$2y$12$.CudOXyDDsR9Y3tKPryPRO/5mgUQKHDu0hbHOmxn06/f8NRLUiSsK', 'Ejembi Dorathy Oluwasemilore', '2021-06-03', 'female', 'Nigerian', '', '', '12, Taiwo Street, off Babsolo Surulere, Sagamu', '07059982400', 'odupitanopeoluwa@gmail.com', '', '', '2026-02-06', '15', '17', '0005', '', '', '', '', '', 53, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 09:30:26', '2026-02-11 13:45:57', NULL, 'active'),
(85, 'ADINO202671063', 'Zakariyah Abdulmujeeb Moyinoluwa', '$2y$12$j8PgBsjqTkHoun7tZ.0SqOKBmDoQSsK41MSDnoSahG3pX1CDoDrry', 'Zakariyah Abdulmujeeb Moyinoluwa', '2017-08-20', 'male', 'Nigerian', '', '', 'Ayepe', '08135769777', 'zakariyahkhadijahadeola@gmail.com', '', '', '2026-02-06', '18', '14', '0005', '', '', '', '', '', 54, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 09:33:23', '2026-02-06 10:33:23', NULL, 'active'),
(86, 'ADINO202632380', 'Muniru Adesola Hanna', '$2y$12$yojPq0YABKeUsmSSqO3bne1IPDOJ6cXFzRJcKw2LVBpu6je.WqR32', 'Muniru Adesola Hanna', '2017-09-29', 'female', 'Nigerian', '', '', 'Oritamerin', '08141698701', 'siresola01@gmail.com', '', '', '2026-02-06', '18', '14', '0006', '', '', '', '', '', 55, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-06 09:37:19', '2026-02-06 10:37:19', NULL, 'active'),
(87, 'ADINO202629838', 'Sokoya Itesiwaju', '$2y$12$sjGFMdfVJQR5Z9KTt8uzZuj1QWGnqcZvnMH.38IfIhJbqTM4h4em6', 'Sokoya Itesiwaju', '2016-09-01', 'female', 'Nigerian', '', '', 'Dalido', '07066239749', 'olaosunolalade8@gmail.com', '', '', '2026-02-07', '19', '12', '0001', '', '', '', '', '', 57, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-07 08:19:06', '2026-02-07 09:19:06', NULL, 'active'),
(88, 'ADINO202685523', 'Allison  Abdulmaleek Adedamola', '$2y$12$2t6cf8SzDTIi.HuNOUCyJeb8T4gNFA.jyQnYyFwbVCiNoajxcctlW', 'Allison  Abdulmaleek Adedamola', '2016-06-06', 'male', 'Nigerian', '', '', 'Shakura', '07038322816', 'tdame35@gmail.com', '', '', '2026-02-07', '19', '12', '0002', '', '', '', '', '', 58, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-07 08:21:01', '2026-02-07 09:21:01', NULL, 'active'),
(89, 'ADINO202625999', 'Alayo Muiz Adebola', '$2y$12$taOy/b0sEFVS71lhcBaLUOSMXh.Ni2Agtri49O3TfmTOKVpDV61Ym', 'Alayo Muiz Adebola', '2016-09-09', 'male', 'Nigerian', '', '', 'Shakura', '08039424253', 'alayooluwatosin685@gmail.com', '', '', '2026-02-07', '19', '12', '0003', '', '', '', '', '', 56, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-07 08:23:01', '2026-02-07 09:23:01', NULL, 'active'),
(90, 'ADINO202604335', 'Ejembi Delightsome Oluwafunmilola', '$2y$12$sdGXkgYUqa7S/g4RJUDi5uchDRBaP./ZBsYeCw.HvrFlwI.aLSLgm', 'Ejembi Delightsome Oluwafunmilola', '2017-07-05', 'female', 'Nigerian', '', '', '12, Taiwo Street, off Babsolo Surulere, Sagamu', '08082339795', 'odupitanopeoluwa@gmail.com', '', '', '2026-02-07', '18', '14', '0008', '', '', '', '', '', 53, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-07 08:25:57', '2026-02-11 13:46:58', NULL, 'active'),
(91, 'ADINO202676293', 'Bello Sofiat Oluwatomiwa', '$2y$12$EdRgrCu4DIFJepGZ4pFZtOMl0Vc1Y2KomIBo8i8bLoTF10i61QpVe', 'Bello Sofiat Oluwatomiwa', '2018-03-03', 'female', 'Nigerian', '', '', 'Highcourt, Makun', '8039102732', 'kbbellosqure@yahoo.com', '', '', '2026-02-07', '17', '13', '0007', '', '', '', '', '', 12, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-07 15:24:41', '2026-02-11 11:28:47', NULL, 'active'),
(92, 'ADINO202658388', 'Osinubi Akorede Abdulraman', '$2y$12$rJrv3oneLY..ckI3t5IvW.UjyZuvXHp.UTZF0adqlSA9JiyFVlkEK', 'Osinubi Akorede Abdulraman', '2017-09-02', 'male', 'Nigerian', '', '', 'Ayepe ', '08068246106', 'osinubirashidat236@gmail.com', '', '', '2026-02-07', '17', '15', '0005', '', '', '', '', '', 59, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-07 15:32:04', '2026-02-07 16:32:04', NULL, 'active'),
(93, 'ADINO202693029', 'Akinsanya Fathia', '$2y$12$xfoS4m4vttXW3hEMAw1kv.5si0UemS05Te8cURY4.p3vULdmctKSW', 'Akinsanya  Fathia', '2015-06-05', 'female', 'Nigerian', '', '', 'Sotunbo', '07042990306', 'adekoyamaria45@gmail.com', '', '', '2026-02-10', '20', '11', '0008', '', '', '', '', '', 60, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-10 06:43:08', '2026-02-10 07:43:08', NULL, 'active'),
(94, 'ADINO202608866', 'Adeniyi Rhoda', '$2y$12$1rYjQgWiXnHDTjYSJEznauATAk2FJ1aFPpuojL9rRT9Ih4qUCiHBm', 'Adeniyi Rhoda ', '2020-09-05', 'female', 'Nigerian', '', '', 'Awolowo ', '08143264645', 'adeniyiabosede015@gmail.com', '', '', '2026-02-11', '12', '9', '0001', '', '', '', '', '', 61, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 07:39:05', '2026-02-11 08:39:05', NULL, 'active'),
(96, 'ADINO202600468', 'Adeniyi  Regina', '$2y$12$6Hs2Kxc7YsRSqL0c910LKuBeA5ZLqJR4hhcAtIeE6Bx5kWwABqHv.', 'Adeniyi Regina', '2016-05-31', 'female', 'Nigerian', '', '', 'Awolowo', '08143264645', 'adeniyiabosede015@gmail.com', '', '', '2026-02-11', '19', '12', '0006', '', '', '', '', '', 61, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 07:53:29', '2026-02-11 08:53:29', NULL, 'active'),
(97, 'ADINO202665515', 'Kolawole  Mercy Tolu', '$2y$12$ySznTLGAktfge24d3OYhmujxvQ4I1AS/bwYMW0BpJSzaaSbSyYb1.', 'Kolawole Mercy Tolu', '2020-02-11', 'female', 'Nigerian', '', '', '4 off Aiyepe road, lalu sagamu', '07060635460', 'justosino@gmail.com', '', '', '2026-02-11', '12', '9', '0002', '', '', '', '', '', 62, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 08:28:26', '2026-02-11 09:28:26', NULL, 'active'),
(98, 'ADINO202684385', 'Boyejo Ademide Abdulmuiz', '$2y$12$kHDRZqW9iWUw259ATe4lW.YHbzxADcr1QZOMprbJEm0BI/mrfj/NG', 'Boyejo Ademide Abdulmuiz', '2020-10-08', 'male', 'Nigerian', '', '', '8b, onisuru street, Sabo', '07062597133', 'boyejodamilola272@gmail.com', '', '', '2026-02-11', '12', '9', '0004', '', '', '', '', '', 39, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 08:38:24', '2026-02-11 10:08:57', NULL, 'active'),
(99, 'ADINO202631725', 'Oyediran  Emmanuella Oyebola', '$2y$12$Fcnbonw2F1aTZ0gm4nWWMOjVaiA2Xjln/gSLmv90ZIhlCgxGpVE/i', 'Oyediran Emmanuella Oyebola', '2024-10-16', 'female', 'Nigerian', '', '', 'Makun', '07066596020', 'Oyediranadeyemi1986@gmail.com', '', '', '2026-02-11', '13', '18', '00020', '', '', '', '', '', 11, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 10:22:48', '2026-02-11 11:22:48', NULL, 'active'),
(100, 'ADINO202696202', 'Solanke Imran Adedeji', '$2y$12$NMmToLxAlB6dmU6vOdKYtO3oXRmMaF6TRQKlDWatcxFczC0KwEEN6', 'Solanke Imran Adedeji', '2023-05-26', 'male', 'Nigerian', '', '', 'Ayegbami ', '09128007716', 'aishatsolanke123@gmail.com', '', '', '2026-02-11', '13', '18', '21', '', '', '', '', '', 64, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 10:31:41', '2026-02-11 11:31:41', NULL, 'active'),
(101, 'ADINO202607787', 'Solaja Asake Blessing', '$2y$12$XE1A4NgrFn8SQGpD5fsvQu6eb/E8QkzI/FA9CgBJ5MU9KjvzhcIwu', 'Solaja Asake Blessing', '2023-11-16', 'female', 'Nigerian', '', '', 'Ayepe road opp Dalido', '0801111111', 'williamword25@gmail.com', '', '', '2026-02-11', '13', '18', '00021', '', '', '', '', '', 65, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 11:42:46', '2026-02-11 12:42:46', NULL, 'active'),
(102, 'ADINO202674948', 'Emeka-John Chinaza Faithful', '$2y$12$NDdhJAQirXLUzUcnjkpZTOqAwruUMnC1tRrEuWXgGx/xZKEk71tPy', 'Emeka-John Chinaza Faithful', '2024-07-18', 'male', 'Nigerian', '', '', 'Ayepe', '08038171635', 'overco77@gmail.com', '', '', '2026-02-11', '13', '18', '00022', '', '', '', '', '', 66, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 11:45:51', '2026-02-11 12:45:51', NULL, 'active'),
(103, 'ADINO202656959', 'Umukuafe Ogheneruno Prefection', '$2y$12$3mL0/Zq8IcIVkVpyRh6yQeVs3RjMlATyQ6DX95FAswpNgRshOPbPS', 'Umukuafe Ogheneruno Prefection', '2020-01-29', 'female', 'Nigerian', '', '', 'Shakura', '08134513044', 'enifomejuliet01@gmail.com', '', '', '2026-02-11', '15', '17', '0004', '', '', '', '', '', 67, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:09:50', '2026-02-11 13:09:50', NULL, 'active'),
(104, 'ADINO202613349', 'Umukuafe Oruaroghene Fortune', '$2y$12$kYlvB.Jm26zcd3ZO/EUn9emE9/qmsiW7k7GImiVCrAg93AaP3R1fy', 'Umukuafe Oruaroghene Fortune', '2024-01-17', 'male', 'Nigerian', '', '', 'Shakura', '08134513044', 'enifomejuliet01@gmail.com', '', '', '2026-02-11', '13', '18', '00023', '', '', '', '', '', 67, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:12:53', '2026-02-11 13:12:53', NULL, 'active'),
(105, 'ADINO202600983', 'Odumabo Deborah', '$2y$12$z8PlkrhTOiOJDH9jfKHW8.pq7VDDk.QPjb.gi0ZQ9rWLVqto6fKuS', 'Odumabo Deborah', '2022-02-14', 'female', 'Nigerian', '', '', 'Ayegbami ', '08111111111', 'odumaboa@yahoo.com', '', '', '2026-02-11', '14', '16', '00013', '', '', '', '', '', 68, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:16:12', '2026-02-11 13:16:12', NULL, 'active'),
(106, 'ADINO202699388', 'Nwobodo Charis Chinagorom', '$2y$12$tnob78babTsQIbKikzpxbOvUZRdH5c6nB/62t9bO.B.M9ZP3Zo3E2', 'Nwobodo Charis Chinagorom', '2022-03-14', 'female', 'Nigerian', '', '', 'Alekunjino junction, ayepe road', '08162197666', 'victoryvictory959@gmail.com', '', '', '2026-02-11', '14', '16', '00012', '', '', '', '', '', 69, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:18:53', '2026-02-11 13:18:53', NULL, 'active'),
(107, 'ADINO202658944', 'Banjo Morddiyyah Opeyemi', '$2y$12$6QLpZjQGZJ6eyHtZylrYH.avGpua/Z6TFOhur1804A3yXfd0k0/Da', 'Banjo Morddiyyah Opeyemi', '2017-05-04', 'female', 'Nigerian', '', '', '7, Oke  Odo street sabo', ' 07035926414', 'banjoanuoluwapo22@gmail.com', '', '', '2026-02-11', '18', '14', '00010', '', '', '', '', '', 70, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:26:13', '2026-02-11 13:26:13', NULL, 'active'),
(108, 'ADINO202657687', 'Banjo  Zahra Ajewole', '$2y$12$39ZN/rPupvv5Gz6dasyi5OM/QRALi35qxHbtFVsVSeclczX16A/re', 'Banjo  Zahra Ajewole', '2022-05-23', 'female', 'Nigerian', '', '', '7, oke odo sabo', '07035926414', 'banjoanuoluwapo22@gmail.com', '', '', '2026-02-11', '14', '16', '00014', '', '', '', '', '', 70, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:39:02', '2026-02-11 13:39:02', NULL, 'active'),
(109, 'ADINO202687888', 'Ejembi  David Oluwatobiloba', '$2y$12$Gjk.X1neAf3yUEkhfcotC.sWxhTA2AKsQUSyJJ6LhOadnuAsKtUvu', 'Ejembi  David Oluwatobiloba', '2019-03-25', 'male', 'Nigerian', '', '', '12, Taiwo Street, off Babsolo Surulere, Sagamu. ', '07059982400', 'odupitanopeoluwa@gmail.com', '', '', '2026-02-11', '16', '13', '0008', '', '', '', '', '', 53, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:44:05', '2026-02-11 13:44:05', NULL, 'active'),
(110, 'ADINO202678443', 'Yusuf Enoch Eriaanuoluwa', '$2y$12$OqwlLfUkOrKAS2ubpcBIYuDVcHdutqghZKzGvbWc7f/KM80MlteI6', 'Yusuf Enoch Eriaanuoluwa', '2018-10-05', 'male', 'Nigerian', '', '', '1, Baale street, Araromi', '08055453298', 'yusufmopelola79@gmail.com', '', '', '2026-02-11', '16', '13', '00011', '', '', '', '', '', 71, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 12:55:39', '2026-02-11 13:55:39', NULL, 'active'),
(111, 'ADINO202641909', 'Osho Enoch Ayodele', '$2y$12$cgzJ3Rhz4HXNoaBwhPM5SOTVhYQuRrHtUFDB0qDOqKcLlm4/XDQ5y', 'Osho Enoch Ayodele', '2018-07-10', 'male', 'Nigerian', '', '', 'Lalu estate, aiyepe sagamu', '08032931013', 'adebolaosho326@gmail.com', '', '', '2026-02-11', '16', '13', '00012', '', '', '', '', '', 72, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 13:03:19', '2026-02-11 14:03:19', NULL, 'active'),
(112, 'ADINO202681718', 'Okunzuwa Flourish Iyobosa', '$2y$12$mXgA5XPSkJ4g9BcPYwHJqusiGOQaOBkCSjWjw3Qzoio0QoZnZlQP6', 'Okunzuwa Flourish Iyobosa', '2020-11-14', 'female', 'Nigerian', '', '', '82, idera street aiyegbami, sagamu', '08165327533', 'choiceidiakheua@gmail.com', '', '', '2026-02-11', '12', '9', '0008', '', '', '', '', '', 73, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 13:57:32', '2026-02-11 14:57:32', NULL, 'active'),
(113, 'ADINO202646583', 'Okunzuwa Favour Iwinosa', '$2y$12$sZt41EQdRch3fzEoeN35i.zRJxvZC4/WYbrAjI3/M9B3KOLgrRm4m', 'Okunzuwa Favour Iwinosa', '2018-06-12', 'female', 'Nigerian', '', '', '82,Idera street, Aiyegbami ', '08165327533', 'choiceidiakheua@gmail.com', '', '', '2026-02-11', '17', '15', '00011', '', '', '', '', '', 73, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 14:02:56', '2026-02-11 15:02:56', NULL, 'active'),
(114, 'ADINO202646257', 'Okunzuwa faithfulness  Imuetiyanosa', '$2y$12$GNNPRIntUEaSFj9heJoNvupPfLvLlD6s2Lk5xIgI06VeFU47zQ6Te', 'Okunzuwa faithfulness  Imuetiyanosa', '2018-06-12', 'female', 'Nigerian', '', '', '82, Idera street, Ayegbami Sagamu', '08165327533', 'choiceidiakheua@gmail.com', '', '', '2026-02-11', '17', '15', '0008', '', '', '', '', '', 73, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 14:05:57', '2026-02-11 15:05:57', NULL, 'active'),
(115, 'ADINO202676059', 'Balogun Oluwamuyiwa James', '$2y$12$62mqfAt/pby1UqNGEf7TGeBOD5qCxrIBdtBlEsordiTb1nD1BCRa.', 'Balogun Oluwamuyiwa James', '2018-01-02', 'male', 'Nigerian', '', '', '25, Yaya Abijo street, Nugadex Junction off ayepe road', '0811111111', 'adeolaajalabalogun@gmail.com', '', '', '2026-02-11', '17', '15', '0007', '', '', '', '', '', 75, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 14:17:45', '2026-02-11 15:17:45', NULL, 'active'),
(116, 'ADINO202675086', 'Adeyele Jehoshaphat Dariola', '$2y$12$G8/2/OckrleMe3W12a7gU.It7UigrnzgnR1sWZUKVQchpFfx0MnNu', 'Adeyele Jehoshaphat  Dariola', '2017-11-08', 'male', 'Nigerian', '', '', 'Ayepe', '09035541464', 'grbracheal@gmail.com', '', '', '2026-02-11', '17', '15', '0009', '', '', '', '', '', 74, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 14:22:06', '2026-02-12 03:43:09', NULL, 'active'),
(117, 'ADINO202647428', 'Adeyele Jezrahiah Adesire', '$2y$12$LlwAMOrFdySLph7xdWQf3eSN/hsjXyq4V5xJVI8GFnYK5RVq90S3G', 'Adeyele Jezrahiah Adedesire', '2020-12-07', 'male', 'Nigerian', '', '', 'Ayepe', '09035541464', 'grbracheal@gmail.com', '', '', '2026-02-11', '11', '8', '0008', '', '', '', '', '', 74, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-11 14:27:20', '2026-02-12 03:46:09', NULL, 'active'),
(118, 'ADINO202675643', 'Adeoye Daniels Adetona', '$2y$12$T91meTaw31vEgh7Vf1BZCunRT/UAoinijJ3lhWi68WZfpNqLo3v5S', 'Adeoye Daniels Adetona', '2017-06-04', 'male', 'Nigerian', '', '', 'Shakura', '07026213900', 'aanuolu54@gmail.com', '', '', '2026-02-12', '18', '14', '00011', '', '', '', '', '', 76, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 02:33:54', '2026-02-12 03:33:54', NULL, 'active'),
(119, 'ADINO202639687', 'Adeoye  David  Adetoyese', '$2y$12$6zpN9B.YpyOinWpsgfMm8.t3ELwhb5GKEYCMedxwRcH7r1zr9XHve', 'Adeoye  David  Adetoyese', '2019-07-05', 'male', 'Nigerian', '', '', 'Shakura', '07026213900', 'aanuolu54@gmail.com', '', '', '2026-02-12', '12', '9', '0007', '', '', '', '', '', 76, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 02:38:18', '2026-02-12 03:38:18', NULL, 'active'),
(120, 'ADINO202641487', 'Adeoye  Daaron Adetola', '$2y$12$g0GY/H57FVYyybdGKi/IY.SUy2OtQGskH82areJymVQ7poYGb4xK6', 'Adeoye  Daaron Adetola', '2023-01-14', 'male', 'Nigerian', '', '', 'Shakura', '07026213900', 'aanuolu54@gmail.com', '', '', '2026-02-12', '14', '16', '00015', '', '', '', '', '', 76, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 02:41:18', '2026-02-12 03:41:18', NULL, 'active'),
(121, 'ADINO202624068', 'Oyediran Rhoda Jadesola', '$2y$12$u9UaZmcuR17JPpZ6l7n0R.R2N9bLestCU6r0FYhEJQtUC9pPINuPO', 'Oyediran Rhoda Jadesola', '2019-06-06', 'female', 'Nigerian', '', '', 'High court, makun', '07066596020', 'Oyediranadeyemi1986@gmail.com', '', '', '2026-02-12', '16', '13', '00010', '', '', '', '', '', 11, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 02:51:54', '2026-02-12 03:51:54', NULL, 'active'),
(122, 'ADINO202600695', 'Animasaun  Zakarriyau Oluwatishefunmi', '$2y$12$SAWrcmrOWHCR0WktDOdkHuu5r8Th/Kc85khB/LXHagTvWovApuWjK', 'Animasaun  Zakarriyau Oluwatishefunmi', '2018-08-01', 'male', 'Nigerian', '', '', '45,Ilado Atoyo, Itamerin', '08166861720', 'Shodayinka654@gamil.com', '', '', '2026-02-12', '16', '13', '0009', '', '', '', '', '', 77, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 02:59:37', '2026-02-12 09:11:01', NULL, 'active'),
(123, 'ADINO202665983', 'Animasaun  Zarah Temisansire', '$2y$12$tXWzFKNgd3rA5KDnYvUmLeoWLLwnA1pjdTkVj7yo7DGNUye.Po9xa', 'Animasaun  Zarah Temisansire', '2023-07-25', 'female', 'Nigerian', '', '', '45,Ilado Atoyo,Itamerin', '08166861720', 'Shodayinka654@gamil.com', '', '', '2026-02-12', '13', '18', '00025', '', '', '', '', '', 77, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 03:05:48', '2026-02-12 09:10:24', NULL, 'active'),
(124, 'ADINO202681735', 'Taiwo Muh\'d Mukthar', '$2y$12$/8HiuESsaeKAJ6mLSFnub.fFk2RYLXUsjkyitL.Kki9o8Rtkze4Fq', 'Taiwo Muh\'d Mukthar', '2023-12-12', 'male', 'Nigerian', '', '', 'Ayepe ', '08104796640', 'kemiaishat@gmail.com', '', '', '2026-02-12', '13', '18', '00024', '', '', '', '', '', 79, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 03:17:48', '2026-02-12 04:17:48', NULL, 'active'),
(125, 'ADINO202608819', 'Olagunju Mustaqeem Leo', '$2y$12$rP3gGDnFmrhypFCdEH5GlOXN.RMsgHQNs64Sqa6pAmvqglazfoxCq', 'Olagunju Mustaqeem Leo', '2023-08-11', 'male', 'Nigerian', '', '', 'Lalu estate powerline ayepe road ', '0811111111', 'fikayomioluwole@gmail.com', '', '', '2026-02-12', '13', '18', '00026', '', '', '', '', '', 78, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 03:21:08', '2026-02-12 04:21:08', NULL, 'active'),
(126, 'ADINO202693232', 'Olukokun Chelsea  Hazeemat', '$2y$12$ep5T.i9NPxA9bp3BTTGY6.S81H3rzkCPAU2whNB4BAd.12XLfQ/DG', 'Olukokun Chelsea  Hazeemat', '2019-02-04', 'female', 'Nigerian', '', '', 'Ayegbami ', '08137492252', 'olukokunolamilekan@gmail.com', '', '', '2026-02-12', '17', '15', '00015', '', '', '', '', '', 84, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 07:46:48', '2026-02-12 08:46:48', NULL, 'active'),
(127, 'ADINO202605140', 'Ajetunmobi Mariam Olayemi', '$2y$12$qCMFIw7H1PkPhjWF3Xb.b.gXlSESKoOq3lpLY3qduKqVtSlLqHl8O', 'Ajetunmobi Mariam Olayemi', '2019-01-30', 'female', 'Nigerian', '', '', '40, Ajetunmobi  compound, ayepe road', '0811111111', 'ajetanifat05@gmail.com', '', '', '2026-02-12', '16', '13', '00013', '', '', '', '', '', 85, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 07:54:38', '2026-02-12 08:54:38', NULL, 'active'),
(128, 'ADINO202650866', 'Awoniyi Gold Oyin', '$2y$12$F3ZtWnRC0eZKuEf1y6gaNueosNgeOGR2Bpiya7MOK5G31OCzrEzBW', 'Awoniyi Gold Oyin', '2016-06-02', 'female', 'Nigerian', '', '', '2, Adekoya Adewale Ayepe', '08134043182', 'awoniyiajarat@gmail.com', '', '', '2026-02-12', '19', '12', '0004', '', '', '', '', '', 87, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 08:29:05', '2026-02-12 09:29:05', NULL, 'active'),
(129, 'ADINO202615161', 'Adelowo Elizabeth  Dammy', '$2y$12$aWKzfle5x6WqVpGBrwH1oOpGZHTr/4AocpQ0ZnAXQ2V/1lfa4ZJeO', 'Adelowo Elizabeth  Dammy', '2016-03-11', 'female', 'Nigerian', '', '', 'Lalu  delight secondary school ', '08062101648', 'adelowokenny58@gmail.com', '', '', '2026-02-12', '19', '12', '0005', '', '', '', '', '', 86, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 08:33:28', '2026-02-12 09:33:28', NULL, 'active'),
(130, 'ADINO202651338', 'Ubi Bryant Divino ', '$2y$12$7JSXGsecEEEqdgBAEdlS0OiaIEfrrRYqBg6xw.MxS4B5c655PQ.oq', 'Ubi Bryant Divino', '2016-11-29', 'male', 'Nigerian', '', '', 'Teeboy Shakura', '0901752283', 'crosssammy4@gmail.com', '', '', '2026-02-12', '19', '12', '0007', '', '', '', '', '', 82, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 08:38:05', '2026-02-12 09:38:05', NULL, 'active'),
(131, 'ADINO202628758', 'Soboyejo Muhammed Adefolarin', '$2y$12$xFMBxl6OUJIri.EJyPnmHeG0DdoGl8FwljT4CtoSiWWj6SplO5HC.', 'Soboyejo Muhammed Adefolarin', '2016-08-06', 'male', 'Nigerian', '', '', 'Oyemade street off ayepe road', '08062235396', 'soboyejofatimo@gmail.com', '', '', '2026-02-12', '19', '12', '0008', '', '', '', '', '', 83, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 08:41:47', '2026-02-12 09:41:47', NULL, 'active'),
(132, 'ADINO202638334', 'Awolowo  Oluwatomisin  Oreoluwa', '$2y$12$3HcN2B2BbXh9U1XmEmLZ8OlMJogNmQ/hThb1YEsrIge/jskHDh/Ny', 'Awolowo  Oluwatomisin  Oreoluwa', '2018-10-10', 'female', 'Nigerian', '', '', 'Ayepe', '+234 703 525 2373', 'furniturecare01@yahoo.com', '', '', '2026-02-12', '17', '15', '00018', '', '', '', '', '', 80, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 08:55:07', '2026-02-12 09:55:07', NULL, 'active'),
(133, 'ADINO202681189', 'Awolowo  Oluwatimileyin Olumuyiwa', '$2y$12$8c8TU3Ds3amkAV.tu3NT8O9YQ4oxyFbZyXvvD7a0RyUZHAvrOpr6u', 'Awolowo  Oluwatimileyin Olumuyiwa', '2021-02-13', 'male', 'Nigerian', '', '', 'Ayepe', '07035252373', 'furniturecare01@yahoo.com', '', '', '2026-02-12', '15', '17', '0008', '', '', '', '', '', 80, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 08:58:24', '2026-02-12 09:58:24', NULL, 'active'),
(134, 'ADINO202661025', 'Musari Fawaz Adebayo', '$2y$12$xjnbf6WpQr8a/Escr/C9I.ClsDDWC9NexRmeWsau12LjRw8aBDaSa', 'Musari Fawaz Adebayo', '2017-06-21', 'male', 'Nigerian', '', '', '5. Obisesun street ', '08147821590', 'mufaaz222@gmail.com', '', '', '2026-02-12', '16', '13', '00014', '', '', '', '', '', 81, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 09:04:08', '2026-02-12 10:04:08', NULL, 'active'),
(135, 'ADINO202645937', 'Adelowo Joseph  Damife', '$2y$12$ppW1nUn.1B4NEAxiHGyrteHUz2i9ICcczTc0VLnB6AaQnzmFrsegC', 'Adelowo  Joseph  Damife', '2021-02-09', 'male', 'Nigerian', '', '', 'Lalu delight secondary  school', '08022554747', 'adelowokenny58@gmail.com', '', '', '2026-02-12', '11', '8', '00010', '', '', '', '', '', 86, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 09:06:42', '2026-02-12 10:06:42', NULL, 'active'),
(136, 'ADINO202684417', 'Owolabi Christiano Oluwashindara', '$2y$12$8N.N28rmyACXQxRqE5WdX.AxDMB90hnj474cgS4v3NEo2Vxb5ej52', 'Owolabi Christiano Oluwashindara', '2019-05-25', 'male', 'Nigerian', '', '', '13,Lomirin  street  off ayepe  road', '08166747145', 'maboadedoyinabosede@gmail.com', '', '', '2026-02-12', '16', '13', '00015', '', '', '', '', '', 88, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-12 10:51:56', '2026-02-12 11:51:56', NULL, 'active'),
(137, 'ADINO202691022', 'Okuneye  Moriregba Elizabeth ', '$2y$12$YEW9QT38qMOxMT7pPI326.AcdF42iXw01d6Xlml.FY1aFHic/Q68O', 'Okuneye  Moriregba Elizabeth', '2017-04-12', 'female', 'Nigerian', '', '', 'GRA', '07073262262', 'awosanyaflorence1975@gmail.com', '', '', '2026-02-13', '17', '15', '00019', '', '', '', '', '', 89, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-13 06:01:39', '2026-02-13 07:01:39', NULL, 'active'),
(138, 'ADINO202663299', 'Shosanwo Olasukanmi Samad', '$2y$12$oJB8uyIy.dGb9pB9/tkQo.lsMJO7mtsbP.4YrK6Pt/OBifl/.Lhme', 'Shosanwo Olasukanmi Samad', '2015-05-31', 'male', 'Nigerian', '', '', 'Ayepe', '08125906071', 'kafilatabiodun59@gmail.com', '', '', '2026-02-13', '20', '11', '0009', '', '', '', '', '', 90, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-13 06:08:33', '2026-02-13 07:08:33', NULL, 'active'),
(139, 'ADINO202601248', 'Shosanwo Olasubomi Mordiyah', '$2y$12$c9eKTVGo2R0/qQxEOlFgVOgKc0XIdLEoOBJw/Sdxh.8FG5u8zRxXy', 'Shosanwo Olasubomi Mordiyah', '2017-12-19', 'female', 'Nigerian', '', '', 'Ayepe', '08125906071', 'kafilatabiodun59@gmail.com', '', '', '2026-02-13', '17', '15', '00017', '', '', '', '', '', 90, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-13 06:11:41', '2026-02-13 07:11:41', NULL, 'active'),
(140, 'ADINO202684948', 'Musari Faheedat Adesewa', '$2y$12$y7TelD8SoGz2L588kKaSkOCDi7pxSYW8MYvl8peVEuMbEbbk0JNt2', 'Musari Faheedat Adesewa', '2020-07-06', 'female', 'Nigerian', '', '', '5, Obidesun street, Ayepe ', '08147821590', 'mufaaz222@gmail.com', '', '', '2026-02-13', '12', '9', '0009', '', '', '', '', '', 81, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-13 10:26:41', '2026-02-13 11:26:41', NULL, 'active');
INSERT INTO `students` (`id`, `student_id`, `username`, `password`, `full_name`, `dob`, `gender`, `nationality`, `id_number`, `photo`, `address`, `phone`, `email`, `emergency_contact`, `emergency_phone`, `admission_date`, `class`, `section`, `roll_number`, `previous_school`, `previous_grades`, `medical_conditions`, `allergies`, `blood_group`, `parent_id`, `father_name`, `father_occupation`, `father_phone`, `father_email`, `mother_name`, `mother_occupation`, `mother_phone`, `mother_email`, `guardian_name`, `guardian_relation`, `guardian_phone`, `guardian_email`, `guardian_address`, `created_by`, `created_at`, `updated_at`, `deleted_at`, `status`) VALUES
(141, 'ADINO202667005', 'Taiwo Al-ameen Eniola', '$2y$12$WcjyyKwXdtK.XTNDtCPS2uRXQAUuz1./lNNhL9qvWLRrsEkyZRQOm', 'Taiwo Al-ameen  Eniola', '2020-01-28', 'male', 'Nigerian', '', '', 'Ayepe ', '07060600363', 'yusuftaiwoolatunji@gmail.com', '', '', '2026-02-16', '12', '9', '00015', '', '', '', '', '', 91, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-16 13:42:07', '2026-02-16 14:42:07', NULL, 'active'),
(142, 'ADINO202683525', 'Taiwo Aliyah Teniola', '$2y$12$mh0mCgoC6clE.3EAoJSpTuOZ7x9QHJGGt9QuAKars.wIL6NA/H5f2', 'Taiwo Aliyah Teniola', '2021-12-02', 'female', 'Nigerian', '', '', 'Ayepe ', '07060600363', 'yusuftaiwoolatunji@gmail.com', '', '', '2026-02-16', '14', '16', '00017', '', '', '', '', '', 91, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-16 13:44:02', '2026-02-16 14:44:02', NULL, 'active'),
(143, 'ADINO202665675', 'Taiwo Mardiyah Folajomi', '$2y$12$QMmoyXBkmacogBLXZiT46uPjYte/VtGZeTrLukM8yr.S2BgjZYRV6', 'Taiwo Mardiyah Folajomi', '2021-09-04', 'female', 'Nigerian', '', '', 'Ayepe', '08064546200', 'taiwosulaiman95@gmail.com', '', '', '2026-02-16', '15', '17', '00018', '', '', '', '', '', 79, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-16 13:46:24', '2026-02-16 14:46:24', NULL, 'active'),
(144, 'ADINO202649210', 'Adebayo Khalidah Iremide', '$2y$12$7DD.zM/.JKEOfcGU4P/ptO8LIraKPJ8zeXKW1a.RvOo5Z.ErPJmze', 'Adebayo Khalidah Iremide', '2026-02-18', 'female', 'Nigerian', '', '', 'Dalido, ayepe ', '08160594003', 'oyindamolamisturaatunde@gmail.com', '', '', '2026-02-18', '11', '8', '0009', '', '', '', '', '', 92, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-18 07:01:10', '2026-02-18 08:01:10', NULL, 'active'),
(145, 'ADINO202694120', 'Adebayo Kiharah  Ifeoluwakinshi', '$2y$12$nmPb4SpLp82jBvqrmqLlvuAQ6ECFd914Tn/3ykSTpLd25Wyhz9Fna', 'Adebayo Kiharah  Ifeoluwakinshi', '2026-02-18', 'female', 'Nigerian', '', '', 'Dalido, ayepe', '08160594003', 'oyindamolamisturaatunde@gmail.com', '', '', '2026-02-18', '13', '18', '00023', '', '', '', '', '', 92, '', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1020, '2026-02-18 07:03:14', '2026-02-18 08:03:51', NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `student_behavioral_scores`
--

CREATE TABLE `student_behavioral_scores` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `trait_id` int(11) NOT NULL,
  `score` int(11) DEFAULT 0,
  `academic_year` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_groups`
--

CREATE TABLE `student_groups` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `joined_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_trait_comments`
--

CREATE TABLE `student_trait_comments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `affective_trait` text DEFAULT NULL,
  `psychomotor_skill` text DEFAULT NULL,
  `teacher_comment` text DEFAULT NULL,
  `headmaster_comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_trait_comments`
--

INSERT INTO `student_trait_comments` (`id`, `student_id`, `class_id`, `section_id`, `term_id`, `affective_trait`, `psychomotor_skill`, `teacher_comment`, `headmaster_comment`, `created_at`, `updated_at`) VALUES
(1, 24, 16, 13, 4, '{\"Punctuality\":4,\"Regularity\":4,\"Attentiveness\":3,\"Politeness\":0,\"Honesty\":0,\"Neatness\":0,\"Perseverance\":0,\"Self-Control\":0,\"Cooperation\":0,\"Leadership\":0,\"Responsibility\":0,\"Initiative\":0,\"Respect for Property\":0,\"Obedience\":0,\"Courtesy\":0,\"Empathy\":0}', '{\"Handwriting\":0,\"Verbal Expression\":0,\"Practical Skills\":0,\"Artistic Ability\":0,\"Physical Coordination\":0,\"Manual Dexterity\":0,\"Sports Performance\":0,\"Laboratory Skills\":0}', 'GOOOD', 'GOOD', '2026-01-22 03:51:59', '2026-01-22 08:17:56'),
(2, 24, 16, 13, 5, '{\"Punctuality\":4,\"Regularity\":1,\"Attentiveness\":0,\"Politeness\":0,\"Honesty\":0,\"Neatness\":0,\"Perseverance\":0,\"Self-Control\":0,\"Cooperation\":0,\"Leadership\":0,\"Responsibility\":0,\"Initiative\":0,\"Respect for Property\":0,\"Obedience\":0,\"Courtesy\":0,\"Empathy\":0}', '{\"Handwriting\":0,\"Verbal Expression\":0,\"Practical Skills\":0,\"Artistic Ability\":0,\"Physical Coordination\":0,\"Manual Dexterity\":0,\"Sports Performance\":0,\"Laboratory Skills\":0}', '', '', '2026-01-22 06:13:30', '2026-01-22 07:25:19'),
(3, 24, 16, 13, 7, '{\"Punctuality\":2,\"Regularity\":1,\"Attentiveness\":2,\"Politeness\":3,\"Honesty\":1,\"Neatness\":4,\"Perseverance\":4,\"Self-Control\":5,\"Cooperation\":4,\"Leadership\":4,\"Responsibility\":5,\"Initiative\":5,\"Respect for Property\":4,\"Obedience\":5,\"Courtesy\":4,\"Empathy\":0}', '{\"Handwriting\":4,\"Verbal Expression\":4,\"Practical Skills\":5,\"Artistic Ability\":5,\"Physical Coordination\":5,\"Manual Dexterity\":4,\"Sports Performance\":0,\"Laboratory Skills\":5}', 'goos', 'the result nee improvement', '2026-01-22 22:48:43', '2026-01-24 00:42:39'),
(4, 27, 16, 13, 8, '{\"Punctuality\":\"1\",\"Regularity\":\"2\",\"Attentiveness\":\"3\",\"Politeness\":\"0\",\"Honesty\":\"0\",\"Neatness\":\"1\",\"Perseverance\":\"0\",\"Self-Control\":\"0\",\"Cooperation\":\"0\",\"Leadership\":\"0\",\"Responsibility\":\"0\",\"Initiative\":\"0\",\"Respect for Property\":\"0\",\"Obedience\":\"4\",\"Courtesy\":\"0\",\"Empathy\":\"0\"}', '{\"Handwriting\":\"0\",\"Verbal Expression\":\"0\",\"Practical Skills\":\"0\",\"Artistic Ability\":\"0\",\"Physical Coordination\":\"0\",\"Manual Dexterity\":\"0\",\"Sports Performance\":\"0\",\"Laboratory Skills\":\"0\"}', '', '', '2026-01-27 20:57:11', '2026-01-30 19:43:26'),
(5, 27, 16, 13, 7, '{\"Punctuality\":5,\"Regularity\":5,\"Attentiveness\":0,\"Politeness\":0,\"Honesty\":0,\"Neatness\":0,\"Perseverance\":0,\"Self-Control\":0,\"Cooperation\":0,\"Leadership\":0,\"Responsibility\":0,\"Initiative\":0,\"Respect for Property\":0,\"Obedience\":0,\"Courtesy\":0,\"Empathy\":0}', '{\"Handwriting\":0,\"Verbal Expression\":0,\"Practical Skills\":0,\"Artistic Ability\":0,\"Physical Coordination\":0,\"Manual Dexterity\":0,\"Sports Performance\":0,\"Laboratory Skills\":0}', '', '', '2026-01-27 21:58:43', '2026-01-28 03:11:17'),
(6, 48, 15, 17, 9, '{\"Punctuality\":\"4\",\"Regularity\":\"0\",\"Attentiveness\":\"0\",\"Politeness\":\"0\",\"Honesty\":\"0\",\"Neatness\":\"0\",\"Perseverance\":\"0\",\"Self-Control\":\"0\",\"Cooperation\":\"0\",\"Leadership\":\"0\",\"Responsibility\":\"0\",\"Initiative\":\"0\",\"Respect for Property\":\"0\",\"Obedience\":\"0\",\"Courtesy\":\"0\",\"Empathy\":\"0\"}', '{\"Handwriting\":\"5\",\"Verbal Expression\":\"5\",\"Practical Skills\":\"5\",\"Artistic Ability\":\"4\",\"Physical Coordination\":\"4\",\"Manual Dexterity\":\"5\",\"Sports Performance\":\"4\",\"Laboratory Skills\":\"5\"}', 'theaSdbfnydfumfg,mfzfxf', 'jjuuihiililhyfudtsdfhgdh', '2026-02-15 10:18:02', '2026-02-15 10:23:02'),
(7, 80, 14, 16, 8, '{}', '{}', '', '', '2026-02-22 06:10:32', '2026-02-22 06:10:32'),
(8, 32, 20, 11, 8, '{}', '{}', '', '', '2026-02-23 15:55:45', '2026-02-23 15:55:45');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `subject_name` varchar(255) NOT NULL,
  `subject_code` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `subject_name`, `subject_code`, `description`, `class_id`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(37, 'Mathematics', 'MATXXX', '', NULL, 'active', 1004, '2026-02-06 12:17:36', '2026-02-06 12:17:36'),
(38, 'Handwriting', 'HANXXX', '', NULL, 'active', 1004, '2026-02-06 12:17:54', '2026-02-06 12:17:54'),
(39, 'Physical and Health Education', 'PAHEXX', '', NULL, 'active', 1004, '2026-02-06 12:18:15', '2026-02-06 12:18:15'),
(40, 'Creative and Cultural Arts', 'CACAXX', '', NULL, 'active', 1004, '2026-02-06 12:18:52', '2026-02-06 12:18:52'),
(41, 'Basic Science', 'BSAXXX', '', NULL, 'active', 1004, '2026-02-06 12:19:04', '2026-02-06 12:19:04'),
(42, 'Computer Science', 'CSOXXX', '', NULL, 'active', 1004, '2026-02-06 12:19:15', '2026-02-06 12:19:15'),
(43, 'Yoruba Language', 'YLOXXX', '', NULL, 'active', 1004, '2026-02-06 12:19:38', '2026-02-06 12:19:38'),
(44, 'Pre-Vocational Studies (PVS)', 'PS(XXX', '', NULL, 'active', 1004, '2026-02-06 12:20:24', '2026-02-06 12:20:24'),
(45, 'Nigeria History', 'NHIXXX', '', NULL, 'active', 1004, '2026-02-06 12:20:42', '2026-02-06 12:20:42'),
(46, 'Christian Religion Knowledge', 'CRKXXX', '', NULL, 'active', 1004, '2026-02-06 12:21:02', '2026-02-06 12:21:02'),
(47, 'Quantitative Reasoning', 'QRUXXX', '', NULL, 'active', 1004, '2026-02-06 12:21:19', '2026-02-06 12:21:19'),
(48, 'English Language', 'ELNXXX', '', NULL, 'active', 1004, '2026-02-06 12:21:36', '2026-02-06 12:21:36'),
(49, 'Verbal Reasoning', 'VREXXX', '', NULL, 'active', 1004, '2026-02-06 12:21:49', '2026-02-06 12:21:49'),
(50, 'Social Norms', 'SNOXXX', '', NULL, 'active', 1004, '2026-02-06 12:22:44', '2026-02-06 12:22:44'),
(51, 'Literacy', 'LITXXX', '', NULL, 'active', 1004, '2026-02-06 12:22:49', '2026-02-06 12:22:49'),
(52, 'Health Habits', 'HHEXXX', '', NULL, 'active', 1004, '2026-02-06 12:23:20', '2026-02-06 12:23:20'),
(53, 'Drawing', 'DRAXXX', '', NULL, 'active', 1004, '2026-02-06 12:23:35', '2026-02-06 12:23:35'),
(54, 'Nursery Basic Science', 'NBSXXX', '', NULL, 'active', 1004, '2026-02-06 12:23:47', '2026-02-06 12:23:47'),
(55, 'Numeracy', 'NUMXXX', '', NULL, 'active', 1004, '2026-02-06 12:23:59', '2026-02-06 12:23:59'),
(56, 'Practical Life', 'PLRXXX', '', NULL, 'active', 1004, '2026-02-06 12:24:30', '2026-02-06 12:24:30'),
(57, 'Sensorial', 'SENXXX', '', NULL, 'active', 1004, '2026-02-06 12:24:39', '2026-02-06 12:24:39'),
(58, 'Rhymes', 'RHYXXX', '', NULL, 'active', 1004, '2026-02-06 12:24:47', '2026-02-06 12:24:47'),
(59, 'Health and Safety', 'HASXXX', '', NULL, 'active', 1004, '2026-02-06 12:25:09', '2026-02-06 12:25:09'),
(60, 'Discovery', 'DISXXX', '', NULL, 'active', 1004, '2026-02-06 12:25:16', '2026-02-06 12:25:16'),
(61, 'Social Studies', 'SSOXXX', '', NULL, 'active', 1004, '2026-02-06 12:26:47', '2026-02-06 12:26:47'),
(62, 'Coding', 'CODXXX', '', NULL, 'active', 1004, '2026-02-06 12:27:23', '2026-02-06 12:27:23'),
(63, 'Music', 'MUSXXX', '', NULL, 'active', 1015, '2026-02-08 12:26:27', '2026-02-08 12:26:27'),
(64, 'Moral Habit', 'MHOXXX', '', NULL, 'active', 8, '2026-02-22 04:55:53', '2026-02-22 04:55:53'),
(65, 'Science', 'SCIXXX', '', NULL, 'active', 8, '2026-02-22 04:56:06', '2026-02-22 04:56:06'),
(66, 'Information and communication  technology', 'IACTXX', '', NULL, 'active', 8, '2026-02-22 05:04:54', '2026-02-22 05:04:54'),
(67, 'Shapes and Colour', 'SACXXX', '', NULL, 'active', 8, '2026-02-22 05:05:30', '2026-02-22 05:05:30'),
(68, 'History', 'HISXXX', '', NULL, 'active', 8, '2026-02-22 17:25:08', '2026-02-22 17:25:08');

-- --------------------------------------------------------

--
-- Table structure for table `subject_teachers`
--

CREATE TABLE `subject_teachers` (
  `id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `assigned_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teacher_assignments`
--

CREATE TABLE `teacher_assignments` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teacher_attendance`
--

CREATE TABLE `teacher_attendance` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent','late','half_day','leave') NOT NULL DEFAULT 'present',
  `recorded_by` int(11) NOT NULL,
  `recorded_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacher_attendance`
--

INSERT INTO `teacher_attendance` (`id`, `teacher_id`, `attendance_date`, `status`, `recorded_by`, `recorded_at`) VALUES
(399, 1007, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(400, 1010, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(401, 1014, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(402, 1012, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(403, 1009, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(404, 1005, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(405, 1013, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(406, 1008, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(407, 1006, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(408, 1011, '2026-01-25', 'present', 8, '2026-01-25 02:43:31'),
(409, 1007, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(410, 1010, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(411, 1017, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(412, 1014, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(413, 1019, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(414, 1016, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(415, 1012, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(416, 1009, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(417, 1005, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(418, 1013, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(419, 1018, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(420, 1008, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(421, 1006, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(422, 1011, '2026-02-05', 'present', 8, '2026-02-05 07:47:17'),
(423, 1007, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(424, 1010, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(425, 1017, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(426, 1014, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(427, 1019, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(428, 1016, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(429, 1012, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(430, 1009, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(431, 1005, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(432, 1013, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(433, 1018, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(434, 1008, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(435, 1006, '2026-02-06', 'present', 8, '2026-02-06 12:40:46'),
(436, 1011, '2026-02-06', 'present', 8, '2026-02-06 12:40:46');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_classes`
--

CREATE TABLE `teacher_classes` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teacher_sections`
--

CREATE TABLE `teacher_sections` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terms`
--

CREATE TABLE `terms` (
  `id` int(11) NOT NULL,
  `term_name` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `term_order` int(11) DEFAULT 1,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `terms`
--

INSERT INTO `terms` (`id`, `term_name`, `start_date`, `end_date`, `academic_year`, `term_order`, `status`, `created_at`) VALUES
(8, 'First Term', '2025-09-15', '2025-12-12', '2025/2026', 1, 'inactive', '2026-01-25 02:09:24'),
(9, 'Second Term', '2026-01-15', '2026-04-01', '2025/2026', 2, 'active', '2026-02-06 12:13:35');

-- --------------------------------------------------------

--
-- Table structure for table `time_slots`
--

CREATE TABLE `time_slots` (
  `id` int(11) NOT NULL,
  `period_name` varchar(100) DEFAULT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `time_slots`
--

INSERT INTO `time_slots` (`id`, `period_name`, `start_time`, `end_time`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(5, 'FirstTERM', '13:56:00', '04:56:00', 'inactive', 8, '2026-01-17 12:56:47', '2026-01-21 06:33:19'),
(6, 'first period', '08:45:00', '09:30:00', 'inactive', 8, '2026-01-21 06:33:59', '2026-02-06 12:28:42');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `teacher_id` varchar(50) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subjects` text DEFAULT NULL,
  `grades` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `email` varchar(100) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('teacher','admin','super_admin') DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `school` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password_updated_at` datetime DEFAULT NULL,
  `profile_completion` int(11) DEFAULT 0,
  `updated_by` date NOT NULL DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp(),
  `dob` date DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  `id_number` varchar(100) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `emergency_contact` varchar(100) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `highest_degree` varchar(100) DEFAULT NULL,
  `university` varchar(150) DEFAULT NULL,
  `graduation_year` year(4) DEFAULT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `certifications` text DEFAULT NULL,
  `experience` text DEFAULT NULL,
  `previous_school` varchar(150) DEFAULT NULL,
  `availability_date` date DEFAULT NULL,
  `salary_expectation` decimal(10,2) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `languages` text DEFAULT NULL,
  `references_info` text DEFAULT NULL,
  `registration_date` datetime DEFAULT NULL,
  `bank_account` varchar(100) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `medical_conditions` text DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `deleted_at` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `teacher_id`, `full_name`, `phone`, `subjects`, `grades`, `hire_date`, `salary`, `status`, `email`, `username`, `password`, `role`, `created_by`, `school`, `image`, `created_at`, `password_updated_at`, `profile_completion`, `updated_by`, `updated_at`, `dob`, `gender`, `nationality`, `id_number`, `photo`, `address`, `emergency_contact`, `emergency_phone`, `highest_degree`, `university`, `graduation_year`, `specialization`, `certifications`, `experience`, `previous_school`, `availability_date`, `salary_expectation`, `skills`, `languages`, `references_info`, `registration_date`, `bank_account`, `bank_name`, `medical_conditions`, `allergies`, `blood_group`, `deleted_at`) VALUES
(8, 'Seun seyi', NULL, 'Seun seyi', NULL, NULL, NULL, NULL, NULL, 'active', 'holuwaseunisrael@gmail.com', NULL, '$2y$12$jBhP/2GDGdXIlHrgTy0VWehX5/WgevvCnNn46rqxTFwWi124RsUsW', 'admin', NULL, 'Adinoheight', '../uploads/profile_8_1755973605.png', '2025-08-22 16:00:29', '2026-01-17 08:17:08', 0, '2025-08-26', '2025-09-05', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-15'),
(99, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active', 'system@adinoheightschool.com', 'system', 'password_hash_here', 'admin', NULL, NULL, NULL, '2026-02-20 21:40:22', NULL, 0, '2026-02-20', '2026-02-20', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-20'),
(1004, 'adeboyenurein14', NULL, 'adeboyenurein', NULL, NULL, NULL, NULL, NULL, 'active', 'adeboyenurein14@gmail.com', 'adeboyenurein14@gmail.com', '$2y$12$i3.TjmhQJc0wh/aacbuE4.dcTqbjnE7wuKiRB.feTj7J82dAs07Kq', 'admin', 8, NULL, NULL, '2026-01-17 21:10:35', '2026-01-17 22:10:35', 0, '2026-01-17', '2026-01-17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-17'),
(1005, '', 'TCH20267788', 'Okunuga Oyinkansola', '08168381872', '', NULL, '2026-01-17', 35000.00, 'active', 'mariam149@gmail.com', 'Okunuga', '$2y$12$3Je2mGy6cbq1qNTMuEJrr.qUkxEEewq92P7zwUhcIuMFSTFFxRnz.', 'teacher', 0, NULL, NULL, '2026-01-17 22:22:21', NULL, 0, '0000-00-00', '2026-01-28', '2000-02-09', 'Female', 'Nigerian', NULL, NULL, 'Topmost street, off Aiyepe Road  Sagamu.', 'Jimoh Adewale', '08108160891', 'BSC', 'Olabisi Onabanjo university, Ago-Iwoye', '2024', '', '', '0', '', NULL, NULL, '', '', '', '2026-01-17 23:22:21', '8168381872', 'OPAY', '', '', '', '2026-01-17'),
(1006, '', 'TCH20267045', 'Yusuf  Titilayo', '08025871211', '', NULL, '2026-01-18', 50000.00, 'active', 'tty.donah@gmail.com', 'Titilayo', '$2y$12$QVlDfnvJDbzyR4a8DNCvIO.ICO0tqrs5hINL3V4aHirUbQ2xN0TP2', 'teacher', 0, NULL, NULL, '2026-01-18 19:09:48', NULL, 0, '0000-00-00', '2026-01-28', '1991-11-09', 'Female', 'Nigerian', NULL, NULL, 'GRA,Sagamu', '', '', 'B.A/Ed', 'University of Lagos', '2016', '', '', '0', '', NULL, NULL, '', '', '', '2026-01-18 20:09:48', '2031311667', 'Kuda', '', '', 'O+', '2026-01-18'),
(1007, '', 'TCH20268799', 'Abdullateef Lateefat', '08143508756', '', NULL, '2025-10-16', 30000.00, 'active', 'a.lateefat561@gmail.com', 'Lateefat', '$2y$12$iEE7VeU8m0Am9WPPrD0qhOh/QXMYsydp2cdl3gr72SxzGtslQPPq.', 'teacher', 0, NULL, NULL, '2026-01-18 19:15:05', NULL, 0, '0000-00-00', '2026-01-28', '2002-07-23', 'Female', 'Nigerian', NULL, NULL, 'Akeredolu, Aiyegbami sagamu.', 'Abdullateef Ahmad', '08032895883', 'BSC', 'Kwara State University, Malete.', '2021', '', '', '0', '', NULL, NULL, '', '', '', '2026-01-18 20:15:05', '7080458010', 'FCMB', '', '', 'O+', '2026-01-18'),
(1008, '', 'TCH20268598', 'Samuel Tosin omoseeke', '07013016049', '', NULL, '2025-08-16', 30000.00, 'active', 'tosianotemmy@gmail.com', 'Tosin', '$2y$12$Q.JEvmNkq52iq4z7DBElyu8nq3qGpGQHmgpcEOyemm.OvSVfwt3WC', 'teacher', 0, NULL, NULL, '2026-01-18 19:23:18', NULL, 0, '0000-00-00', '2026-01-28', '1998-07-28', 'Female', 'Nigerian', '', '1768782459_696d7a7b0777f.jpg', 'No 1, Aiyegbami street sagamu', '', '', 'SSCE', 'Montessori Training.', '2025', '', '', '10', '', NULL, NULL, '', '', '', '2026-01-18 20:23:18', '08149970700', 'OPAY', '', '', 'O+', '2026-01-18'),
(1010, '', 'TCH20267183', 'Abiodun Olabisi Oluwaseun', '07056452852', '', NULL, '2026-01-18', 35000.00, 'active', 'adunoluwaseun263@gmail.com', 'Oluwaseun', '$2y$12$KvnOnZvm4474yDCoII0sjuehEK6nknxVDFdg5Q2SCn9e0wq2KLNdm', 'teacher', 0, NULL, NULL, '2026-01-18 19:57:26', NULL, 0, '0000-00-00', '2026-01-28', '1989-12-21', 'Female', 'Nigerian', NULL, '1768766314_696d3b6aef9d9.jpg', 'No1 Idera aiyegbami ijokun sagamu Ogunstate.', '', '', 'NCE', 'Tai Solarin College of Education.', '2017', '', '', '17', '', NULL, NULL, '', '', '', '2026-01-18 20:57:26', '7056452852', 'OPAY', '', '', 'O+', '2026-01-18'),
(1011, '', 'TCH20262845', 'Yusuf Omotola Abiola', '07017325334', '', NULL, '2026-01-19', 35000.00, 'active', 'ogunkoyaomotola4@gmail.com', 'Abiola', '$2y$12$xyIBhHzylmfe5FZQUTz6NOASJ8OtJeDeMqZ18fyt5DmIR3jKUlWg2', 'teacher', 0, NULL, NULL, '2026-01-19 00:25:30', NULL, 0, '0000-00-00', '2026-01-28', '1988-02-15', 'Female', 'Nigerian', NULL, '1768782518_696d7ab686776.jpg', 'Orelesi Street Ayepe Road Sagamu.', '', '', 'NCE', 'Federal College of Education Osiele, Abeokuta.', '2016', '', '', '18', '', NULL, NULL, '', '', '', '2026-01-19 01:25:30', '0036606684', 'FCMB', '', '', 'O+', '2026-01-19'),
(1012, '', 'TCH20260028', 'Odusanya Deborah oluwanifemi', '07915294542', '', NULL, '2025-01-19', 25000.00, 'active', 'oluwanifemiodusanya6@gmail.com', 'oluwanifemi', '$2y$12$inIdRj.BQF/HO17IBf9pkOv1XBvYuzOZgUc2sdcVFEfBXYoxa6LaK', 'teacher', 0, NULL, NULL, '2026-01-19 01:10:33', NULL, 0, '0000-00-00', '2026-01-28', '2006-02-08', 'Female', 'Nigerian', NULL, '1768785032_696d8488af390.jpg', '28 ovaiweh Street off Ayepe road Sagamu', 'Mrs Ogunlaru', '08167032045', 'SSCE', 'NONE', '2025', '', '', '2', '', NULL, NULL, '', '', '', '2026-01-19 02:10:33', '7015294542', 'OPAY', '', '', 'O+', '2026-01-19'),
(1013, '', 'TCH20266372', 'Olaitan Oreoluwa Esther', '07088517348', '', NULL, '2025-01-19', 25000.00, 'active', 'olaitanoreoluwa62@gmail.com', 'Esther', '$2y$12$H0LkQ9E.uHbxPeAa3Wq4Kukwj6CaWKA.KLZooxyYS0QR0cDypn8K2', 'teacher', 0, NULL, NULL, '2026-01-19 01:18:30', NULL, 0, '0000-00-00', '2026-01-28', '2026-01-28', 'Female', 'Nigerian', NULL, '1768785510_696d866682b43.jpeg', '28,Festus Oviaweh, Street, Sagamu, Ogun State', 'Ogunlaru Idowu Afolashade', '08167032045', 'SSCE', 'NONE', '2024', '', '', '1', '', NULL, NULL, '', '', '', '2026-01-19 02:18:30', '7088517348', 'OPAY', '', '', 'O+', '2026-01-19'),
(1014, '', 'TCH20267022', 'Awoyomi Elizabeth  Imoleayo', '08120407948', '', NULL, '2026-01-19', 35000.00, 'active', 'elizabethimoleayo798@gmail.com', 'Imoleayo', '$2y$12$Y5uD914thn5G9BJS4ipkwOXZ008zXhWrUKz7O3m9f5BsWUHbdY2p2', 'teacher', 0, NULL, NULL, '2026-01-19 01:25:17', NULL, 0, '0000-00-00', '2026-01-28', '1988-06-03', 'Female', 'Nigerian', NULL, '1768785917_696d87fda8407.jpg', 'Aiyegbami Street Sagamu Ogun', '', '', 'OND', 'Abraham Adesanya Polythenic', '2013', '', '', '0', '', NULL, NULL, '', '', '', '2026-01-19 02:25:17', '0142630863', 'UNION', '', '', 'O+', '2026-01-19'),
(1015, 'modupeaigbekan', NULL, 'Modupe Aigbekan', NULL, NULL, NULL, NULL, NULL, 'active', 'modupeaigbekan@gmail.com', 'modupeaigbekan@gmail.com', '$2y$12$z5ti/GVqGHOAFGhuocLKyeTHGAzOyTpZXFtxhkL3B34unHc6a5L5C', 'admin', 0, NULL, NULL, '2026-01-20 04:52:44', '2026-01-20 05:52:44', 0, '2026-01-20', '2026-01-20', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-20'),
(1016, '', 'TCH20267268', 'Nnaka Favour', '08101509067', 'active', NULL, '2026-01-28', 35000.00, 'active', 'nzubechifervie29@gmail.com', 'Fervie', '$2y$12$H6/4F1Za.znZYMuap1/FH.ykLh4VBSWsXzff4UFlmFNAPPRQlUkEG', 'teacher', 0, NULL, NULL, '2026-01-28 12:13:46', NULL, 0, '2026-01-28', '2026-01-28', '2000-04-29', 'Female', 'Nigeria', NULL, NULL, 'No 60B kamiyo street Aiyegbami', 'Blessing Nwobodo', '08162197666', 'HND', 'Institute of management and technology', '2020', 'Microbiology', '', '4', 'Christ chosen secondary school', NULL, NULL, '', '', '', '2026-01-28 13:13:46', '', '', '', '', '', '2026-01-28'),
(1017, '', 'TCH20262847', 'ADEBISI PRAISE', '09047016114', 'active', NULL, '2026-01-13', 30000.00, 'active', 'praiseadeola0221@gmail.com', 'Praise', '$2y$12$ihYoYqpAia96BQckHV/jq.DwJWrY2l3HUCgUSzpuAQhmFFBHdwWDa', 'teacher', 0, NULL, NULL, '2026-01-28 12:58:33', NULL, 0, '2026-01-28', '2026-01-28', '2005-02-21', 'Female', 'Nigearian', NULL, NULL, '24,Bisuga Street,Ayepe Road', 'Mrs Oyesoji', '09132314148', 'Abraham Adesanya Polytechnic', '', '0000', 'Science Laboratory', '', '2', 'Royal Diadem', NULL, NULL, '', '', '', '2026-01-28 13:58:33', '9047016114', 'OPAY', 'NIL', 'NIL', 'O+', '2026-01-28'),
(1018, '', 'TCH20261766', 'Oyemade Shola Omolabake', '08139333429', 'active', NULL, '2026-01-28', 45000.00, 'active', 'sholaoyemade08@gmail.com', 'omolabake', '$2y$12$JCnF3qy5kmn11G0YBi3ezeOJCHsW0e1Zo7CVVr3FaP/5wZlpt5mn2', 'teacher', 0, NULL, NULL, '2026-01-28 13:13:55', NULL, 0, '2026-01-28', '2026-01-28', '1999-08-03', 'Female', 'Nigearian', NULL, NULL, '12, Bishuga street, off Ayepe road,sagamu', 'Mr Akingbade', '09032580613', 'B.Sc', 'University of Abuja', '0000', 'Economics', '', '1', 'Ajibade Group of School', NULL, NULL, '', '', '', '2026-01-28 14:13:55', '7009955011', 'FCMB', 'Nil', 'Nil', 'O+', '2026-01-28'),
(1019, '', 'TCH20265299', 'Kasali Ganiyat', '08036076167', 'active', NULL, '2026-01-28', 40000.00, 'active', 'haryourmidey3030@gmail.com', 'haryourmii', '$2y$12$FSzV/iwxJlBHgMgBVA4hb.bi9H0sPaqkfCe3XqzIDnFDdpEbslfFC', 'teacher', 0, NULL, NULL, '2026-01-28 14:04:43', NULL, 0, '2026-01-28', '2026-01-28', '1989-06-27', 'Female', 'Nigearian', NULL, NULL, '9, Ogunsola Street, Ayegbami, Eyingbeti, Sagamu, Ogun State', 'Mr Kasali Isiaka', '08025996600', 'H.N.D', 'Moshood Abiola Polytechnique', '0000', 'Micro Biology', '', '8', 'Ayodele Nursery And Primary Schools', NULL, NULL, '', '', '', '2026-01-28 15:04:43', '8036076167', 'OPAY', '', 'NIL', 'A+', '2026-01-28'),
(1020, 'Titi', NULL, 'Mrs titi', NULL, NULL, NULL, NULL, NULL, 'active', 'admin@gmail.com', 'admin@gmail.com', '$2y$12$bXqQKTdZbXwngK/vFQmR9.KA1ZeiV/ZvPVeVUVexy9N99pN4fupCe', 'admin', 0, NULL, NULL, '2026-01-30 12:29:22', '2026-01-30 13:29:22', 0, '2026-01-30', '2026-01-30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-30'),
(1021, 'Admin2', NULL, 'Admin2', NULL, NULL, NULL, NULL, NULL, 'active', 'admin2@gmail.com', 'admin2@gmail.com', '$2y$12$iA2zTNUJ5aI566.oHwQGkORFC11nWXLgX13.BLz7twaxsT3N20ncy', 'admin', 0, NULL, NULL, '2026-01-30 12:31:13', '2026-01-30 13:31:13', 0, '2026-01-30', '2026-01-30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-30'),
(1023, '', 'TCH20265557', 'Ogunnowo Blessing eniola', '08138004999', 'active', NULL, '2026-02-10', 17000.00, 'active', 'bles434142@gmail.com', 'bles434142@gmail.com', '$2y$12$K7Zia3ySHJKF8eAYUSqx9uy/jhTpQ/C7vh8Qp/dSlpZL55Spo.8bu', 'teacher', 0, NULL, NULL, '2026-02-10 10:11:18', NULL, 0, '2026-02-10', '2026-02-10', '2006-12-29', 'Female', 'Nigearian', NULL, NULL, '4, Awoshile street, off Ayepe road, Sagamu', 'Mrs Ogunowo Ganiyat', '08165052020', '', '', '0000', '', '', '2', '', NULL, NULL, '', '', '', '2026-02-10 11:11:18', '8126320990', 'OPAY', '', '', '', '2026-02-10');

-- --------------------------------------------------------

--
-- Table structure for table `users_backup`
--

CREATE TABLE `users_backup` (
  `id` int(11) NOT NULL DEFAULT 0,
  `name` varchar(100) NOT NULL,
  `teacher_id` varchar(50) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subjects` text DEFAULT NULL,
  `grades` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','super_admin') NOT NULL,
  `school` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password_updated_at` datetime DEFAULT NULL,
  `profile_completion` int(11) DEFAULT 0,
  `updated_by` date NOT NULL DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users_backup`
--

INSERT INTO `users_backup` (`id`, `name`, `teacher_id`, `full_name`, `phone`, `subjects`, `grades`, `hire_date`, `salary`, `status`, `email`, `password`, `role`, `school`, `image`, `created_at`, `password_updated_at`, `profile_completion`, `updated_by`, `updated_at`) VALUES
(8, 'Seun seyi', NULL, 'Seun seyi', NULL, NULL, NULL, NULL, NULL, 'active', 'holuwaseunisrael@gmail.com', '$2y$10$c60qmvKJPo1d7r8Br/jlmOcEGeOQsN25VZ17WPLCZ1WePL9qE1nQW', 'admin', 'Adinoheight well', '../uploads/profile_8_1755973605.png', '2025-08-22 16:00:29', '2025-08-23 19:27:54', 0, '2025-08-26', '2025-09-05'),
(22, '', 'TCH20251004', 'Olorode Micheal nike', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'holuuwaseunisraelo@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(23, '', 'TCH20258514', 'Olorode Micheal', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'oloyrodemicheal2274@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(24, '', 'TCH20251708', 'Olorode Micheal', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'olourodemicheal2274@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(25, '', 'TCH20257593', 'Olorode Micheal', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'oluorodemicheal2274@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(26, '', 'TCH20252610', 'Olorode Micheal', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'oylorodemicheal2274@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(27, '', 'TCH20258708', 'Olorode Micheal', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'oloriodemicheal2274@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(28, '', 'TCH20256263', 'Olorode Micheal', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'houuluwaseunisrael@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(29, '', 'TCH20256280', 'Olorode Micheal', '09028622243', 'engli', 'grde-10-12', '2025-08-29', 0.00, 'active', 'houluwaseunisrael@gmail.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(30, '', 'TCH20257527', 'John Doe', '08012345678', 'Mathematics', 'JSS1–SS3', '2025-08-29', 0.00, 'active', 'johndoe@email.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(31, '', 'TCH20251801', 'Ahmed Bello', '08123456789', 'Physics, Science', 'JSS2–SS3', '2025-08-29', 0.00, 'active', 'ahmedbello@email.com', '', '', NULL, NULL, '2025-08-25 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(32, '', 'TCH20252382', 'funmi', '09028622243', '', '', '2025-07-29', 4500.00, 'active', 'olo6rodemich6eal@gmail.com', '$2y$10$OEwfOMD5mMzgBP7S5NkHTOIjDpRR/EgB9tMDLIL2HMTg0gA4Ix98e', '', NULL, NULL, '2025-08-28 23:00:00', NULL, 0, '2025-09-01', '2025-09-05'),
(37, 'holuwaseunisraetl@gmail.com', 'TCH20252333', 'Seun seyi', '09028622243', '', '', '2025-09-13', 45000.00, 'active', 'olorodemicheal@gmail.com', '$2y$10$KWIXWCdR62AEeuTrckFocOuW3viai3bF5G26Gl43t6EMkn5hvvtSa', '', '', '../uploads/teachers/1757074487_student-school-id-card-design-template-33f6c7e26778652f0eaba965df0bc983_screen.jpg', '2025-09-05 12:14:47', '2025-09-05 13:14:47', 0, '0000-00-00', '2025-09-05');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `assignments_ibfk_1` (`teacher_id`),
  ADD KEY `idx_assignments_term_year` (`term_id`,`academic_year`);

--
-- Indexes for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`student_id`,`attendance_date`),
  ADD UNIQUE KEY `uk_attendance_unique` (`student_id`,`class_id`,`section_id`,`term_id`,`attendance_date`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_student_date` (`student_id`,`attendance_date`),
  ADD KEY `idx_attendance_term` (`term_id`);

--
-- Indexes for table `behavioral_traits`
--
ALTER TABLE `behavioral_traits`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blog_categories`
--
ALTER TABLE `blog_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_parent` (`parent_id`),
  ADD KEY `idx_sort` (`sort_order`);

--
-- Indexes for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_featured` (`featured`),
  ADD KEY `idx_published` (`published_at`);

--
-- Indexes for table `cctv_cameras`
--
ALTER TABLE `cctv_cameras`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_teacher_id` (`class_teacher_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `time_slot_id` (`time_slot_id`),
  ADD KEY `fk_term_id` (`term_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `exam_results`
--
ALTER TABLE `exam_results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_score_record` (`student_id`,`term_id`,`subject_id`,`class_id`,`section_id`),
  ADD KEY `term_id` (`term_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `fee_structure`
--
ALTER TABLE `fee_structure`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `groups`
--
ALTER TABLE `groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `leave_type_id` (`leave_type_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `type_code` (`type_code`);

--
-- Indexes for table `lesson_notes`
--
ALTER TABLE `lesson_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `date_taught` (`date_taught`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `notice_views`
--
ALTER TABLE `notice_views`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notice_id` (`notice_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`user_type`),
  ADD KEY `is_read` (`is_read`);

--
-- Indexes for table `offline_attendance`
--
ALTER TABLE `offline_attendance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `parents`
--
ALTER TABLE `parents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `parent_notifications`
--
ALTER TABLE `parent_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent_read` (`parent_id`,`is_read`);

--
-- Indexes for table `parent_students`
--
ALTER TABLE `parent_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_id` (`invoice_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `push_notification_logs`
--
ALTER TABLE `push_notification_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent_id` (`parent_id`),
  ADD KEY `idx_sent_at` (`sent_at`);

--
-- Indexes for table `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Indexes for table `qr_attendance_tokens`
--
ALTER TABLE `qr_attendance_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `fk_qr_class` (`class_id`),
  ADD KEY `fk_qr_section` (`section_id`),
  ADD KEY `fk_qr_tokens_term` (`term_id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `term_id` (`term_id`);

--
-- Indexes for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`),
  ADD KEY `option_id` (`option_id`),
  ADD KEY `quiz_answers_ibfk_1` (`result_id`);

--
-- Indexes for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `quiz_question_options`
--
ALTER TABLE `quiz_question_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `quiz_results`
--
ALTER TABLE `quiz_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `realtime_events`
--
ALTER TABLE `realtime_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent_id` (`parent_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `result_comments`
--
ALTER TABLE `result_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `term_id` (`term_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `school_info`
--
ALTER TABLE `school_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `school_settings`
--
ALTER TABLE `school_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `section_teacher_id` (`section_teacher_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_parent_id` (`parent_id`);

--
-- Indexes for table `student_behavioral_scores`
--
ALTER TABLE `student_behavioral_scores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_score` (`student_id`,`class_id`,`section_id`,`term_id`,`trait_id`),
  ADD KEY `trait_id` (`trait_id`);

--
-- Indexes for table `student_groups`
--
ALTER TABLE `student_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_membership` (`student_id`,`group_id`),
  ADD KEY `group_id` (`group_id`);

--
-- Indexes for table `student_trait_comments`
--
ALTER TABLE `student_trait_comments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_traits` (`student_id`,`class_id`,`section_id`,`term_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subject_code` (`subject_code`),
  ADD UNIQUE KEY `subject_code_unique` (`subject_code`),
  ADD UNIQUE KEY `subject_code_2` (`subject_code`),
  ADD UNIQUE KEY `idx_subject_code_unique` (`subject_code`);

--
-- Indexes for table `subject_teachers`
--
ALTER TABLE `subject_teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_assignment` (`subject_id`,`teacher_id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `teacher_assignments`
--
ALTER TABLE `teacher_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `teacher_attendance`
--
ALTER TABLE `teacher_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `teacher_date` (`teacher_id`,`attendance_date`),
  ADD KEY `attendance_date` (`attendance_date`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `teacher_classes`
--
ALTER TABLE `teacher_classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `teacher_sections`
--
ALTER TABLE `teacher_sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `terms`
--
ALTER TABLE `terms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `time_slots`
--
ALTER TABLE `time_slots`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=485;

--
-- AUTO_INCREMENT for table `behavioral_traits`
--
ALTER TABLE `behavioral_traits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `blog_categories`
--
ALTER TABLE `blog_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `blog_posts`
--
ALTER TABLE `blog_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `cctv_cameras`
--
ALTER TABLE `cctv_cameras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `class_schedules`
--
ALTER TABLE `class_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=898;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `exam_results`
--
ALTER TABLE `exam_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=195;

--
-- AUTO_INCREMENT for table `fee_structure`
--
ALTER TABLE `fee_structure`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `groups`
--
ALTER TABLE `groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `leave_applications`
--
ALTER TABLE `leave_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `leave_types`
--
ALTER TABLE `leave_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `lesson_notes`
--
ALTER TABLE `lesson_notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notice_views`
--
ALTER TABLE `notice_views`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `offline_attendance`
--
ALTER TABLE `offline_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `parents`
--
ALTER TABLE `parents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `parent_notifications`
--
ALTER TABLE `parent_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `parent_students`
--
ALTER TABLE `parent_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `push_notification_logs`
--
ALTER TABLE `push_notification_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qr_attendance_tokens`
--
ALTER TABLE `qr_attendance_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=181;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `quiz_question_options`
--
ALTER TABLE `quiz_question_options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=152;

--
-- AUTO_INCREMENT for table `quiz_results`
--
ALTER TABLE `quiz_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `realtime_events`
--
ALTER TABLE `realtime_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `result_comments`
--
ALTER TABLE `result_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_info`
--
ALTER TABLE `school_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `school_settings`
--
ALTER TABLE `school_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=146;

--
-- AUTO_INCREMENT for table `student_behavioral_scores`
--
ALTER TABLE `student_behavioral_scores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_groups`
--
ALTER TABLE `student_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_trait_comments`
--
ALTER TABLE `student_trait_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `subject_teachers`
--
ALTER TABLE `subject_teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=503;

--
-- AUTO_INCREMENT for table `teacher_assignments`
--
ALTER TABLE `teacher_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teacher_attendance`
--
ALTER TABLE `teacher_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=437;

--
-- AUTO_INCREMENT for table `teacher_classes`
--
ALTER TABLE `teacher_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teacher_sections`
--
ALTER TABLE `teacher_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terms`
--
ALTER TABLE `terms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `time_slots`
--
ALTER TABLE `time_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1024;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_4` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assignment_term` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD CONSTRAINT `assignment_submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignment_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`),
  ADD CONSTRAINT `attendance_ibfk_4` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_attendance_term` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`);

--
-- Constraints for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD CONSTRAINT `blog_posts_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`);

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`class_teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `classes_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD CONSTRAINT `class_schedules_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `class_schedules_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`),
  ADD CONSTRAINT `class_schedules_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`),
  ADD CONSTRAINT `class_schedules_ibfk_6` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slots` (`id`),
  ADD CONSTRAINT `fk_class_schedules_term` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_term_id` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`),
  ADD CONSTRAINT `exams_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `exam_results`
--
ALTER TABLE `exam_results`
  ADD CONSTRAINT `exam_results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `exam_results_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`),
  ADD CONSTRAINT `exam_results_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`),
  ADD CONSTRAINT `exam_results_ibfk_4` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `exam_results_ibfk_5` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`),
  ADD CONSTRAINT `exam_results_ibfk_6` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD CONSTRAINT `leave_applications_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `leave_applications_ibfk_2` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`),
  ADD CONSTRAINT `leave_applications_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `lesson_notes`
--
ALTER TABLE `lesson_notes`
  ADD CONSTRAINT `lesson_notes_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lesson_notes_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lesson_notes_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lesson_notes_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notices`
--
ALTER TABLE `notices`
  ADD CONSTRAINT `notices_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notice_views`
--
ALTER TABLE `notice_views`
  ADD CONSTRAINT `notice_views_ibfk_1` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notice_views_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `parent_students`
--
ALTER TABLE `parent_students`
  ADD CONSTRAINT `parent_students_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `parent_students_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `qr_attendance_tokens`
--
ALTER TABLE `qr_attendance_tokens`
  ADD CONSTRAINT `fk_qr_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`),
  ADD CONSTRAINT `fk_qr_tokens_term` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `qr_attendance_tokens_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`),
  ADD CONSTRAINT `quizzes_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `quizzes_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`),
  ADD CONSTRAINT `quizzes_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `quizzes_ibfk_5` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`);

--
-- Constraints for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD CONSTRAINT `quiz_answers_ibfk_1` FOREIGN KEY (`result_id`) REFERENCES `quiz_results` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`),
  ADD CONSTRAINT `quiz_answers_ibfk_3` FOREIGN KEY (`option_id`) REFERENCES `quiz_question_options` (`id`);

--
-- Constraints for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD CONSTRAINT `quiz_attempts_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_attempts_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `quiz_questions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_question_options`
--
ALTER TABLE `quiz_question_options`
  ADD CONSTRAINT `quiz_question_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_results`
--
ALTER TABLE `quiz_results`
  ADD CONSTRAINT `quiz_results_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`),
  ADD CONSTRAINT `quiz_results_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `result_comments`
--
ALTER TABLE `result_comments`
  ADD CONSTRAINT `result_comments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `result_comments_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `terms` (`id`),
  ADD CONSTRAINT `result_comments_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`);

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `sections_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sections_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `student_behavioral_scores`
--
ALTER TABLE `student_behavioral_scores`
  ADD CONSTRAINT `student_behavioral_scores_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_behavioral_scores_ibfk_2` FOREIGN KEY (`trait_id`) REFERENCES `behavioral_traits` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_groups`
--
ALTER TABLE `student_groups`
  ADD CONSTRAINT `student_groups_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_groups_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subject_teachers`
--
ALTER TABLE `subject_teachers`
  ADD CONSTRAINT `fk_subject_teachers_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subject_teachers_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_assignments`
--
ALTER TABLE `teacher_assignments`
  ADD CONSTRAINT `teacher_assignments_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `teacher_assignments_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `teacher_assignments_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`),
  ADD CONSTRAINT `teacher_assignments_ibfk_4` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`);

--
-- Constraints for table `teacher_classes`
--
ALTER TABLE `teacher_classes`
  ADD CONSTRAINT `teacher_classes_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`),
  ADD CONSTRAINT `teacher_classes_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`);

--
-- Constraints for table `teacher_sections`
--
ALTER TABLE `teacher_sections`
  ADD CONSTRAINT `teacher_sections_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`),
  ADD CONSTRAINT `teacher_sections_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
