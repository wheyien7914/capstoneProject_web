-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 29, 2025 at 01:20 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `capstone`
--

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `company_address` text DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `supervisor_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `company_name`, `company_address`, `capacity`, `supervisor_id`, `created_at`) VALUES
(1, 'StyleCraft Garments Co.', 'Mabolo, Naga City', 0, 126, '2025-10-27 10:30:18'),
(2, 'MindBridge Academy', 'Poblacion, Naga City', 0, 127, '2025-10-27 10:30:18'),
(3, 'IronForge Metalworks', 'Inayagan, Naga City', 0, 128, '2025-10-27 10:30:18'),
(4, 'Elite Salon Studio', 'East Poblacion, Naga City', 0, 129, '2025-10-27 10:30:18');

-- --------------------------------------------------------

--
-- Table structure for table `immersion_placements`
--

CREATE TABLE `immersion_placements` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `adviser_id` int(11) DEFAULT NULL,
  `supervisor_id` int(11) NOT NULL,
  `status` enum('planned','active','completed','cancelled') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `immersion_placements`
--

INSERT INTO `immersion_placements` (`id`, `student_id`, `start_date`, `end_date`, `adviser_id`, `supervisor_id`, `status`, `notes`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 31, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(2, 8, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(3, 20, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(4, 17, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(5, 29, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(6, 15, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(7, 9, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(8, 2, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(9, 19, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(10, 22, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(11, 16, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(12, 30, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(13, 25, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(14, 6, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(15, 13, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(16, 5, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(17, 11, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(18, 28, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(19, 24, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(20, 3, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(21, 27, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(22, 12, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(23, 14, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(24, 4, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(25, 10, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(26, 26, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(27, 23, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(28, 18, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(29, 21, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122),
(30, 7, '2025-10-31', '2026-01-09', 122, 126, 'active', '', '2025-10-27 10:33:40', '2025-10-27 10:33:40', 122, 122);

-- --------------------------------------------------------

--
-- Table structure for table `immersion_portfolio`
--

CREATE TABLE `immersion_portfolio` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `parents_guardian_name` varchar(255) DEFAULT NULL,
  `current_address` text DEFAULT NULL,
  `email_address` varchar(100) DEFAULT NULL,
  `cellphone_number` varchar(15) DEFAULT NULL,
  `religion` varchar(100) DEFAULT NULL,
  `health_issues_allergies` text DEFAULT NULL,
  `hobbies_pastime` text DEFAULT NULL,
  `skills_talents` text DEFAULT NULL,
  `support_group_home_companions` text DEFAULT NULL,
  `favorites` text DEFAULT NULL,
  `one_word_describes_self` varchar(255) DEFAULT NULL,
  `feel_about_school` text DEFAULT NULL,
  `memorable_subject_class` text DEFAULT NULL,
  `memorable_subject_why` text DEFAULT NULL,
  `plans_after_shs` text DEFAULT NULL,
  `career_path` text DEFAULT NULL,
  `philosophy_life` text DEFAULT NULL,
  `dreams_ambitions` text DEFAULT NULL,
  `plan_achieve_goals` text DEFAULT NULL,
  `expectations_apprehensions_immersion` text DEFAULT NULL,
  `pre_activity_1_immersion` text DEFAULT NULL,
  `pre_activity_2_dos_donts` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`pre_activity_2_dos_donts`)),
  `pre_activity_3_conflict_resolution` text DEFAULT NULL,
  `proper_activity_1_activities_performed` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proper_activity_1_activities_performed`)),
  `proper_activity_1_attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proper_activity_1_attachments`)),
  `proper_activity_2_specialization` varchar(255) DEFAULT NULL,
  `proper_activity_2_area` varchar(255) DEFAULT NULL,
  `proper_activity_2_tracking_start` date DEFAULT NULL,
  `proper_activity_2_tracking_end` date DEFAULT NULL,
  `proper_activity_2_daily_tasks` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proper_activity_2_daily_tasks`)),
  `proper_activity_2_immersee_signature` varchar(255) DEFAULT NULL,
  `proper_activity_2_supervisor_signature` varchar(255) DEFAULT NULL,
  `proper_activity_3_work_artifacts` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proper_activity_3_work_artifacts`)),
  `proper_activity_4_personal_traits_1` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proper_activity_4_personal_traits_1`)),
  `proper_activity_5_personal_traits_2` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proper_activity_5_personal_traits_2`)),
  `post_activity_1_collage` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`post_activity_1_collage`)),
  `post_activity_2_accomplishment_report` text DEFAULT NULL,
  `post_activity_3_highlights` text DEFAULT NULL,
  `post_activity_4_reflection` text DEFAULT NULL,
  `completion_certificate_path` varchar(255) DEFAULT NULL,
  `photo_collage` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`photo_collage`)),
  `status` enum('draft','in_progress','completed','submitted','approved') DEFAULT 'draft',
  `completion_percentage` decimal(5,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `submitted_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('success','failed') NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_logs`
--

INSERT INTO `login_logs` (`id`, `user_id`, `login_time`, `status`, `ip_address`, `user_agent`) VALUES
(1, 3, '2025-10-28 23:50:54', 'success', '127.0.0.1', NULL),
(2, 3, '2025-10-29 00:00:30', 'success', '10.1.214.238', NULL),
(3, 122, '2025-10-29 00:05:44', 'success', '127.0.0.1', NULL),
(4, 126, '2025-10-29 00:15:21', 'success', '127.0.0.1', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `strands`
--

CREATE TABLE `strands` (
  `id` int(11) NOT NULL,
  `strand_name` varchar(100) NOT NULL,
  `target_hours` int(11) NOT NULL DEFAULT 80
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `strands`
--

INSERT INTO `strands` (`id`, `strand_name`, `target_hours`) VALUES
(1, 'Dressmaking', 400),
(2, 'Hairdressing', 80),
(3, 'SMAW', 80),
(4, 'HUMSS', 200);

-- --------------------------------------------------------

--
-- Table structure for table `strand_tasks`
--

CREATE TABLE `strand_tasks` (
  `id` int(11) NOT NULL,
  `task_number` varchar(10) DEFAULT NULL,
  `task_title` varchar(255) DEFAULT NULL,
  `strand_id` int(11) NOT NULL,
  `competency` varchar(255) NOT NULL,
  `task_activity` text NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_attendance`
--

CREATE TABLE `student_attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `record_date` date NOT NULL,
  `morning_time_in` time DEFAULT NULL,
  `morning_time_out` time DEFAULT NULL,
  `morning_status` enum('On Time','Late','Absent') DEFAULT NULL,
  `afternoon_time_in` time DEFAULT NULL,
  `afternoon_time_out` time DEFAULT NULL,
  `afternoon_status` varchar(20) DEFAULT NULL,
  `hours_worked` decimal(4,2) DEFAULT 0.00 COMMENT 'Hours worked for this day',
  `attendance_status` enum('Present','Absent','Late') DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `supervisor_verification` enum('Pending','Present','Absent') DEFAULT 'Pending',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Student attendance with morning/afternoon shift tracking based on supervisor working hours';

-- --------------------------------------------------------

--
-- Table structure for table `student_task_tracking`
--

CREATE TABLE `student_task_tracking` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `strand_task_id` int(11) NOT NULL,
  `sub_activity_id` int(11) DEFAULT NULL,
  `time_allotment` varchar(255) DEFAULT '',
  `actual_schedule` varchar(255) DEFAULT '',
  `remarks` text DEFAULT '',
  `supervisor_remarks` text DEFAULT '',
  `supervisor_id` int(11) DEFAULT NULL,
  `status` enum('Not Started','In Progress','Completed') DEFAULT 'Not Started',
  `completion_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `scheduled_date` date DEFAULT NULL COMMENT 'Date supervisor schedules this activity'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_sub_activities`
--

CREATE TABLE `task_sub_activities` (
  `id` int(11) NOT NULL,
  `strand_task_id` int(11) NOT NULL,
  `sub_number` varchar(10) NOT NULL COMMENT 'e.g., 1.1, 1.2, 1.3',
  `sub_activity` text NOT NULL COMMENT 'Description of the sub-activity',
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `temp_password` varchar(255) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `user_role` enum('admin','adviser','student','supervisor') NOT NULL,
  `firstname` varchar(255) NOT NULL,
  `middlename` varchar(255) NOT NULL,
  `lastname` varchar(255) NOT NULL,
  `date_of_birth` date NOT NULL,
  `age` int(11) NOT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `address` text NOT NULL,
  `strand_id` int(11) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default.png',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `student_id`, `username`, `password`, `temp_password`, `email`, `user_role`, `firstname`, `middlename`, `lastname`, `date_of_birth`, `age`, `contact_number`, `address`, `strand_id`, `profile_picture`, `is_active`, `last_login`, `created_at`) VALUES
(1, NULL, 'wheyien4785', '$2y$10$qhGhUCiMD0tpI9EkQ1l/AOOmROUqOLErSYJCU05kOL72qpSYXuRn2', NULL, 'wheyien4785@gmail.com', 'admin', 'Wheyien', 'Bacatan', 'Singson', '2003-10-18', 22, NULL, 'can-asujan', NULL, 'default.png', 1, '2025-10-28 23:47:46', '2025-10-27 10:18:12'),
(2, 2025001, 'tina.harper', '$2y$10$OeS94VjBbtN0EkhPoXWQOeCGuXVWhf7xOHnhQtfGylupxgxAwQ4Ou', 'tina.harper', 'randygarcia@wilson.com', 'student', 'Tina', 'Corey', 'Harper', '2008-12-04', 16, '09174482212', '8433 Hughes Lake, Deckershire, NY 66665', 1, 'default.png', 1, NULL, '2025-10-27 10:30:03'),
(3, 2025002, 'michael.powell', '$2y$10$DSSGZfdSeO2svhyIq/PZfOGm47iF7xDRWvByXElRdvdqc5Prviq.a', 'michael.powell', 'christineward@hotmail.com', 'student', 'Michael', 'Samantha', 'Powell', '2004-11-20', 20, '09762362996', '3198 Jeffrey Mall Suite 784, Elliston, NJ 07565', 1, 'default.png', 1, '2025-10-28 23:50:54', '2025-10-27 10:30:04'),
(4, 2025003, 'amy.smith', '$2y$10$U3QkCc.tm9vaA7Z2lcO79O2SKsq4ArX7SbIaKmzAP0vb3ex72P2yq', 'amy.smith', 'josephthompson@hotmail.com', 'student', 'Amy', 'Jeffrey', 'Smith', '2008-06-13', 17, '09947912572', '4329 Cassandra Turnpike, North Jenniferfort, NE 64003', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(5, 2025004, 'amber.kelley', '$2y$10$QsT2MqLfsJHaXmpDgYFBIOWpm7uIqlbiZ0PIlWmlUwsQD9PXFI546', 'amber.kelley', 'stacysanchez@yahoo.com', 'student', 'Amber', 'Tracey', 'Kelley', '2006-06-13', 19, '09884292530', 'PSC 0329, Box 2119, APO AE 83926', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(6, 2025005, 'anthony.johnson', '$2y$10$41iaABT/UDkxO/ztd0eM8.MVG501QTxtW6TolA3mvplTqjshZqRua', 'anthony.johnson', 'fwhite@obrien-dougherty.biz', 'student', 'Anthony', 'Michelle', 'Johnson', '2006-07-15', 19, '09647725563', '3147 Henderson Ramp Apt. 892, Michaelville, OR 12407', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(7, 2025006, 'abigail.zuniga', '$2y$10$N/e3Eh0TdB1XS00MBApDO..y52CxhB/o9jQp8j0SNdRJOeB6WfR8W', 'abigail.zuniga', 'cristian16@willis.biz', 'student', 'Abigail', 'Jennifer', 'Zuniga', '2007-04-20', 18, '09624200834', '33631 Ruth Shores, Loweville, CA 33539', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(8, 2025007, 'sara.copeland', '$2y$10$fO4tAxw6nd.lEDeUR.0oOerukK4QJSp5n7xGZ963M6SN8Sc9coGLW', 'sara.copeland', 'martinandrew@yahoo.com', 'student', 'Sara', 'Sandra', 'Copeland', '2004-10-31', 20, '09987708952', '426 Cain Centers Suite 389, North Michaelhaven, NJ 84565', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(9, 2025008, 'scott.garrett', '$2y$10$fd973nnDBm4.Z/vLtXVA/O7Nb9xF.TAOda0t5eLcaI8D6M3zQdRyO', 'scott.garrett', 'mwyatt@yahoo.com', 'student', 'Scott', 'Andrew', 'Garrett', '2009-08-17', 16, '09364926681', '26244 Chandler Stravenue Suite 654, Zacharyhaven, AR 49477', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(10, 2025009, 'tammy.taylor', '$2y$10$e656NHry24FD06U3XB1.n.FN0HgNnKaT4Xkh9P/OJyzW36k.8azm2', 'tammy.taylor', 'bthomas@gmail.com', 'student', 'Tammy', 'Carmen', 'Taylor', '2006-09-19', 19, '09381931421', '25032 Jessica Plaza Apt. 334, East Loriberg, MN 71622', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(11, 2025010, 'tami.kim', '$2y$10$4rAJiJyRXGN.u7jpV9a.NexyNUbAb53.6CKC/68.4ik4LWxtNpeYu', 'tami.kim', 'noahsmith@rivera.info', 'student', 'Tami', 'Paige', 'Kim', '2007-02-14', 18, '09718786466', 'USNS Johnson, FPO AA 15724', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(12, 2025011, 'kenneth.pugh', '$2y$10$RyRAnHXBksiQxUT8uVwcCO1vldW3gn7oM5tNbJF.hCQobGOOhs8WO', 'kenneth.pugh', 'williamsadam@callahan.net', 'student', 'Kenneth', 'Bailey', 'Pugh', '2005-07-28', 20, '09838760888', '260 Chelsea Lakes Apt. 012, Stephanieville, UT 20345', 1, 'default.png', 1, NULL, '2025-10-27 10:30:04'),
(13, 2025012, 'danny.johnson', '$2y$10$vZpeJmVZkGzq8JOCRuYUe.VCeNn3Uuug4y3hs6jfXXLjpRyxE5Hjq', 'danny.johnson', 'imejia@yahoo.com', 'student', 'Danny', 'Allison', 'Johnson', '2008-11-10', 16, '09533103657', '402 West Islands, Johnsonmouth, MS 98157', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(14, 2025013, 'erin.robinson', '$2y$10$taNuuPX8Pl7HaomL/4IarOj8/6brTDKrP6ubwDIwA0VrBglJb8p6e', 'erin.robinson', 'holmesamy@good.biz', 'student', 'Erin', 'Anne', 'Robinson', '2009-04-05', 16, '09633312167', '893 Perez Garden Apt. 560, North Stephanieside, MN 93047', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(15, 2025014, 'paul.gardner', '$2y$10$Ajqf4vV5OTH9fjW44LfT0e0e5SKwJIpviv7YsdxXUI3qwmJ4eZBBy', 'paul.gardner', 'rharrington@gmail.com', 'student', 'Paul', 'Angela', 'Gardner', '2008-06-15', 17, '09484060177', 'USS Sharp, FPO AP 35128', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(16, 2025015, 'karen.holmes', '$2y$10$hX851c0BVc/CgAK9m0QTGe6zLVzs/rzt8CgPcPJqJu0V3xvzBvmJi', 'karen.holmes', 'escobarjuan@thomas-pitts.com', 'student', 'Karen', 'Billy', 'Holmes', '2004-11-14', 20, '09202964879', '875 Daniel Field Suite 171, Wallsmouth, CA 27472', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(17, 2025016, 'john.foster', '$2y$10$bqhMb0zLm8r7nVnmavpex.zyJQ8nawyJ4dW6lqdHD6UiNpa06Gyv.', 'john.foster', 'jamesfrederick@freeman.com', 'student', 'John', 'Deborah', 'Foster', '2008-05-13', 17, '09898549285', 'USS French, FPO AA 02892', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(18, 2025017, 'megan.wells', '$2y$10$LP.CTetu3qE90n3GuwJ0KuG6yhear6gflslo1rzGdCIc3AJRpQUyO', 'megan.wells', 'yarias@gmail.com', 'student', 'Megan', 'Michael', 'Wells', '2008-06-23', 17, '09411343750', '8833 Shea Key, Lake Margaretbury, ME 87165', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(19, 2025018, 'jon.hart', '$2y$10$bxRRkHc1BNx2pdBYxkFRAOUKN9gJwIlpjZxopr6n.pu2L3KXA0bQG', 'jon.hart', 'davidsmith@yahoo.com', 'student', 'Jon', 'Lynn', 'Hart', '2009-05-22', 16, '09370925862', '5176 Jessica View, South Jerry, SD 14122', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(20, 2025019, 'robert.ellis', '$2y$10$YaMVwyxfbQ2.sFIS8V4/Y.bnQUcYHgUxeuDGCun9FavikpX0Oq.3W', 'robert.ellis', 'ethanmarshall@hotmail.com', 'student', 'Robert', 'David', 'Ellis', '2005-06-23', 20, '09652625956', '6340 Matthew Locks, South Tinashire, WA 01174', 1, 'default.png', 1, NULL, '2025-10-27 10:30:05'),
(21, 2025020, 'tabitha.yang', '$2y$10$0pSsG0f1GFLJ3MG1KteQCOuHKGMmxuNvNV3lN7ym27eLtw65GTL0q', 'tabitha.yang', 'hunterjennings@gmail.com', 'student', 'Tabitha', 'Heather', 'Yang', '2008-01-27', 17, '09906760638', '759 Michelle Court, East Craigville, FL 70407', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(22, 2025021, 'diane.holloway', '$2y$10$l0V9dHsUPq3FbL0l2odFPegjmbJ4EjyynHJToCf6ekV5Gh3KvggVG', 'diane.holloway', 'jessica71@mccullough-phillips.net', 'student', 'Diane', 'Amanda', 'Holloway', '2006-07-18', 19, '09135473162', '0570 Meyers Valleys Apt. 866, East Patriciaborough, ND 04663', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(23, 2025022, 'jeffrey.weaver', '$2y$10$8SpWtQ4z63C58gdtaLLtMuFK3CPLzh6aTYna8fFbARrYgocygaLSa', 'jeffrey.weaver', 'eric56@hernandez.com', 'student', 'Jeffrey', 'Tiffany', 'Weaver', '2004-11-19', 20, '09325898439', '2811 Smith Shore, Gabrielaville, NM 51195', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(24, 2025023, 'michael.phillips', '$2y$10$NS/rDDjzJcndaOF22f6k6uMEkZd9ebcEGB0RUhwyLzZ4bbFnMRcba', 'michael.phillips', 'jeffery17@hernandez.com', 'student', 'Michael', 'Margaret', 'Phillips', '2007-01-21', 18, '09571401126', '883 Eric Meadow Suite 872, East Johnfurt, TX 12357', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(25, 2025024, 'scott.jarvis', '$2y$10$0YGcSB1/IkEHcIvgjm7B.eZSGSIAHoEhRL/OxcGIHSk9fMnz3xCCS', 'scott.jarvis', 'frichards@yahoo.com', 'student', 'Scott', 'Jenna', 'Jarvis', '2006-07-05', 19, '09485845776', '4575 Curtis Summit Suite 512, West Anthony, MI 68481', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(26, 2025025, 'ricardo.turner', '$2y$10$p48gawyfDfBCIHhIxMfMhe00RwpYBBFiLxs1KGZ/SB4FtuwHuu6ZC', 'ricardo.turner', 'robinsonregina@hotmail.com', 'student', 'Ricardo', 'Katie', 'Turner', '2007-05-27', 18, '09385188040', '833 Reed Mountains, Lake Pamelaside, OH 31917', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(27, 2025026, 'samantha.price', '$2y$10$k4vvFq/k93qUa7TQnCPCeuIwi6Vqs2IM1.y0HCFYic3ZsxNbPB6PW', 'samantha.price', 'pittmanlisa@stanton.com', 'student', 'Samantha', 'Steven', 'Price', '2008-04-02', 17, '09491822807', 'USNS Clayton, FPO AE 24475', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(28, 2025027, 'dalton.nelson', '$2y$10$funn0Qbi4NljZoyZY07FouT9jbVzc.94w5Fy6NWQ/ifgYAElJQjc2', 'dalton.nelson', 'rodriguezmelissa@miles.com', 'student', 'Dalton', 'Alyssa', 'Nelson', '2005-05-02', 20, '09286930504', '264 Karen Highway Apt. 523, Rebeccatown, WI 01925', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(29, 2025028, 'jon.garcia', '$2y$10$eETvpwEnH8DGOrWaNSZF7uJhLsfJKqOfDjHS9Ev4DvyEeJTa.TTOa', 'jon.garcia', 'timothy06@hotmail.com', 'student', 'Jon', 'Brian', 'Garcia', '2008-09-26', 17, '09200904057', 'USNV Hamilton, FPO AE 11001', 1, 'default.png', 1, NULL, '2025-10-27 10:30:06'),
(30, 2025029, 'corey.howard', '$2y$10$koViJodZLz8E/l/A9opFWO4L3PvFWU.T/JpdUTFW/louZFtEx4fQq', 'corey.howard', 'bmorgan@wiggins-williams.com', 'student', 'Corey', 'Cody', 'Howard', '2005-03-13', 20, '09428054081', 'Unit 1156 Box 9834, DPO AP 42897', 1, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(31, 2025030, 'brittney.burgess', '$2y$10$JF4VXA0FX27K9e27MDQOTOK0SEeuJwSGxftZny.Zm1DNxZtgA71ra', 'brittney.burgess', 'lisabrown@yahoo.com', 'student', 'Brittney', 'Eric', 'Burgess', '2008-03-16', 17, '09936109677', '044 Jade Street Suite 558, New Jamesfurt, MD 22042', 1, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(32, 2025031, 'monique.reed', '$2y$10$IoTDoYLVMCv0pFbm7RhVpOq0ve8Hq5fiXXnIr2ugTj1Gdl1cqqkUq', 'monique.reed', 'vanessaharper@gmail.com', 'student', 'Monique', 'Brenda', 'Reed', '2008-01-26', 17, '09947203343', '688 Tristan Ridge, Toniborough, ID 44363', 4, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(33, 2025032, 'kim.griffin', '$2y$10$.AOn.7rivLWkszl5CZYmHO2PTWlOF.P7XgZ3uFUSyXPl5Su18EJG6', 'kim.griffin', 'fjones@hotmail.com', 'student', 'Kim', 'Alexandra', 'Griffin', '2008-04-26', 17, '09898132821', '016 Julie Throughway Apt. 352, Michealton, NH 41058', 4, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(34, 2025033, 'cameron.stewart', '$2y$10$dP7lJuOa.NkPbp02Q7jssuF2B.60bc5m4FfRpUPAU4g/JhvcUHhYC', 'cameron.stewart', 'timothy79@yahoo.com', 'student', 'Cameron', 'Isabella', 'Stewart', '2007-10-29', 17, '09457743042', '8081 Tammy Path, Lake Gina, VA 22879', 4, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(35, 2025034, 'melissa.lynch', '$2y$10$9RJRI3rc46jEgRTRizGB2eNom2P1YeLb.C3Ltuga9vW940xEZNFe2', 'melissa.lynch', 'jackson66@andrews.info', 'student', 'Melissa', 'Emily', 'Lynch', '2006-12-15', 18, '09591024101', '8276 Chloe Curve, Davidsonshire, GA 48528', 4, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(36, 2025035, 'johnathan.scott', '$2y$10$CPF4SgONJ1rvfRYmG.qbbet95iSU/pATFD0wfOQehxhtrCx8J13ea', 'johnathan.scott', 'srobertson@barnes.net', 'student', 'Johnathan', 'Misty', 'Scott', '2006-11-18', 18, '09250676805', '3498 Daniel Estate Apt. 445, South Jessica, PA 63302', 4, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(37, 2025036, 'thomas.cain', '$2y$10$uRQgM9gdYCfxNWQJALeJQuKwXx83.vaBs/wIsaEN/BRq7KuCvb.J6', 'thomas.cain', 'christophermartinez@reilly-meyer.net', 'student', 'Thomas', 'Kristen', 'Cain', '2009-03-31', 16, '09546781694', '787 Schroeder Square Suite 300, North Michaelbury, OK 93909', 4, 'default.png', 1, NULL, '2025-10-27 10:30:07'),
(38, 2025037, 'elizabeth.garrison', '$2y$10$tNfaoyAOiWd6KA4IXW7WNe6XZliAXn0b04BDPjrngNopHye9HLZl.', 'elizabeth.garrison', 'thomaschristine@sanchez-collins.com', 'student', 'Elizabeth', 'Scott', 'Garrison', '2007-12-20', 17, '09958971299', '576 Reed Drives, Evansbury, UT 11621', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(39, 2025038, 'dawn.mann', '$2y$10$BHkgqSyyMH7ggrQh5zeTZerAhywXXjBu6onEgeYPmJCaaAwwDYysS', 'dawn.mann', 'holmesdarrell@harris-bernard.net', 'student', 'Dawn', 'Carla', 'Mann', '2005-06-12', 20, '09711302839', '681 Flores Bridge, Hannahfurt, TX 16251', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(40, 2025039, 'ernest.hall', '$2y$10$Mxty0pOMiz5RTHyGl0OvCO62uICkSTOHdrsLnjpMRh5EanYOeNuU2', 'ernest.hall', 'katherinewallace@bennett-hinton.com', 'student', 'Ernest', 'Jacob', 'Hall', '2005-08-09', 20, '09671024395', '7922 Beverly Ranch, Port Johnshire, VT 07065', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(41, 2025040, 'rachel.grimes', '$2y$10$WWhcOlhhRaH6tsxfhl0Fdup1LgPdf/2OL6D5mtrLcyoVMEUJjc/X6', 'rachel.grimes', 'gutierrezalexandra@young.com', 'student', 'Rachel', 'Crystal', 'Grimes', '2006-04-26', 19, '09289457964', '9285 Nicole Inlet Apt. 365, Huffmanport, KY 42065', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(42, 2025041, 'richard.olson', '$2y$10$EaYWxk3CaKNZkStaBOFDIu7dI7Ky4.SCkgCBmWO3Z0v.Y8nAb3HQu', 'richard.olson', 'amyjenkins@hotmail.com', 'student', 'Richard', 'Jacob', 'Olson', '2009-01-31', 16, '09965766844', '9456 Amy Prairie Apt. 455, Taylortown, CT 11679', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(43, 2025042, 'jessica.andersen', '$2y$10$kYi9ufRU9s1BUdl9cYDU0.KXFU65OOJi3G2BgPZTCNyZguKqMGJ86', 'jessica.andersen', 'petersanchez@hotmail.com', 'student', 'Jessica', 'Ryan', 'Andersen', '2005-02-03', 20, '09809599953', 'USNV Estrada, FPO AA 96878', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(44, 2025043, 'kathy.robinson', '$2y$10$MxKPTPAi6rm.vi.Madc5MO9zSYoTZApmVCodEs1btOYggXKfvamva', 'kathy.robinson', 'kevin02@hotmail.com', 'student', 'Kathy', 'Robin', 'Robinson', '2009-09-04', 16, '09641855887', '166 Brown Park, North Sharonport, OR 56786', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(45, 2025044, 'scott.carroll', '$2y$10$EwQw4ZlwNc8VL0DPHvBqqOx1H22QmW/AZoPha1bpHSYXKF8TtJ/B6', 'scott.carroll', 'fgoodman@yahoo.com', 'student', 'Scott', 'Mark', 'Carroll', '2006-12-10', 18, '09583114235', '96078 Cooper Pike Apt. 451, Port Marilynton, NE 26853', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(46, 2025045, 'adrian.hickman', '$2y$10$eFIdKBo9ppXPx9256F46muTPNCvl0Khat0Z1vH284ElCb9gOd1Lq.', 'adrian.hickman', 'hayala@hotmail.com', 'student', 'Adrian', 'Timothy', 'Hickman', '2006-02-03', 19, '09840987383', '386 Mark Mount, East Damonhaven, KS 98543', 4, 'default.png', 1, NULL, '2025-10-27 10:30:08'),
(47, 2025046, 'robert.miller', '$2y$10$vvlVk3LNZbirNlI8uI4pp.FYjjLip5EzvW88S3kxl/NFIbUIk5V4m', 'robert.miller', 'holmesdana@taylor.biz', 'student', 'Robert', 'James', 'Miller', '2007-12-02', 17, '09870836641', '61912 Michael Land Apt. 272, Martinezmouth, NJ 68111', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(48, 2025047, 'william.sullivan', '$2y$10$ji5UpRbZ4AyvWhO7wdqPg.JbeX92UZMsR/bE5fsuQIjRL69Uj0NL6', 'william.sullivan', 'bradleysimon@hotmail.com', 'student', 'William', 'Reginald', 'Sullivan', '2009-06-03', 16, '09609253152', '437 Kyle Coves Apt. 338, Teresachester, MT 08162', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(49, 2025048, 'katrina.hawkins', '$2y$10$078UzGWR0CnW0Il.4b7.veCuhJdxru.Q0HMJ1gZETb5MUVknMOwxS', 'katrina.hawkins', 'xsmith@gmail.com', 'student', 'Katrina', 'Kenneth', 'Hawkins', '2007-05-17', 18, '09630783503', '861 Morales Fields Suite 357, South Danielport, AK 01192', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(50, 2025049, 'zachary.johnson', '$2y$10$1648ABHM5Hrrm3iMOmD2mueSrNFZQyYwDvTQidhWBUFkcDhH6bI5m', 'zachary.johnson', 'hannahhartman@hansen.com', 'student', 'Zachary', 'Sarah', 'Johnson', '2007-09-09', 18, '09151301612', '59307 Clark Centers Suite 735, Turnerbury, WV 28971', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(51, 2025050, 'elizabeth.stanley', '$2y$10$3y.Ul4eBh0frPCls/Ps7Cuu3D.VA6906O.xDSrGfKldUWV85fhwkS', 'elizabeth.stanley', 'laura48@hotmail.com', 'student', 'Elizabeth', 'Glenn', 'Stanley', '2006-08-31', 19, '09122500686', '4502 Ross Drives, New Krista, IA 17366', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(52, 2025051, 'cameron.duncan', '$2y$10$lG1xtpDFZGOV653SlM6Y/OEDjMB.sg/IvJCezm3pdWyBJkgl0aXTe', 'cameron.duncan', 'daltondoris@hotmail.com', 'student', 'Cameron', 'Bonnie', 'Duncan', '2008-09-02', 17, '09564048861', '2926 Adams Expressway Suite 703, East Stacyfort, IL 13159', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(53, 2025052, 'antonio.gallegos', '$2y$10$AeYMLJDxwEFheDMOhYJURe3ob5YqAhV1DCqPpbhexY7pwhLUMt19q', 'antonio.gallegos', 'danielsjoe@gmail.com', 'student', 'Antonio', 'Matthew', 'Gallegos', '2006-05-28', 19, '09331851526', 'USCGC Conner, FPO AP 34438', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(54, 2025053, 'mary.robertson', '$2y$10$fqCizk37v1bXIOIqY6FJvuUy7kZoVEwK5cXdmCSa5nSKLpwauXR4.', 'mary.robertson', 'xmcdonald@hernandez.com', 'student', 'Mary', 'Andrew', 'Robertson', '2009-01-22', 16, '09748380375', '82117 Franklin Well, New Isaacborough, MT 94074', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(55, 2025054, 'linda.wilson', '$2y$10$AJdqdKMJwqtSLr6zAJz8yO1TMvYQX49IcXYrE6Md2Gc0RDNmtRtte', 'linda.wilson', 'kurtpeterson@yahoo.com', 'student', 'Linda', 'Hunter', 'Wilson', '2006-03-07', 19, '09545676962', '53768 Andres Stravenue, Port Sharon, UT 65524', 4, 'default.png', 1, NULL, '2025-10-27 10:30:09'),
(56, 2025055, 'richard.gonzalez', '$2y$10$6zjWcP.HD09aroOmpc/2HOuaGe90lLtkvH9g/W.zn/z52dEZneGyW', 'richard.gonzalez', 'qmiller@gmail.com', 'student', 'Richard', 'Jacob', 'Gonzalez', '2005-10-10', 20, '09165788809', '2353 Ronald Lake, Adamsview, NV 83952', 4, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(57, 2025056, 'abigail.hernandez', '$2y$10$r6t8JSeJmxgOGIP67z9zguujStRp1Z3G5lh4/HfjThtuFyaaNqz7W', 'abigail.hernandez', 'patricia70@gmail.com', 'student', 'Abigail', 'Martin', 'Hernandez', '2006-05-11', 19, '09267963161', '019 Kyle Branch, New Alex, VT 69808', 4, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(58, 2025057, 'nicholas.lee', '$2y$10$4HP2BrULQ0Z5wd6Xv4eNXelN8zvVdbzVou.87czV8zJ5Ab0ki0hoG', 'nicholas.lee', 'mathew19@mendoza.org', 'student', 'Nicholas', 'Melinda', 'Lee', '2008-02-24', 17, '09634908329', 'PSC 0566, Box 3678, APO AE 97409', 4, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(59, 2025058, 'peter.sanders', '$2y$10$dstWwb5UZxcTDcC98QjtpeVmbWPk//fN53fp7b7mUwmtGs8CZ2D2W', 'peter.sanders', 'barkermallory@hotmail.com', 'student', 'Peter', 'James', 'Sanders', '2005-07-14', 20, '09361990180', '0757 Kim Mount, Hebertburgh, RI 31097', 4, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(60, 2025059, 'jason.leonard', '$2y$10$SISwyZFSPyqqLC2ixvxCCuXlmmDWFogeXI7DeEiqJE9q0.vV1kp2G', 'jason.leonard', 'yjimenez@yahoo.com', 'student', 'Jason', 'Leah', 'Leonard', '2007-03-24', 18, '09233931296', '731 Dawson Course Suite 013, Lambertside, OK 90450', 4, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(61, 2025060, 'sherri.hill', '$2y$10$LAGs4GJzeEGcf.gJ64KveuRbwd/U2L5NfxoTbmzARAPQ8CV2p6xwG', 'sherri.hill', 'masonmaurice@hotmail.com', 'student', 'Sherri', 'Omar', 'Hill', '2006-10-28', 18, '09528031253', '251 Lambert Meadows Apt. 579, East Lauraville, MS 09244', 4, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(62, 2025061, 'charles.erickson', '$2y$10$DOGLgLuRUcEdQ/W/9OkxeO8wK9ahzcYSB7FEND0k1fi/dlqg0z0hu', 'charles.erickson', 'cheryl95@hodge.com', 'student', 'Charles', 'Todd', 'Erickson', '2008-12-28', 16, '09272942828', 'USNV Jones, FPO AE 99862', 3, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(63, 2025062, 'julia.lewis', '$2y$10$DhnTAQC6NylUFZ8D54qv0evNK3QbdCCGqPcn.z/invrOhv5CE/mjm', 'julia.lewis', 'tonidavies@yahoo.com', 'student', 'Julia', 'Shelley', 'Lewis', '2006-11-29', 18, '09568304800', '53629 Ortiz Views, Samanthafort, NY 31166', 3, 'default.png', 1, NULL, '2025-10-27 10:30:10'),
(64, 2025063, 'nicole.sexton', '$2y$10$uHcTmaQSqtd5OwDawl3s/eEUB8waIFhSqmUDS0JCcSUMm4ZBc97Vu', 'nicole.sexton', 'doughertyclayton@yahoo.com', 'student', 'Nicole', 'Joshua', 'Sexton', '2007-04-21', 18, '09356574867', '5486 Alice Manor, Port Elizabeth, NJ 81312', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(65, 2025064, 'stephen.robbins', '$2y$10$Zsf8lc6IbU8HMzcKdcr/J.nvaYIdsbKA5edUyAteITazaCkYbaEIW', 'stephen.robbins', 'qbenson@pierce-garcia.net', 'student', 'Stephen', 'Joseph', 'Robbins', '2006-02-25', 19, '09832509572', '09192 Peter Curve, North Jennifer, FL 49425', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(66, 2025065, 'raymond.hodges', '$2y$10$1ixP3rLM1O1dpWSoZUr9Ge7VOCf7mID93knoWPYXN6iYICtTTFgO6', 'raymond.hodges', 'evansdouglas@hotmail.com', 'student', 'Raymond', 'Jane', 'Hodges', '2004-11-28', 20, '09102048415', '75837 Edwards Ridges Apt. 561, Gonzalezchester, CO 93219', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(67, 2025066, 'patrick.hutchinson', '$2y$10$0W4fSf7qSeqQtMexUtydce1HCM78WxNlYEsEPnrr9vJz12iI.U3G.', 'patrick.hutchinson', 'jenkinsheather@hotmail.com', 'student', 'Patrick', 'Karen', 'Hutchinson', '2006-09-07', 19, '09790801454', '074 Clay Port Suite 935, West Shawnhaven, NM 60076', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(68, 2025067, 'george.franklin', '$2y$10$cUDiwNngS/Nf2qPofmMLSOzLCPaED4M4TCEDKbtzaqvszcT9g.1pu', 'george.franklin', 'turnerashley@hotmail.com', 'student', 'George', 'Justin', 'Franklin', '2005-09-30', 20, '09455617304', '935 Jackson Rapid, East Megan, UT 34912', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(69, 2025068, 'james.gonzales', '$2y$10$iWfAACI/tDxMVjDeFWpVUuE7L2tPBAqSS8/OKcOwwWC/Q/SjuAmoG', 'james.gonzales', 'icruz@gmail.com', 'student', 'James', 'Gregory', 'Gonzales', '2006-01-17', 19, '09112646708', '011 Ayala Drives, West Vincent, NM 22769', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(70, 2025069, 'ruben.medina', '$2y$10$qnjLTZto0mlHEg53EqPvH.JNw6MQp6rKQcR51GlDqP7Ar8GCJ7Dnq', 'ruben.medina', 'tamara22@richards.info', 'student', 'Ruben', 'Donna', 'Medina', '2007-01-18', 18, '09217901279', '4733 Dustin Ports, South Sonyaport, AR 07169', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(71, 2025070, 'patrick.herrera', '$2y$10$nfsFRNn1Tmob4yak6VbzHu82G.DuzqI/ow4vC59IqIQg6OQ9Cq/9S', 'patrick.herrera', 'ewhite@yahoo.com', 'student', 'Patrick', 'Cameron', 'Herrera', '2009-05-12', 16, '09115506279', '8129 Lyons Extensions, West Williebury, UT 47087', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(72, 2025071, 'tyler.mitchell', '$2y$10$F/KeSMSbh9Z3z1Vins1TG..0eAj.HORBlM//Ud0xNr5afrOwFx.My', 'tyler.mitchell', 'dawntucker@hotmail.com', 'student', 'Tyler', 'Mark', 'Mitchell', '2007-09-19', 18, '09499697156', '008 Bradley Route Apt. 360, Sabrinastad, MA 08441', 3, 'default.png', 1, NULL, '2025-10-27 10:30:11'),
(73, 2025072, 'david.anthony', '$2y$10$mU3fSTfNM.iV.5An9H2qHu8fvko8ciozZJHqNDcv4BAfUjDZktw4q', 'david.anthony', 'dominguezcarla@gmail.com', 'student', 'David', 'Gregory', 'Anthony', '2008-04-25', 17, '09158334359', '649 Jennifer Points Apt. 881, Port Abigail, CO 44849', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(74, 2025073, 'felicia.meyer', '$2y$10$EF/ei.RmGFZnfsumYOMbi.XF5xf/pygXbQUMFdKi8HktSgcFAnYt.', 'felicia.meyer', 'morsebethany@yahoo.com', 'student', 'Felicia', 'Tamara', 'Meyer', '2007-08-22', 18, '09972578532', '222 Nicole Corners, New Rachel, TX 70375', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(75, 2025074, 'billy.sellers', '$2y$10$7PPyy01O0bMKLC.IfuLE/ez2oJRO1cwuCgsgzqsouV1s3mM459RIW', 'billy.sellers', 'lindsay66@gmail.com', 'student', 'Billy', 'James', 'Sellers', '2009-06-03', 16, '09877719061', '54683 Bryant Spurs Suite 741, New Paulside, WA 38024', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(76, 2025075, 'jillian.lee', '$2y$10$1tKiqSZBW8ey/9kase4dQOntsCWIM7L8DeJtZcU4k4U2LqhgzCPWe', 'jillian.lee', 'thomashall@thomas.com', 'student', 'Jillian', 'Amanda', 'Lee', '2007-04-22', 18, '09459063819', '558 Amy Expressway, West Valeriefurt, MA 10275', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(77, 2025076, 'calvin.miller', '$2y$10$x3S5bbIOPJqEDnF9QMkIw.TDrgcpEMiyDQrx2oQbpsIM3.YEIy4du', 'calvin.miller', 'marksmith@vaughn-shannon.com', 'student', 'Calvin', 'Diana', 'Miller', '2008-09-29', 17, '09624662822', '94419 Eric Estate Apt. 440, Robertton, NH 80935', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(78, 2025077, 'wendy.smith', '$2y$10$De.cfkLcx2vYf4R1g6UQo.7MHAPot65EOsjiu0G0wfoz.UW4CuTse', 'wendy.smith', 'brooksjeffrey@yahoo.com', 'student', 'Wendy', 'Reginald', 'Smith', '2008-03-24', 17, '09995154400', '911 Kristine Track Apt. 384, Kathleentown, WI 16373', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(79, 2025078, 'jennifer.wright', '$2y$10$NVIcvS2r1LXDJjrN6fbczOTQTIRKJ0zyLkgzUPb0YYhIyXUFI3MpW', 'jennifer.wright', 'larsonnicole@yahoo.com', 'student', 'Jennifer', 'Keith', 'Wright', '2007-06-26', 18, '09266557348', '9104 Debra Dale, Burchview, ID 50484', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(80, 2025079, 'terry.mcconnell', '$2y$10$Djr.wkfPtBT0vqneVEtVVO1f5stJkkqjzd2B8gCWHRii/85aXaaR.', 'terry.mcconnell', 'jefferytorres@barnes-turner.com', 'student', 'Terry', 'Catherine', 'Mcconnell', '2007-02-17', 18, '09602887458', '4724 Amanda Springs, East Michelle, GA 13911', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(81, 2025080, 'jessica.lambert', '$2y$10$dNq1im4upFUjbn17ALMmGuUJDOnLiThjuWjsmLAHouksSEIYaqRGa', 'jessica.lambert', 'matthewgilmore@yahoo.com', 'student', 'Jessica', 'Danny', 'Lambert', '2008-10-30', 16, '09546276586', '27119 Brandy Shores Suite 724, Tammyport, AK 84989', 3, 'default.png', 1, NULL, '2025-10-27 10:30:12'),
(82, 2025081, 'amanda.wilson', '$2y$10$6bxC4Whoiy.B.SuFZRbH1.xnVkOACcTRW3ExgBW7JJrDf.Zr74Fwy', 'amanda.wilson', 'mjackson@kim.org', 'student', 'Amanda', 'Robert', 'Wilson', '2006-11-24', 18, '09230396107', '82672 Zachary Corner Suite 218, East Sarah, NC 77633', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(83, 2025082, 'eric.shields', '$2y$10$SEJNU.pp7rihqK4COqiih.FboLCuDlZgrF0oGSUxlj2rFOb6BNUby', 'eric.shields', 'hernandezjennifer@hotmail.com', 'student', 'Eric', 'Hannah', 'Shields', '2008-10-08', 17, '09287820250', '1087 Michelle Trace Apt. 935, Lake Kennethmouth, NY 81139', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(84, 2025083, 'debra.andrade', '$2y$10$E.sHNCK.MHrQhiEQvtBX5uRFzm5aJUbC0rkaYxLa437pV4sWpkY.C', 'debra.andrade', 'amanda45@gmail.com', 'student', 'Debra', 'Donna', 'Andrade', '2006-12-27', 18, '09988204414', 'PSC 5864, Box 6554, APO AP 77639', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(85, 2025084, 'penny.gibson', '$2y$10$wnR/dteY8p3gwwLNcfbH8.oxbFUQNqdoyTmBdid.zEWaWuxPkpdDa', 'penny.gibson', 'carolyn50@ayala-chandler.biz', 'student', 'Penny', 'Kelsey', 'Gibson', '2008-10-05', 17, '09634712142', '2290 Carol Vista, Wandaborough, CA 24051', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(86, 2025085, 'mary.richardson', '$2y$10$fPofEGM5qlAVp2IpxbvdqeCEFTd2G2XjNXHT0ToSxGA.VOa2LAAka', 'mary.richardson', 'abigailmcguire@foster.com', 'student', 'Mary', 'Brian', 'Richardson', '2007-12-06', 17, '09215454363', '215 Riley Dale, South Janice, NM 67007', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(87, 2025086, 'paul.burnett', '$2y$10$y2ywzMqJ0zPujlQqtLSi2.usx14Rlpkk4G0UI9QRhgw22kuqkARhK', 'paul.burnett', 'caitlin90@yahoo.com', 'student', 'Paul', 'Lisa', 'Burnett', '2006-11-06', 18, '09652867147', '46114 Robbins Lights Apt. 897, East Tina, IL 85568', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(88, 2025087, 'julia.herring', '$2y$10$01JoyWpO/BK1j203WY/y4es85SUFaLMqZmHNftB2VqQ4odi4o.VFC', 'julia.herring', 'jamessweeney@hotmail.com', 'student', 'Julia', 'Tina', 'Herring', '2009-09-02', 16, '09683409264', '3869 Mcmillan Terrace, Lake Jessica, MO 53172', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(89, 2025088, 'melissa.jones', '$2y$10$PAaKki2BmoMwM1YW6p9h.eyI.QKV9Ium1dvTM2Inn7mMxKDyPumfy', 'melissa.jones', 'copelandtonya@butler.net', 'student', 'Melissa', 'Amy', 'Jones', '2005-08-21', 20, '09723712843', '17431 Angela Knoll, Butlerchester, NV 25387', 3, 'default.png', 1, NULL, '2025-10-27 10:30:13'),
(90, 2025089, 'john.johnson', '$2y$10$b3VBxWffXPquYhlIknP7i.AdFh6g4TGIkwDi4sE3BsxoOQxK6TvDu', 'john.johnson', 'swilliams@chandler.com', 'student', 'John', 'Sheila', 'Johnson', '2009-05-14', 16, '09240227397', '914 William Shoals Apt. 994, New Stephanie, OR 37998', 3, 'default.png', 1, NULL, '2025-10-27 10:30:14'),
(91, 2025090, 'andrew.roberts', '$2y$10$Pr3I6Q1JppSpcFFUCgKzt.87v2xeY.5XOvgd/mJxmXv5npAQGNS1S', 'andrew.roberts', 'yespinoza@watkins-anderson.com', 'student', 'Andrew', 'Melissa', 'Roberts', '2007-12-26', 17, '09692872176', '52592 Delgado Loaf, Lake Kimberly, NM 60787', 3, 'default.png', 1, NULL, '2025-10-27 10:30:14'),
(92, 2025091, 'michael.sandoval', '$2y$10$Bq1vAMSR7JXTLjGsHDH80uEojuh4yWGnvmeWjznipb3h.N2mMvkvG', 'michael.sandoval', 'zhendricks@hotmail.com', 'student', 'Michael', 'Michael', 'Sandoval', '2009-02-19', 16, '09874125266', '369 Claudia Orchard Suite 462, Craigmouth, WV 15000', 2, 'default.png', 1, NULL, '2025-10-27 10:30:14'),
(93, 2025092, 'john.smith', '$2y$10$a3iE.zHO6gMBHnqyjEmhyO3i.80en/lkNOvRoF9EUM.EAg4RxlbDe', 'john.smith', 'casey67@morrison-johnson.com', 'student', 'John', 'Anthony', 'Smith', '2004-11-08', 20, '09489475408', '59359 Juan Creek Suite 111, Carlview, NV 20110', 2, 'default.png', 1, NULL, '2025-10-27 10:30:14'),
(94, 2025093, 'thomas.mccormick', '$2y$10$jiOxW358mPJefoT/lsLHYO0QJSE7cTWl1l7orK0mGaFoOye0nMmgK', 'thomas.mccormick', 'jamesgreen@davidson.com', 'student', 'Thomas', 'Morgan', 'Mccormick', '2009-08-08', 16, '09127958762', '83560 Melinda Falls, Lorifort, AL 87075', 2, 'default.png', 1, NULL, '2025-10-27 10:30:14'),
(95, 2025094, 'james.murphy', '$2y$10$eI5lFu1JlJgFkjhvIwGhPeX.ICUm37FXOdT/58ckxMA6vhetD2cu.', 'james.murphy', 'leonrebecca@castillo.com', 'student', 'James', 'Christy', 'Murphy', '2008-06-05', 17, '09289210836', '96204 Christopher Court, Williamville, KY 65577', 2, 'default.png', 1, NULL, '2025-10-27 10:30:14'),
(96, 2025095, 'diana.salas', '$2y$10$1jwaPhnQZWko/PlVvMAbc.Tf0bnuPGFziGa7Ix8h9IyGOdV6NEeqi', 'diana.salas', 'robert04@hotmail.com', 'student', 'Diana', 'Steven', 'Salas', '2006-04-15', 19, '09610440765', '97145 Scott Oval Suite 996, East Robertton, HI 08432', 2, 'default.png', 1, NULL, '2025-10-27 10:30:14'),
(97, 2025096, 'james.nelson', '$2y$10$5IbRSZy5et4TLsAsFbRn1uSiCALJgovsLv1yx4enkxP2MTC8FUvSi', 'james.nelson', 'washingtonwillie@morris-ross.com', 'student', 'James', 'Laura', 'Nelson', '2005-10-29', 19, '09794691977', '709 Perez Keys Apt. 547, New Cheryl, WI 16701', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(98, 2025097, 'samuel.johnson', '$2y$10$iTfXHnGZfqVOetuRMsnx4.czluRLkwKDCYDQwU0LKooQhvJMVkW6K', 'samuel.johnson', 'scarey@gallegos-hanson.com', 'student', 'Samuel', 'Kimberly', 'Johnson', '2005-09-04', 20, '09515272264', '67527 Hunter Corners, Port Cathytown, ND 27411', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(99, 2025098, 'sandra.gonzalez', '$2y$10$JqZfZ.O1A/mXI4Uu99DosuAgjZfReAvTOZ1jRrg.yhVka8lcfQa3i', 'sandra.gonzalez', 'fanderson@santiago.com', 'student', 'Sandra', 'Amy', 'Gonzalez', '2007-03-11', 18, '09228323653', '20187 Johnny Forge, Port Peterfurt, AK 13252', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(100, 2025099, 'mariah.mccarthy', '$2y$10$CdzGAC.IMnjMzk8jlGruwOkG2DnFZkX3PAH0lh3QTkXLQSYx4oP/.', 'mariah.mccarthy', 'jonesmark@hotmail.com', 'student', 'Mariah', 'David', 'Mccarthy', '2007-12-13', 17, '09981253946', '2378 Katie Trail, Margaretmouth, NH 40627', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(101, 2025100, 'edward.jones', '$2y$10$IA4PNR/xQviHwCk9gyzeVON8xp93OjPYvYXJ2Z/YF/Q/We7MfkNsy', 'edward.jones', 'petersralph@romero.com', 'student', 'Edward', 'Kelly', 'Jones', '2005-06-03', 20, '09310309429', '9456 George Shore Suite 045, South Timothy, KY 19016', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(102, 2025101, 'wendy.stafford', '$2y$10$AxsX5/.JH1wNWskZw1AMBOcDd8irV6Olf9zSCFlmEfLHb5NE0jRw6', 'wendy.stafford', 'randy14@frazier.info', 'student', 'Wendy', 'Carol', 'Stafford', '2006-02-25', 19, '09262003785', '105 Roberts Greens, Port Brookeview, NY 10272', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(103, 2025102, 'kimberly.pierce', '$2y$10$RXN8ezyPtfyR.IHZmcUlmeX2e79g/rsXjM5f9TE5dfri442r1svyK', 'kimberly.pierce', 'jessica60@johnson-chase.com', 'student', 'Kimberly', 'Kara', 'Pierce', '2009-02-08', 16, '09983106732', '6517 Kirk Prairie, Courtneychester, LA 88959', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(104, 2025103, 'kenneth.stone', '$2y$10$cECfaQBKCYw1e8bB9H5P0uplsI/zMtUTWKoCJSezIA8Z.FRr5Otmm', 'kenneth.stone', 'aarongilbert@gmail.com', 'student', 'Kenneth', 'Richard', 'Stone', '2006-09-26', 19, '09802805684', '41766 Alicia Manor Suite 315, Vangview, KY 21390', 2, 'default.png', 1, NULL, '2025-10-27 10:30:15'),
(105, 2025104, 'melinda.olsen', '$2y$10$g.VdLfHW6GzV2f08.4tTZ.MwLivt6MVKfSizBl8xVezvdNAXRuWKe', 'melinda.olsen', 'katherine69@yahoo.com', 'student', 'Melinda', 'Cynthia', 'Olsen', '2006-07-18', 19, '09169024195', '78415 Flores Springs, Port Jason, FL 95083', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(106, 2025105, 'caleb.davis', '$2y$10$FE8FL6rkTPS5hYI7ma1ReOP4TRipt2MKEKZ1eas2wOXXCKFPorJt.', 'caleb.davis', 'weaverchelsey@gmail.com', 'student', 'Caleb', 'Ryan', 'Davis', '2006-06-05', 19, '09109770745', '61991 Rivas Streets Apt. 891, New Emilyberg, WI 92934', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(107, 2025106, 'michelle.atkins', '$2y$10$/U76aMeU6wAJ/lSMMJSgaOHDP80EqvcFZwBQlqzJgY3Q9F38krF6i', 'michelle.atkins', 'reginald23@underwood-graham.com', 'student', 'Michelle', 'Zachary', 'Atkins', '2006-12-17', 18, '09229065151', 'USCGC Douglas, FPO AA 94966', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(108, 2025107, 'sandra.andrews', '$2y$10$AANWuQQ5vyOCaRaMxLg2O.0LFIfXEN5134fHSMyXi/3wPOM./OemC', 'sandra.andrews', 'pgarner@daniels.com', 'student', 'Sandra', 'Andrew', 'Andrews', '2006-08-04', 19, '09712386003', '75324 Jacob Forks, Silvabury, UT 11760', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(109, 2025108, 'ashley.smith', '$2y$10$wsAGUcdfVfc2GkmO/pr4PeigMVSnZLLgUd4Sp45eLtb8ISCVZzKdi', 'ashley.smith', 'butlerjennifer@jenkins.com', 'student', 'Ashley', 'Jeremy', 'Smith', '2009-07-01', 16, '09500218319', '64593 Caldwell Lodge, Kellyview, VA 08114', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(110, 2025109, 'denise.king', '$2y$10$5DZnEXrbc/1A.lt1l2RpwuHJwKwcmrd4tGSSIGpbRwQUa4JPSOfj6', 'denise.king', 'christianmullins@hotmail.com', 'student', 'Denise', 'Jesus', 'King', '2005-08-25', 20, '09788161831', '325 Leslie Estates Suite 687, Port Diana, SD 03695', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(111, 2025110, 'nathan.gamble', '$2y$10$vZTwJCUiZcv4lfzADfUKMeeDtkO4l001YGzHFRA9uxNGctL1sMz8C', 'nathan.gamble', 'ellisglenn@acosta.com', 'student', 'Nathan', 'Arthur', 'Gamble', '2008-12-10', 16, '09793871968', '017 Andrew Viaduct, North Kristenfort, MN 27880', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(112, 2025111, 'james.simmons', '$2y$10$daHnDE2ste6LpZDr5RomeONEjWUIBDjAKehT31ba12L26OzLsa1OO', 'james.simmons', 'rhonda17@costa-rogers.com', 'student', 'James', 'Kristin', 'Simmons', '2007-09-02', 18, '09296041472', '569 Pitts Ford, Lake Heather, MN 33127', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(113, 2025112, 'joel.roberts', '$2y$10$lQ5YtI//wM1ajZ.U6LGEN.aOwqbWfdI5GCDFDbFdFqv4hvobw.mya', 'joel.roberts', 'michaelfox@garcia-pace.com', 'student', 'Joel', 'Wanda', 'Roberts', '2008-11-10', 16, '09175873066', '5986 Peters Via Apt. 799, West Brianview, MA 60506', 2, 'default.png', 1, NULL, '2025-10-27 10:30:16'),
(114, 2025113, 'chad.wilson', '$2y$10$c4wCdZN/xqbAcxgpTzenjutkpJuOWp7eq.h.EJuBHJKu0Fo/HeWlC', 'chad.wilson', 'finleyjoshua@pena.info', 'student', 'Chad', 'David', 'Wilson', '2004-12-18', 20, '09771334121', '6193 Gary Union Apt. 803, East Steven, NE 89039', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(115, 2025114, 'diane.monroe', '$2y$10$9BQxhGyKkJl3rbKGnaclc.GlKOizkfiTXBSEt2UGmXDMUvvnjsSi2', 'diane.monroe', 'aaron04@armstrong.com', 'student', 'Diane', 'Brian', 'Monroe', '2006-02-20', 19, '09227917513', '98478 Melissa Island, Alexandermouth, CA 75924', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(116, 2025115, 'francis.thornton', '$2y$10$qyXmdCqqa7me2Mjb6Mp5uOquh5tWhCzyb1wFMtbqzLbOIhAt6FXFq', 'francis.thornton', 'woodsnicholas@brown.org', 'student', 'Francis', 'Meagan', 'Thornton', '2009-07-11', 16, '09408644266', 'PSC 1466, Box 9789, APO AE 06337', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(117, 2025116, 'jacqueline.miller', '$2y$10$QL4OnHZYYqqU6DdDN/mEIOtVjyf5ISyJ/maYlp5DZ65YwYTdJdXh6', 'jacqueline.miller', 'brandon04@brown.com', 'student', 'Jacqueline', 'Kristin', 'Miller', '2005-03-29', 20, '09398558614', '00147 Campos Glens Apt. 210, South Markport, SD 03602', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(118, 2025117, 'charles.cardenas', '$2y$10$PvUsojR6W4qujZVTUKZbpuPcrQLC1nK5mqGSV8axkHaluBNL.Z69W', 'charles.cardenas', 'kking@yahoo.com', 'student', 'Charles', 'Joshua', 'Cardenas', '2006-02-28', 19, '09489278268', '045 Nancy Mews, North Jacob, VT 73304', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(119, 2025118, 'pamela.gates', '$2y$10$7QG9LCqlxQxunKZbu0zJI.7ET5TRFM5EDjreb7cDBlvjNzPmvPkdS', 'pamela.gates', 'ryan30@hotmail.com', 'student', 'Pamela', 'Luis', 'Gates', '2005-08-17', 20, '09696131379', '60362 Christine Expressway, New Brooke, MO 38791', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(120, 2025119, 'christopher.lopez', '$2y$10$4I6DoWnrbGpDRXMvuZFdnuhCGmZwHVJBtJ2wsyFEMj/qPzCIna1om', 'christopher.lopez', 'yrobinson@gmail.com', 'student', 'Christopher', 'Mary', 'Lopez', '2009-07-11', 16, '09175324770', '79503 Rodriguez Dam, Lake Bryanhaven, NJ 08702', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(121, 2025120, 'gregory.duran', '$2y$10$z01VzgCdZfSQAnsrTe77ku1lCmxotxia4SYF0BL370vR/x1oWSNFW', 'gregory.duran', 'anthony01@johnson-ortega.info', 'student', 'Gregory', 'Elaine', 'Duran', '2004-10-30', 20, '09601334214', 'PSC 3212, Box 5668, APO AA 11091', 2, 'default.png', 1, NULL, '2025-10-27 10:30:17'),
(122, NULL, 'timothy.evans', '$2y$10$jKVabJO0LreAOlSChmIRSOhLCXpUKcVRROlGaFMBCaMbMer9Cslde', 'timothy.evans', 'laura07@gmail.com', 'adviser', 'Timothy', 'Sean', 'Evans', '1989-11-10', 35, '09182409796', '933 Cruz Common Apt. 209, Lake Tamarastad, GA 96103', 1, 'default.png', 1, '2025-10-29 00:05:44', '2025-10-27 10:30:18'),
(123, NULL, 'chad.walton', '$2y$10$6Oa7qtWVVf.2xyiwtaq/zu5Yh8D7m7eKG3xsTXYl20QxXSx25Na9m', 'chad.walton', 'kristichung@yahoo.com', 'adviser', 'Chad', 'William', 'Walton', '1993-04-05', 32, '09294788072', '65171 Pena Plains, Abigailfort, NE 45573', 4, 'default.png', 1, NULL, '2025-10-27 10:30:18'),
(124, NULL, 'william.hunter', '$2y$10$DL9zunI5v3tQrc6TW87m3u3/pdkyDLuzGA.Tceday7DcLjvqL/rd.', 'william.hunter', 'gcooper@yahoo.com', 'adviser', 'William', 'Stephanie', 'Hunter', '1987-09-16', 38, '09378665463', '3773 Mcgee Fort Apt. 103, Michelleland, ID 67635', 3, 'default.png', 1, NULL, '2025-10-27 10:30:18'),
(125, NULL, 'russell.fisher', '$2y$10$vB/R9wamus/HRlxSvCR9S.iF8iSj9W0wDIYxu0.32FuvP4pHgrQWC', 'russell.fisher', 'dalton53@yahoo.com', 'adviser', 'Russell', 'Kevin', 'Fisher', '1975-05-28', 50, '09260060326', '3875 Anderson Ports, Port Charlesberg, ID 35437', 2, 'default.png', 1, '2025-10-28 03:17:23', '2025-10-27 10:30:18'),
(126, NULL, 'christopher.dawson', '$2y$10$4zXCg0MgWmuwTifUm2I9Puke62IoPNkDNPHQySY49YQAmFHRJSCDe', 'christopher.dawson', 'kelseyfoster@chandler.biz', 'supervisor', 'Christopher', 'Kyle', 'Dawson', '1985-10-07', 40, '09255482308', '058 Carlos Centers Suite 787, Hartton, MD 59204', NULL, 'default.png', 1, '2025-10-29 00:15:21', '2025-10-27 10:30:18'),
(127, NULL, 'robert.perkins', '$2y$10$qwnOYnFZAa0eNQzgBKZuUO/D.Nmn0.hvhtiWjZIjvGj1.3Lz1vQte', 'robert.perkins', 'bartonmelissa@shaw-davidson.com', 'supervisor', 'Robert', 'Mary', 'Perkins', '1989-08-08', 36, '09441472124', '279 Stewart Crossing, Port Paige, MI 98214', NULL, 'default.png', 1, NULL, '2025-10-27 10:30:18'),
(128, NULL, 'joseph.zamora', '$2y$10$ulQYyLnxAAPoVcou2izoWe90mn0TDr5aSNeX1FiglB6UWTTsHPbQC', 'joseph.zamora', 'cynthiaruiz@brown-phillips.info', 'supervisor', 'Joseph', 'Jessica', 'Zamora', '1970-08-03', 55, '09701575288', '86949 Makayla Harbor Apt. 115, Lake Tracytown, CT 80960', NULL, 'default.png', 1, NULL, '2025-10-27 10:30:18'),
(129, NULL, 'joshua.mcintosh', '$2y$10$l.hoODXQf/wGwYsy1PyrpO/DgpIQ3xFMb0IvTBiq9bL4ARa6Zpt.q', 'joshua.mcintosh', 'craigoliver@wu.com', 'supervisor', 'Joshua', 'James', 'Mcintosh', '1970-09-27', 55, '09707584080', '340 Gregory Overpass Apt. 520, Hernandezfort, KY 81493', NULL, 'default.png', 1, NULL, '2025-10-27 10:30:18');

-- --------------------------------------------------------

--
-- Table structure for table `weekly_diary`
--

CREATE TABLE `weekly_diary` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `diary_date` date NOT NULL,
  `activities_performed` text DEFAULT NULL,
  `issues_problems` text DEFAULT NULL,
  `resolutions_done` text DEFAULT NULL,
  `status` enum('draft','submitted','approved') DEFAULT 'draft',
  `prepared_by` varchar(255) DEFAULT NULL,
  `checked_by` varchar(255) DEFAULT 'BEA A. GANTUANGKO',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `working_hours_schedule`
--

CREATE TABLE `working_hours_schedule` (
  `id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `schedule_name` varchar(100) NOT NULL DEFAULT 'Default Schedule',
  `morning_in` time NOT NULL DEFAULT '08:00:00',
  `morning_out` time NOT NULL DEFAULT '11:00:00',
  `afternoon_in` time NOT NULL DEFAULT '13:00:00',
  `afternoon_out` time NOT NULL DEFAULT '16:00:00',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `work_immersion_evaluations`
--

CREATE TABLE `work_immersion_evaluations` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `evaluator_id` int(11) NOT NULL,
  `evaluation_date` date NOT NULL,
  `strand` varchar(255) DEFAULT 'HOME ECONOMICS - DRESSMAKING',
  `track` varchar(255) DEFAULT 'TECHNICAL VOCATIONAL LIVELIHOOD',
  `cooperating_institution` varchar(255) DEFAULT 'JANDJE GENERAL MERCHANDISE',
  `institution_address` varchar(255) DEFAULT 'TAWOG, VALLADOLID, CARCAR CITY, CEBU',
  `work_immersion_teacher` varchar(255) DEFAULT 'BEA A. GANTUANGKO',
  `productivity_rating` int(11) NOT NULL CHECK (`productivity_rating` >= 1 and `productivity_rating` <= 5),
  `productivity_remarks` text DEFAULT NULL,
  `cooperation_rating` int(11) NOT NULL CHECK (`cooperation_rating` >= 1 and `cooperation_rating` <= 5),
  `cooperation_remarks` text DEFAULT NULL,
  `follow_instructions_rating` int(11) NOT NULL CHECK (`follow_instructions_rating` >= 1 and `follow_instructions_rating` <= 5),
  `follow_instructions_remarks` text DEFAULT NULL,
  `get_along_people_rating` int(11) NOT NULL CHECK (`get_along_people_rating` >= 1 and `get_along_people_rating` <= 5),
  `get_along_people_remarks` text DEFAULT NULL,
  `initiative_rating` int(11) NOT NULL CHECK (`initiative_rating` >= 1 and `initiative_rating` <= 5),
  `initiative_remarks` text DEFAULT NULL,
  `attendance_rating` int(11) NOT NULL CHECK (`attendance_rating` >= 1 and `attendance_rating` <= 5),
  `attendance_remarks` text DEFAULT NULL,
  `quality_work_rating` int(11) NOT NULL CHECK (`quality_work_rating` >= 1 and `quality_work_rating` <= 5),
  `quality_work_remarks` text DEFAULT NULL,
  `appearance_rating` int(11) NOT NULL CHECK (`appearance_rating` >= 1 and `appearance_rating` <= 5),
  `appearance_remarks` text DEFAULT NULL,
  `dependability_rating` int(11) NOT NULL CHECK (`dependability_rating` >= 1 and `dependability_rating` <= 5),
  `dependability_remarks` text DEFAULT NULL,
  `competencies_rating` int(11) NOT NULL CHECK (`competencies_rating` >= 1 and `competencies_rating` <= 5),
  `competencies_remarks` text DEFAULT NULL,
  `major_strengths` text NOT NULL,
  `areas_improvement` text NOT NULL,
  `recommendations` text NOT NULL,
  `other_comments` text DEFAULT NULL,
  `total_rating` int(11) GENERATED ALWAYS AS (`productivity_rating` + `cooperation_rating` + `follow_instructions_rating` + `get_along_people_rating` + `initiative_rating` + `attendance_rating` + `quality_work_rating` + `appearance_rating` + `dependability_rating` + `competencies_rating`) STORED,
  `grade_equivalent` decimal(5,2) GENERATED ALWAYS AS ((`productivity_rating` + `cooperation_rating` + `follow_instructions_rating` + `get_along_people_rating` + `initiative_rating` + `attendance_rating` + `quality_work_rating` + `appearance_rating` + `dependability_rating` + `competencies_rating`) / 50 * 100) STORED,
  `evaluator_signature` varchar(255) DEFAULT NULL,
  `status` enum('draft','submitted','approved') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_companies_supervisor` (`supervisor_id`),
  ADD KEY `idx_companies_name` (`company_name`);

--
-- Indexes for table `immersion_placements`
--
ALTER TABLE `immersion_placements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `fk_placement_created_by` (`created_by`),
  ADD KEY `fk_placement_updated_by` (`updated_by`),
  ADD KEY `idx_placements_student` (`student_id`),
  ADD KEY `idx_placements_adviser` (`adviser_id`),
  ADD KEY `idx_placements_supervisor` (`supervisor_id`);

--
-- Indexes for table `immersion_portfolio`
--
ALTER TABLE `immersion_portfolio`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `fk_portfolio_approved_by` (`approved_by`),
  ADD KEY `idx_immersion_portfolio_student` (`student_id`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_login_logs_user` (`user_id`),
  ADD KEY `idx_login_logs_time` (`login_time`);

--
-- Indexes for table `strands`
--
ALTER TABLE `strands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `strand_name` (`strand_name`);

--
-- Indexes for table `strand_tasks`
--
ALTER TABLE `strand_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_strand_tasks_strand` (`strand_id`);

--
-- Indexes for table `student_attendance`
--
ALTER TABLE `student_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`,`record_date`),
  ADD KEY `fk_attendance_verifier` (`verified_by`),
  ADD KEY `idx_student_attendance_student` (`student_id`),
  ADD KEY `idx_student_attendance_date` (`record_date`),
  ADD KEY `idx_verification_status` (`supervisor_verification`,`is_verified`),
  ADD KEY `idx_shift_times` (`morning_time_in`,`afternoon_time_in`,`record_date`);

--
-- Indexes for table `student_task_tracking`
--
ALTER TABLE `student_task_tracking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_sub_activity` (`student_id`,`sub_activity_id`),
  ADD KEY `fk_stt_supervisor` (`supervisor_id`),
  ADD KEY `idx_student_task_tracking_student` (`student_id`),
  ADD KEY `idx_student_task_tracking_task` (`strand_task_id`),
  ADD KEY `fk_stt_sub_activity` (`sub_activity_id`);

--
-- Indexes for table `task_sub_activities`
--
ALTER TABLE `task_sub_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_task_sub` (`strand_task_id`,`display_order`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `fk_users_strand` (`strand_id`);

--
-- Indexes for table `weekly_diary`
--
ALTER TABLE `weekly_diary`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_weekly_diary_student` (`student_id`);

--
-- Indexes for table `working_hours_schedule`
--
ALTER TABLE `working_hours_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_supervisor_active` (`supervisor_id`,`is_active`);

--
-- Indexes for table `work_immersion_evaluations`
--
ALTER TABLE `work_immersion_evaluations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_wie_evaluator` (`evaluator_id`),
  ADD KEY `idx_work_immersion_evaluations_student` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `immersion_placements`
--
ALTER TABLE `immersion_placements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `immersion_portfolio`
--
ALTER TABLE `immersion_portfolio`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `strands`
--
ALTER TABLE `strands`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `strand_tasks`
--
ALTER TABLE `strand_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_attendance`
--
ALTER TABLE `student_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_task_tracking`
--
ALTER TABLE `student_task_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_sub_activities`
--
ALTER TABLE `task_sub_activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

--
-- AUTO_INCREMENT for table `weekly_diary`
--
ALTER TABLE `weekly_diary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `working_hours_schedule`
--
ALTER TABLE `working_hours_schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `work_immersion_evaluations`
--
ALTER TABLE `work_immersion_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `companies`
--
ALTER TABLE `companies`
  ADD CONSTRAINT `fk_companies_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `immersion_placements`
--
ALTER TABLE `immersion_placements`
  ADD CONSTRAINT `fk_placement_adviser` FOREIGN KEY (`adviser_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_placement_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_placement_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_placement_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_placement_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `immersion_portfolio`
--
ALTER TABLE `immersion_portfolio`
  ADD CONSTRAINT `fk_portfolio_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_portfolio_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD CONSTRAINT `fk_login_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `strand_tasks`
--
ALTER TABLE `strand_tasks`
  ADD CONSTRAINT `fk_strand_tasks_strand` FOREIGN KEY (`strand_id`) REFERENCES `strands` (`id`);

--
-- Constraints for table `student_attendance`
--
ALTER TABLE `student_attendance`
  ADD CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_attendance_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `student_task_tracking`
--
ALTER TABLE `student_task_tracking`
  ADD CONSTRAINT `fk_stt_strand_task` FOREIGN KEY (`strand_task_id`) REFERENCES `strand_tasks` (`id`),
  ADD CONSTRAINT `fk_stt_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_stt_sub_activity` FOREIGN KEY (`sub_activity_id`) REFERENCES `task_sub_activities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_stt_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `task_sub_activities`
--
ALTER TABLE `task_sub_activities`
  ADD CONSTRAINT `fk_sub_activity_task` FOREIGN KEY (`strand_task_id`) REFERENCES `strand_tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_strand` FOREIGN KEY (`strand_id`) REFERENCES `strands` (`id`);

--
-- Constraints for table `weekly_diary`
--
ALTER TABLE `weekly_diary`
  ADD CONSTRAINT `fk_wd_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `working_hours_schedule`
--
ALTER TABLE `working_hours_schedule`
  ADD CONSTRAINT `working_hours_schedule_ibfk_1` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `work_immersion_evaluations`
--
ALTER TABLE `work_immersion_evaluations`
  ADD CONSTRAINT `fk_wie_evaluator` FOREIGN KEY (`evaluator_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_wie_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
