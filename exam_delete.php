<?php
session_start();
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management"; 

$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get exam ID from URL
$exam_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$source = isset($_GET['source']) ? $_GET['source'] : 'adminDashboard';

if ($exam_id <= 0) {
    $redirect = $source . ".php?error=invalid_id";
    header("Location: $redirect");
    exit();
}

// Check if exam exists
$check_sql = "SELECT exam_id FROM exam WHERE exam_id = $exam_id";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) == 0) {
    $redirect = $source . ".php?error=exam_not_found";
    header("Location: $redirect");
    exit();
}

// Begin transaction for data integrity
mysqli_begin_transaction($conn);

try {
    // First, delete the corresponding attendance table (if it exists)
    $attendance_table = "exam_attendance_" . $exam_id;
    
    // Check if attendance table exists
    $table_check_sql = "SHOW TABLES LIKE '$attendance_table'";
    $table_result = mysqli_query($conn, $table_check_sql);
    
    if (mysqli_num_rows($table_result) > 0) {
        // Drop the attendance table
        $drop_table_sql = "DROP TABLE $attendance_table";
        if (!mysqli_query($conn, $drop_table_sql)) {
            throw new Exception("Error deleting attendance table: " . mysqli_error($conn));
        }
    }
    
    // Delete from exam_invigilator table (if exists)
    $delete_invigilators_sql = "DELETE FROM exam_invigilator WHERE exam_id = $exam_id";
    if (!mysqli_query($conn, $delete_invigilators_sql)) {
        throw new Exception("Error deleting invigilators: " . mysqli_error($conn));
    }
    
    // Finally, delete the exam record
    $delete_exam_sql = "DELETE FROM exam WHERE exam_id = $exam_id";
    if (!mysqli_query($conn, $delete_exam_sql)) {
        throw new Exception("Error deleting exam: " . mysqli_error($conn));
    }
    
    // If we reach here, all operations were successful
    mysqli_commit($conn);
    
    // Redirect with success message to the appropriate source page
    $redirect = $source . ".php?success=exam_deleted";
    header("Location: $redirect");
    exit();
    
} catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($conn);
    
    // Redirect with error message to the appropriate source page
    $redirect = $source . ".php?error=" . urlencode($e->getMessage());
    header("Location: $redirect");
    exit();
}

// Close connection
mysqli_close($conn);
?>