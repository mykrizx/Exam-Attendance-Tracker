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
$invigilatorId = isset($_GET['invigilator_id']) ? mysqli_real_escape_string($conn, $_GET['invigilator_id']) : '';

// Validate required parameters
if (empty($examId) || empty($token) || $type !== 'invigilator' || empty($invigilatorId)) {
    die(json_encode(['success' => false, 'message' => 'Invalid QR code data']));
}

// Validate token (check if it's still valid - within 10-minute window)
$currentTime = time();
$tenMinuteSlot = floor($currentTime / 600);
$previousSlot = $tenMinuteSlot - 1; // Allow previous slot for grace period

$validToken1 = hash('sha256', $examId . '_' . $tenMinuteSlot . '_invigilator_attendance');
$validToken2 = hash('sha256', $examId . '_' . $previousSlot . '_invigilator_attendance');

if ($token !== $validToken1 && $token !== $validToken2) {
    die(json_encode(['success' => false, 'message' => 'QR code has expired. Please refresh and try again.']));
}

// Get exam details
$examQuery = "SELECT * FROM exam WHERE exam_id = '$examId'";
$examResult = mysqli_query($conn, $examQuery);
if (mysqli_num_rows($examResult) == 0) {
    die(json_encode(['success' => false, 'message' => 'Exam not found']));
}
$exam = mysqli_fetch_assoc($examResult);

// Verify invigilator exists - use only existing columns
$invigilatorQuery = "SELECT * FROM users WHERE user_id = '$invigilatorId' AND role = 'invigilator'";
$invigilatorResult = mysqli_query($conn, $invigilatorQuery);
if (mysqli_num_rows($invigilatorResult) == 0) {
    die(json_encode(['success' => false, 'message' => 'Invalid invigilator ID']));
}
$invigilator = mysqli_fetch_assoc($invigilatorResult);

// Get invigilator name - try different possible field names that might exist
$invigilatorName = '';
if (isset($invigilator['name']) && !empty($invigilator['name'])) {
    $invigilatorName = $invigilator['name'];
} elseif (isset($invigilator['full_name']) && !empty($invigilator['full_name'])) {
    $invigilatorName = $invigilator['full_name'];
} elseif (isset($invigilator['first_name']) && !empty($invigilator['first_name'])) {
    $lastName = isset($invigilator['last_name']) ? ' ' . $invigilator['last_name'] : '';
    $invigilatorName = $invigilator['first_name'] . $lastName;
} elseif (isset($invigilator['user_name']) && !empty($invigilator['user_name'])) {
    $invigilatorName = $invigilator['user_name'];
} elseif (isset($invigilator['email']) && !empty($invigilator['email'])) {
    $invigilatorName = $invigilator['email'];
} else {
    $invigilatorName = 'Invigilator ' . $invigilatorId;
}

// Check if attendance record already exists
$checkQuery = "SELECT * FROM exam_invigilator WHERE exam_id = '$examId' AND invigilator_id = '$invigilatorId'";
$checkResult = mysqli_query($conn, $checkQuery);

$currentDateTime = date('Y-m-d H:i:s');
$currentTime = date('H:i:s');
$examStartTime = strtotime($exam['exam_date'] . ' ' . $exam['start_time']);
$graceTime = $examStartTime + (15 * 60); // 15 minutes grace period

if (mysqli_num_rows($checkResult) > 0) {
    // Update existing record
    $existingRecord = mysqli_fetch_assoc($checkResult);
    
    if (empty($existingRecord['time_in'])) {
        // First scan - record time_in
        $attendanceStatus = (time() <= $graceTime) ? 'present' : 'late';
        
        $updateQuery = "UPDATE exam_invigilator 
                       SET time_in = '$currentTime', 
                           attendance_status = '$attendanceStatus' 
                       WHERE exam_id = '$examId' AND invigilator_id = '$invigilatorId'";
        
        if (mysqli_query($conn, $updateQuery)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Sign-in recorded successfully',
                'action' => 'sign_in',
                'status' => $attendanceStatus,
                'time' => $currentTime,
                'invigilator_name' => $invigilatorName
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to record sign-in']);
        }
    } else if (empty($existingRecord['time_out'])) {
        // Second scan - record time_out
        $updateQuery = "UPDATE exam_invigilator 
                       SET time_out = '$currentTime' 
                       WHERE exam_id = '$examId' AND invigilator_id = '$invigilatorId'";
        
        if (mysqli_query($conn, $updateQuery)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Sign-out recorded successfully',
                'action' => 'sign_out',
                'time' => $currentTime,
                'invigilator_name' => $invigilatorName
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to record sign-out']);
        }
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Attendance already completed for this exam',
            'invigilator_name' => $invigilatorName
        ]);
    }
} else {
    // Create new attendance record
    $attendanceStatus = (time() <= $graceTime) ? 'present' : 'late';
    
    $insertQuery = "INSERT INTO exam_invigilator (exam_id, invigilator_id, attendance_status, time_in) 
                   VALUES ('$examId', '$invigilatorId', '$attendanceStatus', '$currentTime')";
    
    if (mysqli_query($conn, $insertQuery)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Sign-in recorded successfully',
            'action' => 'sign_in',
            'status' => $attendanceStatus,
            'time' => $currentTime,
            'invigilator_name' => $invigilatorName
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to record attendance']);
    }
}

mysqli_close($conn);
?>