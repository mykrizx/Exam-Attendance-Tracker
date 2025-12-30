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

// Set MySQL timezone to match PHP timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

// Get inputs
$exam_date = isset($_POST['exam_date']) ? mysqli_real_escape_string($conn, $_POST['exam_date']) : '';
$start_time = isset($_POST['start_time']) ? mysqli_real_escape_string($conn, $_POST['start_time']) : '';
$end_time = isset($_POST['end_time']) ? mysqli_real_escape_string($conn, $_POST['end_time']) : '';

if (empty($exam_date) || empty($start_time) || empty($end_time)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Missing required parameters');
}

// Query to get available venues
$query = "SELECT v.* FROM venue v
          WHERE v.venue_id NOT IN (
            SELECT e.venue_id FROM exam e
            WHERE e.exam_date = '$exam_date'
            AND (
                (e.start_time <= '$end_time' AND e.end_time >= '$start_time')
                OR (
                    e.end_time > DATE_SUB('$start_time', INTERVAL 1 HOUR)
                )
            )
          )
          ORDER BY v.venue_name";

$result = mysqli_query($conn, $query);

if (!$result) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Database query failed: ' . mysqli_error($conn));
}

// Format result as JSON
$venues = [];
while ($row = mysqli_fetch_assoc($result)) {
    $venues[] = $row;
}

header('Content-Type: application/json');
echo json_encode($venues);

mysqli_close($conn);
?>