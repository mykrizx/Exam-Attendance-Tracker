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

// Get input
$programme_id = isset($_POST['programme_id']) ? mysqli_real_escape_string($conn, $_POST['programme_id']) : '';

if (empty($programme_id)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Missing required parameters');
}

// Query to get subjects
$query = "SELECT s.* FROM subject s
          JOIN programme_subject ps ON s.subject_id = ps.subject_id
          WHERE ps.programme_id = '$programme_id'
          ORDER BY s.subject_id";

$result = mysqli_query($conn, $query);

if (!$result) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Database query failed: ' . mysqli_error($conn));
}

// Format result as JSON
$subjects = [];
while ($row = mysqli_fetch_assoc($result)) {
    $subjects[] = $row;
}

header('Content-Type: application/json');
echo json_encode($subjects);

mysqli_close($conn);
?>