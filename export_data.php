<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Debug logging
file_put_contents('debug.log', "Script accessed at: " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

// Check POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    file_put_contents('debug.log', "Not a POST request\n", FILE_APPEND);
    header("Location: index.php");
    exit();
}

// Check login
if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set MySQL timezone to match PHP timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

// Get user data
$userid = mysqli_real_escape_string($conn, $_SESSION['userid']);
$query = "SELECT * FROM users WHERE user_id = '$userid'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
} else {
    header("Location: login.php");
    exit();
}

// Get user role and basic info
$userQuery = "SELECT u.user_id, 
                     u.full_name, 
                     u.email, 
                     u.role,
                     i.department,
                     s.programme_id,
                     p.programme_name,
                     s.intake
              FROM users u
              LEFT JOIN invigilator i ON u.user_id = i.invigilator_id
              LEFT JOIN student s ON u.user_id = s.student_id
              LEFT JOIN programme p ON s.programme_id = p.programme_id
              WHERE u.user_id = '$userid'";

$userResult = mysqli_query($conn, $userQuery);

if (!$userResult) {
    die("Query failed: " . mysqli_error($conn));
}

$userData = mysqli_fetch_assoc($userResult);

if (!$userData) {
    header("Location: index.php");
    exit();
}

$output = '';

// INVIGILATOR EXPORT
if ($userData['role'] == 'invigilator') {
    // Get attendance counts
    $punctualCount = getPunctualCount($conn);
    $lateCount = getLateCount($conn);
    $absentCount = getAbsentCount($conn);
    $totalExams = getTotalAssignedExams($conn);

    // Personal Information
    $output .= "INVIGILATOR INFORMATION\n\n";
    $output .= "Invigilator ID: " . ($userData['user_id'] ?? 'N/A') . "\n";
    $output .= "Full Name: " . ($userData['full_name'] ?? 'N/A') . "\n";
    $output .= "Email: " . ($userData['email'] ?? 'N/A') . "\n";
    $output .= "Department: " . ($userData['department'] ?? 'N/A') . "\n\n\n";

    // Attendance Summary
    $output .= "ATTENDANCE SUMMARY\n\n";
    $output .= "Punctual Attendances: " . $punctualCount . "\n";
    $output .= "Late Attendances: " . $lateCount . "\n";
    $output .= "Absent Count: " . $absentCount . "\n";
    $output .= "Total Assigned Exams: " . $totalExams . "\n";

    // Calculate rates
    if ($totalExams > 0) {
        $attendanceRate = round((($punctualCount + $lateCount) / $totalExams) * 100, 2);
        $punctualityRate = round(($punctualCount / $totalExams) * 100, 2);
        $output .= "Attendance Rate: " . $attendanceRate . "%\n";
        $output .= "Punctuality Rate: " . $punctualityRate . "%\n";
    }
    
    $output .= "\n\n";

    // Exam History
    $examHistoryQuery = "SELECT e.exam_id,
                                e.exam_date,
                                e.start_time,
                                e.end_time,
                                e.venue,
                                s.subject_name,
                                ei.attendance_status,
                                ei.time_in,
                                ei.time_out
                         FROM exam_invigilator ei
                         JOIN exam e ON ei.exam_id = e.exam_id
                         LEFT JOIN subject s ON e.subject_id = s.subject_id
                         WHERE ei.invigilator_id = '$userid'
                         AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()
                         ORDER BY e.exam_date DESC, e.start_time DESC";

    $examHistoryResult = mysqli_query($conn, $examHistoryQuery);
    
    $output .= "EXAM INVIGILATION HISTORY\n\n";
    if (mysqli_num_rows($examHistoryResult) > 0) {
        // Create header
        $output .= sprintf("%-8s | %-12s | %-10s | %-10s | %-20s | %-30s | %-10s | %-10s | %-10s\n", 
            "Exam ID", "Date", "Start", "End", "Venue", "Subject", "Status", "Time In", "Time Out");
        $output .= sprintf("%-8s | %-12s | %-10s | %-10s | %-20s | %-30s | %-10s | %-10s | %-10s\n", 
            str_repeat("-", 8), str_repeat("-", 12), str_repeat("-", 10), str_repeat("-", 10), 
            str_repeat("-", 20), str_repeat("-", 30), str_repeat("-", 10), str_repeat("-", 10), str_repeat("-", 10));
        
        while ($exam = mysqli_fetch_assoc($examHistoryResult)) {
            $examId = $exam['exam_id'] ?? 'N/A';
            $examDate = $exam['exam_date'] ?? 'N/A';
            $startTime = $exam['start_time'] ?? 'N/A';
            $endTime = $exam['end_time'] ?? 'N/A';
            $venue = substr($exam['venue'] ?? 'N/A', 0, 20); // Truncate venue name
            $subject = substr($exam['subject_name'] ?? 'N/A', 0, 30); // Truncate subject name
            $status = ucfirst($exam['attendance_status'] ?? 'N/A');
            $timeIn = $exam['time_in'] ?? 'N/A';
            $timeOut = $exam['time_out'] ?? 'N/A';
            
            $output .= sprintf("%-8s | %-12s | %-10s | %-10s | %-20s | %-30s | %-10s | %-10s | %-10s\n", 
                $examId, $examDate, $startTime, $endTime, $venue, $subject, $status, $timeIn, $timeOut);
        }
    } else {
        $output .= "No exam invigilation history found.\n";
    }

// STUDENT EXPORT
} elseif ($userData['role'] == 'student') {
    // Personal Information
    $output .= "STUDENT INFORMATION\n\n";
    $output .= "Student ID: " . ($userData['user_id'] ?? 'N/A') . "\n";
    $output .= "Full Name: " . ($userData['full_name'] ?? 'N/A') . "\n";
    $output .= "Email: " . ($userData['email'] ?? 'N/A') . "\n";
    $output .= "Programme: " . ($userData['programme_name'] ?? 'N/A') . "\n";
    $output .= "Intake: " . ($userData['intake'] ?? 'N/A') . "\n\n\n";

    // Get all exam_attendance tables
    $tablesQuery = "SHOW TABLES LIKE 'exam_attendance_%'";
    $tablesResult = mysqli_query($conn, $tablesQuery);
    
    // Initialize counters
    $presentCount = 0;
    $lateCount = 0;
    $absentCount = 0;
    $totalExams = 0;
    $examHistory = [];

    // Process each attendance table
    while ($tableRow = mysqli_fetch_row($tablesResult)) {
        $tableName = $tableRow[0];
        $examId = str_replace('exam_attendance_', '', $tableName);
        
        // Get exam details
        $examQuery = "SELECT e.*, s.subject_name 
                     FROM exam e
                     LEFT JOIN subject s ON e.subject_id = s.subject_id
                     WHERE e.exam_id = '$examId'";
        $examResult = mysqli_query($conn, $examQuery);
        
        if (!$examResult || mysqli_num_rows($examResult) == 0) {
            continue; // Skip if exam doesn't exist
        }
        
        $examData = mysqli_fetch_assoc($examResult);
        
        // Get student's attendance record
        $attendanceQuery = "SELECT attendance_status, time_in, time_out, seat_number, remarks 
                           FROM $tableName 
                           WHERE student_id = '$userid'";
        $attendanceResult = mysqli_query($conn, $attendanceQuery);
        
        if ($attendanceResult && mysqli_num_rows($attendanceResult) > 0) {
            $totalExams++;
            $attendance = mysqli_fetch_assoc($attendanceResult);
            
            // Count attendance status
            switch ($attendance['attendance_status']) {
                case 'present': $presentCount++; break;
                case 'late': $lateCount++; break;
                case 'absent': $absentCount++; break;
            }
            
            // Store exam history
            $examHistory[] = [
                'exam_id' => $examId,
                'exam_date' => $examData['exam_date'],
                'start_time' => $examData['start_time'],
                'end_time' => $examData['end_time'],
                'venue' => $examData['venue'],
                'subject_name' => $examData['subject_name'],
                'attendance_status' => $attendance['attendance_status'],
                'time_in' => $attendance['time_in'],
                'time_out' => $attendance['time_out'],
                'seat_number' => $attendance['seat_number']
            ];
        }
    }

    // Attendance Summary
    $output .= "ATTENDANCE SUMMARY\n\n";
    $output .= "Present: " . $presentCount . "\n";
    $output .= "Late: " . $lateCount . "\n";
    $output .= "Absent: " . $absentCount . "\n";
    $output .= "Total Exams: " . $totalExams . "\n\n";

    // Exam History
    $output .= "EXAM HISTORY\n\n";
    if (!empty($examHistory)) {
        // Sort by exam date (newest first)
        usort($examHistory, function($a, $b) {
            return strtotime($b['exam_date']) - strtotime($a['exam_date']);
        });
        
        $output .= sprintf("%-8s | %-12s | %-10s | %-10s | %-15s | %-35s | %-10s | %-10s | %-10s | %-10s\n", 
                           "Exam ID", "Date", "Start", "End", "Venue", "Subject", "Status", "Time In", "Time Out", "Seat No");
        $output .= str_repeat("-", 150) . "\n";
        
        foreach ($examHistory as $exam) {
            $output .= sprintf("%-8s | %-12s | %-10s | %-10s | %-15s | %-35s | %-10s | %-10s | %-10s | %-10s\n",
                $exam['exam_id'],
                $exam['exam_date'],
                $exam['start_time'],
                $exam['end_time'],
                substr($exam['venue'], 0, 15),
                substr($exam['subject_name'] ?? 'N/A', 0, 35),
                ucfirst($exam['attendance_status'] ?? 'N/A'),
                // Format time_in to show only time portion
                (!empty($exam['time_in']) && $exam['time_in'] != 'N/A') ? date('H:i:s', strtotime($exam['time_in'])) : 'N/A',
                // Format time_out to show only time portion
                (!empty($exam['time_out']) && $exam['time_out'] != 'N/A') ? date('H:i:s', strtotime($exam['time_out'])) : 'N/A',
                $exam['seat_number'] ?? 'N/A'
            );
        }
    } else {
        $output .= "No exam history found.\n";
    }
}

// Common footer for both roles
$output .= "\n\nEXPORT INFORMATION\n";
$output .= "Export Date: " . date('Y-m-d H:i:s') . "\n";
$output .= "Timezone: Asia/Kuala_Lumpur\n";

// Generate download
$filename = strtolower($userData['role']) . "_data_" . $userid . "_" . date('Y-m-d') . ".txt";
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Expires: 0');

echo $output;
mysqli_close($conn);

function getPunctualCount($conn) {
    $userId = mysqli_real_escape_string($conn, $_SESSION['userid']);
    
    $query = "SELECT COUNT(*) as punctual_count 
              FROM exam_invigilator ei
              JOIN exam e ON ei.exam_id = e.exam_id
              WHERE ei.invigilator_id = '$userId' 
              AND ei.attendance_status = 'present'
              AND ei.time_in <= e.start_time
              AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['punctual_count'];
    }
    
    return 0;
}

function getLateCount($conn) {
    $userId = mysqli_real_escape_string($conn, $_SESSION['userid']);
    
    $query = "SELECT COUNT(*) as late_count 
              FROM exam_invigilator ei
              JOIN exam e ON ei.exam_id = e.exam_id
              WHERE ei.invigilator_id = '$userId' 
              AND ei.attendance_status = 'late'
              AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['late_count'];
    }
    
    return 0;
}

function getAbsentCount($conn) {
    $userId = mysqli_real_escape_string($conn, $_SESSION['userid']);
    
    $query = "SELECT COUNT(*) as absent_count 
              FROM exam_invigilator ei
              JOIN exam e ON ei.exam_id = e.exam_id
              WHERE ei.invigilator_id = '$userId' 
              AND ei.attendance_status = 'absent'
              AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['absent_count'];
    }
    
    return 0;
}

function getTotalAssignedExams($conn) {
    $userId = mysqli_real_escape_string($conn, $_SESSION['userid']);
    
    $query = "SELECT COUNT(*) as total_exams 
              FROM exam_invigilator ei
              JOIN exam e ON ei.exam_id = e.exam_id
              WHERE ei.invigilator_id = '$userId' 
              AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['total_exams'];
    }
    
    return 0;
}
?>