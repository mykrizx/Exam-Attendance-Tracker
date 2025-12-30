<?php
session_start();
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Database connection failed: ' . mysqli_connect_error());
}

// Get inputs
$programme_id = isset($_POST['programme_id']) ? mysqli_real_escape_string($conn, $_POST['programme_id']) : '';
$intake = isset($_POST['intake']) ? mysqli_real_escape_string($conn, $_POST['intake']) : '';
$subject_id = isset($_POST['subject_id']) ? mysqli_real_escape_string($conn, $_POST['subject_id']) : '';

if (empty($programme_id) || empty($intake) || empty($subject_id)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Missing required parameters');
}

// Query to count students
$query = "SELECT COUNT(*) as count FROM student s
          JOIN student_subject ss ON s.student_id = ss.student_id
          JOIN users u ON s.student_id = u.user_id
          WHERE s.programme_id = '$programme_id'
          AND s.intake = '$intake'
          AND ss.subject_id = '$subject_id'";

$result = mysqli_query($conn, $query);

if (!$result) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Database query failed: ' . mysqli_error($conn));
}

$row = mysqli_fetch_assoc($result);
$count = $row['count'];

// Also return student list for preview
$query = "SELECT s.student_id, u.full_name as student_name 
          FROM student s
          JOIN student_subject ss ON s.student_id = ss.student_id
          JOIN users u ON s.student_id = u.user_id
          WHERE s.programme_id = '$programme_id'
          AND s.intake = '$intake'
          AND ss.subject_id = '$subject_id'
          ORDER BY s.student_id";

$result = mysqli_query($conn, $query);
$students = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $students[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode(['count' => $count, 'students' => $students]);

mysqli_close($conn);
?>