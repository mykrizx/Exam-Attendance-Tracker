<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Set MySQL timezone to match PHP timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

// Check if required data is provided
if (!isset($_POST['exam_id']) || !isset($_POST['student_id']) || !isset($_POST['report'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    mysqli_close($conn);
    exit();
}

$examId = mysqli_real_escape_string($conn, $_POST['exam_id']);
$studentId = mysqli_real_escape_string($conn, $_POST['student_id']);
$report = mysqli_real_escape_string($conn, $_POST['report']);

// Check if the attendance table exists
$tableName = "exam_attendance_" . $examId;
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
if (!$tableCheck || mysqli_num_rows($tableCheck) == 0) {
    echo json_encode(['success' => false, 'message' => 'Exam attendance table not found']);
    mysqli_close($conn);
    exit();
}

// Get existing remarks (if any)
$existingRemarks = '';
$getRemarksQuery = "SELECT remarks FROM $tableName WHERE student_id = '$studentId'";
$remarksResult = mysqli_query($conn, $getRemarksQuery);
if ($remarksResult && mysqli_num_rows($remarksResult) > 0) {
    $row = mysqli_fetch_assoc($remarksResult);
    $existingRemarks = $row['remarks'] ? $row['remarks'] . "\n\n" : '';
}

// Simplified report format - just the content without duplicate info
$formattedReport = $report;

// Update the remarks field
$newRemarks = $existingRemarks . $formattedReport;
$updateQuery = "UPDATE $tableName SET remarks = '" . mysqli_real_escape_string($conn, $newRemarks) . "' WHERE student_id = '$studentId'";

if (mysqli_query($conn, $updateQuery)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?>