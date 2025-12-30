<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if user is logged in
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

// Verify user exists
$userid = mysqli_real_escape_string($conn, $_SESSION['userid']);
$query = "SELECT user_id FROM users WHERE user_id = '$userid' LIMIT 1";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    header("Location: login.php");
    exit();
}

// Process cancellation
if (isset($_GET['id'])) {
    $bookingId = intval($_GET['id']);
    
    // Verify booking belongs to user and is cancellable
    $checkQuery = "SELECT booking_id FROM tech_support_bookings 
                  WHERE booking_id = $bookingId 
                  AND user_id = '$userid'
                  AND status IN ('Pending', 'Confirmed')";
    $checkResult = mysqli_query($conn, $checkQuery);
    
    if (mysqli_num_rows($checkResult) > 0) {
        // Update status to cancelled
        $updateQuery = "UPDATE tech_support_bookings 
                       SET status = 'Cancelled', 
                           cancelled_at = NOW() 
                       WHERE booking_id = $bookingId";
        
        if (mysqli_query($conn, $updateQuery)) {
            header("Location: techSupport.php?cancel_success=1");
        } else {
            header("Location: techSupport.php?error=cancel_failed");
        }
    } else {
        header("Location: techSupport.php?error=invalid_booking");
    }
} else {
    header("Location: techSupport.php?error=no_id");
}

mysqli_close($conn);
exit();
?>