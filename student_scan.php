<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Suppress warnings for cleaner JSON output
header('Content-Type: application/json');
error_reporting(0);

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management";

$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Set MySQL timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

// Get QR scan data
$examId = isset($_GET['exam_id']) ? mysqli_real_escape_string($conn, $_GET['exam_id']) : '';
$token = isset($_GET['token']) ? $_GET['token'] : '';
$type = isset($_GET['type']) ? $_GET['type'] : '';
$timestamp = isset($_GET['timestamp']) ? intval($_GET['timestamp']) : 0;
$studentId = isset($_GET['student_id']) ? mysqli_real_escape_string($conn, $_GET['student_id']) : '';

// Validate required parameters
if (empty($examId) || empty($token) || $type !== 'student' || empty($studentId)) {
    die(json_encode(['success' => false, 'message' => 'Invalid QR code data']));
}

// Validate token (10-minute window)
$currentTime = time();
$tenMinuteSlot = floor($currentTime / 600);
$previousSlot = $tenMinuteSlot - 1; // Allow previous slot for grace period
$nextSlot = $tenMinuteSlot + 1; 

$validToken1 = hash('sha256', $examId . '_' . $tenMinuteSlot . '_student_attendance');
$validToken2 = hash('sha256', $examId . '_' . $previousSlot . '_student_attendance');
$validToken3 = hash('sha256', $examId . '_' . $nextSlot . '_student_attendance');

if (!in_array($token, [$validToken1, $validToken2, $validToken3])) {
    die(json_encode(['success' => false, 'message' => 'QR code has expired. Please refresh and try again.']));
}

// Get exam details
$examQuery = "SELECT e.*, s.subject_name 
              FROM exam e
              JOIN subject s ON e.subject_id = s.subject_id
              WHERE e.exam_id = '$examId'";
$examResult = mysqli_query($conn, $examQuery);
if (mysqli_num_rows($examResult) == 0) {
    die(json_encode(['success' => false, 'message' => 'Exam not found']));
}
$exam = mysqli_fetch_assoc($examResult);

// Check if attendance table exists
$tableName = "exam_attendance_" . $examId;
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
if (mysqli_num_rows($tableCheck) == 0) {
    die(json_encode(['success' => false, 'message' => 'Attendance table not found for this exam']));
}

// Get student record from attendance table
$attendanceQuery = "SELECT * FROM $tableName WHERE student_id = '$studentId'";
$attendanceResult = mysqli_query($conn, $attendanceQuery);

if (mysqli_num_rows($attendanceResult) == 0) {
    die(json_encode(['success' => false, 'message' => 'Student not registered for this exam']));
}

$attendance = mysqli_fetch_assoc($attendanceResult);
$currentDateTime = date('Y-m-d H:i:s');
$currentTime = date('H:i:s');
$examStartTime = strtotime($exam['exam_date'] . ' ' . $exam['start_time']);
$gracePeriodEnd = $examStartTime + (15 * 60); // 15 minutes grace period

// Determine status
$status = (time() <= $gracePeriodEnd) ? 'Present' : 'Late';

if (empty($attendance['time_in'])) {
    // First scan - record time_in
    $updateQuery = "UPDATE $tableName 
                   SET time_in = '$currentTime', 
                       attendance_status = '$status' 
                   WHERE student_id = '$studentId'";
    
    $action = 'sign_in';
} elseif (empty($attendance['time_out'])) {
    // Second scan - record time_out
    $updateQuery = "UPDATE $tableName 
                   SET time_out = '$currentTime' 
                   WHERE student_id = '$studentId'";
    $action = 'sign_out';
    $status = $attendance['attendance_status']; // Keep original status
} else {
    die(json_encode([
        'success' => false, 
        'message' => 'Attendance already completed for this exam',
        'student_name' => $attendance['student_name']
    ]));
}

// Execute the update
if (mysqli_query($conn, $updateQuery)) {
    // Get updated record
    $updatedRecord = mysqli_fetch_assoc(mysqli_query($conn, $attendanceQuery));
    
    echo json_encode([
        'success' => true,
        'message' => 'Attendance recorded successfully',
        'action' => $action,
        'time' => $currentTime,
        'status' => $status,
        'student_name' => $attendance['student_name'],
        'programme' => $attendance['programme_id'],
        'seat_number' => $attendance['seat_number'],
        'exam_title' => $exam['subject_id'] . ' - ' . $exam['subject_name']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating attendance: ' . mysqli_error($conn)
    ]);
}

mysqli_close($conn);
?>