-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql303.infinityfree.com
-- Generation Time: Dec 10, 2026 at 12:25 PM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_43446749_ahsfhris`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `employee_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 10, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 001; Name: Hassan Saheed; Job Title: State Coordinator; Department ID: 1; Login account created successfully.', '127.0.0.1', '2026-11-18 16:23:27'),
(2, 1, 11, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 002; Name: Modupe; Job Title: State Programme Manager; Department ID: 1; Login account created successfully.', '127.0.0.1', '2026-11-18 16:26:13'),
(3, 1, 12, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 086; Name: Abdulwasiu Abdulrauf; Job Title: IT and Communication Officer; Department ID: 6; Login account created successfully.', '127.0.0.1', '2026-11-18 16:27:21'),
(4, 1, 13, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 087; Name: Nazir Muhammad; Job Title: IT and Communication Assistant; Department ID: 6; Login account created successfully.', '127.0.0.1', '2026-11-18 16:29:12'),
(5, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 16:31:42'),
(6, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 16:32:04'),
(7, 9, 10, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 17:32:58.', '127.0.0.1', '2026-11-18 16:32:58'),
(8, 9, 10, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 17:33:07.', '127.0.0.1', '2026-11-18 16:33:07'),
(9, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 16:35:10'),
(10, 10, 11, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 17:35:28.', '127.0.0.1', '2026-11-18 16:35:28'),
(11, 10, 11, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 17:39:25.', '127.0.0.1', '2026-11-18 16:39:25'),
(12, 10, 11, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 16:42:14'),
(13, 12, 13, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 16:42:36'),
(14, 12, 13, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 17:46:21.', '127.0.0.1', '2026-11-18 16:46:21'),
(15, 12, 13, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 17:46:31.', '127.0.0.1', '2026-11-18 16:46:31'),
(16, 12, 13, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 16:46:57'),
(17, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 16:46:59'),
(18, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 17:03:02'),
(19, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 17:03:13'),
(20, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 18:03:34.', '127.0.0.1', '2026-11-18 17:03:34'),
(21, 11, 12, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 18:03:44.', '127.0.0.1', '2026-11-18 17:03:44'),
(22, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 18:10:03.', '127.0.0.1', '2026-11-18 17:10:03'),
(23, 11, 12, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 18:10:16.', '127.0.0.1', '2026-11-18 17:10:16'),
(24, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 18:15:10.', '127.0.0.1', '2026-11-18 17:15:10'),
(25, 11, 12, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 18:15:17.', '127.0.0.1', '2026-11-18 17:15:17'),
(26, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 18:27:23.', '127.0.0.1', '2026-11-18 17:27:23'),
(27, 11, 12, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 18:27:56.', '127.0.0.1', '2026-11-18 17:27:56'),
(28, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 22:11:28.', '127.0.0.1', '2026-11-18 21:11:28'),
(29, 11, 12, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 22:11:41.', '127.0.0.1', '2026-11-18 21:11:41'),
(30, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 21:17:03'),
(31, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:17:23'),
(32, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 21:19:36'),
(33, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:19:43'),
(34, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:25:48'),
(35, 9, 10, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 22:38:43.', '127.0.0.1', '2026-11-18 21:38:43'),
(36, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 21:42:06'),
(37, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:42:10'),
(38, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 21:43:04'),
(39, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:43:09'),
(40, 9, 10, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 22:43:17.', '127.0.0.1', '2026-11-18 21:43:17'),
(41, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 21:43:32'),
(42, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:43:38'),
(43, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 22:43:49.', '127.0.0.1', '2026-11-18 21:43:49'),
(44, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 22:45:15.', '127.0.0.1', '2026-11-18 21:45:15'),
(45, 11, 12, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 22:45:31.', '127.0.0.1', '2026-11-18 21:45:31'),
(46, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 21:45:35'),
(47, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:45:42'),
(48, 10, 11, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-18 at 22:45:49.', '127.0.0.1', '2026-11-18 21:45:49'),
(49, 10, 11, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-18 at 22:46:03.', '127.0.0.1', '2026-11-18 21:46:03'),
(50, 10, 11, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 21:51:48'),
(51, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 21:51:52'),
(52, 1, 12, 'ATTENDANCE_UPDATED', 'Attendance updated for employee ID 12. Date: 2026-11-18. Status: Late.', '127.0.0.1', '2026-11-18 21:58:52'),
(53, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-18 22:03:25'),
(54, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-18 22:03:28'),
(55, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 09:50:11'),
(56, 1, 14, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 003; Name: Felix Victor; Job Title: M & E Officer; Department ID: 10; Login account created successfully.', '::1', '2026-11-19 09:52:15'),
(57, 13, 14, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 09:53:30'),
(58, 13, 14, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-19 at 10:53:50.', '::1', '2026-11-19 09:53:50'),
(59, 13, 14, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-19 at 10:54:08.', '::1', '2026-11-19 09:54:08'),
(60, 13, 14, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 09:54:10'),
(61, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 09:54:16'),
(62, 1, 15, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 004; Name: Philip Daniel; Job Title: Warehouse Manager; Department ID: 3; Login account created successfully.', '127.0.0.1', '2026-11-19 09:56:12'),
(63, 14, 15, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 09:56:26'),
(64, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:13:56'),
(65, 1, 16, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 005; Name: Fatima Suffi; Job Title: Finance Manager; Department ID: 2; Login account created successfully.', '::1', '2026-11-19 10:16:08'),
(66, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:16:29'),
(67, 15, 16, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:16:36'),
(68, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:25:15'),
(69, 1, 17, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 006; Name: Damilare John; Job Title: Finance Officer; Department ID: 2; Login account created successfully.', '::1', '2026-11-19 10:29:44'),
(70, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:29:54'),
(71, 16, 17, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:30:01'),
(72, 16, 17, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:30:23'),
(73, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:30:32'),
(74, 1, 18, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 007; Name: Mary John; Job Title: Finance Assistant; Department ID: 2; Login account created successfully.', '::1', '2026-11-19 10:32:47'),
(75, 17, 18, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:33:02'),
(76, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:36:34'),
(77, 1, 19, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 008; Name: Alkali Kamisu; Job Title: WASH Officer; Department ID: 4; Login account created successfully.', '::1', '2026-11-19 10:38:51'),
(78, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:39:01'),
(79, 18, 19, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:39:07'),
(80, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:40:11'),
(81, 1, 20, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 009; Name: Khadija Musbau; Job Title: MHPSS Officer; Department ID: 4; Login account created successfully.', '::1', '2026-11-19 10:42:29'),
(82, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:42:37'),
(83, 19, 20, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:42:44'),
(84, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:44:24'),
(85, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:44:37'),
(86, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:44:41'),
(87, 1, 21, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 010; Name: Abusuffyan Sabiu; Job Title: FSL Officer; Department ID: 4; Login account created successfully.', '::1', '2026-11-19 10:48:28'),
(88, 20, 21, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:48:56'),
(89, 20, 21, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:49:25'),
(90, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:49:39'),
(91, 1, 22, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 011; Name: Hauwau Yushau; Job Title: Programme Officer; Department ID: 4; Login account created successfully.', '::1', '2026-11-19 10:50:57'),
(92, 21, 22, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:51:11'),
(93, 21, 22, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:51:30'),
(94, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:51:32'),
(95, 1, 23, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 012; Name: Musa Jamilu; Job Title: Nutrition Officer; Department ID: 5; Login account created successfully.', '::1', '2026-11-19 10:54:42'),
(96, 22, 23, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:55:27'),
(97, 22, 23, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:55:49'),
(98, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:55:50'),
(99, 1, 24, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 013; Name: Samuel Desmond; Job Title: Nutrition Officer; Department ID: 5; Login account created successfully.', '::1', '2026-11-19 10:57:46'),
(100, 23, 24, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:58:24'),
(101, 23, 24, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 10:58:59'),
(102, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 10:59:01'),
(103, 1, 25, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 014; Name: Innocent Zulu; Job Title: Nutrition Officer; Department ID: 5; Login account created successfully.', '::1', '2026-11-19 11:03:46'),
(104, 24, 25, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:04:22'),
(105, 24, 25, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 11:04:53'),
(106, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:04:54'),
(107, 1, 26, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 015; Name: Kazai Adam; Job Title: Nutrition Assistant; Department ID: 5; Login account created successfully.', '::1', '2026-11-19 11:06:42'),
(108, 25, 26, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:07:20'),
(109, 25, 26, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-19 at 12:08:09.', '::1', '2026-11-19 11:08:09'),
(110, 25, 26, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-19 at 12:08:26.', '::1', '2026-11-19 11:08:27'),
(111, 25, 26, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 11:08:58'),
(112, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:09:00'),
(113, 1, 27, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 016; Name: Zarah Garba; Job Title: Nutrition Assistant; Department ID: 5; Login account created successfully.', '::1', '2026-11-19 11:10:59'),
(114, 26, 27, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:11:57'),
(115, 26, 27, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-19 at 12:12:24.', '::1', '2026-11-19 11:12:24'),
(116, 26, 27, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-19 at 12:12:34.', '::1', '2026-11-19 11:12:34'),
(117, 26, 27, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 11:12:41'),
(118, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:12:54'),
(119, 1, 28, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 017; Name: Johnatan Mamdi; Job Title: Security Officer; Department ID: 9; Login account created successfully.', '::1', '2026-11-19 11:14:23'),
(120, 27, 28, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:14:52'),
(121, 27, 28, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 11:25:32'),
(122, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:25:35'),
(123, 1, 29, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 018; Name: Ishaq Kamisu; Job Title: Security Assistant; Department ID: 9; Login account created successfully.', '::1', '2026-11-19 11:44:03'),
(124, 28, 29, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:44:39'),
(125, 28, 29, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 11:45:51'),
(126, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:45:52'),
(127, 1, 30, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 019; Name: Funmi Peter; Job Title: M & E Assistant; Department ID: 10; Login account created successfully.', '::1', '2026-11-19 11:49:46'),
(128, 29, 30, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:50:17'),
(129, 29, 30, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 11:50:50'),
(130, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:50:59'),
(131, 1, 31, 'EMPLOYEE_REGISTERED', 'New employee registered. Staff ID: 020; Name: Halima Hamidu; Job Title: Janitor; Department ID: 7; Login account created successfully.', '::1', '2026-11-19 11:57:37'),
(132, 30, 31, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:58:00'),
(133, 30, 31, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 11:58:25'),
(134, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 11:58:27'),
(135, 1, 12, 'ATTENDANCE_RECORDED', 'Attendance recorded for employee ID 12. Date: 2026-11-19. Status: Present.', '::1', '2026-11-19 12:09:51'),
(136, 1, 16, 'ATTENDANCE_RECORDED', 'Attendance recorded for employee ID 16. Date: 2026-11-19. Status: Present.', '::1', '2026-11-19 12:10:20'),
(137, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 12:52:30'),
(138, 12, 13, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 12:52:39'),
(139, 12, 13, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-19 at 13:52:48.', '::1', '2026-11-19 12:52:48'),
(140, 12, 13, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 10 for 2026-11-16.', '::1', '2026-11-19 12:54:03'),
(141, 12, 13, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 11 for 2026-11-17.', '::1', '2026-11-19 12:55:06'),
(142, 12, 13, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 12 for 2026-11-19.', '::1', '2026-11-19 12:56:36'),
(143, 12, 13, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 13 for 2026-11-18.', '::1', '2026-11-19 13:06:56'),
(144, 12, 13, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 13:07:08'),
(145, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 13:07:13'),
(146, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 13:08:21'),
(147, 12, 13, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 13:08:26'),
(148, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: B.SC', '127.0.0.1', '2026-11-19 13:16:39'),
(149, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Computer Engineering Certificate', '127.0.0.1', '2026-11-19 13:21:29'),
(150, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Computer Certificate', '127.0.0.1', '2026-11-19 13:23:29'),
(151, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Computer Certificate', '::1', '2026-11-19 13:30:45'),
(152, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Computer Certificate', '::1', '2026-11-19 13:33:03'),
(153, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Birth Certificate', '127.0.0.1', '2026-11-19 14:09:53'),
(154, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Birth Certificate', '127.0.0.1', '2026-11-19 14:12:25'),
(155, 12, 13, 'TIMESHEET_SUBMITTED', 'Employee submitted weekly timesheet for 2026-11-16 to 2026-11-22.', '127.0.0.1', '2026-11-19 15:17:59'),
(156, 12, 13, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 15:18:09'),
(157, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 15:18:14'),
(158, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 15:18:51'),
(159, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 15:19:11'),
(160, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 15:54:51'),
(161, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 15:54:54'),
(162, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 16:01:17'),
(163, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 16:01:20'),
(164, 1, 13, 'QUALIFICATION_VERIFIED', 'Qualification: B.SC. Decision: Verified. Reason:', '127.0.0.1', '2026-11-19 16:25:27'),
(165, 1, 13, 'QUALIFICATION_VERIFIED', 'Qualification: Computer Engineering Certificate. Decision: Verified. Reason:', '127.0.0.1', '2026-11-19 16:25:35');
INSERT INTO `activity_logs` (`id`, `user_id`, `employee_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(166, 1, 13, 'QUALIFICATION_VERIFIED', 'Qualification: Birth Certificate. Decision: Verified. Reason:', '127.0.0.1', '2026-11-19 16:25:42'),
(167, 1, 13, 'QUALIFICATION_VERIFIED', 'Qualification: Computer Certificate. Decision: Verified. Reason:', '127.0.0.1', '2026-11-19 16:25:47'),
(168, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 16:26:07'),
(169, 12, 13, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 16:26:14'),
(170, 12, 13, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-19 at 17:26:22.', '127.0.0.1', '2026-11-19 16:26:22'),
(171, 12, 13, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 16:29:30'),
(172, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 16:29:35'),
(173, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 16:31:23'),
(174, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 16:31:29'),
(175, 9, 10, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-19 at 17:49:46.', '127.0.0.1', '2026-11-19 16:49:46'),
(176, 9, 10, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-19 at 17:49:54.', '127.0.0.1', '2026-11-19 16:49:54'),
(177, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 16:50:41'),
(178, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 16:50:43'),
(179, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 16:51:41'),
(180, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 16:51:44'),
(181, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 16:59:31'),
(182, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 16:59:36'),
(183, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:01:01'),
(184, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:03:04'),
(185, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:03:23'),
(186, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:03:27'),
(187, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:04:07'),
(188, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:04:12'),
(189, 9, 10, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 14 for 2026-11-16.', '127.0.0.1', '2026-11-19 17:05:29'),
(190, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:10:39'),
(191, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:10:41'),
(192, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:13:46'),
(193, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:13:49'),
(194, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:15:15'),
(195, 13, 14, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:15:18'),
(196, 13, 14, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 15 for 2026-11-16.', '127.0.0.1', '2026-11-19 17:16:17'),
(197, 13, 14, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 16 for 2026-11-17.', '127.0.0.1', '2026-11-19 17:16:50'),
(198, 13, 14, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 17 for 2026-11-18.', '127.0.0.1', '2026-11-19 17:24:18'),
(199, 13, 14, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 18 for 2026-11-19.', '127.0.0.1', '2026-11-19 17:32:37'),
(200, 13, 14, 'TIMESHEET_SUBMITTED', 'Employee submitted weekly timesheet for 2026-11-16 to 2026-11-22.', '127.0.0.1', '2026-11-19 17:32:50'),
(201, 13, 14, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:32:54'),
(202, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:32:59'),
(203, 9, 10, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 19 for 2026-11-17.', '127.0.0.1', '2026-11-19 17:36:39'),
(204, 9, 10, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 20 for 2026-11-18.', '127.0.0.1', '2026-11-19 17:45:29'),
(205, 9, 10, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 21 for 2026-11-19.', '127.0.0.1', '2026-11-19 17:45:46'),
(206, 9, 10, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 22 for 2026-11-20.', '127.0.0.1', '2026-11-19 17:46:10'),
(207, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:47:04'),
(208, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:47:09'),
(209, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:48:12'),
(210, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:48:17'),
(211, 9, 10, 'TIMESHEET_SUBMITTED', 'Employee submitted weekly timesheet for 2026-11-16 to 2026-11-22.', '127.0.0.1', '2026-11-19 17:53:14'),
(212, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:53:23'),
(213, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:53:25'),
(214, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:54:15'),
(215, 13, 14, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:54:29'),
(216, 13, 14, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 17:55:41'),
(217, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 17:55:43'),
(218, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 18:03:17'),
(219, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 18:04:32'),
(220, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 18:16:22'),
(221, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 18:16:27'),
(222, 10, 11, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 18:18:58'),
(223, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 18:19:00'),
(224, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 18:24:35'),
(225, 31, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 18:24:45'),
(226, 31, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 18:26:28'),
(227, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 18:26:31'),
(228, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 18:53:59'),
(229, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 18:54:04'),
(230, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 20:35:33'),
(231, 13, 14, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 20:35:38'),
(232, 13, 14, 'LOGOUT', 'User successfully logged out of the HRIS.', '::1', '2026-11-19 20:35:45'),
(233, 14, 15, 'LOGIN', 'User successfully logged into the HRIS.', '::1', '2026-11-19 20:35:51'),
(234, 14, 15, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-19 at 21:36:28.', '127.0.0.1', '2026-11-19 20:36:28'),
(235, 14, 15, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-19 at 21:36:35.', '127.0.0.1', '2026-11-19 20:36:35'),
(236, 14, 15, 'TIMESHEET_CREATED', 'Employee created timesheet entry ID 23 for 2026-11-19.', '127.0.0.1', '2026-11-19 20:37:17'),
(237, 14, 15, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 20:37:24'),
(238, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 20:37:32'),
(239, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 20:38:34'),
(240, 12, 13, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 20:39:33'),
(241, 12, 13, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-19 20:42:00'),
(242, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-19 20:42:03'),
(243, 10, 11, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-20 08:24:32'),
(244, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-20 08:24:35'),
(245, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-20 08:44:35'),
(246, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-20 08:44:40'),
(247, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-20 08:45:50'),
(248, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-20 08:45:51'),
(249, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-20 08:47:08'),
(250, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-20 08:47:11'),
(251, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-20 08:48:10'),
(252, 30, 31, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-20 08:48:16'),
(253, 30, 31, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-20 08:53:36'),
(254, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-20 08:53:38'),
(255, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '127.0.0.1', '2026-11-20 08:55:27'),
(256, 30, 31, 'LOGIN', 'User successfully logged into the HRIS.', '127.0.0.1', '2026-11-20 08:55:32'),
(257, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 09:30:31'),
(258, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 09:30:51'),
(259, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.91.105.190', '2026-11-20 10:42:04'),
(260, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 10:42:13'),
(261, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 10:51:42'),
(262, 9, 10, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-20 at 06:03:03.', '102.91.105.190', '2026-11-20 11:03:02'),
(263, 9, 10, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-20 at 12:06:30.', '102.91.105.190', '2026-11-20 11:06:29'),
(264, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.91.105.190', '2026-11-20 11:11:01'),
(265, 10, 11, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 11:11:09'),
(266, 10, 11, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-20 at 12:11:47.', '102.91.105.190', '2026-11-20 11:11:46'),
(267, 10, 11, 'EMPLOYEE_CLOCK_OUT', 'Employee clocked out on 2026-11-20 at 12:12:07.', '102.91.105.190', '2026-11-20 11:12:06'),
(268, 10, 11, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.91.105.190', '2026-11-20 11:12:11'),
(269, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 11:12:20'),
(270, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.91.105.190', '2026-11-20 11:12:46'),
(271, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 11:12:50'),
(272, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.91.105.190', '2026-11-20 11:13:55'),
(273, 12, 13, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.105.190', '2026-11-20 11:14:04'),
(274, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Birth Certificate 2', '102.91.105.190', '2026-11-20 11:34:33'),
(275, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Birth Certificate 2', '102.91.105.190', '2026-11-20 11:35:15'),
(276, 12, 13, 'QUALIFICATION_SUBMITTED', 'Qualification submitted: Birth Certificate', '102.92.25.43', '2026-11-20 11:59:22'),
(277, 12, 13, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-20 at 12:59:41.', '102.92.25.43', '2026-11-20 11:59:41'),
(278, 12, 13, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.25.43', '2026-11-20 13:07:11'),
(279, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.25.43', '2026-11-20 13:07:22'),
(280, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.25.43', '2026-11-20 13:07:44'),
(281, 15, 16, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.25.43', '2026-11-20 13:07:53'),
(282, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.25.43', '2026-11-20 14:13:33'),
(283, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.25.43', '2026-11-20 15:27:49'),
(284, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.98.10', '2026-11-22 22:40:24'),
(285, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.92.151', '2026-11-23 09:39:28'),
(286, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.91.92.151', '2026-11-23 09:43:51'),
(287, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.92.151', '2026-11-23 09:44:00'),
(288, 9, 10, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-23 at 10:44:49.', '102.91.92.151', '2026-11-23 09:44:49'),
(289, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.91.92.151', '2026-11-23 09:46:33'),
(290, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '102.91.92.151', '2026-11-23 09:46:38'),
(291, 11, 12, 'EMPLOYEE_CLOCK_IN', 'Employee clocked in on 2026-11-23 at 10:46:50.', '102.91.92.151', '2026-11-23 09:46:51'),
(292, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.22.121', '2026-12-10 09:51:18'),
(293, 11, 12, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.22.121', '2026-12-10 10:12:44'),
(294, 11, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.22.121', '2026-12-10 10:23:31'),
(295, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.22.121', '2026-12-10 10:25:38'),
(296, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.22.121', '2026-12-10 10:30:03'),
(297, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.22.121', '2026-12-10 10:30:17'),
(298, 9, 10, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.22.121', '2026-12-10 10:34:32'),
(299, 9, 10, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.22.121', '2026-12-10 10:34:38'),
(300, 1, NULL, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.22.121', '2026-12-10 10:34:43'),
(301, 1, NULL, 'LOGOUT', 'User successfully logged out of the HRIS.', '102.92.22.121', '2026-12-10 10:34:50'),
(302, 11, 12, 'LOGIN', 'User successfully logged into the HRIS.', '102.92.22.121', '2026-12-10 10:34:54');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late','On Leave') NOT NULL DEFAULT 'Present',
  `clock_in` time DEFAULT NULL,
  `clock_out` time DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_id`, `attendance_date`, `status`, `clock_in`, `clock_out`, `notes`, `recorded_by`, `date_created`) VALUES
(18, 12, '2026-11-18', 'Late', '08:01:00', '17:00:00', NULL, 1, '2026-11-18 21:45:15'),
(19, 11, '2026-11-18', 'Late', '22:45:49', '22:46:03', NULL, 10, '2026-11-18 21:45:49'),
(21, 14, '2026-11-19', 'Late', '10:53:50', '10:54:08', NULL, 13, '2026-11-19 09:53:50'),
(22, 26, '2026-11-19', 'Late', '12:08:09', '12:08:26', NULL, 25, '2026-11-19 11:08:09'),
(23, 27, '2026-11-19', 'Late', '12:12:24', '12:12:34', NULL, 26, '2026-11-19 11:12:24'),
(24, 12, '2026-11-19', 'Present', '08:00:00', '17:00:00', NULL, 1, '2026-11-19 12:09:51'),
(25, 16, '2026-11-19', 'Present', '07:45:00', '16:30:00', NULL, 1, '2026-11-19 12:10:20'),
(26, 13, '2026-11-19', 'Late', '13:52:48', '17:26:22', NULL, 12, '2026-11-19 12:52:48'),
(27, 10, '2026-11-19', 'Late', '17:49:46', '17:49:54', NULL, 9, '2026-11-19 16:49:46'),
(28, 15, '2026-11-19', 'Late', '21:36:28', '21:36:35', NULL, 14, '2026-11-19 20:36:28'),
(29, 10, '2026-11-18', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(30, 11, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(31, 13, '2026-11-18', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(32, 17, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(33, 18, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(34, 19, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(35, 20, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(36, 21, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(37, 22, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(38, 23, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(39, 24, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(40, 25, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(41, 28, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(42, 29, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(43, 30, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(44, 31, '2026-11-19', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-20 08:53:38'),
(45, 10, '2026-11-20', 'Present', '06:03:03', '12:06:30', NULL, 9, '2026-11-20 11:03:02'),
(46, 11, '2026-11-20', 'Late', '12:11:47', '12:12:07', NULL, 10, '2026-11-20 11:11:46'),
(47, 13, '2026-11-20', 'Late', '12:59:41', NULL, NULL, 12, '2026-11-20 11:59:41'),
(48, 10, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(49, 11, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(50, 13, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(51, 14, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(52, 14, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(53, 15, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(54, 15, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(55, 16, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(56, 16, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(57, 17, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(58, 17, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(59, 18, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(60, 18, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(61, 19, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(62, 19, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(63, 20, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(64, 20, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(65, 21, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(66, 21, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(67, 22, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(68, 22, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(69, 23, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(70, 23, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(71, 24, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(72, 24, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(73, 25, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(74, 25, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(75, 26, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(76, 26, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(77, 27, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(78, 27, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(79, 28, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(80, 28, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(81, 29, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(82, 29, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(83, 30, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(84, 30, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(85, 31, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(86, 31, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:40:25'),
(87, 12, '2026-11-20', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:42:12'),
(88, 12, '2026-11-21', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-22 22:42:12'),
(89, 10, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(90, 11, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(91, 12, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(92, 13, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(93, 14, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(94, 15, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(95, 16, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(96, 17, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(97, 18, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(98, 19, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(99, 20, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(100, 21, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(101, 22, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(102, 23, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(103, 24, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(104, 25, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(105, 26, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(106, 27, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(107, 28, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(108, 29, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(109, 30, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(110, 31, '2026-11-22', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-11-23 09:39:28'),
(111, 10, '2026-11-23', 'Late', '10:44:49', NULL, NULL, 9, '2026-11-23 09:44:49'),
(112, 12, '2026-11-23', 'Late', '10:46:50', NULL, NULL, 11, '2026-11-23 09:46:51'),
(113, 10, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(114, 10, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(115, 10, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(116, 10, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(117, 10, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(118, 10, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(119, 10, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(120, 10, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(121, 10, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(122, 10, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(123, 10, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(124, 10, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(125, 10, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(126, 10, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(127, 10, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(128, 10, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(129, 11, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(130, 11, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(131, 11, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(132, 11, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(133, 11, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(134, 11, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(135, 11, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(136, 11, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(137, 11, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(138, 11, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(139, 11, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(140, 11, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(141, 11, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(142, 11, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(143, 11, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(144, 11, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(145, 11, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(146, 12, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(147, 12, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(148, 12, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(149, 12, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(150, 12, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(151, 12, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(152, 12, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(153, 12, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(154, 12, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(155, 12, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(156, 12, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(157, 12, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(158, 12, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(159, 12, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(160, 12, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(161, 12, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(162, 13, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(163, 13, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(164, 13, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(165, 13, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(166, 13, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(167, 13, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(168, 13, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(169, 13, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(170, 13, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(171, 13, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(172, 13, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(173, 13, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(174, 13, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(175, 13, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(176, 13, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(177, 13, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(178, 13, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(179, 14, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(180, 14, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(181, 14, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(182, 14, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(183, 14, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(184, 14, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(185, 14, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(186, 14, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(187, 14, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(188, 14, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(189, 14, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(190, 14, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(191, 14, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(192, 14, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(193, 14, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(194, 14, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(195, 14, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(196, 15, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(197, 15, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(198, 15, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(199, 15, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(200, 15, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(201, 15, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(202, 15, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(203, 15, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(204, 15, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(205, 15, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(206, 15, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(207, 15, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(208, 15, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(209, 15, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(210, 15, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(211, 15, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(212, 15, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(213, 16, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(214, 16, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(215, 16, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36');
INSERT INTO `attendance` (`id`, `employee_id`, `attendance_date`, `status`, `clock_in`, `clock_out`, `notes`, `recorded_by`, `date_created`) VALUES
(216, 16, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(217, 16, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(218, 16, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(219, 16, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(220, 16, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(221, 16, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(222, 16, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(223, 16, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(224, 16, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(225, 16, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(226, 16, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(227, 16, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(228, 16, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(229, 16, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(230, 17, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(231, 17, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(232, 17, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(233, 17, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(234, 17, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(235, 17, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(236, 17, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(237, 17, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(238, 17, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(239, 17, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(240, 17, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(241, 17, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(242, 17, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(243, 17, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(244, 17, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(245, 17, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(246, 17, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(247, 18, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(248, 18, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(249, 18, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(250, 18, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(251, 18, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(252, 18, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(253, 18, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(254, 18, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(255, 18, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(256, 18, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(257, 18, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(258, 18, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(259, 18, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(260, 18, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(261, 18, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(262, 18, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(263, 18, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(264, 19, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(265, 19, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(266, 19, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(267, 19, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(268, 19, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(269, 19, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(270, 19, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(271, 19, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(272, 19, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(273, 19, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(274, 19, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:36'),
(275, 19, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(276, 19, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(277, 19, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(278, 19, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(279, 19, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(280, 19, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(281, 20, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(282, 20, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(283, 20, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(284, 20, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(285, 20, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(286, 20, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(287, 20, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(288, 20, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(289, 20, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(290, 20, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(291, 20, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(292, 20, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(293, 20, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(294, 20, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(295, 20, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(296, 20, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(297, 20, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(298, 21, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(299, 21, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(300, 21, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(301, 21, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(302, 21, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(303, 21, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(304, 21, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(305, 21, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(306, 21, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(307, 21, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(308, 21, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(309, 21, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(310, 21, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(311, 21, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(312, 21, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(313, 21, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(314, 21, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(315, 22, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(316, 22, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(317, 22, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(318, 22, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(319, 22, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(320, 22, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(321, 22, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(322, 22, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(323, 22, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(324, 22, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(325, 22, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(326, 22, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(327, 22, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(328, 22, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(329, 22, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(330, 22, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(331, 22, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(332, 23, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(333, 23, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(334, 23, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(335, 23, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(336, 23, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(337, 23, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(338, 23, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(339, 23, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(340, 23, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(341, 23, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(342, 23, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(343, 23, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(344, 23, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(345, 23, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(346, 23, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(347, 23, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(348, 23, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(349, 24, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(350, 24, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(351, 24, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(352, 24, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(353, 24, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(354, 24, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(355, 24, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(356, 24, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(357, 24, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(358, 24, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(359, 24, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(360, 24, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(361, 24, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(362, 24, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(363, 24, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(364, 24, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(365, 24, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(366, 25, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(367, 25, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(368, 25, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(369, 25, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(370, 25, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(371, 25, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(372, 25, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(373, 25, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(374, 25, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(375, 25, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(376, 25, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(377, 25, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(378, 25, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(379, 25, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(380, 25, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(381, 25, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(382, 25, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(383, 26, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(384, 26, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(385, 26, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(386, 26, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(387, 26, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(388, 26, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(389, 26, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(390, 26, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(391, 26, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(392, 26, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(393, 26, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(394, 26, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(395, 26, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(396, 26, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(397, 26, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(398, 26, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(399, 26, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(400, 27, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(401, 27, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(402, 27, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(403, 27, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(404, 27, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(405, 27, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(406, 27, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(407, 27, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(408, 27, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(409, 27, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37');
INSERT INTO `attendance` (`id`, `employee_id`, `attendance_date`, `status`, `clock_in`, `clock_out`, `notes`, `recorded_by`, `date_created`) VALUES
(410, 27, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(411, 27, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(412, 27, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(413, 27, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(414, 27, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(415, 27, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(416, 27, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(417, 28, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(418, 28, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(419, 28, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(420, 28, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(421, 28, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(422, 28, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(423, 28, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(424, 28, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(425, 28, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(426, 28, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(427, 28, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(428, 28, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(429, 28, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(430, 28, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(431, 28, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(432, 28, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(433, 28, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(434, 29, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(435, 29, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(436, 29, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(437, 29, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(438, 29, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(439, 29, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(440, 29, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(441, 29, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(442, 29, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(443, 29, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(444, 29, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(445, 29, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(446, 29, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(447, 29, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(448, 29, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(449, 29, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(450, 29, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(451, 30, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(452, 30, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(453, 30, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(454, 30, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(455, 30, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(456, 30, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(457, 30, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(458, 30, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(459, 30, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(460, 30, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(461, 30, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(462, 30, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(463, 30, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(464, 30, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(465, 30, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(466, 30, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(467, 30, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(468, 31, '2026-11-23', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(469, 31, '2026-11-24', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(470, 31, '2026-11-25', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(471, 31, '2026-11-26', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(472, 31, '2026-11-27', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(473, 31, '2026-11-28', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(474, 31, '2026-11-29', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(475, 31, '2026-11-30', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(476, 31, '2026-12-01', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(477, 31, '2026-12-02', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(478, 31, '2026-12-03', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(479, 31, '2026-12-04', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(480, 31, '2026-12-05', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(481, 31, '2026-12-06', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(482, 31, '2026-12-07', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(483, 31, '2026-12-08', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37'),
(484, 31, '2026-12-09', 'Absent', NULL, NULL, 'Auto-marked: no clock-in', NULL, '2026-12-10 10:23:37');

-- --------------------------------------------------------

--
-- Table structure for table `certificate_reminders`
--

CREATE TABLE `certificate_reminders` (
  `id` int(11) NOT NULL,
  `qualification_id` int(11) NOT NULL,
  `reminder_date` date NOT NULL,
  `reminder_status` enum('Pending','Sent','Completed') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `department_name`) VALUES
(4, 'CBM Project'),
(2, 'Finance'),
(8, 'Human Resources'),
(6, 'IT and Communication'),
(7, 'Janitorial'),
(3, 'Logistics'),
(1, 'Management'),
(10, 'Monitoring and Evaluation'),
(9, 'Security'),
(5, 'TSFP Project');

-- --------------------------------------------------------

--
-- Table structure for table `department_supervisors`
--

CREATE TABLE `department_supervisors` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `supervisor_user_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `date_assigned` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `department_supervisors`
--

INSERT INTO `department_supervisors` (`id`, `department_id`, `supervisor_user_id`, `assigned_by`, `date_assigned`) VALUES
(2, 2, 15, 1, '2026-11-19 12:04:49'),
(3, 6, 9, 1, '2026-11-18 21:54:01'),
(4, 3, 10, 1, '2026-11-19 12:06:14'),
(5, 10, 9, 1, '2026-11-18 21:54:45'),
(6, 4, 21, 1, '2026-11-19 12:02:19'),
(9, 7, 10, 1, '2026-11-19 12:07:17'),
(10, 9, 10, 1, '2026-11-19 12:07:46'),
(11, 5, 10, 1, '2026-11-19 12:08:16');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `department_id` int(11) NOT NULL,
  `job_title` varchar(150) NOT NULL,
  `project_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `employment_status` enum('Active','Inactive','On Leave') NOT NULL DEFAULT 'Active',
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `staff_id`, `full_name`, `department_id`, `job_title`, `project_name`, `email`, `phone`, `employment_status`, `date_created`) VALUES
(10, '001', 'Hassan Saheed', 1, 'State Coordinator', 'AHSF', 'Hassan@gmail.com', '08114147777', 'Active', '2026-11-18 16:23:27'),
(11, '002', 'Modupe', 1, 'State Programme Manager', 'AHSF', 'modupe@gmail.com', '08102000000', 'Active', '2026-11-18 16:26:13'),
(12, '086', 'Abdulwasiu Abdulrauf', 6, 'IT and Communication Officer', 'TSFP', 'abdulwasiu@gmail.com', '08164100724', 'Active', '2026-11-18 16:27:21'),
(13, '087', 'Nazir Muhammad', 6, 'IT and Communication Assistant', 'TSFP', 'nazir@gmail.com', '08112121212', 'Active', '2026-11-18 16:29:12'),
(14, '003', 'Felix Victor', 10, 'M & E Officer', 'CBM project', 'Felix@yahoo.com', '0123789666', 'Active', '2026-11-19 09:52:15'),
(15, '004', 'Philip Daniel', 3, 'Warehouse Manager', 'TSFP', 'philip@gmail.com', '23460608855', 'Active', '2026-11-19 09:56:12'),
(16, '005', 'Fatima Suffi', 2, 'Finance Manager', 'AHSF', 'fatima@gmail.com', '081774444444', 'Active', '2026-11-19 10:16:08'),
(17, '006', 'Damilare John', 2, 'Finance Officer', 'TSFP', 'damilar@gmail.com', '07099665552', 'Active', '2026-11-19 10:29:44'),
(18, '007', 'Mary John', 2, 'Finance Assistant', 'TSFP', 'mary@gmail.com', '070448889999', 'Active', '2026-11-19 10:32:47'),
(19, '008', 'Alkali Kamisu', 4, 'WASH Officer', 'CBM', 'alkali@gmail.com', '4445556666', 'Active', '2026-11-19 10:38:51'),
(20, '009', 'Khadija Musbau', 4, 'MHPSS Officer', 'CBM', 'khadija@gmail.com', '5544788999', 'Active', '2026-11-19 10:42:29'),
(21, '010', 'Abusuffyan Sabiu', 4, 'FSL Officer', 'CBM', 'abu@gmail.com', '99665584', 'Active', '2026-11-19 10:48:28'),
(22, '011', 'Hauwau Yushau', 4, 'Programme Officer', 'CBM', 'hauwau@gmail.com', '554477889', 'Active', '2026-11-19 10:50:57'),
(23, '012', 'Musa Jamilu', 5, 'Nutrition Officer', 'TSFP', 'musa@gmail.com', '9988774455', 'Active', '2026-11-19 10:54:42'),
(24, '013', 'Samuel Desmond', 5, 'Nutrition Officer', 'TSFP', 'samuel@gmail.com', '744455599665', 'Active', '2026-11-19 10:57:46'),
(25, '014', 'Innocent Zulu', 5, 'Nutrition Officer', 'TSFP', 'innocent@gmail.com', '89445755621', 'Active', '2026-11-19 11:03:46'),
(26, '015', 'Kazai Adam', 5, 'Nutrition Assistant', 'TSFP', 'kazai@gmail.com', '58844112', 'Active', '2026-11-19 11:06:42'),
(27, '016', 'Zarah Garba', 5, 'Nutrition Assistant', 'TSFP', 'zarah@gmail.com', '2211144778', 'Active', '2026-11-19 11:10:59'),
(28, '017', 'Johnatan Mamdi', 9, 'Security Officer', 'AHSF', 'johnatan@gmail.com', '998855114', 'Active', '2026-11-19 11:14:23'),
(29, '018', 'Ishaq Kamisu', 9, 'Security Assistant', 'TSFP', 'ishaq@yahoo.com', '758963214', 'Active', '2026-11-19 11:44:03'),
(30, '019', 'Funmi Peter', 10, 'M & E Assistant', 'TSFP', 'funmi@gmail.com', '1455622566', 'Active', '2026-11-19 11:49:46'),
(31, '020', 'Halima Hamidu', 7, 'Janitor', 'AHSF', '', '0812222222222', 'Active', '2026-11-19 11:57:36');

-- --------------------------------------------------------

--
-- Table structure for table `employee_contracts`
--

CREATE TABLE `employee_contracts` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `contract_type` varchar(100) DEFAULT 'One-Year Renewable',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `monthly_salary` decimal(12,2) DEFAULT NULL,
  `contract_status` enum('Draft','Active','Renewed','Expired','Terminated') NOT NULL DEFAULT 'Draft',
  `renewal_notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `contract_duration` varchar(100) DEFAULT NULL,
  `benefits` text DEFAULT NULL,
  `contract_terms` longtext DEFAULT NULL,
  `renewal_status` enum('Pending','Due for Renewal','Renewed','Not Renewed','Expired') NOT NULL DEFAULT 'Pending',
  `letter_path` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_contracts`
--

INSERT INTO `employee_contracts` (`id`, `employee_id`, `contract_type`, `start_date`, `end_date`, `monthly_salary`, `contract_status`, `renewal_notes`, `created_by`, `date_created`, `contract_duration`, `benefits`, `contract_terms`, `renewal_status`, `letter_path`, `updated_at`) VALUES
(7, 12, 'One-Year Renewable', '2026-01-05', '2027-01-05', 400000.00, 'Active', NULL, 1, '2026-11-19 15:24:23', NULL, NULL, NULL, 'Pending', NULL, '2026-11-19 15:24:23'),
(8, 13, 'One-Year Renewable', '2026-06-04', '2027-06-04', 350000.00, 'Active', NULL, 1, '2026-11-19 15:52:03', 'One Year', 'Basic Salary\r\n	Base Pay	₦270,000	Monthly	Core remuneration; basis for statutory calculations.\r\nHousing Allowance\r\n	Cash Allowance	₦50,000 	Monthly	Paid with salary; subject to PAYE income tax.\r\nTransport Allowance\r\n	Cash Allowance	₦30,000 (or [X]% of basic)	Monthly	Covers commuting; subject to PAYE income tax.\r\nPension Contribution\r\n	Statutory Benefit	Employer: 10% of monthly emoluments\r\nEmployee: 8% of monthly emoluments	Monthly	Remitted to employee’s Retirement Savings Account (RSA); tax-exempt under statutory rules.\r\nHealth Insurance (HMO)\r\n	Non-Cash Benefit	Plan tier at ₦100,000/year \r\n schedule; employer-paid premium generally tax-exempt.\r\nGroup Life Insurance\r\n	Statutory Benefit	Minimum 3x annual total compensation (or higher per policy)	Annual policy	Employer-funded death/disability cover under statutory rules.\r\nLeave / 13th-Month Bonus\r\n	Discretionary / Contractual	₦350,000\r\nMobile / Data / Work Tools\r\n	Expense / Stipend	₦10,000/month or receipt-backed reimbursement	Monthly / As incurred	Specify whether fixed taxable stipend or receipted business reimbursement.', 'TERMS AND CONDITIONS\r\n\r\n1. Parties and Effective Date\r\nThis Agreement is entered into on 05/05/2026 between Albarka Health Spring Foundation (AHSF) and Nazir.\r\n2. Scope of Work\r\nProvider agrees to deliver IT and Communication Services according to the specifications agreed upon by both parties. Any extra work outside this scope requires written approval and may incur additional fees.\r\n3. Intellectual Property\r\nUpon receipt of full payment, Client will own the final approved deliverables created specifically for this project. Provider retains ownership of pre-existing tools, templates, and general methods used to create the work.\r\n4. Confidentiality\r\nBoth parties agree to keep non-public business, financial, or project information shared during the relationship confidential and not disclose it to third parties without permission, except as required by law.\r\n5. Termination\r\nEither party may end this Agreement with [e.g., 7 or 14] days\' written notice. If terminated early, Client agrees to pay for all work completed and expenses approved up to the termination date.', 'Pending', NULL, '2026-11-19 15:52:03'),
(9, 21, 'One-Year Renewable', '2025-12-01', '2027-12-01', 400000.00, 'Active', NULL, 1, '2026-11-19 16:19:38', NULL, NULL, NULL, 'Pending', NULL, '2026-11-19 16:19:38'),
(10, 19, 'One-Year Renewable', '2026-05-05', '2027-11-05', 800000.00, 'Active', NULL, 1, '2026-11-20 10:10:22', NULL, NULL, NULL, 'Pending', NULL, '2026-11-20 10:10:22');

-- --------------------------------------------------------

--
-- Table structure for table `employee_contract_history`
--

CREATE TABLE `employee_contract_history` (
  `id` int(11) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `action_type` varchar(100) NOT NULL,
  `previous_details` longtext DEFAULT NULL,
  `new_details` longtext DEFAULT NULL,
  `action_by` int(11) DEFAULT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_contract_history`
--

INSERT INTO `employee_contract_history` (`id`, `contract_id`, `employee_id`, `action_type`, `previous_details`, `new_details`, `action_by`, `action_date`) VALUES
(1, 2, 6, 'Contract Created', NULL, '{\"contract_type\":\"One-Year Renewable\",\"start_date\":\"2026-10-30\",\"end_date\":\"2027-10-30\",\"monthly_salary\":400000,\"contract_status\":\"Active\",\"renewal_status\":\"Pending\"}', 1, '2026-10-30 21:42:59'),
(2, 3, 7, 'Contract Created', NULL, '{\"contract_type\":\"Probationary Employment\",\"start_date\":\"2026-05-01\",\"end_date\":\"2026-12-01\",\"monthly_salary\":170000,\"contract_status\":\"Active\",\"renewal_status\":\"Pending\"}', 1, '2026-11-01 22:22:42'),
(3, 4, 6, 'Contract Created', NULL, '{\"contract_type\":\"One-Year Renewable\",\"start_date\":\"2026-11-01\",\"end_date\":\"2027-11-17\",\"monthly_salary\":750000,\"contract_status\":\"Active\",\"renewal_status\":\"Pending\"}', 1, '2026-11-18 03:04:29'),
(4, 8, 13, 'Contract Created', NULL, '{\"contract_type\":\"One-Year Renewable\",\"start_date\":\"2026-06-04\",\"end_date\":\"2027-06-04\",\"monthly_salary\":350000,\"contract_status\":\"Active\",\"renewal_status\":\"Pending\"}', 1, '2026-11-19 15:52:03');

-- --------------------------------------------------------

--
-- Table structure for table `employee_qualifications`
--

CREATE TABLE `employee_qualifications` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `qualification_name` varchar(150) NOT NULL,
  `institution` varchar(200) NOT NULL,
  `course_of_study` varchar(150) DEFAULT NULL,
  `graduation_year` year(4) DEFAULT NULL,
  `certificate_number` varchar(100) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `record_type` enum('Academic','Professional','Other') NOT NULL DEFAULT 'Academic',
  `start_date` date DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `verification_status` enum('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_qualifications`
--

INSERT INTO `employee_qualifications` (`id`, `employee_id`, `qualification_name`, `institution`, `course_of_study`, `graduation_year`, `certificate_number`, `date_created`, `record_type`, `start_date`, `issue_date`, `expiry_date`, `verification_status`, `verified_by`, `verified_at`, `document_path`, `notes`, `rejection_reason`) VALUES
(6, 13, 'B.SC', 'Bayero University Kano', 'Computer Science', '2025', '', '2026-11-19 13:16:39', 'Academic', '2020-10-22', '2025-09-15', NULL, 'Verified', 1, '2026-11-19 17:25:27', 'uploads/qualifications/88b507bf5a4db6a4570d861e43954b6b.jpg', 'B.sc Computer Science certificate', NULL),
(7, 13, 'Computer Engineering Certificate', 'Truststack Academy', '', '2026', '', '2026-11-19 13:21:29', 'Professional', '2025-01-10', '2026-05-12', NULL, 'Verified', 1, '2026-11-19 17:25:35', 'uploads/qualifications/faa0f10b25c57d686c79eac6c3b09c92.jpg', 'Professional computer certificate', NULL),
(8, 13, 'Computer Certificate', 'Sample', '', NULL, '', '2026-11-19 13:23:29', 'Professional', NULL, NULL, NULL, 'Verified', 1, '2026-11-19 17:25:47', 'uploads/qualifications/ac3cbf79d391b1f46abc2fe12e872536.jpg', 'Computer certificate', NULL),
(15, 13, 'Birth Certificate', '', '', NULL, '', '2026-11-20 11:59:22', 'Other', NULL, NULL, NULL, 'Pending', NULL, NULL, 'uploads/qualifications/7cf007cef85183c2d34392042485faed.png', '', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_record_correction_requests`
--

CREATE TABLE `employee_record_correction_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `record_type` varchar(100) NOT NULL,
  `field_name` varchar(150) NOT NULL,
  `current_value` text DEFAULT NULL,
  `requested_value` text NOT NULL,
  `reason` text NOT NULL,
  `request_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_supervisors`
--

CREATE TABLE `employee_supervisors` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `supervisor_user_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `date_assigned` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_applications`
--

CREATE TABLE `leave_applications` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` enum('Annual','Sick','Maternity','Paternity','Casual','Compassionate','Other') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  `decision_reason` text DEFAULT NULL,
  `applied_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_applications`
--

INSERT INTO `leave_applications` (`id`, `employee_id`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `decision_reason`, `applied_by`, `reviewed_by`, `application_date`, `reviewed_at`) VALUES
(7, 12, '', '2026-11-20', '2026-11-21', 'Annual leave for rest.', 'Completed', '', 11, 1, '2026-11-20 08:45:40', '2026-11-20 09:45:58');

-- --------------------------------------------------------

--
-- Table structure for table `timesheets`
--

CREATE TABLE `timesheets` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `project_name` varchar(150) DEFAULT NULL,
  `work_description` text DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `break_minutes` int(11) NOT NULL DEFAULT 0,
  `regular_hours` decimal(6,2) NOT NULL DEFAULT 0.00,
  `overtime_hours` decimal(6,2) NOT NULL DEFAULT 0.00,
  `work_days` decimal(4,2) NOT NULL DEFAULT 1.00,
  `timesheet_status` enum('Draft','Submitted','Approved','Returned') NOT NULL DEFAULT 'Draft',
  `entered_by` int(11) DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `supervisor_notes` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `timesheets`
--

INSERT INTO `timesheets` (`id`, `employee_id`, `work_date`, `project_name`, `work_description`, `start_time`, `end_time`, `break_minutes`, `regular_hours`, `overtime_hours`, `work_days`, `timesheet_status`, `entered_by`, `supervisor_id`, `supervisor_notes`, `submitted_at`, `reviewed_at`, `date_created`, `date_updated`) VALUES
(10, 13, '2026-11-16', 'TSFP', 'Communication activities', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Approved', 12, 9, NULL, '2026-11-19 16:17:59', NULL, '2026-11-19 12:54:03', '2026-11-19 15:18:36'),
(11, 13, '2026-11-17', 'TSFP', 'IT and communication activity', '07:49:00', '16:30:00', 40, 8.00, 0.02, 1.00, 'Approved', 12, 9, NULL, '2026-11-19 16:17:59', NULL, '2026-11-19 12:55:06', '2026-11-19 15:18:36'),
(12, 13, '2026-11-19', 'TSFP', 'IT and communication activity', '08:00:00', '16:00:00', 60, 7.00, 0.00, 1.00, 'Approved', 12, 9, NULL, '2026-11-19 16:17:59', NULL, '2026-11-19 12:56:36', '2026-11-19 15:18:36'),
(13, 13, '2026-11-18', 'TSFP', 'IT and communication activity', '08:01:00', '17:00:00', 60, 7.98, 0.00, 1.00, 'Approved', 12, 9, NULL, '2026-11-19 16:17:59', NULL, '2026-11-19 13:06:56', '2026-11-19 15:18:36'),
(14, 10, '2026-11-16', 'AHSF', 'Management of AHSF staffs', '08:00:00', '17:00:00', 0, 8.00, 1.00, 1.00, 'Approved', 9, NULL, NULL, '2026-11-19 18:53:14', NULL, '2026-11-19 17:05:29', '2026-11-19 17:53:44'),
(15, 14, '2026-11-16', 'CBM project', 'Monitored field activities across all implementing sites.', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Submitted', 13, 9, NULL, '2026-11-19 18:32:50', NULL, '2026-11-19 17:16:17', '2026-11-19 17:32:50'),
(16, 14, '2026-11-17', 'CBM project', 'Monitored field activities across all implementing sites.', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Submitted', 13, 9, NULL, '2026-11-19 18:32:50', NULL, '2026-11-19 17:16:50', '2026-11-19 17:32:50'),
(17, 14, '2026-11-18', 'CBM project', 'Monitored field activities across all implementing sites.', '07:45:00', '17:00:00', 60, 8.00, 0.25, 1.00, 'Submitted', 13, 9, NULL, '2026-11-19 18:32:50', NULL, '2026-11-19 17:24:18', '2026-11-19 17:32:50'),
(18, 14, '2026-11-19', 'CBM project', 'Monitored field activities across all implementing sites.', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Submitted', 13, 9, NULL, '2026-11-19 18:32:50', NULL, '2026-11-19 17:32:37', '2026-11-19 17:32:50'),
(19, 10, '2026-11-17', 'AHSF', 'Coordination of AHSF activities', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Approved', 9, NULL, NULL, '2026-11-19 18:53:14', NULL, '2026-11-19 17:36:39', '2026-11-19 17:53:44'),
(20, 10, '2026-11-18', 'AHSF', 'Monitored field activities across all implementing sites.', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Approved', 9, NULL, NULL, '2026-11-19 18:53:14', NULL, '2026-11-19 17:45:29', '2026-11-19 17:53:44'),
(21, 10, '2026-11-19', 'AHSF', 'Monitored field activities across all implementing sites.', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Approved', 9, NULL, NULL, '2026-11-19 18:53:14', NULL, '2026-11-19 17:45:46', '2026-11-19 17:53:44'),
(22, 10, '2026-11-20', 'AHSF', 'Monitored field activities across all implementing sites.', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Approved', 9, NULL, NULL, '2026-11-19 18:53:14', NULL, '2026-11-19 17:46:10', '2026-11-19 17:53:44'),
(23, 15, '2026-11-19', 'TSFP', 'Attended to logistic and supply chain duties', '08:00:00', '17:00:00', 60, 8.00, 0.00, 1.00, 'Draft', 14, NULL, NULL, NULL, NULL, '2026-11-19 20:37:17', '2026-11-19 20:37:17');

-- --------------------------------------------------------

--
-- Table structure for table `timesheet_approvals`
--

CREATE TABLE `timesheet_approvals` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `week_start` date NOT NULL,
  `week_end` date NOT NULL,
  `submission_status` enum('Submitted','Approved','Returned') NOT NULL DEFAULT 'Submitted',
  `submitted_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewer_notes` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `timesheet_approvals`
--

INSERT INTO `timesheet_approvals` (`id`, `employee_id`, `week_start`, `week_end`, `submission_status`, `submitted_by`, `reviewed_by`, `reviewer_notes`, `submitted_at`, `reviewed_at`, `date_created`) VALUES
(3, 13, '2026-11-16', '2026-11-22', 'Approved', 12, 9, 'Great Work. Keep it Up', '2026-11-19 16:17:59', '2026-11-19 16:18:36', '2026-11-19 15:17:59'),
(4, 14, '2026-11-16', '2026-11-22', 'Submitted', 13, NULL, NULL, '2026-11-19 18:32:50', NULL, '2026-11-19 17:32:50'),
(5, 10, '2026-11-16', '2026-11-22', 'Approved', 9, 1, '', '2026-11-19 18:53:14', '2026-11-19 18:53:44', '2026-11-19 17:53:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','hr','finance','supervisor','viewer','employee','management') NOT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `employee_id` int(11) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `date_created`, `employee_id`, `must_change_password`) VALUES
(1, 'admin', '$2y$10$ab8HAYdwNabUrX7fhcmZyu1HYNH5jkjWg9IRljuDFgWqYLlOrKxpi', 'admin', '2026-10-22 06:48:22', NULL, 0),
(9, '001', '$2y$10$Co44ceic6xsOaIZAIV3R6OhpCyoxSDBHSbR8l6JHUfW8gRfZ3.Lh.', 'supervisor', '2026-11-18 16:23:27', 10, 0),
(10, '002', '$2y$10$S1xhgXWmLpGlXcvmdtQAVed/42JwYbzz8ZStZOvgK.9eaDo3LFp4O', 'supervisor', '2026-11-18 16:26:13', 11, 0),
(11, '086', '$2y$10$S5eqBYw55DgEhvi54PJNhOVflFU9Q/Tm7cQDMrsUk29J2VN4zDH6u', 'employee', '2026-11-18 16:27:21', 12, 0),
(12, '087', '$2y$10$xOWKgciof3EvIpgJpbUWeef.LJYpAaHnOHYR9.kFZISVYzyR3GwlS', 'employee', '2026-11-18 16:29:12', 13, 0),
(13, '003', '$2y$10$nTtTKoR/sYWcddStJ27OMuYpQ2iqFS.2WEHLwr1ziLIktGlAnnwc.', 'employee', '2026-11-19 09:52:15', 14, 0),
(14, '004', '$2y$10$RDG9VlykiEOBHXsp683mjectr3dWamWj.ryRg8FV1YCZSSBw0IgU6', 'employee', '2026-11-19 09:56:12', 15, 0),
(15, '005', '$2y$10$8zSCUPynyKhJbcwtRX/ly.Rv5HWegFBIf8SszaAI715JgXblJb3aS', 'supervisor', '2026-11-19 10:16:08', 16, 0),
(16, '006', '$2y$10$3ZsCle73Tiqg/oX4VBq7iuQdU7w.p0KmKc56e8Q/2xPzGNdhJSJze', 'employee', '2026-11-19 10:29:44', 17, 0),
(17, '007', '$2y$10$yXOkgsJxf4UHsDfFaWLX.Of9Q8z6Dwhk8.2/RYYtgxwl5KFMTQO7C', 'employee', '2026-11-19 10:32:47', 18, 0),
(18, '008', '$2y$10$JmlrWDMuNSjG61VItiTEa.88iltv8zMEtaWs1n51nM71HOm1p6JlC', 'employee', '2026-11-19 10:38:51', 19, 0),
(19, '009', '$2y$10$AOJCIAZLNnrzk9ZOEAZ7XeuKHZrhZtJhQb8Pb0iv3JFn8LPX2eEBS', 'employee', '2026-11-19 10:42:29', 20, 0),
(20, '010', '$2y$10$AGeFoPVogeRdmuRAdO/c3ODxESDqM9/xsGxzvy45GRbNWCrZFDkhi', 'employee', '2026-11-19 10:48:28', 21, 0),
(21, '011', '$2y$10$CGckq/p76U/ODcIVbnn2e.4gI1poRdUw7OhnDISbMa5loO1hRXypK', 'supervisor', '2026-11-19 10:50:57', 22, 0),
(22, '012', '$2y$10$Vc4m5OzPhekZ7hsuvPyopOITsvqjEvQuiuXIZ9fZO4kAdnGSfmBGq', 'employee', '2026-11-19 10:54:42', 23, 0),
(23, '013', '$2y$10$W7pqRHXRIFmnCiw2ehdA/u0x7/BUWf1KWCw4KUBxqkyEmhWsXHKPC', 'employee', '2026-11-19 10:57:46', 24, 0),
(24, '014', '$2y$10$jBXg6hXOIDkeOME1dQq9pu94sZbjH.I6YJbpyEkBPRGHEACKcA7pa', 'employee', '2026-11-19 11:03:46', 25, 0),
(25, '015', '$2y$10$zmePoF2Fnk2htqay5clQ.e4tFNxINdC7IqvZ/bLphHc0hgTqrPQ6.', 'employee', '2026-11-19 11:06:42', 26, 0),
(26, '016', '$2y$10$KuEz3npxlMHHVLHMjJPPVebd04fs489Dz6O9VuUXcQvJqKJ5Ol9Om', 'employee', '2026-11-19 11:10:59', 27, 0),
(27, '017', '$2y$10$ONNrVmsszrex5ifnil/MzOLaXJlDstWxZLLQygrFw60.O8wNDkeYW', 'employee', '2026-11-19 11:14:23', 28, 0),
(28, '018', '$2y$10$BdIdwt6WHcP1ebV9GoxnYOrsZ5xO4bOJAWAWN0M6oaLz5IVTHfkta', 'employee', '2026-11-19 11:44:03', 29, 0),
(29, '019', '$2y$10$cYny3208IkYLWHc1zyKvN.HAjh.dMThq4cYcaPwg2/4QPENEJmO2O', 'employee', '2026-11-19 11:49:46', 30, 0),
(30, '020', '$2y$10$XuGxJg8i/dA7ONOfUu5E.upujORP2hKiNBZNbqY9jDKHP4uzH3rgu', 'employee', '2026-11-19 11:57:36', 31, 0),
(31, 'olawale', '$2y$10$h5RCF9dDxaoIF54UqHFy4.LCwrKLTIp4lXfEs5IY4/p7Er3r5OSHq', 'management', '2026-11-19 18:24:21', NULL, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_user` (`user_id`),
  ADD KEY `idx_activity_employee` (`employee_id`),
  ADD KEY `idx_activity_action` (`action`),
  ADD KEY `idx_activity_created` (`created_at`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_attendance` (`employee_id`,`attendance_date`);

--
-- Indexes for table `certificate_reminders`
--
ALTER TABLE `certificate_reminders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reminder_date` (`reminder_date`),
  ADD KEY `idx_qualification` (`qualification_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

--
-- Indexes for table `department_supervisors`
--
ALTER TABLE `department_supervisors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_department_supervisor` (`department_id`),
  ADD KEY `fk_dept_supervisor_user` (`supervisor_user_id`),
  ADD KEY `fk_dept_supervisor_assigned_by` (`assigned_by`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD KEY `fk_employee_department` (`department_id`);

--
-- Indexes for table `employee_contracts`
--
ALTER TABLE `employee_contracts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_contract_employee` (`employee_id`);

--
-- Indexes for table `employee_contract_history`
--
ALTER TABLE `employee_contract_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_history_contract` (`contract_id`),
  ADD KEY `idx_history_employee` (`employee_id`);

--
-- Indexes for table `employee_qualifications`
--
ALTER TABLE `employee_qualifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_qualification_employee` (`employee_id`);

--
-- Indexes for table `employee_record_correction_requests`
--
ALTER TABLE `employee_record_correction_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_correction_employee` (`employee_id`),
  ADD KEY `idx_correction_status` (`request_status`),
  ADD KEY `idx_correction_date` (`created_at`);

--
-- Indexes for table `employee_supervisors`
--
ALTER TABLE `employee_supervisors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_employee_supervisor` (`employee_id`),
  ADD KEY `fk_employee_supervisor_user` (`supervisor_user_id`),
  ADD KEY `fk_employee_supervisor_assigned_by` (`assigned_by`);

--
-- Indexes for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_leave_employee` (`employee_id`);

--
-- Indexes for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_timesheet_entered_by` (`entered_by`),
  ADD KEY `fk_timesheet_supervisor` (`supervisor_id`),
  ADD KEY `idx_timesheet_date` (`work_date`),
  ADD KEY `idx_timesheet_status` (`timesheet_status`),
  ADD KEY `idx_timesheet_employee` (`employee_id`);

--
-- Indexes for table `timesheet_approvals`
--
ALTER TABLE `timesheet_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_employee_week` (`employee_id`,`week_start`),
  ADD KEY `fk_weekly_timesheet_submitter` (`submitted_by`),
  ADD KEY `fk_weekly_timesheet_reviewer` (`reviewed_by`),
  ADD KEY `idx_weekly_submission_status` (`submission_status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `employee_id` (`employee_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=303;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=485;

--
-- AUTO_INCREMENT for table `certificate_reminders`
--
ALTER TABLE `certificate_reminders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `department_supervisors`
--
ALTER TABLE `department_supervisors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `employee_contracts`
--
ALTER TABLE `employee_contracts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `employee_contract_history`
--
ALTER TABLE `employee_contract_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `employee_qualifications`
--
ALTER TABLE `employee_qualifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `employee_record_correction_requests`
--
ALTER TABLE `employee_record_correction_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_supervisors`
--
ALTER TABLE `employee_supervisors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_applications`
--
ALTER TABLE `leave_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `timesheets`
--
ALTER TABLE `timesheets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `timesheet_approvals`
--
ALTER TABLE `timesheet_approvals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `department_supervisors`
--
ALTER TABLE `department_supervisors`
  ADD CONSTRAINT `fk_dept_supervisor_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_dept_supervisor_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_dept_supervisor_user` FOREIGN KEY (`supervisor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employee_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);

--
-- Constraints for table `employee_contracts`
--
ALTER TABLE `employee_contracts`
  ADD CONSTRAINT `fk_contract_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_qualifications`
--
ALTER TABLE `employee_qualifications`
  ADD CONSTRAINT `fk_qualification_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_supervisors`
--
ALTER TABLE `employee_supervisors`
  ADD CONSTRAINT `fk_employee_supervisor_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_employee_supervisor_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_employee_supervisor_user` FOREIGN KEY (`supervisor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD CONSTRAINT `fk_leave_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD CONSTRAINT `fk_timesheet_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_timesheet_entered_by` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_timesheet_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `timesheet_approvals`
--
ALTER TABLE `timesheet_approvals`
  ADD CONSTRAINT `fk_weekly_timesheet_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_weekly_timesheet_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_weekly_timesheet_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
