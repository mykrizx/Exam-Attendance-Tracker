-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 23, 2025 at 06:56 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `exam_management`
--

DELIMITER $$
--
-- Procedures
--
DROP PROCEDURE IF EXISTS `InsertSupportNotification`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `InsertSupportNotification` (IN `p_user_id` VARCHAR(50), IN `p_booking_id` INT, IN `p_status` VARCHAR(20), IN `p_assigned_technician` VARCHAR(100), IN `p_notes` TEXT, IN `p_preferred_date` DATE, IN `p_preferred_time` TIME)   BEGIN
    DECLARE notification_title VARCHAR(255);
    DECLARE notification_message TEXT;
    DECLARE notification_priority VARCHAR(10) DEFAULT 'medium';
    
    -- Generate notification based on status
    CASE p_status
        WHEN 'Confirmed' THEN
            SET notification_title = 'Tech Support Request Confirmed';
            SET notification_message = CONCAT('Your tech support request has been confirmed for ', 
                                             DATE_FORMAT(p_preferred_date, '%M %d, %Y'), ' at ', 
                                             TIME_FORMAT(p_preferred_time, '%h:%i %p'));
            IF p_assigned_technician IS NOT NULL THEN
                SET notification_message = CONCAT(notification_message, ' with ', p_assigned_technician);
            END IF;
            SET notification_priority = 'high';
            
        WHEN 'Rejected' THEN
            SET notification_title = 'Tech Support Request Rejected';
            SET notification_message = CONCAT('Your tech support request for ', 
                                             DATE_FORMAT(p_preferred_date, '%M %d, %Y'), ' at ', 
                                             TIME_FORMAT(p_preferred_time, '%h:%i %p'), ' has been rejected');
            IF p_notes IS NOT NULL AND p_notes != '' THEN
                SET notification_message = CONCAT(notification_message, '. Reason: ', p_notes);
            END IF;
            SET notification_priority = 'high';
            
        WHEN 'In Progress' THEN
            SET notification_title = 'Tech Support Session Started';
            SET notification_message = 'Your tech support session is now in progress';
            IF p_assigned_technician IS NOT NULL THEN
                SET notification_message = CONCAT(notification_message, ' with ', p_assigned_technician);
            END IF;
            SET notification_priority = 'high';
            
        WHEN 'Completed' THEN
            SET notification_title = 'Tech Support Session Completed';
            SET notification_message = 'Your tech support session has been completed successfully';
            IF p_notes IS NOT NULL AND p_notes != '' THEN
                SET notification_message = CONCAT(notification_message, '. Notes: ', p_notes);
            END IF;
            SET notification_priority = 'medium';
            
        WHEN 'Cancelled' THEN
            SET notification_title = 'Tech Support Request Cancelled';
            SET notification_message = CONCAT('Your tech support request for ', 
                                             DATE_FORMAT(p_preferred_date, '%M %d, %Y'), ' at ', 
                                             TIME_FORMAT(p_preferred_time, '%h:%i %p'), ' has been cancelled');
            IF p_notes IS NOT NULL AND p_notes != '' THEN
                SET notification_message = CONCAT(notification_message, '. Reason: ', p_notes);
            END IF;
            SET notification_priority = 'medium';
    END CASE;
    
    -- Insert notification
    INSERT INTO notifications (user_id, type, title, message, priority, related_id, related_table)
    VALUES (p_user_id, 'support_update', notification_title, notification_message, 
            notification_priority, p_booking_id, 'tech_support_bookings');
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `exam`
--

DROP TABLE IF EXISTS `exam`;
CREATE TABLE `exam` (
  `exam_id` int(11) NOT NULL,
  `subject_id` varchar(10) NOT NULL,
  `programme_id` varchar(10) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `exam_type` enum('final exam','mock exam') NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `venue` varchar(100) NOT NULL,
  `venue_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam`
--

INSERT INTO `exam` (`exam_id`, `subject_id`, `programme_id`, `intake`, `exam_type`, `exam_date`, `start_time`, `end_time`, `venue`, `venue_id`) VALUES
(41, 'DIT1353', 'DIIT', '202401', 'mock exam', '2025-06-06', '18:30:00', '19:30:00', 'NE-2-18', 3),
(43, 'DIT2123', 'DIIT', '202401', 'mock exam', '2025-06-06', '22:00:00', '23:10:00', 'NE-3-7', 2),
(48, 'DIT2223', 'DIIT', '202401', 'mock exam', '2025-06-16', '10:30:00', '12:30:00', 'NE-3-7', 2),
(49, 'DIT2232', 'DIIT', '202401', 'final exam', '2025-07-13', '14:00:00', '16:30:00', 'NE-2-18', 3),
(53, 'DIT1253', 'DIIT', '202401', 'mock exam', '2025-07-15', '22:30:00', '23:59:00', 'Gallery', 1),
(55, 'DIT2223', 'DIIT', '202404', 'final exam', '2025-07-16', '08:30:00', '10:30:00', 'NE-2-18', 3),
(56, 'DIT1113', 'DIIT', '202401', 'mock exam', '2025-07-16', '21:00:00', '23:30:00', 'NE-2-18', 3),
(57, 'DIT2133', 'DIIT', '202401', 'final exam', '2025-07-17', '01:15:00', '02:30:00', 'NE-3-7', 2),
(63, 'DIT2232', 'DIIT', '202401', 'mock exam', '2025-07-20', '16:40:00', '17:40:00', 'NE-3-7', 2),
(65, 'DIT1343', 'DIIT', '202401', 'mock exam', '2025-07-22', '19:30:00', '23:59:00', 'NE-2-18', 3),
(66, 'DIT1353', 'DIIT', '202401', 'mock exam', '2025-07-23', '11:20:00', '13:30:00', 'NE-3-7', 2);

--
-- Triggers `exam`
--
DROP TRIGGER IF EXISTS `exam_delete_trigger`;
DELIMITER $$
CREATE TRIGGER `exam_delete_trigger` AFTER DELETE ON `exam` FOR EACH ROW BEGIN
    -- Delete related invigilator records
    DELETE FROM exam_invigilator WHERE exam_id = OLD.exam_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_41`
--

DROP TABLE IF EXISTS `exam_attendance_41`;
CREATE TABLE `exam_attendance_41` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late') DEFAULT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_41`
--

INSERT INTO `exam_attendance_41` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'A02', NULL, NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'A04', NULL, NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'absent', NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', '0000-00-00 00:00:00', 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'present', '2014-12-12 00:00:00', NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_43`
--

DROP TABLE IF EXISTS `exam_attendance_43`;
CREATE TABLE `exam_attendance_43` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late','barred') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_43`
--

INSERT INTO `exam_attendance_43` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'present', '22:25:45', NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'absent', NULL, NULL, 'A02', NULL, NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'absent', NULL, NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'barred', NULL, NULL, 'A04', NULL, NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'absent', NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'present', '22:26:04', NULL, 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'absent', NULL, NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'barred', NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'absent', NULL, NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'late', '21:48:09', '21:48:12', 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'absent', NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'absent', NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'absent', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_48`
--

DROP TABLE IF EXISTS `exam_attendance_48`;
CREATE TABLE `exam_attendance_48` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_48`
--

INSERT INTO `exam_attendance_48` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'absent', NULL, NULL, 'A02', NULL, NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'absent', NULL, NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'absent', NULL, NULL, 'A04', NULL, NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'absent', NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'absent', NULL, NULL, 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'absent', NULL, NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'absent', NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'absent', NULL, NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'absent', NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'absent', NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'absent', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_49`
--

DROP TABLE IF EXISTS `exam_attendance_49`;
CREATE TABLE `exam_attendance_49` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_49`
--

INSERT INTO `exam_attendance_49` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'present', '14:15:50', NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'absent', NULL, NULL, 'A02', NULL, NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'absent', NULL, NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'absent', NULL, NULL, 'A04', NULL, NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'absent', NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'present', '14:15:52', NULL, 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'absent', NULL, NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'absent', NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'absent', NULL, NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'absent', NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'absent', NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'absent', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_53`
--

DROP TABLE IF EXISTS `exam_attendance_53`;
CREATE TABLE `exam_attendance_53` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_53`
--

INSERT INTO `exam_attendance_53` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'present', '23:26:12', '01:10:29', 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'present', '23:48:10', '00:27:00', 'A02', NULL, NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'late', '23:56:51', NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'late', '00:17:23', NULL, 'A04', NULL, NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'late', '00:26:17', NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'present', '22:32:49', NULL, 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'absent', NULL, NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'absent', NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'present', '23:00:33', NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'absent', NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'absent', NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'absent', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_55`
--

DROP TABLE IF EXISTS `exam_attendance_55`;
CREATE TABLE `exam_attendance_55` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_55`
--

INSERT INTO `exam_attendance_55` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '23065162', 'LOKE ZHI HAN', 'DIIT', '202404', 'absent', NULL, NULL, 'A01', NULL, NULL),
(2, '23066368', 'JEPBAR MENLIYEV', 'DIIT', '202404', 'absent', NULL, NULL, 'A02', NULL, NULL),
(3, '23066434', 'SELIM ANNAGYLYJOV', 'DIIT', '202404', 'absent', NULL, NULL, 'A03', NULL, NULL),
(4, '23066459', 'MEHMETKERIM NAZAROV', 'DIIT', '202404', 'absent', NULL, NULL, 'A04', NULL, NULL),
(5, '23086275', 'NG LE ANN', 'DIIT', '202404', 'absent', NULL, NULL, 'A05', NULL, NULL),
(6, '23122260', 'ARSLAN MATNEPESOV', 'DIIT', '202404', 'absent', NULL, NULL, 'A06', NULL, NULL),
(7, '23127590', 'AZIM KULOV', 'DIIT', '202404', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '24008138', 'NATHANIEL SOONG CHEE KIN', 'DIIT', '202404', 'absent', NULL, NULL, 'A08', NULL, NULL),
(9, '24009359', 'KEVIN SOO KAI YI', 'DIIT', '202404', 'absent', NULL, NULL, 'A09', NULL, NULL),
(10, '24010530', 'THENURA RANDITHA PIYADIGAMA', 'DIIT', '202404', 'absent', NULL, NULL, 'A10', NULL, NULL),
(11, '24012189', 'SIM ZHENG HONG', 'DIIT', '202404', 'absent', NULL, NULL, 'B01', NULL, NULL),
(12, '24015828', 'ZAARA MANDARY', 'DIIT', '202404', 'absent', NULL, NULL, 'B02', NULL, NULL),
(13, '24018129', 'MOHANAD HANY MOHAMED ABDELHALIM NASSAR', 'DIIT', '202404', 'absent', NULL, NULL, 'B03', NULL, NULL),
(14, '24020216', 'NG BOON YI', 'DIIT', '202404', 'absent', NULL, NULL, 'B04', NULL, NULL),
(15, '24021925', 'WONG HOCK YU', 'DIIT', '202404', 'absent', NULL, NULL, 'B05', NULL, NULL),
(16, '24021982', 'JAHNISHAA NAVINAN', 'DIIT', '202404', 'absent', NULL, NULL, 'B06', NULL, NULL),
(17, '24024622', 'ATHIBAN PARI', 'DIIT', '202404', 'absent', NULL, NULL, 'B07', NULL, NULL),
(18, '24024721', 'JANE LOH KAH SIM', 'DIIT', '202404', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24026023', 'CHERVEENO DALESSANDRA GOH', 'DIIT', '202404', 'absent', NULL, NULL, 'B09', NULL, NULL),
(20, '24027013', 'LIM ETHAN', 'DIIT', '202404', 'absent', NULL, NULL, 'B10', NULL, NULL),
(21, '24028516', 'CHOO KAI SHENG', 'DIIT', '202404', 'absent', NULL, NULL, 'C01', NULL, NULL),
(22, '24032815', 'BRANDON LEE HAN LIANG', 'DIIT', '202404', 'absent', NULL, NULL, 'C02', NULL, NULL),
(23, '24032864', 'YONG JIA CHENG', 'DIIT', '202404', 'absent', NULL, NULL, 'C03', NULL, NULL),
(24, '24033169', 'RASHVEEN SINGH', 'DIIT', '202404', 'absent', NULL, NULL, 'C04', NULL, NULL),
(25, '24033649', 'TAN KOK XIANG', 'DIIT', '202404', 'absent', NULL, NULL, 'C05', NULL, NULL),
(26, '24034548', 'CHEAH JEN YAU', 'DIIT', '202404', 'absent', NULL, NULL, 'C06', NULL, NULL),
(27, '24034886', 'TAN YAN XIAN', 'DIIT', '202404', 'absent', NULL, NULL, 'C07', NULL, NULL),
(28, '24035321', 'BRANDON WEE LE-ZEN', 'DIIT', '202404', 'absent', NULL, NULL, 'C08', NULL, NULL),
(29, '24035735', 'NATHANIEL JUSTIN NG WEI XIONG', 'DIIT', '202404', 'absent', NULL, NULL, 'C09', NULL, NULL),
(30, '24036568', 'TAI JIN HAO', 'DIIT', '202404', 'absent', NULL, NULL, 'C10', NULL, NULL),
(31, '24036980', 'SHEIKH ABDULLAH BADJENID BIN ABDUL HAMID', 'DIIT', '202404', 'absent', NULL, NULL, 'D01', NULL, NULL),
(32, '24038804', 'CONAN TAI GUI FONG', 'DIIT', '202404', 'absent', NULL, NULL, 'D02', NULL, NULL),
(33, '24038929', 'JEGATHISHWARY A/P GOPPU', 'DIIT', '202404', 'absent', NULL, NULL, 'D03', NULL, NULL),
(34, '24039885', 'KISHEN AUSTIN NAIR', 'DIIT', '202404', 'absent', NULL, NULL, 'D04', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_56`
--

DROP TABLE IF EXISTS `exam_attendance_56`;
CREATE TABLE `exam_attendance_56` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late','barred') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_56`
--

INSERT INTO `exam_attendance_56` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A01', '\n[REPORT] 2025-07-17 00:38:23 (by Invigilator 10000002): test', NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'late', '22:09:34', NULL, 'A02', '[2025-07-17 01:06:14] Reported by 10000002: [REPORT - 7/17/2025, 1:06:14 AM] Reported by invigilator 10000002: test', NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'absent', NULL, NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'barred', NULL, NULL, 'A04', '\n[REPORT] 2025-07-17 00:37:50 (by Invigilator 10000002): bring phone to examination hall', NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'absent', NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'late', '22:09:52', NULL, 'A06', '[REPORT - 7/17/2025, 1:14:39 AM] Reported by invigilator 10000002: wallahi', NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'late', '22:09:55', NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'barred', NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'late', '22:09:35', NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'late', '22:10:11', NULL, 'B04', '\n[REPORT] 2025-07-17 00:48:06 (by Invigilator 10000002): test', NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'absent', NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'late', '22:09:37', NULL, 'B06', '\n[REPORT] 2025-07-17 00:38:33 (by Invigilator 10000002): test\n[REPORT] 2025-07-17 00:41:20 (by Invigilator 10000002): test', NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'absent', NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'barred', NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'absent', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_57`
--

DROP TABLE IF EXISTS `exam_attendance_57`;
CREATE TABLE `exam_attendance_57` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late','barred','absent_mc') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_57`
--

INSERT INTO `exam_attendance_57` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'present', '01:16:58', NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'absent', NULL, NULL, 'A02', NULL, NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'present', '01:17:08', NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'barred', NULL, NULL, 'A04', '[REPORT - 7/17/2025, 1:06:50 PM] Reported by invigilator 10000002: wallahi', NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'present', '01:17:05', NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'late', '02:24:22', NULL, 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'present', '01:17:02', NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'barred', NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'late', '02:23:34', '02:23:51', 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'present', '01:17:26', NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'present', '01:17:00', NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'late', '02:48:09', '02:48:34', 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'present', '01:17:15', '01:17:17', 'B05', '[REPORT - 7/17/2025, 2:19:59 AM] Reported by invigilator 10000002: test\n\n[REPORT - 7/17/2025, 2:20:11 AM] Reported by invigilator 10000002: test', NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'late', '02:42:00', '02:42:13', 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'late', '02:56:13', '02:56:40', 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', '[REPORT - 7/17/2025, 1:29:31 AM] Reported by invigilator 10000002: skipped exam halfway', NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'absent_mc', NULL, NULL, 'B09', NULL, 'uploads/mc/57_24007965_aa58a04c5b943a62.jpg'),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'absent', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_63`
--

DROP TABLE IF EXISTS `exam_attendance_63`;
CREATE TABLE `exam_attendance_63` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late','barred','absent_mc') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_63`
--

INSERT INTO `exam_attendance_63` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', 'late', '17:28:20', NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'absent_mc', NULL, NULL, 'A02', NULL, 'uploads/mc/63_23077282_b5d6771a8fa40a20.jpg'),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'late', '17:28:23', NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'barred', NULL, NULL, 'A04', NULL, NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', 'absent', NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'present', '16:45:09', '16:46:40', 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', 'absent', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', 'late', '17:28:33', NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', 'late', '17:28:43', '17:28:46', 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', 'absent', NULL, NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', 'late', '17:28:59', NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', 'absent', NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', 'absent', NULL, NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', 'absent', NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', 'absent', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', 'absent', NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', 'absent', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_65`
--

DROP TABLE IF EXISTS `exam_attendance_65`;
CREATE TABLE `exam_attendance_65` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late','barred','absent_mc') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_65`
--

INSERT INTO `exam_attendance_65` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', NULL, NULL, NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', NULL, NULL, NULL, 'A02', NULL, NULL),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', NULL, NULL, NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', NULL, NULL, NULL, 'A04', NULL, NULL),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', NULL, NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'late', '19:47:11', '22:39:58', 'A06', NULL, NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', NULL, NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', NULL, NULL, NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', NULL, NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', NULL, NULL, NULL, 'A10', NULL, NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', NULL, NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', NULL, NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', NULL, NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', NULL, NULL, NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', NULL, NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', NULL, NULL, NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', NULL, NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', NULL, NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', NULL, NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', NULL, NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attendance_66`
--

DROP TABLE IF EXISTS `exam_attendance_66`;
CREATE TABLE `exam_attendance_66` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `programme_id` varchar(20) NOT NULL,
  `intake` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late','barred','absent_mc') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attendance_66`
--

INSERT INTO `exam_attendance_66` (`id`, `student_id`, `student_name`, `programme_id`, `intake`, `attendance_status`, `time_in`, `time_out`, `seat_number`, `remarks`, `mc_path`) VALUES
(1, '19042993', 'MUHD. MIKHAIL BIN LOCKMAN', 'DIIT', '202401', '', NULL, NULL, 'A01', NULL, NULL),
(2, '23077282', 'DANIL ZIYATDINOV', 'DIIT', '202401', 'absent_mc', NULL, NULL, 'A02', NULL, 'uploads/mc/66_23077282_4b69a161b0e1f88f.jpg'),
(3, '23087513', 'ISMAIL MEHTIYEV', 'DIIT', '202401', 'barred', NULL, NULL, 'A03', NULL, NULL),
(4, '23123540', 'WONG JUN SHEN', 'DIIT', '202401', 'absent_mc', NULL, NULL, 'A04', NULL, 'uploads/mc/66_23123540_c09844a7d746f6ca.jpg'),
(5, '23124951', 'YEOH YUN SIE', 'DIIT', '202401', '', NULL, NULL, 'A05', NULL, NULL),
(6, '23128440', 'BESTY TAN MEI YUH', 'DIIT', '202401', 'late', '12:20:04', '12:20:09', 'A06', '[REPORT - 7/23/2025, 11:55:48 AM] Reported by invigilator 10000002: test', NULL),
(7, '23132061', 'MUHAMMAD BASSAM KHAN', 'DIIT', '202401', '', NULL, NULL, 'A07', NULL, NULL),
(8, '23132707', 'BRYAN WONG CHI KIT', 'DIIT', '202401', '', NULL, NULL, 'A08', NULL, NULL),
(9, '23133168', 'LAN YOON SHIN', 'DIIT', '202401', '', NULL, NULL, 'A09', NULL, NULL),
(10, '23133226', 'SAMUEL TAN JIE RUI', 'DIIT', '202401', '', NULL, NULL, 'A10', '[REPORT - 7/23/2025, 11:57:30 AM] Reported by invigilator 10000002: test', NULL),
(11, '23135064', 'BONG LI CHUEN', 'DIIT', '202401', '', NULL, NULL, 'B01', NULL, NULL),
(12, '23135098', 'DARRYL LIM HUI XIN', 'DIIT', '202401', '', NULL, NULL, 'B02', NULL, NULL),
(13, '23135650', 'SAMUEL WONG YU YANG', 'DIIT', '202401', '', NULL, NULL, 'B03', NULL, NULL),
(14, '23136369', 'TONG SHU XIN', 'DIIT', '202401', '', NULL, NULL, 'B04', NULL, NULL),
(15, '23137581', 'SEOW NIXON', 'DIIT', '202401', '', NULL, NULL, 'B05', NULL, NULL),
(16, '24000051', 'KOH KAIZEN', 'DIIT', '202401', '', NULL, NULL, 'B06', NULL, NULL),
(17, '24000598', 'CHAN YIK JAW', 'DIIT', '202401', '', NULL, NULL, 'B07', NULL, NULL),
(18, '24004749', 'CHONG JIT YANG', 'DIIT', '202401', '', NULL, NULL, 'B08', NULL, NULL),
(19, '24007965', 'TAN SOON BIN', 'DIIT', '202401', '', NULL, NULL, 'B09', NULL, NULL),
(20, '24009771', 'NICHOLAS CHIN SHENG CONG', 'DIIT', '202401', '', NULL, NULL, 'B10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_invigilator`
--

DROP TABLE IF EXISTS `exam_invigilator`;
CREATE TABLE `exam_invigilator` (
  `exam_id` int(11) NOT NULL,
  `invigilator_id` varchar(20) NOT NULL,
  `attendance_status` enum('present','absent','late','absent_mc') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `mc_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_invigilator`
--

INSERT INTO `exam_invigilator` (`exam_id`, `invigilator_id`, `attendance_status`, `time_in`, `time_out`, `mc_path`) VALUES
(41, '10000001', 'present', '20:27:41', NULL, NULL),
(41, '10000002', 'present', '20:27:41', NULL, NULL),
(43, '10000001', 'present', '22:18:44', '22:19:42', NULL),
(43, '10000002', 'present', '22:25:40', NULL, NULL),
(48, '10000001', 'absent', NULL, NULL, NULL),
(48, '10000002', 'absent', NULL, NULL, NULL),
(49, '10000001', 'present', '14:15:58', '14:16:08', NULL),
(49, '10000002', 'late', '14:26:22', NULL, NULL),
(53, '10000001', 'late', '01:10:24', '01:10:32', NULL),
(53, '10000002', '', NULL, NULL, NULL),
(55, '10000001', 'absent', NULL, NULL, NULL),
(55, '10000002', 'absent', NULL, NULL, NULL),
(56, '10000001', 'late', '22:14:49', '22:14:53', NULL),
(56, '10000002', 'absent', NULL, NULL, NULL),
(57, '10000001', 'late', '02:09:42', NULL, NULL),
(57, '10000002', 'present', '01:19:26', '01:27:42', NULL),
(63, '10000001', 'absent', NULL, NULL, NULL),
(63, '10000002', 'absent', NULL, NULL, NULL),
(65, '10000001', NULL, NULL, NULL, NULL),
(65, '10000002', NULL, NULL, NULL, NULL),
(66, '10000001', NULL, NULL, NULL, NULL),
(66, '10000002', 'late', '11:55:26', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `invigilator`
--

DROP TABLE IF EXISTS `invigilator`;
CREATE TABLE `invigilator` (
  `invigilator_id` varchar(20) NOT NULL,
  `department` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invigilator`
--

INSERT INTO `invigilator` (`invigilator_id`, `department`) VALUES
('10000001', 'Sunway Diploma Studies'),
('10000002', 'Sunway Diploma Studies');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `type` enum('exam_reminder','support_update','system_maintenance','general') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` varchar(50) DEFAULT NULL,
  `related_table` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expiry` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expiry`, `created_at`) VALUES
(13, '23128440', '20800da275b3635905df90cc64537b2cd4fe32583f1fdef579a5b9881de7a60f', '2025-07-18 12:36:11', '2025-07-18 03:36:11');

-- --------------------------------------------------------

--
-- Table structure for table `programme`
--

DROP TABLE IF EXISTS `programme`;
CREATE TABLE `programme` (
  `programme_id` varchar(10) NOT NULL,
  `programme_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `programme`
--

INSERT INTO `programme` (`programme_id`, `programme_name`) VALUES
('CBS', 'Certificate in Business Studies'),
('CDCC', 'Certificate in Digital Creative Content'),
('DACC', 'Diploma in Accounting'),
('DBA', 'Diploma in Business Administration'),
('DCOM', 'Diploma in Communication'),
('DCSI', 'Diploma in Computer Science'),
('DDCC', 'Diploma in Digital Creative Content'),
('DFDT', 'Diploma in Fashion Design Technology'),
('DFIN', 'Diploma in Finance'),
('DIIT', 'Diploma in Information Technology'),
('DINM', 'Diploma in Interactive New Media');

-- --------------------------------------------------------

--
-- Table structure for table `programme_subject`
--

DROP TABLE IF EXISTS `programme_subject`;
CREATE TABLE `programme_subject` (
  `programme_id` varchar(10) NOT NULL,
  `subject_id` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `programme_subject`
--

INSERT INTO `programme_subject` (`programme_id`, `subject_id`) VALUES
('CBS', 'CBS1113'),
('CBS', 'CBS1123'),
('CBS', 'CBS1133'),
('CBS', 'CBS1143'),
('CBS', 'CBS1153'),
('CBS', 'CBS1213'),
('CBS', 'CBS1223'),
('CBS', 'CBS1233'),
('CBS', 'CBS1243'),
('CBS', 'CBS1313'),
('CBS', 'CBS1323'),
('CBS', 'CBS2113'),
('CBS', 'CBS2123'),
('CBS', 'CBS2133'),
('CBS', 'CBS2143'),
('CBS', 'CBS2153'),
('CBS', 'CBS2163'),
('CBS', 'CBS3113'),
('CBS', 'CBS3123'),
('CBS', 'CBS3133'),
('CBS', 'CBS3143'),
('CBS', 'CBS3153'),
('CBS', 'CBS3163'),
('CBS', 'CBS3173'),
('CBS', 'CBS3193'),
('CBS', 'CBS4123'),
('CDCC', 'CART1002'),
('CDCC', 'CART1012'),
('CDCC', 'CART1013'),
('CDCC', 'CART1022'),
('CDCC', 'CART1032'),
('CDCC', 'CART1033'),
('CDCC', 'CART1122'),
('CDCC', 'CDCC1013'),
('CDCC', 'CDCC1023'),
('CDCC', 'CDCC1033'),
('CDCC', 'CDCC1043'),
('CDCC', 'CDCC1053'),
('CDCC', 'CDCC1063'),
('CDCC', 'CDCC1073'),
('CDCC', 'CDCC1083'),
('CDCC', 'CDCC2013'),
('CDCC', 'CDCC2023'),
('CDCC', 'CDCC2033'),
('CDCC', 'CDCC2042'),
('DACC', 'AC4012'),
('DACC', 'AI4013'),
('DACC', 'AU4013'),
('DACC', 'AU4023'),
('DACC', 'BC4013'),
('DACC', 'BC4023'),
('DACC', 'BE4013'),
('DACC', 'BE4023'),
('DACC', 'BM4013'),
('DACC', 'BM4014'),
('DACC', 'BO4013'),
('DACC', 'CA4012'),
('DACC', 'CA4013'),
('DACC', 'CA4023'),
('DACC', 'ECO4113'),
('DACC', 'ECO4223'),
('DACC', 'EG4013'),
('DACC', 'ES4013'),
('DACC', 'FA4023'),
('DACC', 'FM4013'),
('DACC', 'LW4013'),
('DACC', 'LW4024'),
('DACC', 'MA4013'),
('DACC', 'MA4023'),
('DACC', 'MK4013'),
('DACC', 'MM4013'),
('DACC', 'PM4014'),
('DACC', 'PM4024'),
('DACC', 'PS4013'),
('DACC', 'RM4013'),
('DACC', 'TX4013'),
('DACC', 'TX4014'),
('DBA', 'AC4012'),
('DBA', 'ACC4113'),
('DBA', 'ACC4123'),
('DBA', 'BE4013'),
('DBA', 'BE4023'),
('DBA', 'BF4013'),
('DBA', 'BM4013'),
('DBA', 'BM4014'),
('DBA', 'BS1213'),
('DBA', 'CA4012'),
('DBA', 'CBS1213'),
('DBA', 'CBS2113'),
('DBA', 'CBS2163'),
('DBA', 'DIT1313'),
('DBA', 'DIT2153'),
('DBA', 'ECO4113'),
('DBA', 'ECO4223'),
('DBA', 'ENG1313'),
('DBA', 'ENG2153'),
('DBA', 'ENG4113'),
('DBA', 'FM4013'),
('DBA', 'HRM2123'),
('DBA', 'HRM2213'),
('DBA', 'LW4013'),
('DBA', 'LW4023'),
('DBA', 'MGT1213'),
('DBA', 'MGT2133'),
('DBA', 'MGT2213'),
('DBA', 'MGT2223'),
('DBA', 'MGT2233'),
('DBA', 'MGT2243'),
('DBA', 'MGT2253'),
('DBA', 'MGT4113'),
('DBA', 'MGT4123'),
('DBA', 'MKT4113'),
('DBA', 'MM4012'),
('DBA', 'MM4013'),
('DBA', 'MTH4113'),
('DCOM', 'AP2253'),
('DCOM', 'COM1113'),
('DCOM', 'COM1213'),
('DCOM', 'COM1223'),
('DCOM', 'COM1233'),
('DCOM', 'COM1243'),
('DCOM', 'COM1253'),
('DCOM', 'COM1313'),
('DCOM', 'COM1323'),
('DCOM', 'COM1333'),
('DCOM', 'COM1343'),
('DCOM', 'COM2113'),
('DCOM', 'COM2143'),
('DCOM', 'COM2153'),
('DCOM', 'COM2163'),
('DCOM', 'COM2213'),
('DCOM', 'COM2223'),
('DCOM', 'COM2233'),
('DCOM', 'COM2314'),
('DCOM', 'ENG1133'),
('DCOM', 'LAW2133'),
('DCOM', 'ME1363'),
('DCOM', 'PC2243'),
('DCOM', 'PSY1123'),
('DCSI', 'DDS1112'),
('DCSI', 'DDS1313'),
('DCSI', 'DDS1323'),
('DCSI', 'DDS1333'),
('DCSI', 'DDS2113'),
('DCSI', 'DDS2123'),
('DCSI', 'DDS2133'),
('DCSI', 'DIT1113'),
('DCSI', 'DIT1213'),
('DCSI', 'DIT1222'),
('DCSI', 'DIT1233'),
('DCSI', 'DIT1253'),
('DCSI', 'DIT1333'),
('DCSI', 'DIT1343'),
('DCSI', 'DIT1353'),
('DCSI', 'DIT2113'),
('DCSI', 'DIT2133'),
('DCSI', 'DIT2143'),
('DCSI', 'DIT2166'),
('DCSI', 'DIT2193'),
('DCSI', 'DIT2232'),
('DCSI', 'DIT2273'),
('DCSI', 'DIT2315'),
('DCSI', 'DIT2338'),
('DCSI', 'DMG2074'),
('DCSI', 'ENG1113'),
('DCSI', 'MK4013'),
('DCSI', 'MM1112'),
('DCSI', 'PRG101D'),
('DCSI', 'SEG202D'),
('DCSI', 'SEG303D'),
('DDCC', 'ART1012'),
('DDCC', 'ART1013'),
('DDCC', 'ART1022'),
('DDCC', 'ART1032'),
('DDCC', 'ART1052'),
('DDCC', 'ART1062'),
('DDCC', 'ART2012'),
('DDCC', 'ART2026'),
('DDCC', 'DCC1013'),
('DDCC', 'DCC1023'),
('DDCC', 'DCC1043'),
('DDCC', 'DCC1063'),
('DDCC', 'DCC1083'),
('DDCC', 'DCC1093'),
('DDCC', 'DCC1123'),
('DDCC', 'DCC1132'),
('DDCC', 'DCC1133'),
('DDCC', 'DCC1172'),
('DDCC', 'DCC2013'),
('DDCC', 'DCC2014'),
('DDCC', 'DCC2023'),
('DDCC', 'DCC2033'),
('DDCC', 'DCC2043'),
('DDCC', 'DCC2053'),
('DDCC', 'DCC2063'),
('DFDT', 'DFT1113'),
('DFDT', 'DFT1123'),
('DFDT', 'DFT1133'),
('DFDT', 'DFT1144'),
('DFDT', 'DFT1154'),
('DFDT', 'DFT1163'),
('DFDT', 'DFT1214'),
('DFDT', 'DFT1224'),
('DFDT', 'DFT1233'),
('DFDT', 'DFT1243'),
('DFDT', 'DFT1253'),
('DFDT', 'DFT1263'),
('DFDT', 'DFT1314'),
('DFDT', 'DFT2114'),
('DFDT', 'DFT2124'),
('DFDT', 'DFT2133'),
('DFDT', 'DFT2143'),
('DFDT', 'DFT2153'),
('DFDT', 'DFT2163'),
('DFDT', 'DFT2216'),
('DFDT', 'DFT2273'),
('DFDT', 'DFT2316'),
('DFIN', 'AC4012'),
('DFIN', 'BC4013'),
('DFIN', 'BC4023'),
('DFIN', 'BE4013'),
('DFIN', 'BE4023'),
('DFIN', 'BF4013'),
('DFIN', 'BF4024'),
('DFIN', 'BM4013'),
('DFIN', 'BM4014'),
('DFIN', 'BO4013'),
('DFIN', 'CA4012'),
('DFIN', 'CA4013'),
('DFIN', 'CA4014'),
('DFIN', 'CA4023'),
('DFIN', 'CL4014'),
('DFIN', 'CL4024'),
('DFIN', 'EC4013'),
('DFIN', 'EG4013'),
('DFIN', 'ES4013'),
('DFIN', 'FA4013'),
('DFIN', 'FA4023'),
('DFIN', 'FI4014'),
('DFIN', 'FM4013'),
('DFIN', 'FS4013'),
('DFIN', 'IF4013'),
('DFIN', 'IN4013'),
('DFIN', 'IT4013'),
('DFIN', 'IV4014'),
('DFIN', 'IV4024'),
('DFIN', 'LW4013'),
('DFIN', 'LW4024'),
('DFIN', 'MK4013'),
('DFIN', 'MM4013'),
('DFIN', 'PF4013'),
('DFIN', 'RS4013'),
('DIIT', 'DIT1113'),
('DIIT', 'DIT1122'),
('DIIT', 'DIT1213'),
('DIIT', 'DIT1222'),
('DIIT', 'DIT1233'),
('DIIT', 'DIT1253'),
('DIIT', 'DIT1323'),
('DIIT', 'DIT1333'),
('DIIT', 'DIT1343'),
('DIIT', 'DIT1353'),
('DIIT', 'DIT2113'),
('DIIT', 'DIT2123'),
('DIIT', 'DIT2133'),
('DIIT', 'DIT2143'),
('DIIT', 'DIT2153'),
('DIIT', 'DIT2166'),
('DIIT', 'DIT2193'),
('DIIT', 'DIT2223'),
('DIIT', 'DIT2232'),
('DIIT', 'DIT2273'),
('DIIT', 'DIT2283'),
('DIIT', 'DIT2315'),
('DIIT', 'DIT2338'),
('DIIT', 'ENG1113'),
('DIIT', 'HDT1223'),
('DINM', 'ANM2113'),
('DINM', 'AP2253'),
('DINM', 'AVP1243'),
('DINM', 'COD2123'),
('DINM', 'COM1113'),
('DINM', 'COM1213'),
('DINM', 'COM1223'),
('DINM', 'COM1233'),
('DINM', 'COM1253'),
('DINM', 'COM1313'),
('DINM', 'COM1323'),
('DINM', 'COM1333'),
('DINM', 'COM2113'),
('DINM', 'COM2123'),
('DINM', 'COM2143'),
('DINM', 'COM2213'),
('DINM', 'COM2223'),
('DINM', 'COM2314'),
('DINM', 'ETA2233'),
('DINM', 'LAW2133'),
('DINM', 'ME1363'),
('DINM', 'NCT1133'),
('DINM', 'PC2243'),
('DINM', 'PME2143'),
('DINM', 'SCM2253'),
('DINM', 'WEB1123');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

DROP TABLE IF EXISTS `student`;
CREATE TABLE `student` (
  `student_id` varchar(20) NOT NULL,
  `programme_id` varchar(10) NOT NULL,
  `intake` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`student_id`, `programme_id`, `intake`) VALUES
('19042993', 'DIIT', '202401'),
('22042121', 'DCSI', '202401'),
('23065162', 'DIIT', '202404'),
('23066368', 'DIIT', '202404'),
('23066434', 'DIIT', '202404'),
('23066459', 'DIIT', '202404'),
('23077282', 'DIIT', '202401'),
('23086275', 'DIIT', '202404'),
('23087513', 'DIIT', '202401'),
('23102510', 'DCSI', '202401'),
('23114440', 'DCSI', '202401'),
('23115017', 'DCSI', '202401'),
('23115066', 'DCSI', '202401'),
('23121411', 'DCSI', '202401'),
('23122260', 'DIIT', '202404'),
('23123540', 'DIIT', '202401'),
('23124951', 'DIIT', '202401'),
('23127590', 'DIIT', '202404'),
('23128440', 'DIIT', '202401'),
('23128713', 'DCSI', '202401'),
('23128804', 'DCSI', '202401'),
('23132061', 'DIIT', '202401'),
('23132707', 'DIIT', '202401'),
('23133143', 'DCSI', '202401'),
('23133168', 'DIIT', '202401'),
('23133226', 'DIIT', '202401'),
('23135064', 'DIIT', '202401'),
('23135098', 'DIIT', '202401'),
('23135650', 'DIIT', '202401'),
('23136369', 'DIIT', '202401'),
('23137508', 'DCSI', '202401'),
('23137581', 'DIIT', '202401'),
('23149328', 'DIIT', '202404'),
('24000051', 'DIIT', '202401'),
('24000052', 'DIIT', '202404'),
('24000598', 'DIIT', '202401'),
('24001646', 'DCSI', '202401'),
('24002016', 'DCSI', '202401'),
('24004749', 'DIIT', '202401'),
('24007197', 'DCSI', '202401'),
('24007965', 'DIIT', '202401'),
('24008138', 'DIIT', '202404'),
('24008625', 'DCSI', '202401'),
('24009359', 'DIIT', '202404'),
('24009771', 'DIIT', '202401'),
('24010530', 'DIIT', '202404'),
('24012189', 'DIIT', '202404'),
('24015828', 'DIIT', '202404'),
('24016404', 'DCSI', '202401'),
('24018129', 'DIIT', '202404'),
('24020216', 'DIIT', '202404'),
('24021925', 'DIIT', '202404'),
('24021982', 'DIIT', '202404'),
('24024622', 'DIIT', '202404'),
('24024721', 'DIIT', '202404'),
('24026023', 'DIIT', '202404'),
('24027013', 'DIIT', '202404'),
('24027211', 'DCSI', '202401'),
('24028516', 'DIIT', '202404'),
('24032815', 'DIIT', '202404'),
('24032864', 'DIIT', '202404'),
('24033169', 'DIIT', '202404'),
('24033649', 'DIIT', '202404'),
('24034548', 'DIIT', '202404'),
('24034886', 'DIIT', '202404'),
('24035321', 'DIIT', '202404'),
('24035735', 'DIIT', '202404'),
('24036568', 'DIIT', '202404'),
('24036980', 'DIIT', '202404'),
('24038804', 'DIIT', '202404'),
('24038929', 'DIIT', '202404'),
('24039885', 'DIIT', '202404');

-- --------------------------------------------------------

--
-- Table structure for table `student_subject`
--

DROP TABLE IF EXISTS `student_subject`;
CREATE TABLE `student_subject` (
  `student_id` varchar(20) NOT NULL,
  `subject_id` varchar(10) NOT NULL,
  `enrollment_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_subject`
--

INSERT INTO `student_subject` (`student_id`, `subject_id`, `enrollment_date`) VALUES
('19042993', 'DIT1113', '2025-01-20'),
('19042993', 'DIT1122', '2025-01-20'),
('19042993', 'DIT1213', '2025-01-20'),
('19042993', 'DIT1222', '2025-01-20'),
('19042993', 'DIT1233', '2025-01-20'),
('19042993', 'DIT1253', '2025-01-20'),
('19042993', 'DIT1323', '2025-01-20'),
('19042993', 'DIT1333', '2025-01-20'),
('19042993', 'DIT1343', '2025-01-20'),
('19042993', 'DIT1353', '2025-01-20'),
('19042993', 'DIT2113', '2025-01-20'),
('19042993', 'DIT2123', '2025-01-20'),
('19042993', 'DIT2133', '2025-01-20'),
('19042993', 'DIT2143', '2025-01-20'),
('19042993', 'DIT2166', '2025-01-20'),
('19042993', 'DIT2193', '2025-01-20'),
('19042993', 'DIT2223', '2025-01-20'),
('19042993', 'DIT2232', '2025-01-20'),
('19042993', 'DIT2273', '2025-01-20'),
('19042993', 'DIT2283', '2025-01-20'),
('19042993', 'DIT2315', '2025-01-20'),
('19042993', 'DIT2338', '2025-01-20'),
('19042993', 'ENG1113', '2025-01-20'),
('22042121', 'DDS1112', '2025-01-20'),
('22042121', 'DDS1313', '2025-01-20'),
('22042121', 'DDS1323', '2025-01-20'),
('22042121', 'DDS1333', '2025-01-20'),
('22042121', 'DDS2113', '2025-01-20'),
('22042121', 'DDS2123', '2025-01-20'),
('22042121', 'DDS2133', '2025-01-20'),
('22042121', 'DIT1113', '2025-01-20'),
('22042121', 'DIT1213', '2025-01-20'),
('22042121', 'DIT1222', '2025-01-20'),
('22042121', 'DIT1233', '2025-01-20'),
('22042121', 'DIT1253', '2025-01-20'),
('22042121', 'DIT1333', '2025-01-20'),
('22042121', 'DIT1343', '2025-01-20'),
('22042121', 'DIT1353', '2025-01-20'),
('22042121', 'DIT2113', '2025-01-20'),
('22042121', 'DIT2133', '2025-01-20'),
('22042121', 'DIT2143', '2025-01-20'),
('22042121', 'DIT2166', '2025-01-20'),
('22042121', 'DIT2193', '2025-01-20'),
('22042121', 'DIT2232', '2025-01-20'),
('22042121', 'DIT2273', '2025-01-20'),
('22042121', 'DIT2315', '2025-01-20'),
('22042121', 'DIT2338', '2025-01-20'),
('22042121', 'DMG2074', '2025-01-20'),
('22042121', 'ENG1113', '2025-01-20'),
('22042121', 'MK4013', '2025-01-20'),
('22042121', 'MM1112', '2025-01-20'),
('22042121', 'PRG101D', '2025-01-20'),
('22042121', 'SEG202D', '2025-01-20'),
('22042121', 'SEG303D', '2025-01-20'),
('23065162', 'DIT1113', '2025-04-15'),
('23065162', 'DIT1122', '2025-04-15'),
('23065162', 'DIT1213', '2025-04-15'),
('23065162', 'DIT1222', '2025-04-15'),
('23065162', 'DIT1233', '2025-04-15'),
('23065162', 'DIT1253', '2025-04-15'),
('23065162', 'DIT1323', '2025-04-15'),
('23065162', 'DIT1333', '2025-04-15'),
('23065162', 'DIT1343', '2025-04-15'),
('23065162', 'DIT1353', '2025-04-15'),
('23065162', 'DIT2113', '2025-04-15'),
('23065162', 'DIT2123', '2025-04-15'),
('23065162', 'DIT2133', '2025-04-15'),
('23065162', 'DIT2143', '2025-04-15'),
('23065162', 'DIT2166', '2025-04-15'),
('23065162', 'DIT2193', '2025-04-15'),
('23065162', 'DIT2223', '2025-04-15'),
('23065162', 'DIT2232', '2025-04-15'),
('23065162', 'DIT2273', '2025-04-15'),
('23065162', 'DIT2283', '2025-04-15'),
('23065162', 'DIT2315', '2025-04-15'),
('23065162', 'DIT2338', '2025-04-15'),
('23065162', 'ENG1113', '2025-04-15'),
('23066368', 'DIT1113', '2025-04-15'),
('23066368', 'DIT1122', '2025-04-15'),
('23066368', 'DIT1213', '2025-04-15'),
('23066368', 'DIT1222', '2025-04-15'),
('23066368', 'DIT1233', '2025-04-15'),
('23066368', 'DIT1253', '2025-04-15'),
('23066368', 'DIT1323', '2025-04-15'),
('23066368', 'DIT1333', '2025-04-15'),
('23066368', 'DIT1343', '2025-04-15'),
('23066368', 'DIT1353', '2025-04-15'),
('23066368', 'DIT2113', '2025-04-15'),
('23066368', 'DIT2123', '2025-04-15'),
('23066368', 'DIT2133', '2025-04-15'),
('23066368', 'DIT2143', '2025-04-15'),
('23066368', 'DIT2166', '2025-04-15'),
('23066368', 'DIT2193', '2025-04-15'),
('23066368', 'DIT2223', '2025-04-15'),
('23066368', 'DIT2232', '2025-04-15'),
('23066368', 'DIT2273', '2025-04-15'),
('23066368', 'DIT2283', '2025-04-15'),
('23066368', 'DIT2315', '2025-04-15'),
('23066368', 'DIT2338', '2025-04-15'),
('23066368', 'ENG1113', '2025-04-15'),
('23066434', 'DIT1113', '2025-04-15'),
('23066434', 'DIT1122', '2025-04-15'),
('23066434', 'DIT1213', '2025-04-15'),
('23066434', 'DIT1222', '2025-04-15'),
('23066434', 'DIT1233', '2025-04-15'),
('23066434', 'DIT1253', '2025-04-15'),
('23066434', 'DIT1323', '2025-04-15'),
('23066434', 'DIT1333', '2025-04-15'),
('23066434', 'DIT1343', '2025-04-15'),
('23066434', 'DIT1353', '2025-04-15'),
('23066434', 'DIT2113', '2025-04-15'),
('23066434', 'DIT2123', '2025-04-15'),
('23066434', 'DIT2133', '2025-04-15'),
('23066434', 'DIT2143', '2025-04-15'),
('23066434', 'DIT2166', '2025-04-15'),
('23066434', 'DIT2193', '2025-04-15'),
('23066434', 'DIT2223', '2025-04-15'),
('23066434', 'DIT2232', '2025-04-15'),
('23066434', 'DIT2273', '2025-04-15'),
('23066434', 'DIT2283', '2025-04-15'),
('23066434', 'DIT2315', '2025-04-15'),
('23066434', 'DIT2338', '2025-04-15'),
('23066434', 'ENG1113', '2025-04-15'),
('23066459', 'DIT1113', '2025-04-15'),
('23066459', 'DIT1122', '2025-04-15'),
('23066459', 'DIT1213', '2025-04-15'),
('23066459', 'DIT1222', '2025-04-15'),
('23066459', 'DIT1233', '2025-04-15'),
('23066459', 'DIT1253', '2025-04-15'),
('23066459', 'DIT1323', '2025-04-15'),
('23066459', 'DIT1333', '2025-04-15'),
('23066459', 'DIT1343', '2025-04-15'),
('23066459', 'DIT1353', '2025-04-15'),
('23066459', 'DIT2113', '2025-04-15'),
('23066459', 'DIT2123', '2025-04-15'),
('23066459', 'DIT2133', '2025-04-15'),
('23066459', 'DIT2143', '2025-04-15'),
('23066459', 'DIT2166', '2025-04-15'),
('23066459', 'DIT2193', '2025-04-15'),
('23066459', 'DIT2223', '2025-04-15'),
('23066459', 'DIT2232', '2025-04-15'),
('23066459', 'DIT2273', '2025-04-15'),
('23066459', 'DIT2283', '2025-04-15'),
('23066459', 'DIT2315', '2025-04-15'),
('23066459', 'DIT2338', '2025-04-15'),
('23066459', 'ENG1113', '2025-04-15'),
('23077282', 'DIT1113', '2025-01-20'),
('23077282', 'DIT1122', '2025-01-20'),
('23077282', 'DIT1213', '2025-01-20'),
('23077282', 'DIT1222', '2025-01-20'),
('23077282', 'DIT1233', '2025-01-20'),
('23077282', 'DIT1253', '2025-01-20'),
('23077282', 'DIT1323', '2025-01-20'),
('23077282', 'DIT1333', '2025-01-20'),
('23077282', 'DIT1343', '2025-01-20'),
('23077282', 'DIT1353', '2025-01-20'),
('23077282', 'DIT2113', '2025-01-20'),
('23077282', 'DIT2123', '2025-01-20'),
('23077282', 'DIT2133', '2025-01-20'),
('23077282', 'DIT2143', '2025-01-20'),
('23077282', 'DIT2166', '2025-01-20'),
('23077282', 'DIT2193', '2025-01-20'),
('23077282', 'DIT2223', '2025-01-20'),
('23077282', 'DIT2232', '2025-01-20'),
('23077282', 'DIT2273', '2025-01-20'),
('23077282', 'DIT2283', '2025-01-20'),
('23077282', 'DIT2315', '2025-01-20'),
('23077282', 'DIT2338', '2025-01-20'),
('23077282', 'ENG1113', '2025-01-20'),
('23086275', 'DIT1113', '2025-04-15'),
('23086275', 'DIT1122', '2025-04-15'),
('23086275', 'DIT1213', '2025-04-15'),
('23086275', 'DIT1222', '2025-04-15'),
('23086275', 'DIT1233', '2025-04-15'),
('23086275', 'DIT1253', '2025-04-15'),
('23086275', 'DIT1323', '2025-04-15'),
('23086275', 'DIT1333', '2025-04-15'),
('23086275', 'DIT1343', '2025-04-15'),
('23086275', 'DIT1353', '2025-04-15'),
('23086275', 'DIT2113', '2025-04-15'),
('23086275', 'DIT2123', '2025-04-15'),
('23086275', 'DIT2133', '2025-04-15'),
('23086275', 'DIT2143', '2025-04-15'),
('23086275', 'DIT2166', '2025-04-15'),
('23086275', 'DIT2193', '2025-04-15'),
('23086275', 'DIT2223', '2025-04-15'),
('23086275', 'DIT2232', '2025-04-15'),
('23086275', 'DIT2273', '2025-04-15'),
('23086275', 'DIT2283', '2025-04-15'),
('23086275', 'DIT2315', '2025-04-15'),
('23086275', 'DIT2338', '2025-04-15'),
('23086275', 'ENG1113', '2025-04-15'),
('23087513', 'DIT1113', '2025-01-20'),
('23087513', 'DIT1122', '2025-01-20'),
('23087513', 'DIT1213', '2025-01-20'),
('23087513', 'DIT1222', '2025-01-20'),
('23087513', 'DIT1233', '2025-01-20'),
('23087513', 'DIT1253', '2025-01-20'),
('23087513', 'DIT1323', '2025-01-20'),
('23087513', 'DIT1333', '2025-01-20'),
('23087513', 'DIT1343', '2025-01-20'),
('23087513', 'DIT1353', '2025-01-20'),
('23087513', 'DIT2113', '2025-01-20'),
('23087513', 'DIT2123', '2025-01-20'),
('23087513', 'DIT2133', '2025-01-20'),
('23087513', 'DIT2143', '2025-01-20'),
('23087513', 'DIT2166', '2025-01-20'),
('23087513', 'DIT2193', '2025-01-20'),
('23087513', 'DIT2223', '2025-01-20'),
('23087513', 'DIT2232', '2025-01-20'),
('23087513', 'DIT2273', '2025-01-20'),
('23087513', 'DIT2283', '2025-01-20'),
('23087513', 'DIT2315', '2025-01-20'),
('23087513', 'DIT2338', '2025-01-20'),
('23087513', 'ENG1113', '2025-01-20'),
('23102510', 'DDS1112', '2025-01-20'),
('23102510', 'DDS1313', '2025-01-20'),
('23102510', 'DDS1323', '2025-01-20'),
('23102510', 'DDS1333', '2025-01-20'),
('23102510', 'DDS2113', '2025-01-20'),
('23102510', 'DDS2123', '2025-01-20'),
('23102510', 'DDS2133', '2025-01-20'),
('23102510', 'DIT1113', '2025-01-20'),
('23102510', 'DIT1213', '2025-01-20'),
('23102510', 'DIT1222', '2025-01-20'),
('23102510', 'DIT1233', '2025-01-20'),
('23102510', 'DIT1253', '2025-01-20'),
('23102510', 'DIT1333', '2025-01-20'),
('23102510', 'DIT1343', '2025-01-20'),
('23102510', 'DIT1353', '2025-01-20'),
('23102510', 'DIT2113', '2025-01-20'),
('23102510', 'DIT2133', '2025-01-20'),
('23102510', 'DIT2143', '2025-01-20'),
('23102510', 'DIT2166', '2025-01-20'),
('23102510', 'DIT2193', '2025-01-20'),
('23102510', 'DIT2232', '2025-01-20'),
('23102510', 'DIT2273', '2025-01-20'),
('23102510', 'DIT2315', '2025-01-20'),
('23102510', 'DIT2338', '2025-01-20'),
('23102510', 'DMG2074', '2025-01-20'),
('23102510', 'ENG1113', '2025-01-20'),
('23102510', 'MK4013', '2025-01-20'),
('23102510', 'MM1112', '2025-01-20'),
('23102510', 'PRG101D', '2025-01-20'),
('23102510', 'SEG202D', '2025-01-20'),
('23102510', 'SEG303D', '2025-01-20'),
('23114440', 'DDS1112', '2025-01-20'),
('23114440', 'DDS1313', '2025-01-20'),
('23114440', 'DDS1323', '2025-01-20'),
('23114440', 'DDS1333', '2025-01-20'),
('23114440', 'DDS2113', '2025-01-20'),
('23114440', 'DDS2123', '2025-01-20'),
('23114440', 'DDS2133', '2025-01-20'),
('23114440', 'DIT1113', '2025-01-20'),
('23114440', 'DIT1213', '2025-01-20'),
('23114440', 'DIT1222', '2025-01-20'),
('23114440', 'DIT1233', '2025-01-20'),
('23114440', 'DIT1253', '2025-01-20'),
('23114440', 'DIT1333', '2025-01-20'),
('23114440', 'DIT1343', '2025-01-20'),
('23114440', 'DIT1353', '2025-01-20'),
('23114440', 'DIT2113', '2025-01-20'),
('23114440', 'DIT2133', '2025-01-20'),
('23114440', 'DIT2143', '2025-01-20'),
('23114440', 'DIT2166', '2025-01-20'),
('23114440', 'DIT2193', '2025-01-20'),
('23114440', 'DIT2232', '2025-01-20'),
('23114440', 'DIT2273', '2025-01-20'),
('23114440', 'DIT2315', '2025-01-20'),
('23114440', 'DIT2338', '2025-01-20'),
('23114440', 'DMG2074', '2025-01-20'),
('23114440', 'ENG1113', '2025-01-20'),
('23114440', 'MK4013', '2025-01-20'),
('23114440', 'MM1112', '2025-01-20'),
('23114440', 'PRG101D', '2025-01-20'),
('23114440', 'SEG202D', '2025-01-20'),
('23114440', 'SEG303D', '2025-01-20'),
('23115017', 'DDS1112', '2025-01-20'),
('23115017', 'DDS1313', '2025-01-20'),
('23115017', 'DDS1323', '2025-01-20'),
('23115017', 'DDS1333', '2025-01-20'),
('23115017', 'DDS2113', '2025-01-20'),
('23115017', 'DDS2123', '2025-01-20'),
('23115017', 'DDS2133', '2025-01-20'),
('23115017', 'DIT1113', '2025-01-20'),
('23115017', 'DIT1213', '2025-01-20'),
('23115017', 'DIT1222', '2025-01-20'),
('23115017', 'DIT1233', '2025-01-20'),
('23115017', 'DIT1253', '2025-01-20'),
('23115017', 'DIT1333', '2025-01-20'),
('23115017', 'DIT1343', '2025-01-20'),
('23115017', 'DIT1353', '2025-01-20'),
('23115017', 'DIT2113', '2025-01-20'),
('23115017', 'DIT2133', '2025-01-20'),
('23115017', 'DIT2143', '2025-01-20'),
('23115017', 'DIT2166', '2025-01-20'),
('23115017', 'DIT2193', '2025-01-20'),
('23115017', 'DIT2232', '2025-01-20'),
('23115017', 'DIT2273', '2025-01-20'),
('23115017', 'DIT2315', '2025-01-20'),
('23115017', 'DIT2338', '2025-01-20'),
('23115017', 'DMG2074', '2025-01-20'),
('23115017', 'ENG1113', '2025-01-20'),
('23115017', 'MK4013', '2025-01-20'),
('23115017', 'MM1112', '2025-01-20'),
('23115017', 'PRG101D', '2025-01-20'),
('23115017', 'SEG202D', '2025-01-20'),
('23115017', 'SEG303D', '2025-01-20'),
('23115066', 'DDS1112', '2025-01-20'),
('23115066', 'DDS1313', '2025-01-20'),
('23115066', 'DDS1323', '2025-01-20'),
('23115066', 'DDS1333', '2025-01-20'),
('23115066', 'DDS2113', '2025-01-20'),
('23115066', 'DDS2123', '2025-01-20'),
('23115066', 'DDS2133', '2025-01-20'),
('23115066', 'DIT1113', '2025-01-20'),
('23115066', 'DIT1213', '2025-01-20'),
('23115066', 'DIT1222', '2025-01-20'),
('23115066', 'DIT1233', '2025-01-20'),
('23115066', 'DIT1253', '2025-01-20'),
('23115066', 'DIT1333', '2025-01-20'),
('23115066', 'DIT1343', '2025-01-20'),
('23115066', 'DIT1353', '2025-01-20'),
('23115066', 'DIT2113', '2025-01-20'),
('23115066', 'DIT2133', '2025-01-20'),
('23115066', 'DIT2143', '2025-01-20'),
('23115066', 'DIT2166', '2025-01-20'),
('23115066', 'DIT2193', '2025-01-20'),
('23115066', 'DIT2232', '2025-01-20'),
('23115066', 'DIT2273', '2025-01-20'),
('23115066', 'DIT2315', '2025-01-20'),
('23115066', 'DIT2338', '2025-01-20'),
('23115066', 'DMG2074', '2025-01-20'),
('23115066', 'ENG1113', '2025-01-20'),
('23115066', 'MK4013', '2025-01-20'),
('23115066', 'MM1112', '2025-01-20'),
('23115066', 'PRG101D', '2025-01-20'),
('23115066', 'SEG202D', '2025-01-20'),
('23115066', 'SEG303D', '2025-01-20'),
('23121411', 'DDS1112', '2025-01-20'),
('23121411', 'DDS1313', '2025-01-20'),
('23121411', 'DDS1323', '2025-01-20'),
('23121411', 'DDS1333', '2025-01-20'),
('23121411', 'DDS2113', '2025-01-20'),
('23121411', 'DDS2123', '2025-01-20'),
('23121411', 'DDS2133', '2025-01-20'),
('23121411', 'DIT1113', '2025-01-20'),
('23121411', 'DIT1213', '2025-01-20'),
('23121411', 'DIT1222', '2025-01-20'),
('23121411', 'DIT1233', '2025-01-20'),
('23121411', 'DIT1253', '2025-01-20'),
('23121411', 'DIT1333', '2025-01-20'),
('23121411', 'DIT1343', '2025-01-20'),
('23121411', 'DIT1353', '2025-01-20'),
('23121411', 'DIT2113', '2025-01-20'),
('23121411', 'DIT2133', '2025-01-20'),
('23121411', 'DIT2143', '2025-01-20'),
('23121411', 'DIT2166', '2025-01-20'),
('23121411', 'DIT2193', '2025-01-20'),
('23121411', 'DIT2232', '2025-01-20'),
('23121411', 'DIT2273', '2025-01-20'),
('23121411', 'DIT2315', '2025-01-20'),
('23121411', 'DIT2338', '2025-01-20'),
('23121411', 'DMG2074', '2025-01-20'),
('23121411', 'ENG1113', '2025-01-20'),
('23121411', 'MK4013', '2025-01-20'),
('23121411', 'MM1112', '2025-01-20'),
('23121411', 'PRG101D', '2025-01-20'),
('23121411', 'SEG202D', '2025-01-20'),
('23121411', 'SEG303D', '2025-01-20'),
('23122260', 'DIT1113', '2025-04-15'),
('23122260', 'DIT1122', '2025-04-15'),
('23122260', 'DIT1213', '2025-04-15'),
('23122260', 'DIT1222', '2025-04-15'),
('23122260', 'DIT1233', '2025-04-15'),
('23122260', 'DIT1253', '2025-04-15'),
('23122260', 'DIT1323', '2025-04-15'),
('23122260', 'DIT1333', '2025-04-15'),
('23122260', 'DIT1343', '2025-04-15'),
('23122260', 'DIT1353', '2025-04-15'),
('23122260', 'DIT2113', '2025-04-15'),
('23122260', 'DIT2123', '2025-04-15'),
('23122260', 'DIT2133', '2025-04-15'),
('23122260', 'DIT2143', '2025-04-15'),
('23122260', 'DIT2166', '2025-04-15'),
('23122260', 'DIT2193', '2025-04-15'),
('23122260', 'DIT2223', '2025-04-15'),
('23122260', 'DIT2232', '2025-04-15'),
('23122260', 'DIT2273', '2025-04-15'),
('23122260', 'DIT2283', '2025-04-15'),
('23122260', 'DIT2315', '2025-04-15'),
('23122260', 'DIT2338', '2025-04-15'),
('23122260', 'ENG1113', '2025-04-15'),
('23123540', 'DIT1113', '2025-01-20'),
('23123540', 'DIT1122', '2025-01-20'),
('23123540', 'DIT1213', '2025-01-20'),
('23123540', 'DIT1222', '2025-01-20'),
('23123540', 'DIT1233', '2025-01-20'),
('23123540', 'DIT1253', '2025-01-20'),
('23123540', 'DIT1323', '2025-01-20'),
('23123540', 'DIT1333', '2025-01-20'),
('23123540', 'DIT1343', '2025-01-20'),
('23123540', 'DIT1353', '2025-01-20'),
('23123540', 'DIT2113', '2025-01-20'),
('23123540', 'DIT2123', '2025-01-20'),
('23123540', 'DIT2133', '2025-01-20'),
('23123540', 'DIT2143', '2025-01-20'),
('23123540', 'DIT2166', '2025-01-20'),
('23123540', 'DIT2193', '2025-01-20'),
('23123540', 'DIT2223', '2025-01-20'),
('23123540', 'DIT2232', '2025-01-20'),
('23123540', 'DIT2273', '2025-01-20'),
('23123540', 'DIT2283', '2025-01-20'),
('23123540', 'DIT2315', '2025-01-20'),
('23123540', 'DIT2338', '2025-01-20'),
('23123540', 'ENG1113', '2025-01-20'),
('23124951', 'DIT1113', '2025-01-20'),
('23124951', 'DIT1122', '2025-01-20'),
('23124951', 'DIT1213', '2025-01-20'),
('23124951', 'DIT1222', '2025-01-20'),
('23124951', 'DIT1233', '2025-01-20'),
('23124951', 'DIT1253', '2025-01-20'),
('23124951', 'DIT1323', '2025-01-20'),
('23124951', 'DIT1333', '2025-01-20'),
('23124951', 'DIT1343', '2025-01-20'),
('23124951', 'DIT1353', '2025-01-20'),
('23124951', 'DIT2113', '2025-01-20'),
('23124951', 'DIT2123', '2025-01-20'),
('23124951', 'DIT2133', '2025-01-20'),
('23124951', 'DIT2143', '2025-01-20'),
('23124951', 'DIT2166', '2025-01-20'),
('23124951', 'DIT2193', '2025-01-20'),
('23124951', 'DIT2223', '2025-01-20'),
('23124951', 'DIT2232', '2025-01-20'),
('23124951', 'DIT2273', '2025-01-20'),
('23124951', 'DIT2283', '2025-01-20'),
('23124951', 'DIT2315', '2025-01-20'),
('23124951', 'DIT2338', '2025-01-20'),
('23124951', 'ENG1113', '2025-01-20'),
('23127590', 'DIT1113', '2025-04-15'),
('23127590', 'DIT1122', '2025-04-15'),
('23127590', 'DIT1213', '2025-04-15'),
('23127590', 'DIT1222', '2025-04-15'),
('23127590', 'DIT1233', '2025-04-15'),
('23127590', 'DIT1253', '2025-04-15'),
('23127590', 'DIT1323', '2025-04-15'),
('23127590', 'DIT1333', '2025-04-15'),
('23127590', 'DIT1343', '2025-04-15'),
('23127590', 'DIT1353', '2025-04-15'),
('23127590', 'DIT2113', '2025-04-15'),
('23127590', 'DIT2123', '2025-04-15'),
('23127590', 'DIT2133', '2025-04-15'),
('23127590', 'DIT2143', '2025-04-15'),
('23127590', 'DIT2166', '2025-04-15'),
('23127590', 'DIT2193', '2025-04-15'),
('23127590', 'DIT2223', '2025-04-15'),
('23127590', 'DIT2232', '2025-04-15'),
('23127590', 'DIT2273', '2025-04-15'),
('23127590', 'DIT2283', '2025-04-15'),
('23127590', 'DIT2315', '2025-04-15'),
('23127590', 'DIT2338', '2025-04-15'),
('23127590', 'ENG1113', '2025-04-15'),
('23128440', 'DIT1113', '2025-01-20'),
('23128440', 'DIT1122', '2025-01-20'),
('23128440', 'DIT1213', '2025-01-20'),
('23128440', 'DIT1222', '2025-01-20'),
('23128440', 'DIT1233', '2025-01-20'),
('23128440', 'DIT1253', '2025-01-20'),
('23128440', 'DIT1323', '2025-01-20'),
('23128440', 'DIT1333', '2025-01-20'),
('23128440', 'DIT1343', '2025-01-20'),
('23128440', 'DIT1353', '2025-01-20'),
('23128440', 'DIT2113', '2025-01-20'),
('23128440', 'DIT2123', '2025-01-20'),
('23128440', 'DIT2133', '2025-01-20'),
('23128440', 'DIT2143', '2025-01-20'),
('23128440', 'DIT2166', '2025-01-20'),
('23128440', 'DIT2193', '2025-01-20'),
('23128440', 'DIT2223', '2025-01-20'),
('23128440', 'DIT2232', '2025-01-20'),
('23128440', 'DIT2273', '2025-01-20'),
('23128440', 'DIT2283', '2025-01-20'),
('23128440', 'DIT2315', '2025-01-20'),
('23128440', 'DIT2338', '2025-01-20'),
('23128440', 'ENG1113', '2025-01-20'),
('23128713', 'DDS1112', '2025-01-20'),
('23128713', 'DDS1313', '2025-01-20'),
('23128713', 'DDS1323', '2025-01-20'),
('23128713', 'DDS1333', '2025-01-20'),
('23128713', 'DDS2113', '2025-01-20'),
('23128713', 'DDS2123', '2025-01-20'),
('23128713', 'DDS2133', '2025-01-20'),
('23128713', 'DIT1113', '2025-01-20'),
('23128713', 'DIT1213', '2025-01-20'),
('23128713', 'DIT1222', '2025-01-20'),
('23128713', 'DIT1233', '2025-01-20'),
('23128713', 'DIT1253', '2025-01-20'),
('23128713', 'DIT1333', '2025-01-20'),
('23128713', 'DIT1343', '2025-01-20'),
('23128713', 'DIT1353', '2025-01-20'),
('23128713', 'DIT2113', '2025-01-20'),
('23128713', 'DIT2133', '2025-01-20'),
('23128713', 'DIT2143', '2025-01-20'),
('23128713', 'DIT2166', '2025-01-20'),
('23128713', 'DIT2193', '2025-01-20'),
('23128713', 'DIT2232', '2025-01-20'),
('23128713', 'DIT2273', '2025-01-20'),
('23128713', 'DIT2315', '2025-01-20'),
('23128713', 'DIT2338', '2025-01-20'),
('23128713', 'DMG2074', '2025-01-20'),
('23128713', 'ENG1113', '2025-01-20'),
('23128713', 'MK4013', '2025-01-20'),
('23128713', 'MM1112', '2025-01-20'),
('23128713', 'PRG101D', '2025-01-20'),
('23128713', 'SEG202D', '2025-01-20'),
('23128713', 'SEG303D', '2025-01-20'),
('23128804', 'DDS1112', '2025-01-20'),
('23128804', 'DDS1313', '2025-01-20'),
('23128804', 'DDS1323', '2025-01-20'),
('23128804', 'DDS1333', '2025-01-20'),
('23128804', 'DDS2113', '2025-01-20'),
('23128804', 'DDS2123', '2025-01-20'),
('23128804', 'DDS2133', '2025-01-20'),
('23128804', 'DIT1113', '2025-01-20'),
('23128804', 'DIT1213', '2025-01-20'),
('23128804', 'DIT1222', '2025-01-20'),
('23128804', 'DIT1233', '2025-01-20'),
('23128804', 'DIT1253', '2025-01-20'),
('23128804', 'DIT1333', '2025-01-20'),
('23128804', 'DIT1343', '2025-01-20'),
('23128804', 'DIT1353', '2025-01-20'),
('23128804', 'DIT2113', '2025-01-20'),
('23128804', 'DIT2133', '2025-01-20'),
('23128804', 'DIT2143', '2025-01-20'),
('23128804', 'DIT2166', '2025-01-20'),
('23128804', 'DIT2193', '2025-01-20'),
('23128804', 'DIT2232', '2025-01-20'),
('23128804', 'DIT2273', '2025-01-20'),
('23128804', 'DIT2315', '2025-01-20'),
('23128804', 'DIT2338', '2025-01-20'),
('23128804', 'DMG2074', '2025-01-20'),
('23128804', 'ENG1113', '2025-01-20'),
('23128804', 'MK4013', '2025-01-20'),
('23128804', 'MM1112', '2025-01-20'),
('23128804', 'PRG101D', '2025-01-20'),
('23128804', 'SEG202D', '2025-01-20'),
('23128804', 'SEG303D', '2025-01-20'),
('23132061', 'DIT1113', '2025-01-20'),
('23132061', 'DIT1122', '2025-01-20'),
('23132061', 'DIT1213', '2025-01-20'),
('23132061', 'DIT1222', '2025-01-20'),
('23132061', 'DIT1233', '2025-01-20'),
('23132061', 'DIT1253', '2025-01-20'),
('23132061', 'DIT1323', '2025-01-20'),
('23132061', 'DIT1333', '2025-01-20'),
('23132061', 'DIT1343', '2025-01-20'),
('23132061', 'DIT1353', '2025-01-20'),
('23132061', 'DIT2113', '2025-01-20'),
('23132061', 'DIT2123', '2025-01-20'),
('23132061', 'DIT2133', '2025-01-20'),
('23132061', 'DIT2143', '2025-01-20'),
('23132061', 'DIT2166', '2025-01-20'),
('23132061', 'DIT2193', '2025-01-20'),
('23132061', 'DIT2223', '2025-01-20'),
('23132061', 'DIT2232', '2025-01-20'),
('23132061', 'DIT2273', '2025-01-20'),
('23132061', 'DIT2283', '2025-01-20'),
('23132061', 'DIT2315', '2025-01-20'),
('23132061', 'DIT2338', '2025-01-20'),
('23132061', 'ENG1113', '2025-01-20'),
('23132707', 'DIT1113', '2025-01-20'),
('23132707', 'DIT1122', '2025-01-20'),
('23132707', 'DIT1213', '2025-01-20'),
('23132707', 'DIT1222', '2025-01-20'),
('23132707', 'DIT1233', '2025-01-20'),
('23132707', 'DIT1253', '2025-01-20'),
('23132707', 'DIT1323', '2025-01-20'),
('23132707', 'DIT1333', '2025-01-20'),
('23132707', 'DIT1343', '2025-01-20'),
('23132707', 'DIT1353', '2025-01-20'),
('23132707', 'DIT2113', '2025-01-20'),
('23132707', 'DIT2123', '2025-01-20'),
('23132707', 'DIT2133', '2025-01-20'),
('23132707', 'DIT2143', '2025-01-20'),
('23132707', 'DIT2166', '2025-01-20'),
('23132707', 'DIT2193', '2025-01-20'),
('23132707', 'DIT2223', '2025-01-20'),
('23132707', 'DIT2232', '2025-01-20'),
('23132707', 'DIT2273', '2025-01-20'),
('23132707', 'DIT2283', '2025-01-20'),
('23132707', 'DIT2315', '2025-01-20'),
('23132707', 'DIT2338', '2025-01-20'),
('23132707', 'ENG1113', '2025-01-20'),
('23133143', 'DDS1112', '2025-01-20'),
('23133143', 'DDS1313', '2025-01-20'),
('23133143', 'DDS1323', '2025-01-20'),
('23133143', 'DDS1333', '2025-01-20'),
('23133143', 'DDS2113', '2025-01-20'),
('23133143', 'DDS2123', '2025-01-20'),
('23133143', 'DDS2133', '2025-01-20'),
('23133143', 'DIT1113', '2025-01-20'),
('23133143', 'DIT1213', '2025-01-20'),
('23133143', 'DIT1222', '2025-01-20'),
('23133143', 'DIT1233', '2025-01-20'),
('23133143', 'DIT1253', '2025-01-20'),
('23133143', 'DIT1333', '2025-01-20'),
('23133143', 'DIT1343', '2025-01-20'),
('23133143', 'DIT1353', '2025-01-20'),
('23133143', 'DIT2113', '2025-01-20'),
('23133143', 'DIT2133', '2025-01-20'),
('23133143', 'DIT2143', '2025-01-20'),
('23133143', 'DIT2166', '2025-01-20'),
('23133143', 'DIT2193', '2025-01-20'),
('23133143', 'DIT2232', '2025-01-20'),
('23133143', 'DIT2273', '2025-01-20'),
('23133143', 'DIT2315', '2025-01-20'),
('23133143', 'DIT2338', '2025-01-20'),
('23133143', 'DMG2074', '2025-01-20'),
('23133143', 'ENG1113', '2025-01-20'),
('23133143', 'MK4013', '2025-01-20'),
('23133143', 'MM1112', '2025-01-20'),
('23133143', 'PRG101D', '2025-01-20'),
('23133143', 'SEG202D', '2025-01-20'),
('23133143', 'SEG303D', '2025-01-20'),
('23133168', 'DIT1113', '2025-01-20'),
('23133168', 'DIT1122', '2025-01-20'),
('23133168', 'DIT1213', '2025-01-20'),
('23133168', 'DIT1222', '2025-01-20'),
('23133168', 'DIT1233', '2025-01-20'),
('23133168', 'DIT1253', '2025-01-20'),
('23133168', 'DIT1323', '2025-01-20'),
('23133168', 'DIT1333', '2025-01-20'),
('23133168', 'DIT1343', '2025-01-20'),
('23133168', 'DIT1353', '2025-01-20'),
('23133168', 'DIT2113', '2025-01-20'),
('23133168', 'DIT2123', '2025-01-20'),
('23133168', 'DIT2133', '2025-01-20'),
('23133168', 'DIT2143', '2025-01-20'),
('23133168', 'DIT2166', '2025-01-20'),
('23133168', 'DIT2193', '2025-01-20'),
('23133168', 'DIT2223', '2025-01-20'),
('23133168', 'DIT2232', '2025-01-20'),
('23133168', 'DIT2273', '2025-01-20'),
('23133168', 'DIT2283', '2025-01-20'),
('23133168', 'DIT2315', '2025-01-20'),
('23133168', 'DIT2338', '2025-01-20'),
('23133168', 'ENG1113', '2025-01-20'),
('23133226', 'DIT1113', '2025-01-20'),
('23133226', 'DIT1122', '2025-01-20'),
('23133226', 'DIT1213', '2025-01-20'),
('23133226', 'DIT1222', '2025-01-20'),
('23133226', 'DIT1233', '2025-01-20'),
('23133226', 'DIT1253', '2025-01-20'),
('23133226', 'DIT1323', '2025-01-20'),
('23133226', 'DIT1333', '2025-01-20'),
('23133226', 'DIT1343', '2025-01-20'),
('23133226', 'DIT1353', '2025-01-20'),
('23133226', 'DIT2113', '2025-01-20'),
('23133226', 'DIT2123', '2025-01-20'),
('23133226', 'DIT2133', '2025-01-20'),
('23133226', 'DIT2143', '2025-01-20'),
('23133226', 'DIT2166', '2025-01-20'),
('23133226', 'DIT2193', '2025-01-20'),
('23133226', 'DIT2223', '2025-01-20'),
('23133226', 'DIT2232', '2025-01-20'),
('23133226', 'DIT2273', '2025-01-20'),
('23133226', 'DIT2283', '2025-01-20'),
('23133226', 'DIT2315', '2025-01-20'),
('23133226', 'DIT2338', '2025-01-20'),
('23133226', 'ENG1113', '2025-01-20'),
('23135064', 'DIT1113', '2025-01-20'),
('23135064', 'DIT1122', '2025-01-20'),
('23135064', 'DIT1213', '2025-01-20'),
('23135064', 'DIT1222', '2025-01-20'),
('23135064', 'DIT1233', '2025-01-20'),
('23135064', 'DIT1253', '2025-01-20'),
('23135064', 'DIT1323', '2025-01-20'),
('23135064', 'DIT1333', '2025-01-20'),
('23135064', 'DIT1343', '2025-01-20'),
('23135064', 'DIT1353', '2025-01-20'),
('23135064', 'DIT2113', '2025-01-20'),
('23135064', 'DIT2123', '2025-01-20'),
('23135064', 'DIT2133', '2025-01-20'),
('23135064', 'DIT2143', '2025-01-20'),
('23135064', 'DIT2166', '2025-01-20'),
('23135064', 'DIT2193', '2025-01-20'),
('23135064', 'DIT2223', '2025-01-20'),
('23135064', 'DIT2232', '2025-01-20'),
('23135064', 'DIT2273', '2025-01-20'),
('23135064', 'DIT2283', '2025-01-20'),
('23135064', 'DIT2315', '2025-01-20'),
('23135064', 'DIT2338', '2025-01-20'),
('23135064', 'ENG1113', '2025-01-20'),
('23135098', 'DIT1113', '2025-01-20'),
('23135098', 'DIT1122', '2025-01-20'),
('23135098', 'DIT1213', '2025-01-20'),
('23135098', 'DIT1222', '2025-01-20'),
('23135098', 'DIT1233', '2025-01-20'),
('23135098', 'DIT1253', '2025-01-20'),
('23135098', 'DIT1323', '2025-01-20'),
('23135098', 'DIT1333', '2025-01-20'),
('23135098', 'DIT1343', '2025-01-20'),
('23135098', 'DIT1353', '2025-01-20'),
('23135098', 'DIT2113', '2025-01-20'),
('23135098', 'DIT2123', '2025-01-20'),
('23135098', 'DIT2133', '2025-01-20'),
('23135098', 'DIT2143', '2025-01-20'),
('23135098', 'DIT2166', '2025-01-20'),
('23135098', 'DIT2193', '2025-01-20'),
('23135098', 'DIT2223', '2025-01-20'),
('23135098', 'DIT2232', '2025-01-20'),
('23135098', 'DIT2273', '2025-01-20'),
('23135098', 'DIT2283', '2025-01-20'),
('23135098', 'DIT2315', '2025-01-20'),
('23135098', 'DIT2338', '2025-01-20'),
('23135098', 'ENG1113', '2025-01-20'),
('23135650', 'DIT1113', '2025-01-20'),
('23135650', 'DIT1122', '2025-01-20'),
('23135650', 'DIT1213', '2025-01-20'),
('23135650', 'DIT1222', '2025-01-20'),
('23135650', 'DIT1233', '2025-01-20'),
('23135650', 'DIT1253', '2025-01-20'),
('23135650', 'DIT1323', '2025-01-20'),
('23135650', 'DIT1333', '2025-01-20'),
('23135650', 'DIT1343', '2025-01-20'),
('23135650', 'DIT1353', '2025-01-20'),
('23135650', 'DIT2113', '2025-01-20'),
('23135650', 'DIT2123', '2025-01-20'),
('23135650', 'DIT2133', '2025-01-20'),
('23135650', 'DIT2143', '2025-01-20'),
('23135650', 'DIT2166', '2025-01-20'),
('23135650', 'DIT2193', '2025-01-20'),
('23135650', 'DIT2223', '2025-01-20'),
('23135650', 'DIT2232', '2025-01-20'),
('23135650', 'DIT2273', '2025-01-20'),
('23135650', 'DIT2283', '2025-01-20'),
('23135650', 'DIT2315', '2025-01-20'),
('23135650', 'DIT2338', '2025-01-20'),
('23135650', 'ENG1113', '2025-01-20'),
('23136369', 'DIT1113', '2025-01-20'),
('23136369', 'DIT1122', '2025-01-20'),
('23136369', 'DIT1213', '2025-01-20'),
('23136369', 'DIT1222', '2025-01-20'),
('23136369', 'DIT1233', '2025-01-20'),
('23136369', 'DIT1253', '2025-01-20'),
('23136369', 'DIT1323', '2025-01-20'),
('23136369', 'DIT1333', '2025-01-20'),
('23136369', 'DIT1343', '2025-01-20'),
('23136369', 'DIT1353', '2025-01-20'),
('23136369', 'DIT2113', '2025-01-20'),
('23136369', 'DIT2123', '2025-01-20'),
('23136369', 'DIT2133', '2025-01-20'),
('23136369', 'DIT2143', '2025-01-20'),
('23136369', 'DIT2166', '2025-01-20'),
('23136369', 'DIT2193', '2025-01-20'),
('23136369', 'DIT2223', '2025-01-20'),
('23136369', 'DIT2232', '2025-01-20'),
('23136369', 'DIT2273', '2025-01-20'),
('23136369', 'DIT2283', '2025-01-20'),
('23136369', 'DIT2315', '2025-01-20'),
('23136369', 'DIT2338', '2025-01-20'),
('23136369', 'ENG1113', '2025-01-20'),
('23137508', 'DDS1112', '2025-01-20'),
('23137508', 'DDS1313', '2025-01-20'),
('23137508', 'DDS1323', '2025-01-20'),
('23137508', 'DDS1333', '2025-01-20'),
('23137508', 'DDS2113', '2025-01-20'),
('23137508', 'DDS2123', '2025-01-20'),
('23137508', 'DDS2133', '2025-01-20'),
('23137508', 'DIT1113', '2025-01-20'),
('23137508', 'DIT1213', '2025-01-20'),
('23137508', 'DIT1222', '2025-01-20'),
('23137508', 'DIT1233', '2025-01-20'),
('23137508', 'DIT1253', '2025-01-20'),
('23137508', 'DIT1333', '2025-01-20'),
('23137508', 'DIT1343', '2025-01-20'),
('23137508', 'DIT1353', '2025-01-20'),
('23137508', 'DIT2113', '2025-01-20'),
('23137508', 'DIT2133', '2025-01-20'),
('23137508', 'DIT2143', '2025-01-20'),
('23137508', 'DIT2166', '2025-01-20'),
('23137508', 'DIT2193', '2025-01-20'),
('23137508', 'DIT2232', '2025-01-20'),
('23137508', 'DIT2273', '2025-01-20'),
('23137508', 'DIT2315', '2025-01-20'),
('23137508', 'DIT2338', '2025-01-20'),
('23137508', 'DMG2074', '2025-01-20'),
('23137508', 'ENG1113', '2025-01-20'),
('23137508', 'MK4013', '2025-01-20'),
('23137508', 'MM1112', '2025-01-20'),
('23137508', 'PRG101D', '2025-01-20'),
('23137508', 'SEG202D', '2025-01-20'),
('23137508', 'SEG303D', '2025-01-20'),
('23137581', 'DIT1113', '2025-01-20'),
('23137581', 'DIT1122', '2025-01-20'),
('23137581', 'DIT1213', '2025-01-20'),
('23137581', 'DIT1222', '2025-01-20'),
('23137581', 'DIT1233', '2025-01-20'),
('23137581', 'DIT1253', '2025-01-20'),
('23137581', 'DIT1323', '2025-01-20'),
('23137581', 'DIT1333', '2025-01-20'),
('23137581', 'DIT1343', '2025-01-20'),
('23137581', 'DIT1353', '2025-01-20'),
('23137581', 'DIT2113', '2025-01-20'),
('23137581', 'DIT2123', '2025-01-20'),
('23137581', 'DIT2133', '2025-01-20'),
('23137581', 'DIT2143', '2025-01-20'),
('23137581', 'DIT2166', '2025-01-20'),
('23137581', 'DIT2193', '2025-01-20'),
('23137581', 'DIT2223', '2025-01-20'),
('23137581', 'DIT2232', '2025-01-20'),
('23137581', 'DIT2273', '2025-01-20'),
('23137581', 'DIT2283', '2025-01-20'),
('23137581', 'DIT2315', '2025-01-20'),
('23137581', 'DIT2338', '2025-01-20'),
('23137581', 'ENG1113', '2025-01-20'),
('24000051', 'DIT1113', '2025-01-20'),
('24000051', 'DIT1122', '2025-01-20'),
('24000051', 'DIT1213', '2025-01-20'),
('24000051', 'DIT1222', '2025-01-20'),
('24000051', 'DIT1233', '2025-01-20'),
('24000051', 'DIT1253', '2025-01-20'),
('24000051', 'DIT1323', '2025-01-20'),
('24000051', 'DIT1333', '2025-01-20'),
('24000051', 'DIT1343', '2025-01-20'),
('24000051', 'DIT1353', '2025-01-20'),
('24000051', 'DIT2113', '2025-01-20'),
('24000051', 'DIT2123', '2025-01-20'),
('24000051', 'DIT2133', '2025-01-20'),
('24000051', 'DIT2143', '2025-01-20'),
('24000051', 'DIT2166', '2025-01-20'),
('24000051', 'DIT2193', '2025-01-20'),
('24000051', 'DIT2223', '2025-01-20'),
('24000051', 'DIT2232', '2025-01-20'),
('24000051', 'DIT2273', '2025-01-20'),
('24000051', 'DIT2283', '2025-01-20'),
('24000051', 'DIT2315', '2025-01-20'),
('24000051', 'DIT2338', '2025-01-20'),
('24000051', 'ENG1113', '2025-01-20'),
('24000598', 'DIT1113', '2025-01-20'),
('24000598', 'DIT1122', '2025-01-20'),
('24000598', 'DIT1213', '2025-01-20'),
('24000598', 'DIT1222', '2025-01-20'),
('24000598', 'DIT1233', '2025-01-20'),
('24000598', 'DIT1253', '2025-01-20'),
('24000598', 'DIT1323', '2025-01-20'),
('24000598', 'DIT1333', '2025-01-20'),
('24000598', 'DIT1343', '2025-01-20'),
('24000598', 'DIT1353', '2025-01-20'),
('24000598', 'DIT2113', '2025-01-20'),
('24000598', 'DIT2123', '2025-01-20'),
('24000598', 'DIT2133', '2025-01-20'),
('24000598', 'DIT2143', '2025-01-20'),
('24000598', 'DIT2166', '2025-01-20'),
('24000598', 'DIT2193', '2025-01-20'),
('24000598', 'DIT2223', '2025-01-20'),
('24000598', 'DIT2232', '2025-01-20'),
('24000598', 'DIT2273', '2025-01-20'),
('24000598', 'DIT2283', '2025-01-20'),
('24000598', 'DIT2315', '2025-01-20'),
('24000598', 'DIT2338', '2025-01-20'),
('24000598', 'ENG1113', '2025-01-20'),
('24001646', 'DDS1112', '2025-01-20'),
('24001646', 'DDS1313', '2025-01-20'),
('24001646', 'DDS1323', '2025-01-20'),
('24001646', 'DDS1333', '2025-01-20'),
('24001646', 'DDS2113', '2025-01-20'),
('24001646', 'DDS2123', '2025-01-20'),
('24001646', 'DDS2133', '2025-01-20'),
('24001646', 'DIT1113', '2025-01-20'),
('24001646', 'DIT1213', '2025-01-20'),
('24001646', 'DIT1222', '2025-01-20'),
('24001646', 'DIT1233', '2025-01-20'),
('24001646', 'DIT1253', '2025-01-20'),
('24001646', 'DIT1333', '2025-01-20'),
('24001646', 'DIT1343', '2025-01-20'),
('24001646', 'DIT1353', '2025-01-20'),
('24001646', 'DIT2113', '2025-01-20'),
('24001646', 'DIT2133', '2025-01-20'),
('24001646', 'DIT2143', '2025-01-20'),
('24001646', 'DIT2166', '2025-01-20'),
('24001646', 'DIT2193', '2025-01-20'),
('24001646', 'DIT2232', '2025-01-20'),
('24001646', 'DIT2273', '2025-01-20'),
('24001646', 'DIT2315', '2025-01-20'),
('24001646', 'DIT2338', '2025-01-20'),
('24001646', 'DMG2074', '2025-01-20'),
('24001646', 'ENG1113', '2025-01-20'),
('24001646', 'MK4013', '2025-01-20'),
('24001646', 'MM1112', '2025-01-20'),
('24001646', 'PRG101D', '2025-01-20'),
('24001646', 'SEG202D', '2025-01-20'),
('24001646', 'SEG303D', '2025-01-20'),
('24002016', 'DDS1112', '2025-01-20'),
('24002016', 'DDS1313', '2025-01-20'),
('24002016', 'DDS1323', '2025-01-20'),
('24002016', 'DDS1333', '2025-01-20'),
('24002016', 'DDS2113', '2025-01-20'),
('24002016', 'DDS2123', '2025-01-20'),
('24002016', 'DDS2133', '2025-01-20'),
('24002016', 'DIT1113', '2025-01-20'),
('24002016', 'DIT1213', '2025-01-20'),
('24002016', 'DIT1222', '2025-01-20'),
('24002016', 'DIT1233', '2025-01-20'),
('24002016', 'DIT1253', '2025-01-20'),
('24002016', 'DIT1333', '2025-01-20'),
('24002016', 'DIT1343', '2025-01-20'),
('24002016', 'DIT1353', '2025-01-20'),
('24002016', 'DIT2113', '2025-01-20'),
('24002016', 'DIT2133', '2025-01-20'),
('24002016', 'DIT2143', '2025-01-20'),
('24002016', 'DIT2166', '2025-01-20'),
('24002016', 'DIT2193', '2025-01-20'),
('24002016', 'DIT2232', '2025-01-20'),
('24002016', 'DIT2273', '2025-01-20'),
('24002016', 'DIT2315', '2025-01-20'),
('24002016', 'DIT2338', '2025-01-20'),
('24002016', 'DMG2074', '2025-01-20'),
('24002016', 'ENG1113', '2025-01-20'),
('24002016', 'MK4013', '2025-01-20'),
('24002016', 'MM1112', '2025-01-20'),
('24002016', 'PRG101D', '2025-01-20'),
('24002016', 'SEG202D', '2025-01-20'),
('24002016', 'SEG303D', '2025-01-20'),
('24004749', 'DIT1113', '2025-01-20'),
('24004749', 'DIT1122', '2025-01-20'),
('24004749', 'DIT1213', '2025-01-20'),
('24004749', 'DIT1222', '2025-01-20'),
('24004749', 'DIT1233', '2025-01-20'),
('24004749', 'DIT1253', '2025-01-20'),
('24004749', 'DIT1323', '2025-01-20'),
('24004749', 'DIT1333', '2025-01-20'),
('24004749', 'DIT1343', '2025-01-20'),
('24004749', 'DIT1353', '2025-01-20'),
('24004749', 'DIT2113', '2025-01-20'),
('24004749', 'DIT2123', '2025-01-20'),
('24004749', 'DIT2133', '2025-01-20'),
('24004749', 'DIT2143', '2025-01-20'),
('24004749', 'DIT2166', '2025-01-20'),
('24004749', 'DIT2193', '2025-01-20'),
('24004749', 'DIT2223', '2025-01-20'),
('24004749', 'DIT2232', '2025-01-20'),
('24004749', 'DIT2273', '2025-01-20'),
('24004749', 'DIT2283', '2025-01-20'),
('24004749', 'DIT2315', '2025-01-20'),
('24004749', 'DIT2338', '2025-01-20'),
('24004749', 'ENG1113', '2025-01-20'),
('24007197', 'DDS1112', '2025-01-20'),
('24007197', 'DDS1313', '2025-01-20'),
('24007197', 'DDS1323', '2025-01-20'),
('24007197', 'DDS1333', '2025-01-20'),
('24007197', 'DDS2113', '2025-01-20'),
('24007197', 'DDS2123', '2025-01-20'),
('24007197', 'DDS2133', '2025-01-20'),
('24007197', 'DIT1113', '2025-01-20'),
('24007197', 'DIT1213', '2025-01-20'),
('24007197', 'DIT1222', '2025-01-20'),
('24007197', 'DIT1233', '2025-01-20'),
('24007197', 'DIT1253', '2025-01-20'),
('24007197', 'DIT1333', '2025-01-20'),
('24007197', 'DIT1343', '2025-01-20'),
('24007197', 'DIT1353', '2025-01-20'),
('24007197', 'DIT2113', '2025-01-20'),
('24007197', 'DIT2133', '2025-01-20'),
('24007197', 'DIT2143', '2025-01-20'),
('24007197', 'DIT2166', '2025-01-20'),
('24007197', 'DIT2193', '2025-01-20'),
('24007197', 'DIT2232', '2025-01-20'),
('24007197', 'DIT2273', '2025-01-20'),
('24007197', 'DIT2315', '2025-01-20'),
('24007197', 'DIT2338', '2025-01-20'),
('24007197', 'DMG2074', '2025-01-20'),
('24007197', 'ENG1113', '2025-01-20'),
('24007197', 'MK4013', '2025-01-20'),
('24007197', 'MM1112', '2025-01-20'),
('24007197', 'PRG101D', '2025-01-20'),
('24007197', 'SEG202D', '2025-01-20'),
('24007197', 'SEG303D', '2025-01-20'),
('24007965', 'DIT1113', '2025-01-20'),
('24007965', 'DIT1122', '2025-01-20'),
('24007965', 'DIT1213', '2025-01-20'),
('24007965', 'DIT1222', '2025-01-20'),
('24007965', 'DIT1233', '2025-01-20'),
('24007965', 'DIT1253', '2025-01-20'),
('24007965', 'DIT1323', '2025-01-20'),
('24007965', 'DIT1333', '2025-01-20'),
('24007965', 'DIT1343', '2025-01-20'),
('24007965', 'DIT1353', '2025-01-20'),
('24007965', 'DIT2113', '2025-01-20'),
('24007965', 'DIT2123', '2025-01-20'),
('24007965', 'DIT2133', '2025-01-20'),
('24007965', 'DIT2143', '2025-01-20'),
('24007965', 'DIT2166', '2025-01-20'),
('24007965', 'DIT2193', '2025-01-20'),
('24007965', 'DIT2223', '2025-01-20'),
('24007965', 'DIT2232', '2025-01-20'),
('24007965', 'DIT2273', '2025-01-20'),
('24007965', 'DIT2283', '2025-01-20'),
('24007965', 'DIT2315', '2025-01-20'),
('24007965', 'DIT2338', '2025-01-20'),
('24007965', 'ENG1113', '2025-01-20'),
('24008138', 'DIT1113', '2025-04-15'),
('24008138', 'DIT1122', '2025-04-15'),
('24008138', 'DIT1213', '2025-04-15'),
('24008138', 'DIT1222', '2025-04-15'),
('24008138', 'DIT1233', '2025-04-15'),
('24008138', 'DIT1253', '2025-04-15'),
('24008138', 'DIT1323', '2025-04-15'),
('24008138', 'DIT1333', '2025-04-15'),
('24008138', 'DIT1343', '2025-04-15'),
('24008138', 'DIT1353', '2025-04-15'),
('24008138', 'DIT2113', '2025-04-15'),
('24008138', 'DIT2123', '2025-04-15'),
('24008138', 'DIT2133', '2025-04-15'),
('24008138', 'DIT2143', '2025-04-15'),
('24008138', 'DIT2166', '2025-04-15'),
('24008138', 'DIT2193', '2025-04-15'),
('24008138', 'DIT2223', '2025-04-15'),
('24008138', 'DIT2232', '2025-04-15'),
('24008138', 'DIT2273', '2025-04-15'),
('24008138', 'DIT2283', '2025-04-15'),
('24008138', 'DIT2315', '2025-04-15'),
('24008138', 'DIT2338', '2025-04-15'),
('24008138', 'ENG1113', '2025-04-15'),
('24008625', 'DDS1112', '2025-01-20'),
('24008625', 'DDS1313', '2025-01-20'),
('24008625', 'DDS1323', '2025-01-20'),
('24008625', 'DDS1333', '2025-01-20'),
('24008625', 'DDS2113', '2025-01-20'),
('24008625', 'DDS2123', '2025-01-20'),
('24008625', 'DDS2133', '2025-01-20'),
('24008625', 'DIT1113', '2025-01-20'),
('24008625', 'DIT1213', '2025-01-20'),
('24008625', 'DIT1222', '2025-01-20'),
('24008625', 'DIT1233', '2025-01-20'),
('24008625', 'DIT1253', '2025-01-20'),
('24008625', 'DIT1333', '2025-01-20'),
('24008625', 'DIT1343', '2025-01-20'),
('24008625', 'DIT1353', '2025-01-20'),
('24008625', 'DIT2113', '2025-01-20'),
('24008625', 'DIT2133', '2025-01-20'),
('24008625', 'DIT2143', '2025-01-20'),
('24008625', 'DIT2166', '2025-01-20'),
('24008625', 'DIT2193', '2025-01-20'),
('24008625', 'DIT2232', '2025-01-20'),
('24008625', 'DIT2273', '2025-01-20'),
('24008625', 'DIT2315', '2025-01-20'),
('24008625', 'DIT2338', '2025-01-20'),
('24008625', 'DMG2074', '2025-01-20'),
('24008625', 'ENG1113', '2025-01-20'),
('24008625', 'MK4013', '2025-01-20'),
('24008625', 'MM1112', '2025-01-20'),
('24008625', 'PRG101D', '2025-01-20'),
('24008625', 'SEG202D', '2025-01-20'),
('24008625', 'SEG303D', '2025-01-20'),
('24009359', 'DIT1113', '2025-04-15'),
('24009359', 'DIT1122', '2025-04-15'),
('24009359', 'DIT1213', '2025-04-15'),
('24009359', 'DIT1222', '2025-04-15'),
('24009359', 'DIT1233', '2025-04-15'),
('24009359', 'DIT1253', '2025-04-15'),
('24009359', 'DIT1323', '2025-04-15'),
('24009359', 'DIT1333', '2025-04-15'),
('24009359', 'DIT1343', '2025-04-15'),
('24009359', 'DIT1353', '2025-04-15'),
('24009359', 'DIT2113', '2025-04-15'),
('24009359', 'DIT2123', '2025-04-15'),
('24009359', 'DIT2133', '2025-04-15'),
('24009359', 'DIT2143', '2025-04-15'),
('24009359', 'DIT2166', '2025-04-15'),
('24009359', 'DIT2193', '2025-04-15'),
('24009359', 'DIT2223', '2025-04-15'),
('24009359', 'DIT2232', '2025-04-15'),
('24009359', 'DIT2273', '2025-04-15'),
('24009359', 'DIT2283', '2025-04-15'),
('24009359', 'DIT2315', '2025-04-15'),
('24009359', 'DIT2338', '2025-04-15'),
('24009359', 'ENG1113', '2025-04-15'),
('24009771', 'DIT1113', '2025-01-20'),
('24009771', 'DIT1122', '2025-01-20'),
('24009771', 'DIT1213', '2025-01-20'),
('24009771', 'DIT1222', '2025-01-20'),
('24009771', 'DIT1233', '2025-01-20'),
('24009771', 'DIT1253', '2025-01-20'),
('24009771', 'DIT1323', '2025-01-20'),
('24009771', 'DIT1333', '2025-01-20'),
('24009771', 'DIT1343', '2025-01-20'),
('24009771', 'DIT1353', '2025-01-20'),
('24009771', 'DIT2113', '2025-01-20'),
('24009771', 'DIT2123', '2025-01-20'),
('24009771', 'DIT2133', '2025-01-20'),
('24009771', 'DIT2143', '2025-01-20'),
('24009771', 'DIT2166', '2025-01-20'),
('24009771', 'DIT2193', '2025-01-20'),
('24009771', 'DIT2223', '2025-01-20'),
('24009771', 'DIT2232', '2025-01-20'),
('24009771', 'DIT2273', '2025-01-20'),
('24009771', 'DIT2283', '2025-01-20'),
('24009771', 'DIT2315', '2025-01-20'),
('24009771', 'DIT2338', '2025-01-20'),
('24009771', 'ENG1113', '2025-01-20'),
('24010530', 'DIT1113', '2025-04-15'),
('24010530', 'DIT1122', '2025-04-15'),
('24010530', 'DIT1213', '2025-04-15'),
('24010530', 'DIT1222', '2025-04-15'),
('24010530', 'DIT1233', '2025-04-15'),
('24010530', 'DIT1253', '2025-04-15'),
('24010530', 'DIT1323', '2025-04-15'),
('24010530', 'DIT1333', '2025-04-15'),
('24010530', 'DIT1343', '2025-04-15'),
('24010530', 'DIT1353', '2025-04-15'),
('24010530', 'DIT2113', '2025-04-15'),
('24010530', 'DIT2123', '2025-04-15'),
('24010530', 'DIT2133', '2025-04-15'),
('24010530', 'DIT2143', '2025-04-15'),
('24010530', 'DIT2166', '2025-04-15'),
('24010530', 'DIT2193', '2025-04-15'),
('24010530', 'DIT2223', '2025-04-15'),
('24010530', 'DIT2232', '2025-04-15'),
('24010530', 'DIT2273', '2025-04-15'),
('24010530', 'DIT2283', '2025-04-15'),
('24010530', 'DIT2315', '2025-04-15'),
('24010530', 'DIT2338', '2025-04-15'),
('24010530', 'ENG1113', '2025-04-15'),
('24012189', 'DIT1113', '2025-04-15'),
('24012189', 'DIT1122', '2025-04-15'),
('24012189', 'DIT1213', '2025-04-15'),
('24012189', 'DIT1222', '2025-04-15'),
('24012189', 'DIT1233', '2025-04-15'),
('24012189', 'DIT1253', '2025-04-15'),
('24012189', 'DIT1323', '2025-04-15'),
('24012189', 'DIT1333', '2025-04-15'),
('24012189', 'DIT1343', '2025-04-15'),
('24012189', 'DIT1353', '2025-04-15'),
('24012189', 'DIT2113', '2025-04-15'),
('24012189', 'DIT2123', '2025-04-15'),
('24012189', 'DIT2133', '2025-04-15'),
('24012189', 'DIT2143', '2025-04-15'),
('24012189', 'DIT2166', '2025-04-15'),
('24012189', 'DIT2193', '2025-04-15'),
('24012189', 'DIT2223', '2025-04-15'),
('24012189', 'DIT2232', '2025-04-15'),
('24012189', 'DIT2273', '2025-04-15'),
('24012189', 'DIT2283', '2025-04-15'),
('24012189', 'DIT2315', '2025-04-15'),
('24012189', 'DIT2338', '2025-04-15'),
('24012189', 'ENG1113', '2025-04-15'),
('24015828', 'DIT1113', '2025-04-15'),
('24015828', 'DIT1122', '2025-04-15'),
('24015828', 'DIT1213', '2025-04-15'),
('24015828', 'DIT1222', '2025-04-15'),
('24015828', 'DIT1233', '2025-04-15'),
('24015828', 'DIT1253', '2025-04-15'),
('24015828', 'DIT1323', '2025-04-15'),
('24015828', 'DIT1333', '2025-04-15'),
('24015828', 'DIT1343', '2025-04-15'),
('24015828', 'DIT1353', '2025-04-15'),
('24015828', 'DIT2113', '2025-04-15'),
('24015828', 'DIT2123', '2025-04-15'),
('24015828', 'DIT2133', '2025-04-15'),
('24015828', 'DIT2143', '2025-04-15'),
('24015828', 'DIT2166', '2025-04-15'),
('24015828', 'DIT2193', '2025-04-15'),
('24015828', 'DIT2223', '2025-04-15'),
('24015828', 'DIT2232', '2025-04-15'),
('24015828', 'DIT2273', '2025-04-15'),
('24015828', 'DIT2283', '2025-04-15'),
('24015828', 'DIT2315', '2025-04-15'),
('24015828', 'DIT2338', '2025-04-15'),
('24015828', 'ENG1113', '2025-04-15'),
('24016404', 'DDS1112', '2025-01-20'),
('24016404', 'DDS1313', '2025-01-20'),
('24016404', 'DDS1323', '2025-01-20'),
('24016404', 'DDS1333', '2025-01-20'),
('24016404', 'DDS2113', '2025-01-20'),
('24016404', 'DDS2123', '2025-01-20'),
('24016404', 'DDS2133', '2025-01-20'),
('24016404', 'DIT1113', '2025-01-20'),
('24016404', 'DIT1213', '2025-01-20'),
('24016404', 'DIT1222', '2025-01-20'),
('24016404', 'DIT1233', '2025-01-20'),
('24016404', 'DIT1253', '2025-01-20'),
('24016404', 'DIT1333', '2025-01-20'),
('24016404', 'DIT1343', '2025-01-20'),
('24016404', 'DIT1353', '2025-01-20'),
('24016404', 'DIT2113', '2025-01-20'),
('24016404', 'DIT2133', '2025-01-20'),
('24016404', 'DIT2143', '2025-01-20'),
('24016404', 'DIT2166', '2025-01-20'),
('24016404', 'DIT2193', '2025-01-20'),
('24016404', 'DIT2232', '2025-01-20'),
('24016404', 'DIT2273', '2025-01-20'),
('24016404', 'DIT2315', '2025-01-20'),
('24016404', 'DIT2338', '2025-01-20'),
('24016404', 'DMG2074', '2025-01-20'),
('24016404', 'ENG1113', '2025-01-20'),
('24016404', 'MK4013', '2025-01-20'),
('24016404', 'MM1112', '2025-01-20'),
('24016404', 'PRG101D', '2025-01-20'),
('24016404', 'SEG202D', '2025-01-20'),
('24016404', 'SEG303D', '2025-01-20'),
('24018129', 'DIT1113', '2025-04-15'),
('24018129', 'DIT1122', '2025-04-15'),
('24018129', 'DIT1213', '2025-04-15'),
('24018129', 'DIT1222', '2025-04-15'),
('24018129', 'DIT1233', '2025-04-15'),
('24018129', 'DIT1253', '2025-04-15'),
('24018129', 'DIT1323', '2025-04-15'),
('24018129', 'DIT1333', '2025-04-15'),
('24018129', 'DIT1343', '2025-04-15'),
('24018129', 'DIT1353', '2025-04-15'),
('24018129', 'DIT2113', '2025-04-15'),
('24018129', 'DIT2123', '2025-04-15'),
('24018129', 'DIT2133', '2025-04-15'),
('24018129', 'DIT2143', '2025-04-15'),
('24018129', 'DIT2166', '2025-04-15'),
('24018129', 'DIT2193', '2025-04-15'),
('24018129', 'DIT2223', '2025-04-15'),
('24018129', 'DIT2232', '2025-04-15'),
('24018129', 'DIT2273', '2025-04-15'),
('24018129', 'DIT2283', '2025-04-15'),
('24018129', 'DIT2315', '2025-04-15'),
('24018129', 'DIT2338', '2025-04-15'),
('24018129', 'ENG1113', '2025-04-15'),
('24020216', 'DIT1113', '2025-04-15'),
('24020216', 'DIT1122', '2025-04-15'),
('24020216', 'DIT1213', '2025-04-15'),
('24020216', 'DIT1222', '2025-04-15'),
('24020216', 'DIT1233', '2025-04-15'),
('24020216', 'DIT1253', '2025-04-15'),
('24020216', 'DIT1323', '2025-04-15'),
('24020216', 'DIT1333', '2025-04-15'),
('24020216', 'DIT1343', '2025-04-15'),
('24020216', 'DIT1353', '2025-04-15'),
('24020216', 'DIT2113', '2025-04-15'),
('24020216', 'DIT2123', '2025-04-15'),
('24020216', 'DIT2133', '2025-04-15'),
('24020216', 'DIT2143', '2025-04-15'),
('24020216', 'DIT2166', '2025-04-15'),
('24020216', 'DIT2193', '2025-04-15'),
('24020216', 'DIT2223', '2025-04-15'),
('24020216', 'DIT2232', '2025-04-15'),
('24020216', 'DIT2273', '2025-04-15'),
('24020216', 'DIT2283', '2025-04-15'),
('24020216', 'DIT2315', '2025-04-15'),
('24020216', 'DIT2338', '2025-04-15'),
('24020216', 'ENG1113', '2025-04-15'),
('24021925', 'DIT1113', '2025-04-15'),
('24021925', 'DIT1122', '2025-04-15'),
('24021925', 'DIT1213', '2025-04-15'),
('24021925', 'DIT1222', '2025-04-15'),
('24021925', 'DIT1233', '2025-04-15'),
('24021925', 'DIT1253', '2025-04-15'),
('24021925', 'DIT1323', '2025-04-15'),
('24021925', 'DIT1333', '2025-04-15'),
('24021925', 'DIT1343', '2025-04-15'),
('24021925', 'DIT1353', '2025-04-15'),
('24021925', 'DIT2113', '2025-04-15'),
('24021925', 'DIT2123', '2025-04-15'),
('24021925', 'DIT2133', '2025-04-15'),
('24021925', 'DIT2143', '2025-04-15'),
('24021925', 'DIT2166', '2025-04-15'),
('24021925', 'DIT2193', '2025-04-15'),
('24021925', 'DIT2223', '2025-04-15'),
('24021925', 'DIT2232', '2025-04-15'),
('24021925', 'DIT2273', '2025-04-15'),
('24021925', 'DIT2283', '2025-04-15'),
('24021925', 'DIT2315', '2025-04-15'),
('24021925', 'DIT2338', '2025-04-15'),
('24021925', 'ENG1113', '2025-04-15'),
('24021982', 'DIT1113', '2025-04-15'),
('24021982', 'DIT1122', '2025-04-15'),
('24021982', 'DIT1213', '2025-04-15'),
('24021982', 'DIT1222', '2025-04-15'),
('24021982', 'DIT1233', '2025-04-15'),
('24021982', 'DIT1253', '2025-04-15'),
('24021982', 'DIT1323', '2025-04-15'),
('24021982', 'DIT1333', '2025-04-15'),
('24021982', 'DIT1343', '2025-04-15'),
('24021982', 'DIT1353', '2025-04-15'),
('24021982', 'DIT2113', '2025-04-15'),
('24021982', 'DIT2123', '2025-04-15'),
('24021982', 'DIT2133', '2025-04-15'),
('24021982', 'DIT2143', '2025-04-15'),
('24021982', 'DIT2166', '2025-04-15'),
('24021982', 'DIT2193', '2025-04-15'),
('24021982', 'DIT2223', '2025-04-15'),
('24021982', 'DIT2232', '2025-04-15'),
('24021982', 'DIT2273', '2025-04-15'),
('24021982', 'DIT2283', '2025-04-15'),
('24021982', 'DIT2315', '2025-04-15'),
('24021982', 'DIT2338', '2025-04-15'),
('24021982', 'ENG1113', '2025-04-15'),
('24024622', 'DIT1113', '2025-04-15'),
('24024622', 'DIT1122', '2025-04-15'),
('24024622', 'DIT1213', '2025-04-15'),
('24024622', 'DIT1222', '2025-04-15'),
('24024622', 'DIT1233', '2025-04-15'),
('24024622', 'DIT1253', '2025-04-15'),
('24024622', 'DIT1323', '2025-04-15'),
('24024622', 'DIT1333', '2025-04-15'),
('24024622', 'DIT1343', '2025-04-15'),
('24024622', 'DIT1353', '2025-04-15'),
('24024622', 'DIT2113', '2025-04-15'),
('24024622', 'DIT2123', '2025-04-15'),
('24024622', 'DIT2133', '2025-04-15'),
('24024622', 'DIT2143', '2025-04-15'),
('24024622', 'DIT2166', '2025-04-15'),
('24024622', 'DIT2193', '2025-04-15'),
('24024622', 'DIT2223', '2025-04-15'),
('24024622', 'DIT2232', '2025-04-15'),
('24024622', 'DIT2273', '2025-04-15'),
('24024622', 'DIT2283', '2025-04-15'),
('24024622', 'DIT2315', '2025-04-15'),
('24024622', 'DIT2338', '2025-04-15'),
('24024622', 'ENG1113', '2025-04-15'),
('24024721', 'DIT1113', '2025-04-15'),
('24024721', 'DIT1122', '2025-04-15'),
('24024721', 'DIT1213', '2025-04-15'),
('24024721', 'DIT1222', '2025-04-15'),
('24024721', 'DIT1233', '2025-04-15'),
('24024721', 'DIT1253', '2025-04-15'),
('24024721', 'DIT1323', '2025-04-15'),
('24024721', 'DIT1333', '2025-04-15'),
('24024721', 'DIT1343', '2025-04-15'),
('24024721', 'DIT1353', '2025-04-15'),
('24024721', 'DIT2113', '2025-04-15'),
('24024721', 'DIT2123', '2025-04-15'),
('24024721', 'DIT2133', '2025-04-15'),
('24024721', 'DIT2143', '2025-04-15'),
('24024721', 'DIT2166', '2025-04-15'),
('24024721', 'DIT2193', '2025-04-15'),
('24024721', 'DIT2223', '2025-04-15'),
('24024721', 'DIT2232', '2025-04-15'),
('24024721', 'DIT2273', '2025-04-15'),
('24024721', 'DIT2283', '2025-04-15'),
('24024721', 'DIT2315', '2025-04-15'),
('24024721', 'DIT2338', '2025-04-15'),
('24024721', 'ENG1113', '2025-04-15'),
('24026023', 'DIT1113', '2025-04-15'),
('24026023', 'DIT1122', '2025-04-15'),
('24026023', 'DIT1213', '2025-04-15'),
('24026023', 'DIT1222', '2025-04-15'),
('24026023', 'DIT1233', '2025-04-15'),
('24026023', 'DIT1253', '2025-04-15'),
('24026023', 'DIT1323', '2025-04-15'),
('24026023', 'DIT1333', '2025-04-15'),
('24026023', 'DIT1343', '2025-04-15'),
('24026023', 'DIT1353', '2025-04-15');
INSERT INTO `student_subject` (`student_id`, `subject_id`, `enrollment_date`) VALUES
('24026023', 'DIT2113', '2025-04-15'),
('24026023', 'DIT2123', '2025-04-15'),
('24026023', 'DIT2133', '2025-04-15'),
('24026023', 'DIT2143', '2025-04-15'),
('24026023', 'DIT2166', '2025-04-15'),
('24026023', 'DIT2193', '2025-04-15'),
('24026023', 'DIT2223', '2025-04-15'),
('24026023', 'DIT2232', '2025-04-15'),
('24026023', 'DIT2273', '2025-04-15'),
('24026023', 'DIT2283', '2025-04-15'),
('24026023', 'DIT2315', '2025-04-15'),
('24026023', 'DIT2338', '2025-04-15'),
('24026023', 'ENG1113', '2025-04-15'),
('24027013', 'DIT1113', '2025-04-15'),
('24027013', 'DIT1122', '2025-04-15'),
('24027013', 'DIT1213', '2025-04-15'),
('24027013', 'DIT1222', '2025-04-15'),
('24027013', 'DIT1233', '2025-04-15'),
('24027013', 'DIT1253', '2025-04-15'),
('24027013', 'DIT1323', '2025-04-15'),
('24027013', 'DIT1333', '2025-04-15'),
('24027013', 'DIT1343', '2025-04-15'),
('24027013', 'DIT1353', '2025-04-15'),
('24027013', 'DIT2113', '2025-04-15'),
('24027013', 'DIT2123', '2025-04-15'),
('24027013', 'DIT2133', '2025-04-15'),
('24027013', 'DIT2143', '2025-04-15'),
('24027013', 'DIT2166', '2025-04-15'),
('24027013', 'DIT2193', '2025-04-15'),
('24027013', 'DIT2223', '2025-04-15'),
('24027013', 'DIT2232', '2025-04-15'),
('24027013', 'DIT2273', '2025-04-15'),
('24027013', 'DIT2283', '2025-04-15'),
('24027013', 'DIT2315', '2025-04-15'),
('24027013', 'DIT2338', '2025-04-15'),
('24027013', 'ENG1113', '2025-04-15'),
('24027211', 'DDS1112', '2025-01-20'),
('24027211', 'DDS1313', '2025-01-20'),
('24027211', 'DDS1323', '2025-01-20'),
('24027211', 'DDS1333', '2025-01-20'),
('24027211', 'DDS2113', '2025-01-20'),
('24027211', 'DDS2123', '2025-01-20'),
('24027211', 'DDS2133', '2025-01-20'),
('24027211', 'DIT1113', '2025-01-20'),
('24027211', 'DIT1213', '2025-01-20'),
('24027211', 'DIT1222', '2025-01-20'),
('24027211', 'DIT1233', '2025-01-20'),
('24027211', 'DIT1253', '2025-01-20'),
('24027211', 'DIT1333', '2025-01-20'),
('24027211', 'DIT1343', '2025-01-20'),
('24027211', 'DIT1353', '2025-01-20'),
('24027211', 'DIT2113', '2025-01-20'),
('24027211', 'DIT2133', '2025-01-20'),
('24027211', 'DIT2143', '2025-01-20'),
('24027211', 'DIT2166', '2025-01-20'),
('24027211', 'DIT2193', '2025-01-20'),
('24027211', 'DIT2232', '2025-01-20'),
('24027211', 'DIT2273', '2025-01-20'),
('24027211', 'DIT2315', '2025-01-20'),
('24027211', 'DIT2338', '2025-01-20'),
('24027211', 'DMG2074', '2025-01-20'),
('24027211', 'ENG1113', '2025-01-20'),
('24027211', 'MK4013', '2025-01-20'),
('24027211', 'MM1112', '2025-01-20'),
('24027211', 'PRG101D', '2025-01-20'),
('24027211', 'SEG202D', '2025-01-20'),
('24027211', 'SEG303D', '2025-01-20'),
('24028516', 'DIT1113', '2025-04-15'),
('24028516', 'DIT1122', '2025-04-15'),
('24028516', 'DIT1213', '2025-04-15'),
('24028516', 'DIT1222', '2025-04-15'),
('24028516', 'DIT1233', '2025-04-15'),
('24028516', 'DIT1253', '2025-04-15'),
('24028516', 'DIT1323', '2025-04-15'),
('24028516', 'DIT1333', '2025-04-15'),
('24028516', 'DIT1343', '2025-04-15'),
('24028516', 'DIT1353', '2025-04-15'),
('24028516', 'DIT2113', '2025-04-15'),
('24028516', 'DIT2123', '2025-04-15'),
('24028516', 'DIT2133', '2025-04-15'),
('24028516', 'DIT2143', '2025-04-15'),
('24028516', 'DIT2166', '2025-04-15'),
('24028516', 'DIT2193', '2025-04-15'),
('24028516', 'DIT2223', '2025-04-15'),
('24028516', 'DIT2232', '2025-04-15'),
('24028516', 'DIT2273', '2025-04-15'),
('24028516', 'DIT2283', '2025-04-15'),
('24028516', 'DIT2315', '2025-04-15'),
('24028516', 'DIT2338', '2025-04-15'),
('24028516', 'ENG1113', '2025-04-15'),
('24032815', 'DIT1113', '2025-04-15'),
('24032815', 'DIT1122', '2025-04-15'),
('24032815', 'DIT1213', '2025-04-15'),
('24032815', 'DIT1222', '2025-04-15'),
('24032815', 'DIT1233', '2025-04-15'),
('24032815', 'DIT1253', '2025-04-15'),
('24032815', 'DIT1323', '2025-04-15'),
('24032815', 'DIT1333', '2025-04-15'),
('24032815', 'DIT1343', '2025-04-15'),
('24032815', 'DIT1353', '2025-04-15'),
('24032815', 'DIT2113', '2025-04-15'),
('24032815', 'DIT2123', '2025-04-15'),
('24032815', 'DIT2133', '2025-04-15'),
('24032815', 'DIT2143', '2025-04-15'),
('24032815', 'DIT2166', '2025-04-15'),
('24032815', 'DIT2193', '2025-04-15'),
('24032815', 'DIT2223', '2025-04-15'),
('24032815', 'DIT2232', '2025-04-15'),
('24032815', 'DIT2273', '2025-04-15'),
('24032815', 'DIT2283', '2025-04-15'),
('24032815', 'DIT2315', '2025-04-15'),
('24032815', 'DIT2338', '2025-04-15'),
('24032815', 'ENG1113', '2025-04-15'),
('24032864', 'DIT1113', '2025-04-15'),
('24032864', 'DIT1122', '2025-04-15'),
('24032864', 'DIT1213', '2025-04-15'),
('24032864', 'DIT1222', '2025-04-15'),
('24032864', 'DIT1233', '2025-04-15'),
('24032864', 'DIT1253', '2025-04-15'),
('24032864', 'DIT1323', '2025-04-15'),
('24032864', 'DIT1333', '2025-04-15'),
('24032864', 'DIT1343', '2025-04-15'),
('24032864', 'DIT1353', '2025-04-15'),
('24032864', 'DIT2113', '2025-04-15'),
('24032864', 'DIT2123', '2025-04-15'),
('24032864', 'DIT2133', '2025-04-15'),
('24032864', 'DIT2143', '2025-04-15'),
('24032864', 'DIT2166', '2025-04-15'),
('24032864', 'DIT2193', '2025-04-15'),
('24032864', 'DIT2223', '2025-04-15'),
('24032864', 'DIT2232', '2025-04-15'),
('24032864', 'DIT2273', '2025-04-15'),
('24032864', 'DIT2283', '2025-04-15'),
('24032864', 'DIT2315', '2025-04-15'),
('24032864', 'DIT2338', '2025-04-15'),
('24032864', 'ENG1113', '2025-04-15'),
('24033169', 'DIT1113', '2025-04-15'),
('24033169', 'DIT1122', '2025-04-15'),
('24033169', 'DIT1213', '2025-04-15'),
('24033169', 'DIT1222', '2025-04-15'),
('24033169', 'DIT1233', '2025-04-15'),
('24033169', 'DIT1253', '2025-04-15'),
('24033169', 'DIT1323', '2025-04-15'),
('24033169', 'DIT1333', '2025-04-15'),
('24033169', 'DIT1343', '2025-04-15'),
('24033169', 'DIT1353', '2025-04-15'),
('24033169', 'DIT2113', '2025-04-15'),
('24033169', 'DIT2123', '2025-04-15'),
('24033169', 'DIT2133', '2025-04-15'),
('24033169', 'DIT2143', '2025-04-15'),
('24033169', 'DIT2166', '2025-04-15'),
('24033169', 'DIT2193', '2025-04-15'),
('24033169', 'DIT2223', '2025-04-15'),
('24033169', 'DIT2232', '2025-04-15'),
('24033169', 'DIT2273', '2025-04-15'),
('24033169', 'DIT2283', '2025-04-15'),
('24033169', 'DIT2315', '2025-04-15'),
('24033169', 'DIT2338', '2025-04-15'),
('24033169', 'ENG1113', '2025-04-15'),
('24033649', 'DIT1113', '2025-04-15'),
('24033649', 'DIT1122', '2025-04-15'),
('24033649', 'DIT1213', '2025-04-15'),
('24033649', 'DIT1222', '2025-04-15'),
('24033649', 'DIT1233', '2025-04-15'),
('24033649', 'DIT1253', '2025-04-15'),
('24033649', 'DIT1323', '2025-04-15'),
('24033649', 'DIT1333', '2025-04-15'),
('24033649', 'DIT1343', '2025-04-15'),
('24033649', 'DIT1353', '2025-04-15'),
('24033649', 'DIT2113', '2025-04-15'),
('24033649', 'DIT2123', '2025-04-15'),
('24033649', 'DIT2133', '2025-04-15'),
('24033649', 'DIT2143', '2025-04-15'),
('24033649', 'DIT2166', '2025-04-15'),
('24033649', 'DIT2193', '2025-04-15'),
('24033649', 'DIT2223', '2025-04-15'),
('24033649', 'DIT2232', '2025-04-15'),
('24033649', 'DIT2273', '2025-04-15'),
('24033649', 'DIT2283', '2025-04-15'),
('24033649', 'DIT2315', '2025-04-15'),
('24033649', 'DIT2338', '2025-04-15'),
('24033649', 'ENG1113', '2025-04-15'),
('24034548', 'DIT1113', '2025-04-15'),
('24034548', 'DIT1122', '2025-04-15'),
('24034548', 'DIT1213', '2025-04-15'),
('24034548', 'DIT1222', '2025-04-15'),
('24034548', 'DIT1233', '2025-04-15'),
('24034548', 'DIT1253', '2025-04-15'),
('24034548', 'DIT1323', '2025-04-15'),
('24034548', 'DIT1333', '2025-04-15'),
('24034548', 'DIT1343', '2025-04-15'),
('24034548', 'DIT1353', '2025-04-15'),
('24034548', 'DIT2113', '2025-04-15'),
('24034548', 'DIT2123', '2025-04-15'),
('24034548', 'DIT2133', '2025-04-15'),
('24034548', 'DIT2143', '2025-04-15'),
('24034548', 'DIT2166', '2025-04-15'),
('24034548', 'DIT2193', '2025-04-15'),
('24034548', 'DIT2223', '2025-04-15'),
('24034548', 'DIT2232', '2025-04-15'),
('24034548', 'DIT2273', '2025-04-15'),
('24034548', 'DIT2283', '2025-04-15'),
('24034548', 'DIT2315', '2025-04-15'),
('24034548', 'DIT2338', '2025-04-15'),
('24034548', 'ENG1113', '2025-04-15'),
('24034886', 'DIT1113', '2025-04-15'),
('24034886', 'DIT1122', '2025-04-15'),
('24034886', 'DIT1213', '2025-04-15'),
('24034886', 'DIT1222', '2025-04-15'),
('24034886', 'DIT1233', '2025-04-15'),
('24034886', 'DIT1253', '2025-04-15'),
('24034886', 'DIT1323', '2025-04-15'),
('24034886', 'DIT1333', '2025-04-15'),
('24034886', 'DIT1343', '2025-04-15'),
('24034886', 'DIT1353', '2025-04-15'),
('24034886', 'DIT2113', '2025-04-15'),
('24034886', 'DIT2123', '2025-04-15'),
('24034886', 'DIT2133', '2025-04-15'),
('24034886', 'DIT2143', '2025-04-15'),
('24034886', 'DIT2166', '2025-04-15'),
('24034886', 'DIT2193', '2025-04-15'),
('24034886', 'DIT2223', '2025-04-15'),
('24034886', 'DIT2232', '2025-04-15'),
('24034886', 'DIT2273', '2025-04-15'),
('24034886', 'DIT2283', '2025-04-15'),
('24034886', 'DIT2315', '2025-04-15'),
('24034886', 'DIT2338', '2025-04-15'),
('24034886', 'ENG1113', '2025-04-15'),
('24035321', 'DIT1113', '2025-04-15'),
('24035321', 'DIT1122', '2025-04-15'),
('24035321', 'DIT1213', '2025-04-15'),
('24035321', 'DIT1222', '2025-04-15'),
('24035321', 'DIT1233', '2025-04-15'),
('24035321', 'DIT1253', '2025-04-15'),
('24035321', 'DIT1323', '2025-04-15'),
('24035321', 'DIT1333', '2025-04-15'),
('24035321', 'DIT1343', '2025-04-15'),
('24035321', 'DIT1353', '2025-04-15'),
('24035321', 'DIT2113', '2025-04-15'),
('24035321', 'DIT2123', '2025-04-15'),
('24035321', 'DIT2133', '2025-04-15'),
('24035321', 'DIT2143', '2025-04-15'),
('24035321', 'DIT2166', '2025-04-15'),
('24035321', 'DIT2193', '2025-04-15'),
('24035321', 'DIT2223', '2025-04-15'),
('24035321', 'DIT2232', '2025-04-15'),
('24035321', 'DIT2273', '2025-04-15'),
('24035321', 'DIT2283', '2025-04-15'),
('24035321', 'DIT2315', '2025-04-15'),
('24035321', 'DIT2338', '2025-04-15'),
('24035321', 'ENG1113', '2025-04-15'),
('24035735', 'DIT1113', '2025-04-15'),
('24035735', 'DIT1122', '2025-04-15'),
('24035735', 'DIT1213', '2025-04-15'),
('24035735', 'DIT1222', '2025-04-15'),
('24035735', 'DIT1233', '2025-04-15'),
('24035735', 'DIT1253', '2025-04-15'),
('24035735', 'DIT1323', '2025-04-15'),
('24035735', 'DIT1333', '2025-04-15'),
('24035735', 'DIT1343', '2025-04-15'),
('24035735', 'DIT1353', '2025-04-15'),
('24035735', 'DIT2113', '2025-04-15'),
('24035735', 'DIT2123', '2025-04-15'),
('24035735', 'DIT2133', '2025-04-15'),
('24035735', 'DIT2143', '2025-04-15'),
('24035735', 'DIT2166', '2025-04-15'),
('24035735', 'DIT2193', '2025-04-15'),
('24035735', 'DIT2223', '2025-04-15'),
('24035735', 'DIT2232', '2025-04-15'),
('24035735', 'DIT2273', '2025-04-15'),
('24035735', 'DIT2283', '2025-04-15'),
('24035735', 'DIT2315', '2025-04-15'),
('24035735', 'DIT2338', '2025-04-15'),
('24035735', 'ENG1113', '2025-04-15'),
('24036568', 'DIT1113', '2025-04-15'),
('24036568', 'DIT1122', '2025-04-15'),
('24036568', 'DIT1213', '2025-04-15'),
('24036568', 'DIT1222', '2025-04-15'),
('24036568', 'DIT1233', '2025-04-15'),
('24036568', 'DIT1253', '2025-04-15'),
('24036568', 'DIT1323', '2025-04-15'),
('24036568', 'DIT1333', '2025-04-15'),
('24036568', 'DIT1343', '2025-04-15'),
('24036568', 'DIT1353', '2025-04-15'),
('24036568', 'DIT2113', '2025-04-15'),
('24036568', 'DIT2123', '2025-04-15'),
('24036568', 'DIT2133', '2025-04-15'),
('24036568', 'DIT2143', '2025-04-15'),
('24036568', 'DIT2166', '2025-04-15'),
('24036568', 'DIT2193', '2025-04-15'),
('24036568', 'DIT2223', '2025-04-15'),
('24036568', 'DIT2232', '2025-04-15'),
('24036568', 'DIT2273', '2025-04-15'),
('24036568', 'DIT2283', '2025-04-15'),
('24036568', 'DIT2315', '2025-04-15'),
('24036568', 'DIT2338', '2025-04-15'),
('24036568', 'ENG1113', '2025-04-15'),
('24036980', 'DIT1113', '2025-04-15'),
('24036980', 'DIT1122', '2025-04-15'),
('24036980', 'DIT1213', '2025-04-15'),
('24036980', 'DIT1222', '2025-04-15'),
('24036980', 'DIT1233', '2025-04-15'),
('24036980', 'DIT1253', '2025-04-15'),
('24036980', 'DIT1323', '2025-04-15'),
('24036980', 'DIT1333', '2025-04-15'),
('24036980', 'DIT1343', '2025-04-15'),
('24036980', 'DIT1353', '2025-04-15'),
('24036980', 'DIT2113', '2025-04-15'),
('24036980', 'DIT2123', '2025-04-15'),
('24036980', 'DIT2133', '2025-04-15'),
('24036980', 'DIT2143', '2025-04-15'),
('24036980', 'DIT2166', '2025-04-15'),
('24036980', 'DIT2193', '2025-04-15'),
('24036980', 'DIT2223', '2025-04-15'),
('24036980', 'DIT2232', '2025-04-15'),
('24036980', 'DIT2273', '2025-04-15'),
('24036980', 'DIT2283', '2025-04-15'),
('24036980', 'DIT2315', '2025-04-15'),
('24036980', 'DIT2338', '2025-04-15'),
('24036980', 'ENG1113', '2025-04-15'),
('24038804', 'DIT1113', '2025-04-15'),
('24038804', 'DIT1122', '2025-04-15'),
('24038804', 'DIT1213', '2025-04-15'),
('24038804', 'DIT1222', '2025-04-15'),
('24038804', 'DIT1233', '2025-04-15'),
('24038804', 'DIT1253', '2025-04-15'),
('24038804', 'DIT1323', '2025-04-15'),
('24038804', 'DIT1333', '2025-04-15'),
('24038804', 'DIT1343', '2025-04-15'),
('24038804', 'DIT1353', '2025-04-15'),
('24038804', 'DIT2113', '2025-04-15'),
('24038804', 'DIT2123', '2025-04-15'),
('24038804', 'DIT2133', '2025-04-15'),
('24038804', 'DIT2143', '2025-04-15'),
('24038804', 'DIT2166', '2025-04-15'),
('24038804', 'DIT2193', '2025-04-15'),
('24038804', 'DIT2223', '2025-04-15'),
('24038804', 'DIT2232', '2025-04-15'),
('24038804', 'DIT2273', '2025-04-15'),
('24038804', 'DIT2283', '2025-04-15'),
('24038804', 'DIT2315', '2025-04-15'),
('24038804', 'DIT2338', '2025-04-15'),
('24038804', 'ENG1113', '2025-04-15'),
('24038929', 'DIT1113', '2025-04-15'),
('24038929', 'DIT1122', '2025-04-15'),
('24038929', 'DIT1213', '2025-04-15'),
('24038929', 'DIT1222', '2025-04-15'),
('24038929', 'DIT1233', '2025-04-15'),
('24038929', 'DIT1253', '2025-04-15'),
('24038929', 'DIT1323', '2025-04-15'),
('24038929', 'DIT1333', '2025-04-15'),
('24038929', 'DIT1343', '2025-04-15'),
('24038929', 'DIT1353', '2025-04-15'),
('24038929', 'DIT2113', '2025-04-15'),
('24038929', 'DIT2123', '2025-04-15'),
('24038929', 'DIT2133', '2025-04-15'),
('24038929', 'DIT2143', '2025-04-15'),
('24038929', 'DIT2166', '2025-04-15'),
('24038929', 'DIT2193', '2025-04-15'),
('24038929', 'DIT2223', '2025-04-15'),
('24038929', 'DIT2232', '2025-04-15'),
('24038929', 'DIT2273', '2025-04-15'),
('24038929', 'DIT2283', '2025-04-15'),
('24038929', 'DIT2315', '2025-04-15'),
('24038929', 'DIT2338', '2025-04-15'),
('24038929', 'ENG1113', '2025-04-15'),
('24039885', 'DIT1113', '2025-04-15'),
('24039885', 'DIT1122', '2025-04-15'),
('24039885', 'DIT1213', '2025-04-15'),
('24039885', 'DIT1222', '2025-04-15'),
('24039885', 'DIT1233', '2025-04-15'),
('24039885', 'DIT1253', '2025-04-15'),
('24039885', 'DIT1323', '2025-04-15'),
('24039885', 'DIT1333', '2025-04-15'),
('24039885', 'DIT1343', '2025-04-15'),
('24039885', 'DIT1353', '2025-04-15'),
('24039885', 'DIT2113', '2025-04-15'),
('24039885', 'DIT2123', '2025-04-15'),
('24039885', 'DIT2133', '2025-04-15'),
('24039885', 'DIT2143', '2025-04-15'),
('24039885', 'DIT2166', '2025-04-15'),
('24039885', 'DIT2193', '2025-04-15'),
('24039885', 'DIT2223', '2025-04-15'),
('24039885', 'DIT2232', '2025-04-15'),
('24039885', 'DIT2273', '2025-04-15'),
('24039885', 'DIT2283', '2025-04-15'),
('24039885', 'DIT2315', '2025-04-15'),
('24039885', 'DIT2338', '2025-04-15'),
('24039885', 'ENG1113', '2025-04-15');

-- --------------------------------------------------------

--
-- Table structure for table `subject`
--

DROP TABLE IF EXISTS `subject`;
CREATE TABLE `subject` (
  `subject_id` varchar(10) NOT NULL,
  `subject_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subject`
--

INSERT INTO `subject` (`subject_id`, `subject_name`) VALUES
('AC4012', 'Introduction to Financial Accounting'),
('ACC4113', 'Introduction to Financial Accounting'),
('ACC4123', 'Cost Accounting'),
('AI4013', 'Computerised Accounting Systems'),
('ANM2113', 'Audience Analysis for New Media'),
('AP2253', 'Advertising & Promotion'),
('ART1012', 'History of Art'),
('ART1013', 'Basic Art and Design'),
('ART1022', 'Creative Thinking'),
('ART1032', 'Production Visualization'),
('ART1052', 'Visual Study'),
('ART1062', 'Introduction to Computing'),
('ART2012', 'Law for Creative Industry'),
('ART2026', 'Internship'),
('AU4013', 'Introduction to Auditing'),
('AU4023', 'Auditing and Assurance'),
('AVP1243', 'Audio and Video Production'),
('BC4013', 'Business Communication 1'),
('BC4023', 'Business Communication 2'),
('BE4013', 'Principles of Microeconomics'),
('BE4023', 'Principles of Macroeconomics'),
('BF4013', 'Principles of Business Finance 1'),
('BF4024', 'Principles of Business Finance 2'),
('BM4013', 'Business Mathematics and Statistics'),
('BM4014', 'Business Mathematics and Statistics'),
('BO4013', 'Business Organisation'),
('BS1213', 'Business Statistics'),
('CA4012', 'Cost Accounting'),
('CA4013', 'Cost Accounting'),
('CA4014', 'Costing for Decision Making'),
('CA4023', 'Cost Management Accounting'),
('CART1002', 'Basic Mathematics'),
('CART1012', 'Visual Communication'),
('CART1013', 'Basic Art and Design'),
('CART1022', 'Professional Ethics'),
('CART1032', 'Basic Computing'),
('CART1033', 'Basic Drawing'),
('CART1122', 'Creative Thinking'),
('CBS1113', 'Book Keeping'),
('CBS1123', 'Introduction to Business English 1'),
('CBS1133', 'Management Basics'),
('CBS1143', 'Essentials of Business Mathematics'),
('CBS1153', 'Computer Application for Business'),
('CBS1213', 'Business Accounting'),
('CBS1223', 'Introduction to Business English 2'),
('CBS1233', 'Introduction to Marketing'),
('CBS1243', 'Principles of Economics'),
('CBS1313', 'Fundamentals of Probability & Statistics'),
('CBS1323', 'Computer Applications for Business'),
('CBS2113', 'Introduction to International Business & Business Ethics'),
('CBS2123', 'New Media in the Digital World'),
('CBS2133', 'Human Resources & Law'),
('CBS2143', 'Introduction to Entreprenuership'),
('CBS2153', 'Business Finance'),
('CBS2163', 'Business Communication'),
('CBS3113', 'Book Keeping'),
('CBS3123', 'Introduction to Business English'),
('CBS3133', 'Management Basics'),
('CBS3143', 'Essentials of Business Mathematics'),
('CBS3153', 'Management Information Systems'),
('CBS3163', 'Business Accounting'),
('CBS3173', 'Introduction to Operation Management'),
('CBS3193', 'Principles of Economics'),
('CBS4123', 'Introduction to Entrepreneurship'),
('CDCC1013', 'Fundamental of Visual Design'),
('CDCC1023', 'Basic Photography'),
('CDCC1033', 'Foundation of Creative Content'),
('CDCC1043', 'Basic Graphic Communication'),
('CDCC1053', 'Basic Video Production'),
('CDCC1063', 'Introduction to Animation'),
('CDCC1073', 'English for Digital Media'),
('CDCC1083', 'Creative Content Writing'),
('CDCC2013', 'Web Content'),
('CDCC2023', 'Creative Contentpreneurship'),
('CDCC2033', 'Contemporary Issues in Digital Content'),
('CDCC2042', 'Emerging of Digital Media'),
('CL4014', 'Elementary Calculus'),
('CL4024', 'Intermediate Calculus'),
('COD2123', 'Contemporary Issues in Digital Content'),
('COM1113', 'Introduction to Mass Communication'),
('COM1213', 'Graphic Communication'),
('COM1223', 'Interpersonal Communication'),
('COM1233', 'Principles of Corporate Communication'),
('COM1243', 'Principles of Journalism'),
('COM1253', 'Communication Theory and Practice'),
('COM1313', 'Principles of Advertising and Design'),
('COM1323', 'Principles of Public Relations'),
('COM1333', 'Media, Culture and Society'),
('COM1343', 'Video Production'),
('COM2113', 'Writing for Mass Media'),
('COM2123', 'Intercultural Communication'),
('COM2143', 'Publication and Production Design'),
('COM2153', 'Basic Photography'),
('COM2163', 'Introduction to Film Studies'),
('COM2213', 'Organisation Communication'),
('COM2223', 'Media Planning and Management'),
('COM2233', 'Integrated Marketing Communication'),
('COM2314', 'Industrial Training/Internship'),
('DCC1013', 'Fundamental of Digital Content Creation'),
('DCC1023', 'Creative Content Writing'),
('DCC1043', 'Computer Graphic'),
('DCC1063', 'Digital Video Production'),
('DCC1083', 'English for Digital Media'),
('DCC1093', 'Digital Photography'),
('DCC1123', '2D & Animation Principle'),
('DCC1132', 'Graphic Communication'),
('DCC1133', 'Animation Practice'),
('DCC1172', 'Information Communication Technology'),
('DCC2013', 'Motion Graphics Design'),
('DCC2014', 'Live Streaming (SOCMED) Project'),
('DCC2023', 'Audience Analysis for New Media'),
('DCC2033', 'Digital Audio and Sound Technology'),
('DCC2043', 'Media Entrepreneurship'),
('DCC2053', 'Digital Graphic Design'),
('DCC2063', 'Web Design & Interactivity'),
('DDS1112', 'Introduction to Business'),
('DDS1313', 'Big Data Analytics'),
('DDS1323', 'Programming for Data Science'),
('DDS1333', 'Basic Linear Algebra'),
('DDS2113', 'Data Visualization'),
('DDS2123', 'Digital Marketing'),
('DDS2133', 'Elementary Calculus'),
('DFT1113', 'Fashion Communication'),
('DFT1123', 'Fashion Drawing'),
('DFT1133', 'CAD1 Computer Aided Design'),
('DFT1144', 'Introduction to Drafting and Sewing'),
('DFT1154', 'Fashion Draping 1'),
('DFT1163', 'Textile for Fashion'),
('DFT1214', 'Fashion Design 1'),
('DFT1224', 'Advanced Drafting and Sewing'),
('DFT1233', 'Fashion Draping 2'),
('DFT1243', 'CAD 2 Computer Aided Design 2'),
('DFT1253', 'Digital Fashion Illustration'),
('DFT1263', 'Digital Photography'),
('DFT1314', 'Fashion Culture and Histories'),
('DFT2114', 'Fashion Design 2'),
('DFT2124', 'Men\'s Wear Development'),
('DFT2133', 'Fashion Draping 3'),
('DFT2143', 'CAD 3 Computer Aided Design 3'),
('DFT2153', 'Research and Design for Fashion'),
('DFT2163', 'Fashion Portfolio'),
('DFT2216', 'Internship (12 Weeks)'),
('DFT2273', 'Fashion Marketing in E Commerce'),
('DFT2316', 'Final Project (Fashion Design Technology)'),
('DIT1113', 'Discrete Mathematics'),
('DIT1122', 'Introduction to Information Technology'),
('DIT1213', 'Probability and Statistics'),
('DIT1222', 'Fundamentals of Information Systems'),
('DIT1233', 'Network Administration and Security'),
('DIT1253', 'Programming Concepts and Problem Solving'),
('DIT1313', 'Introduction to Information Technology'),
('DIT1323', 'Java Programming'),
('DIT1333', 'Database Fundamental 1'),
('DIT1343', 'Professional Issues in Information Technology'),
('DIT1353', 'Fundamentals of Operating Systems'),
('DIT2113', 'Data Communication and Networking'),
('DIT2123', 'Object-oriented Modelling'),
('DIT2133', 'Computer System Architecture'),
('DIT2143', 'System Analysis and Design'),
('DIT2153', 'E-Commerce Theory and Application'),
('DIT2166', 'IT Project (Part I)'),
('DIT2193', 'English for Business Communication'),
('DIT2223', 'Mobile Application'),
('DIT2232', 'Mathematics Logic and Theory Set'),
('DIT2273', 'Database Fundamental 2'),
('DIT2283', 'Web Design'),
('DIT2315', 'Internship/Industrial Training'),
('DIT2338', 'Internship/Industrial Training'),
('DMG2074', 'Management'),
('EC4013', 'E-Commerce Theory and Application'),
('ECO4113', 'Principles of Microeconomics'),
('ECO4223', 'Principles of Macroeconomics'),
('EG4013', 'Ethics and Governance'),
('ENG1113', 'English for Information Technology'),
('ENG1133', 'English for Academic Purpose'),
('ENG1313', 'Business English 1'),
('ENG2153', 'Business English 2'),
('ENG4113', 'Business English 1'),
('ES4013', 'Employability Skills'),
('ETA2233', 'Emerging Trends in Advertising'),
('FA4013', 'Financial Accounting'),
('FA4023', 'Financial Accounting Application'),
('FI4014', 'Financial Institutions and Markets'),
('FM4013', 'Introduction to Financial Management'),
('FS4013', 'Fundamentals of Financial Analysis'),
('HRM2123', 'Human Resources Management'),
('HRM2213', 'Human Resources Management'),
('IF4013', 'Fundamentals of International Finance'),
('IN4013', 'Fundamentals of Investment Analysis'),
('IT4013', 'Introduction to Information Technology'),
('IV4014', 'Mathematics of Investment and Credit 1'),
('IV4024', 'Mathematics of Investment and Credit 2'),
('LAW2133', 'Communication Law and Ethics'),
('LW4013', 'Business Law'),
('LW4023', 'Introduction to Law'),
('LW4024', 'Company Law'),
('MA4013', 'Management Accounting'),
('MA4023', 'Management Accounting Technique'),
('ME1363', 'Modern Electronic Media'),
('MGT1213', 'Introduction to Business'),
('MGT2133', 'Organizational Behaviour'),
('MGT2213', 'Introduction to International Business'),
('MGT2223', 'Advertising and Promotion'),
('MGT2233', 'Professional Sales'),
('MGT2243', 'Entreprenuership'),
('MGT2253', 'Operations Management'),
('MGT4113', 'Intro to Business'),
('MGT4123', 'Principles of Management'),
('MK4013', 'Principles of Marketing'),
('MKT4113', 'Principles of Marketing'),
('MM1112', 'Principles of Management'),
('MM4012', 'Principles of Management'),
('MM4013', 'Principles of Management'),
('MTH4113', 'Business Mathematics'),
('NCT1133', 'New Media and Communication Technologies'),
('PC2243', 'Persuasive Communication'),
('PF4013', 'Personal Finance'),
('PM4014', 'Introduction to Performance Management'),
('PM4024', 'Principles of Performance Management'),
('PME2143', 'Print and New Media Editing'),
('PRG101D', 'Concepts of Problem Solving'),
('PS4013', 'Public Sector Accounting'),
('PSY1123', 'Communication Psychology'),
('RM4013', 'Employability Skills'),
('RS4013', 'Fundamentals of Risk Management'),
('SCM2253', 'Strategic Communication in Crisis Management'),
('SEG202D', 'Project'),
('SEG303D', 'Internship'),
('TX4013', 'Principles of Taxation'),
('TX4014', 'Malaysian Taxation'),
('WEB1123', 'Fundamental of Web Design');

-- --------------------------------------------------------

--
-- Table structure for table `technicians`
--

DROP TABLE IF EXISTS `technicians`;
CREATE TABLE `technicians` (
  `technician_id` int(11) NOT NULL,
  `technician_name` varchar(100) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `technicians`
--

INSERT INTO `technicians` (`technician_id`, `technician_name`, `status`, `created_at`) VALUES
(1, 'Mr. Davis', 'Active', '2025-06-07 14:02:42'),
(2, 'Mr. John', 'Active', '2025-06-07 14:02:42'),
(3, 'Ms. Sarah', 'Active', '2025-06-07 14:02:42');

-- --------------------------------------------------------

--
-- Table structure for table `tech_support_bookings`
--

DROP TABLE IF EXISTS `tech_support_bookings`;
CREATE TABLE `tech_support_bookings` (
  `booking_id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `issue_category` enum('Hardware','Software','Network','Account Issues','System Access','Other') NOT NULL,
  `issue_priority` enum('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
  `issue_description` text NOT NULL,
  `preferred_date` date NOT NULL,
  `preferred_time` time NOT NULL,
  `status` enum('Pending','Confirmed','In Progress','Completed','Cancelled','Rejected') NOT NULL DEFAULT 'Pending',
  `assigned_technician` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `notes` text DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tech_support_bookings`
--

INSERT INTO `tech_support_bookings` (`booking_id`, `user_id`, `full_name`, `email`, `phone`, `issue_category`, `issue_priority`, `issue_description`, `preferred_date`, `preferred_time`, `status`, `assigned_technician`, `created_at`, `updated_at`, `notes`, `cancelled_at`) VALUES
(1, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Account Issues', 'Medium', 'nofi got prob', '2025-06-09', '10:00:00', 'Completed', 'Mr. Davis', '2025-06-06 15:51:38', '2025-06-14 14:17:50', '', NULL),
(4, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Network', 'High', 'cannot connect to server', '2025-06-16', '14:00:00', 'Completed', 'Ms. Sarah', '2025-06-14 14:18:25', '2025-06-14 14:47:42', '', NULL),
(5, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Network', 'High', 'cannot connect to server', '2025-06-16', '14:00:00', '', 'Mr. Davis', '2025-06-14 14:19:10', '2025-06-14 14:26:18', '', NULL),
(9, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Other', 'Low', 'test', '2025-06-20', '09:00:00', 'Cancelled', NULL, '2025-06-14 15:25:43', '2025-06-14 16:13:49', NULL, '2025-06-15 00:13:49'),
(10, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Other', 'Low', 'test cancel', '2025-06-18', '11:00:00', 'Cancelled', NULL, '2025-06-14 16:14:55', '2025-06-14 16:14:58', NULL, '2025-06-15 00:14:58'),
(11, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Account Issues', 'Low', 'asdasdasd', '2025-06-26', '09:00:00', 'Cancelled', NULL, '2025-06-14 16:20:16', '2025-06-14 16:21:36', NULL, '2025-06-15 00:21:36'),
(12, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Software', 'Low', 'asdasdasd', '2025-06-17', '10:00:00', '', '', '2025-06-14 16:33:42', '2025-06-14 16:38:35', '', NULL),
(13, '23128440', 'BESTY TAN MEI YUH', '23128440@imail.sunway.edu.my', '01151128460', 'Other', 'Critical', 'asdasdasd', '2025-06-20', '14:00:00', 'Cancelled', 'Mr. Davis', '2025-06-14 16:33:53', '2025-06-16 18:12:56', '', '2025-06-17 02:12:56'),
(14, '23136369', 'TONG SHU XIN', '23136369@imail.sunway.edu.my', '0192228182', 'Software', 'Low', 'asdasdasdasd', '2025-06-17', '09:00:00', 'Confirmed', 'Mr. John', '2025-06-14 17:10:38', '2025-07-16 15:12:10', '', NULL),
(15, '10000002', 'MR JACK', 'jackiechan@sunway.edu.my', '0129378181', 'Other', 'Low', 'test', '2025-07-31', '09:00:00', 'Pending', NULL, '2025-07-16 15:15:08', '2025-07-16 15:15:08', NULL, NULL),
(16, '23128440', 'BESTY TAN MEI YUH', 'bestytanmeiyuh@gmail.com', '', 'Software', 'Critical', 'GELPPPP', '2025-07-23', '10:00:00', 'Confirmed', 'Mr. John', '2025-07-20 08:41:33', '2025-07-21 12:50:35', '', NULL),
(17, '23128440', 'BESTY TAN MEI YUH', 'bestytanmeiyuh@gmail.com', '01151128460', 'Other', 'Critical', 'yapyapyap....', '2025-07-21', '09:00:00', '', '', '2025-07-20 08:51:50', '2025-07-21 12:50:42', '', NULL),
(18, '23128440', 'BESTY TAN MEI YUH', 'bestytanmeiyuh@gmail.com', '01151128460', 'Network', 'Low', 'test', '2025-07-22', '10:00:00', 'Rejected', '', '2025-07-21 12:54:44', '2025-07-21 13:07:08', 'sry not free', NULL),
(19, '10000002', 'MR JACK', 'jackiechan@sunway.edu.my', '01151128460', 'Hardware', 'High', 'test', '2025-07-24', '11:00:00', 'Pending', NULL, '2025-07-23 04:05:31', '2025-07-23 04:05:31', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tech_support_slots`
--

DROP TABLE IF EXISTS `tech_support_slots`;
CREATE TABLE `tech_support_slots` (
  `slot_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `time_slot` time NOT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `technician_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tech_support_slots`
--

INSERT INTO `tech_support_slots` (`slot_id`, `date`, `time_slot`, `is_available`, `technician_name`, `created_at`) VALUES
(1, '2025-06-06', '09:00:00', 1, 'Mr. John', '2025-06-06 15:39:29'),
(2, '2025-06-06', '10:00:00', 1, 'Mr. John', '2025-06-06 15:39:29'),
(3, '2025-06-06', '11:00:00', 1, 'Ms. Sarah', '2025-06-06 15:39:29'),
(4, '2025-06-06', '14:00:00', 1, 'Ms. Sarah', '2025-06-06 15:39:29'),
(5, '2025-06-06', '15:00:00', 1, 'Mr. Davis', '2025-06-06 15:39:29'),
(6, '2025-06-06', '16:00:00', 1, 'Mr. Davis', '2025-06-06 15:39:29'),
(7, '2025-06-07', '09:00:00', 1, 'Mr. John', '2025-06-06 15:39:29'),
(8, '2025-06-07', '10:00:00', 1, 'Mr. John', '2025-06-06 15:39:29'),
(9, '2025-06-07', '11:00:00', 1, 'Ms. Sarah', '2025-06-06 15:39:29'),
(10, '2025-06-07', '14:00:00', 1, 'Ms. Sarah', '2025-06-06 15:39:29'),
(11, '2025-06-07', '15:00:00', 1, 'Mr. Davis', '2025-06-06 15:39:29'),
(12, '2025-06-07', '16:00:00', 1, 'Mr. Davis', '2025-06-06 15:39:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','invigilator','admin') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password`, `role`) VALUES
('00000000', 'test', 'unknowngamer392@gmail.com', NULL, '123456', 'student'),
('10000001', 'MS TAN', 'tansoonwai@sunway.edu.my', NULL, 'invi123', 'invigilator'),
('10000002', 'MR JACK', 'jackiechan@sunway.edu.my', NULL, 'invi123', 'invigilator'),
('19042993', 'MUHD. MIKHAIL BIN LOCKMAN', '19042993@imail.sunway.edu.my', '60128018059', '123456', 'student'),
('22042121', 'NICHOLAS KHOO KAI ZHIONG', '22042121@imail.sunway.edu.my', NULL, '123456', 'student'),
('23065162', 'LOKE ZHI HAN', '23065162@imail.sunway.edu.my', NULL, '123456', 'student'),
('23066368', 'JEPBAR MENLIYEV', '23066368@imail.sunway.edu.my', NULL, '123456', 'student'),
('23066434', 'SELIM ANNAGYLYJOV', '23066434@imail.sunway.edu.my', NULL, '123456', 'student'),
('23066459', 'MEHMETKERIM NAZAROV', '23066459@imail.sunway.edu.my', NULL, '123456', 'student'),
('23077282', 'DANIL ZIYATDINOV', '23077282@imail.sunway.edu.my', '60176586992', '123456', 'student'),
('23086275', 'NG LE ANN', '23086275@imail.sunway.edu.my', NULL, '123456', 'student'),
('23087513', 'ISMAIL MEHTIYEV', '23087513@imail.sunway.edu.my', '60176740405', '123456', 'student'),
('23102510', 'OOI ZHENG KAI', '23102510@imail.sunway.edu.my', NULL, '123456', 'student'),
('23114440', 'DAVID LOON CHEE CHUNG', '23114440@imail.sunway.edu.my', NULL, '123456', 'student'),
('23115017', 'FATMA MUSSA MAKAME', '23115017@imail.sunway.edu.my', NULL, '123456', 'student'),
('23115066', 'TRISTAN J NG', '23115066@imail.sunway.edu.my', NULL, '123456', 'student'),
('23121411', 'LEONG JOEY', '23121411@imail.sunway.edu.my', NULL, '123456', 'student'),
('23122260', 'ARSLAN MATNEPESOV', '23122260@imail.sunway.edu.my', NULL, '123456', 'student'),
('23123540', 'WONG JUN SHEN', '23123540@imail.sunway.edu.my', NULL, '123456', 'student'),
('23124951', 'YEOH YUN SIE', 'yunsie0831@gmail.com', NULL, '123456', 'student'),
('23127590', 'AZIM KULOV', '23127590@imail.sunway.edu.my', NULL, '123456', 'student'),
('23128440', 'BESTY TAN MEI YUH', 'bestytanmeiyuh@gmail.com', '601151128460', '123456', 'student'),
('23128713', 'CHOW VE JUNN', '23128713@imail.sunway.edu.my', NULL, '123456', 'student'),
('23128804', 'BE YUAN SENG', '23128804@imail.sunway.edu.my', NULL, '123456', 'student'),
('23132061', 'MUHAMMAD BASSAM KHAN', '23132061@imail.sunway.edu.my', NULL, '123456', 'student'),
('23132707', 'BRYAN WONG CHI KIT', '23132707@imail.sunway.edu.my', NULL, '123456', 'student'),
('23133143', 'NG BOON HOU', '23133143@imail.sunway.edu.my', NULL, '123456', 'student'),
('23133168', 'LAN YOON SHIN', '23133168@imail.sunway.edu.my', NULL, '123456', 'student'),
('23133226', 'SAMUEL TAN JIE RUI', '23133226@imail.sunway.edu.my', NULL, '123456', 'student'),
('23135064', 'BONG LI CHUEN', '23135064@imail.sunway.edu.my', NULL, '123456', 'student'),
('23135098', 'DARRYL LIM HUI XIN', '23135098@imail.sunway.edu.my', NULL, '123456', 'student'),
('23135650', 'SAMUEL WONG YU YANG', '23135650@imail.sunway.edu.my', NULL, '123456', 'student'),
('23136369', 'TONG SHU XIN', '23136369@imail.sunway.edu.my', NULL, '123456', 'student'),
('23137508', 'LIM XIN HUI', '23137508@imail.sunway.edu.my', NULL, '123456', 'student'),
('23137581', 'SEOW NIXON', '23137581@imail.sunway.edu.my', NULL, '123456', 'student'),
('23149328', 'John Doe', 'john@example.com', '0123456789', '123456', 'student'),
('24000051', 'KOH KAIZEN', '24000051@imail.sunway.edu.my', NULL, '123456', 'student'),
('24000052', 'Jane Smith', 'jane@example.com', '0123456788', '123456', 'student'),
('24000598', 'CHAN YIK JAW', '24000598@imail.sunway.edu.my', NULL, '123456', 'student'),
('24001646', 'AKAASH KERAN MURUGAIAH', '24001646@imail.sunway.edu.my', NULL, '123456', 'student'),
('24002016', 'HONG SIN YEE', '24002016@imail.sunway.edu.my', NULL, '123456', 'student'),
('24004749', 'CHONG JIT YANG', '24004749@imail.sunway.edu.my', NULL, '123456', 'student'),
('24007197', 'KAM YI XUAN', '24007197@imail.sunway.edu.my', NULL, '123456', 'student'),
('24007965', 'TAN SOON BIN', '24007965@imail.sunway.edu.my', NULL, '123456', 'student'),
('24008138', 'NATHANIEL SOONG CHEE KIN', '24008138@imail.sunway.edu.my', NULL, '123456', 'student'),
('24008625', 'AIDAN KWONG CHEE HO', '24008625@imail.sunway.edu.my', NULL, '123456', 'student'),
('24009359', 'KEVIN SOO KAI YI', '24009359@imail.sunway.edu.my', NULL, '123456', 'student'),
('24009771', 'NICHOLAS CHIN SHENG CONG', '24009771@imail.sunway.edu.my', NULL, '123456', 'student'),
('24010530', 'THENURA RANDITHA PIYADIGAMA', '24010530@imail.sunway.edu.my', NULL, '123456', 'student'),
('24012189', 'SIM ZHENG HONG', '24012189@imail.sunway.edu.my', NULL, '123456', 'student'),
('24015828', 'ZAARA MANDARY', '24015828@imail.sunway.edu.my', NULL, '123456', 'student'),
('24016404', 'ABDULHADI MUBARAK HADI WARIDAN', '24016404@imail.sunway.edu.my', NULL, '123456', 'student'),
('24018129', 'MOHANAD HANY MOHAMED ABDELHALIM NASSAR', '24018129@imail.sunway.edu.my', NULL, '123456', 'student'),
('24020216', 'NG BOON YI', '24020216@imail.sunway.edu.my', NULL, '123456', 'student'),
('24021925', 'WONG HOCK YU', '24021925@imail.sunway.edu.my', NULL, '123456', 'student'),
('24021982', 'JAHNISHAA NAVINAN', '24021982@imail.sunway.edu.my', NULL, '123456', 'student'),
('24024622', 'ATHIBAN PARI', '24024622@imail.sunway.edu.my', NULL, '123456', 'student'),
('24024721', 'JANE LOH KAH SIM', '24024721@imail.sunway.edu.my', NULL, '123456', 'student'),
('24026023', 'CHERVEENO DALESSANDRA GOH', '24026023@imail.sunway.edu.my', NULL, '123456', 'student'),
('24027013', 'LIM ETHAN', '24027013@imail.sunway.edu.my', NULL, '123456', 'student'),
('24027211', 'LIAW WEI LIK', '24027211@imail.sunway.edu.my', NULL, '123456', 'student'),
('24028516', 'CHOO KAI SHENG', '24028516@imail.sunway.edu.my', NULL, '123456', 'student'),
('24032815', 'BRANDON LEE HAN LIANG', '24032815@imail.sunway.edu.my', NULL, '123456', 'student'),
('24032864', 'YONG JIA CHENG', '24032864@imail.sunway.edu.my', NULL, '123456', 'student'),
('24033169', 'RASHVEEN SINGH', '24033169@imail.sunway.edu.my', NULL, '123456', 'student'),
('24033649', 'TAN KOK XIANG', '24033649@imail.sunway.edu.my', NULL, '123456', 'student'),
('24034548', 'CHEAH JEN YAU', '24034548@imail.sunway.edu.my', NULL, '123456', 'student'),
('24034886', 'TAN YAN XIAN', '24034886@imail.sunway.edu.my', NULL, '123456', 'student'),
('24035321', 'BRANDON WEE LE-ZEN', '24035321@imail.sunway.edu.my', NULL, '123456', 'student'),
('24035735', 'NATHANIEL JUSTIN NG WEI XIONG', '24035735@imail.sunway.edu.my', NULL, '123456', 'student'),
('24036568', 'TAI JIN HAO', '24036568@imail.sunway.edu.my', NULL, '123456', 'student'),
('24036980', 'SHEIKH ABDULLAH BADJENID BIN ABDUL HAMID', '24036980@imail.sunway.edu.my', NULL, '123456', 'student'),
('24038804', 'CONAN TAI GUI FONG', '24038804@imail.sunway.edu.my', NULL, '123456', 'student'),
('24038929', 'JEGATHISHWARY A/P GOPPU', '24038929@imail.sunway.edu.my', NULL, '123456', 'student'),
('24039885', 'KISHEN AUSTIN NAIR', '24039885@imail.sunway.edu.my', NULL, '123456', 'student'),
('admin', 'admin', 'admin@sunway.edu.my', NULL, 'admin123', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

DROP TABLE IF EXISTS `user_settings`;
CREATE TABLE `user_settings` (
  `settings_id` int(11) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `email_notifications` tinyint(1) DEFAULT 1,
  `system_notifications` tinyint(1) DEFAULT 1,
  `theme` varchar(20) DEFAULT 'light',
  `font_size` varchar(20) DEFAULT 'medium',
  `tfa_enabled` tinyint(1) DEFAULT 0,
  `tfa_method` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`settings_id`, `user_id`, `email_notifications`, `system_notifications`, `theme`, `font_size`, `tfa_enabled`, `tfa_method`) VALUES
(1, '23128440', 1, 1, 'dark', 'medium', 1, 'email'),
(2, '10000002', 1, 1, 'light', 'medium', 0, NULL),
(3, '24009771', 1, 1, 'light', 'medium', 0, NULL),
(4, '23136369', 0, 1, 'light', 'medium', 0, NULL),
(5, '23133226', 0, 1, 'light', 'medium', 0, NULL),
(6, 'admin', 0, 1, 'light', 'medium', 0, NULL),
(7, '10000001', 0, 1, 'light', 'medium', 0, NULL),
(8, '00000000', 0, 1, 'light', 'medium', 1, 'email'),
(9, '23124951', 0, 1, 'light', 'medium', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `venue`
--

DROP TABLE IF EXISTS `venue`;
CREATE TABLE `venue` (
  `venue_id` int(11) NOT NULL,
  `venue_name` varchar(100) NOT NULL,
  `capacity` int(11) NOT NULL,
  `floor` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venue`
--

INSERT INTO `venue` (`venue_id`, `venue_name`, `capacity`, `floor`) VALUES
(1, 'Gallery', 100, '2'),
(2, 'NE-3-7', 80, '3'),
(3, 'NE-2-18', 60, '3'),
(4, 'Sir Jeffrey Cheah Hall', 200, '4'),
(5, 'The Zone', 200, '2');

-- --------------------------------------------------------

--
-- Table structure for table `verification_codes`
--

DROP TABLE IF EXISTS `verification_codes`;
CREATE TABLE `verification_codes` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `code` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expiry` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `verification_codes`
--

INSERT INTO `verification_codes` (`id`, `user_id`, `code`, `created_at`, `expiry`, `used`) VALUES
(48, '23128440', 258408, '2025-04-07 08:51:58', '2025-04-07 17:06:58', 0),
(49, '23128440', 974516, '2025-04-07 12:54:28', '2025-04-07 21:09:28', 0),
(50, '23128440', 642966, '2025-04-07 13:07:47', '2025-04-07 21:22:47', 0),
(51, '23136369', 396171, '2025-06-15 07:28:04', '2025-06-15 15:43:04', 0),
(52, '23128440', 925230, '2025-06-16 14:42:28', '2025-06-16 22:57:28', 0),
(53, '23128440', 582724, '2025-06-16 15:15:59', '2025-06-16 23:30:59', 0),
(54, '23128440', 830504, '2025-06-16 15:18:40', '2025-06-16 23:33:40', 0),
(55, '23128440', 690135, '2025-06-16 15:34:51', '2025-06-16 23:49:51', 0),
(56, '23128440', 409582, '2025-06-16 18:09:31', '2025-06-17 02:24:31', 0),
(57, '23128440', 570600, '2025-06-16 18:16:31', '2025-06-17 02:31:31', 0),
(58, '23128440', 132931, '2025-06-16 18:53:08', '2025-06-17 03:08:08', 0),
(59, '23128440', 942049, '2025-06-16 19:05:13', '2025-06-17 03:20:13', 0),
(60, '10000002', 587026, '2025-07-12 06:12:24', '2025-07-12 14:27:24', 0),
(61, '10000002', 366863, '2025-07-12 07:46:28', '2025-07-12 16:01:28', 0),
(62, '10000002', 398338, '2025-07-12 07:46:28', '2025-07-12 16:01:28', 0),
(63, '10000002', 591042, '2025-07-13 06:16:24', '2025-07-13 14:31:24', 0),
(64, '10000002', 270858, '2025-07-13 06:54:19', '2025-07-13 15:09:19', 0),
(65, '10000002', 465341, '2025-07-13 07:35:36', '2025-07-13 15:50:36', 0),
(66, '10000002', 555595, '2025-07-13 08:53:17', '2025-07-13 17:08:17', 0),
(67, '10000002', 601171, '2025-07-13 08:55:30', '2025-07-13 17:10:30', 0),
(68, '10000002', 212317, '2025-07-13 09:05:32', '2025-07-13 17:20:32', 0),
(69, '10000002', 557893, '2025-07-13 09:08:43', '2025-07-13 17:23:43', 0),
(70, '10000002', 322044, '2025-07-13 09:20:41', '2025-07-13 17:35:41', 0),
(71, '10000002', 370176, '2025-07-13 09:26:38', '2025-07-13 17:41:38', 0),
(72, '10000002', 650770, '2025-07-13 09:30:02', '2025-07-13 17:45:02', 0),
(73, '10000002', 306465, '2025-07-13 09:31:42', '2025-07-13 17:46:42', 0),
(74, '10000002', 301651, '2025-07-13 09:37:50', '2025-07-13 17:52:50', 0),
(75, '10000002', 886121, '2025-07-13 09:39:21', '2025-07-13 17:54:21', 0),
(76, '10000002', 140387, '2025-07-13 09:40:03', '2025-07-13 17:55:03', 0),
(77, '10000002', 913951, '2025-07-13 09:41:24', '2025-07-13 17:56:24', 0),
(78, '10000002', 676748, '2025-07-13 14:30:28', '2025-07-13 22:45:28', 0),
(79, '10000002', 712995, '2025-07-13 14:31:34', '2025-07-13 22:46:34', 0),
(80, '10000002', 255786, '2025-07-13 14:31:58', '2025-07-13 22:46:58', 0),
(81, '10000002', 382842, '2025-07-13 14:36:39', '2025-07-13 22:51:39', 0),
(82, '10000002', 336454, '2025-07-13 15:28:12', '2025-07-13 23:43:12', 0),
(83, '23128440', 651027, '2025-07-13 15:28:56', '2025-07-13 23:43:56', 0),
(84, '00000000', 885967, '2025-07-13 15:34:57', '2025-07-13 23:49:57', 0),
(85, '23128440', 499971, '2025-07-13 17:39:33', '2025-07-14 01:54:33', 0),
(86, '23128440', 948051, '2025-07-13 17:39:36', '2025-07-14 01:54:36', 0),
(87, '23128440', 794663, '2025-07-13 17:39:39', '2025-07-14 01:54:39', 0),
(88, '23128440', 718708, '2025-07-13 17:41:32', '2025-07-14 01:56:32', 0),
(89, '23128440', 120395, '2025-07-13 17:41:35', '2025-07-14 01:56:35', 0),
(90, '23128440', 601850, '2025-07-13 17:44:03', '2025-07-14 01:59:03', 0),
(91, '23124951', 140051, '2025-07-14 01:14:43', '2025-07-14 09:29:43', 0),
(92, '23128440', 727844, '2025-07-14 02:40:37', '2025-07-14 10:55:37', 0),
(93, '23128440', 488313, '2025-07-14 02:40:41', '2025-07-14 10:55:41', 0),
(94, '23128440', 532233, '2025-07-14 02:40:45', '2025-07-14 10:55:45', 0),
(95, '23128440', 251685, '2025-07-14 02:40:50', '2025-07-14 10:55:50', 0),
(96, '23128440', 486183, '2025-07-14 02:40:54', '2025-07-14 10:55:54', 0),
(97, '23128440', 578507, '2025-07-14 02:40:58', '2025-07-14 10:55:58', 0),
(98, '23128440', 404282, '2025-07-14 02:41:02', '2025-07-14 10:56:02', 0),
(99, '23128440', 520781, '2025-07-14 02:41:05', '2025-07-14 10:56:05', 0),
(100, '23128440', 150956, '2025-07-14 02:41:09', '2025-07-14 10:56:09', 0),
(101, '23128440', 407428, '2025-07-14 02:41:13', '2025-07-14 10:56:13', 0),
(102, '23128440', 149806, '2025-07-14 03:52:26', '2025-07-14 12:07:26', 0),
(103, '23128440', 598981, '2025-07-14 03:59:59', '2025-07-14 12:14:59', 0),
(104, '23128440', 814132, '2025-07-14 04:53:49', '2025-07-14 13:08:49', 0),
(105, '23128440', 994808, '2025-07-14 12:31:48', '2025-07-14 20:46:48', 0),
(106, '23128440', 320879, '2025-07-14 17:35:40', '2025-07-15 01:50:40', 0),
(107, '23128440', 529209, '2025-07-14 17:35:45', '2025-07-15 01:50:45', 0),
(108, '23136369', 982036, '2025-07-14 17:50:48', '2025-07-15 02:05:48', 0),
(109, '23128440', 504683, '2025-07-14 18:08:06', '2025-07-15 02:23:06', 0),
(110, '23136369', 749199, '2025-07-14 18:36:36', '2025-07-15 02:51:36', 0),
(111, '23136369', 962187, '2025-07-14 18:36:40', '2025-07-15 02:51:40', 0),
(112, '23128440', 571391, '2025-07-15 13:37:31', '2025-07-15 21:52:31', 0),
(113, '23136369', 338829, '2025-07-16 10:17:01', '2025-07-16 18:32:01', 0),
(114, '23128440', 969671, '2025-07-21 11:50:16', '2025-07-21 20:05:16', 0),
(115, '23128440', 283671, '2025-07-21 12:50:53', '2025-07-21 21:05:53', 0),
(116, '23128440', 325757, '2025-07-21 13:13:18', '2025-07-21 21:28:18', 0),
(117, '23128440', 423455, '2025-07-21 14:26:12', '2025-07-21 22:41:12', 0),
(118, '23128440', 890851, '2025-07-22 12:12:53', '2025-07-22 20:27:53', 0),
(119, '23128440', 650355, '2025-07-22 14:38:52', '2025-07-22 22:53:52', 0),
(120, '23128440', 620549, '2025-07-23 03:52:11', '2025-07-23 12:07:11', 0),
(121, '23128440', 722388, '2025-07-23 03:52:15', '2025-07-23 12:07:15', 0),
(122, '23128440', 905113, '2025-07-23 04:07:33', '2025-07-23 12:22:33', 0),
(123, '23128440', 175870, '2025-07-23 04:07:36', '2025-07-23 12:22:36', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `exam`
--
ALTER TABLE `exam`
  ADD PRIMARY KEY (`exam_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `venue_id` (`venue_id`);

--
-- Indexes for table `exam_attendance_41`
--
ALTER TABLE `exam_attendance_41`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_43`
--
ALTER TABLE `exam_attendance_43`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_48`
--
ALTER TABLE `exam_attendance_48`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_49`
--
ALTER TABLE `exam_attendance_49`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_53`
--
ALTER TABLE `exam_attendance_53`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_55`
--
ALTER TABLE `exam_attendance_55`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_56`
--
ALTER TABLE `exam_attendance_56`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_57`
--
ALTER TABLE `exam_attendance_57`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_63`
--
ALTER TABLE `exam_attendance_63`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_65`
--
ALTER TABLE `exam_attendance_65`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `exam_attendance_66`
--
ALTER TABLE `exam_attendance_66`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `student_id_2` (`student_id`);

--
-- Indexes for table `exam_invigilator`
--
ALTER TABLE `exam_invigilator`
  ADD PRIMARY KEY (`exam_id`,`invigilator_id`),
  ADD KEY `invigilator_id` (`invigilator_id`),
  ADD KEY `idx_attendance_status` (`attendance_status`);

--
-- Indexes for table `invigilator`
--
ALTER TABLE `invigilator`
  ADD PRIMARY KEY (`invigilator_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `programme`
--
ALTER TABLE `programme`
  ADD PRIMARY KEY (`programme_id`);

--
-- Indexes for table `programme_subject`
--
ALTER TABLE `programme_subject`
  ADD PRIMARY KEY (`programme_id`,`subject_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`student_id`),
  ADD KEY `programme_id` (`programme_id`);

--
-- Indexes for table `student_subject`
--
ALTER TABLE `student_subject`
  ADD PRIMARY KEY (`student_id`,`subject_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `subject`
--
ALTER TABLE `subject`
  ADD PRIMARY KEY (`subject_id`);

--
-- Indexes for table `technicians`
--
ALTER TABLE `technicians`
  ADD PRIMARY KEY (`technician_id`);

--
-- Indexes for table `tech_support_bookings`
--
ALTER TABLE `tech_support_bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `idx_user_booking` (`user_id`,`created_at`),
  ADD KEY `idx_booking_date` (`preferred_date`,`preferred_time`);

--
-- Indexes for table `tech_support_slots`
--
ALTER TABLE `tech_support_slots`
  ADD PRIMARY KEY (`slot_id`),
  ADD KEY `idx_slot_availability` (`date`,`time_slot`,`is_available`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`settings_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `venue`
--
ALTER TABLE `venue`
  ADD PRIMARY KEY (`venue_id`);

--
-- Indexes for table `verification_codes`
--
ALTER TABLE `verification_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `exam`
--
ALTER TABLE `exam`
  MODIFY `exam_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `exam_attendance_41`
--
ALTER TABLE `exam_attendance_41`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_43`
--
ALTER TABLE `exam_attendance_43`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_48`
--
ALTER TABLE `exam_attendance_48`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_49`
--
ALTER TABLE `exam_attendance_49`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_53`
--
ALTER TABLE `exam_attendance_53`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `exam_attendance_55`
--
ALTER TABLE `exam_attendance_55`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `exam_attendance_56`
--
ALTER TABLE `exam_attendance_56`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_57`
--
ALTER TABLE `exam_attendance_57`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_63`
--
ALTER TABLE `exam_attendance_63`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_65`
--
ALTER TABLE `exam_attendance_65`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `exam_attendance_66`
--
ALTER TABLE `exam_attendance_66`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `technicians`
--
ALTER TABLE `technicians`
  MODIFY `technician_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tech_support_bookings`
--
ALTER TABLE `tech_support_bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `tech_support_slots`
--
ALTER TABLE `tech_support_slots`
  MODIFY `slot_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `user_settings`
--
ALTER TABLE `user_settings`
  MODIFY `settings_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `venue`
--
ALTER TABLE `venue`
  MODIFY `venue_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `verification_codes`
--
ALTER TABLE `verification_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `exam`
--
ALTER TABLE `exam`
  ADD CONSTRAINT `exam_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subject` (`subject_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_ibfk_2` FOREIGN KEY (`venue_id`) REFERENCES `venue` (`venue_id`);

--
-- Constraints for table `exam_invigilator`
--
ALTER TABLE `exam_invigilator`
  ADD CONSTRAINT `exam_invigilator_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exam` (`exam_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_invigilator_ibfk_2` FOREIGN KEY (`invigilator_id`) REFERENCES `invigilator` (`invigilator_id`) ON DELETE CASCADE;

--
-- Constraints for table `invigilator`
--
ALTER TABLE `invigilator`
  ADD CONSTRAINT `invigilator_ibfk_1` FOREIGN KEY (`invigilator_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `student`
--
ALTER TABLE `student`
  ADD CONSTRAINT `student_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_ibfk_2` FOREIGN KEY (`programme_id`) REFERENCES `programme` (`programme_id`);

--
-- Constraints for table `student_subject`
--
ALTER TABLE `student_subject`
  ADD CONSTRAINT `student_subject_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_subject_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subject` (`subject_id`) ON DELETE CASCADE;

--
-- Constraints for table `tech_support_bookings`
--
ALTER TABLE `tech_support_bookings`
  ADD CONSTRAINT `tech_support_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `user_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
