<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Add this at the top with other requires
require __DIR__ . '/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management"; 

$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Include theme handler
require_once 'theme_handler.php';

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

// Get exam ID from URL
$exam_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($exam_id <= 0) {
    header("Location: examList.php");
    exit();
}

// Add this temporary route at the top of your script
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_upload'])) {
    header('Content-Type: application/json');
    try {
        if (!isset($_FILES['test_file'])) {
            throw new Exception('No file uploaded');
        }
        echo json_encode([
            'success' => true,
            'info' => [
                'name' => $_FILES['test_file']['name'],
                'type' => $_FILES['test_file']['type'],
                'size' => $_FILES['test_file']['size'],
                'tmp_name' => $_FILES['test_file']['tmp_name'],
                'error' => $_FILES['test_file']['error']
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// Handle active tab persistence
$active_tab = 'students'; // Default
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['active_tab'])) {
    $_SESSION['active_attendance_tab'] = $_POST['active_tab'];
}
if (isset($_SESSION['active_attendance_tab'])) {
    $active_tab = $_SESSION['active_attendance_tab'];
    unset($_SESSION['active_attendance_tab']);
}

// Handle AJAX requests for attendance updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'update_student_attendance') {
        $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $current_time = date('H:i:s');
        
        // Get exam date and start_time
        $exam_time_sql = "SELECT exam_date, start_time FROM exam WHERE exam_id = $exam_id";
        $exam_time_result = mysqli_query($conn, $exam_time_sql);
        
        if (!$exam_time_result || mysqli_num_rows($exam_time_result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Exam not found']);
            exit();
        }
        
        $exam_time_row = mysqli_fetch_assoc($exam_time_result);
        $exam_start_datetime = $exam_time_row['exam_date'] . ' ' . $exam_time_row['start_time'];
        $exam_start = strtotime($exam_start_datetime);
        $current_datetime = strtotime(date('Y-m-d') . ' ' . $current_time);
        
        // Calculate if student is late
        $minutes_late = ($current_datetime - $exam_start) / 60;
        
        if ($status === 'present') {
            $status = ($minutes_late > 15) ? 'late' : 'present';
        }
        
        // Handle different status cases
        if ($status === 'pending') {
            $stmt = $conn->prepare("UPDATE exam_attendance_$exam_id SET attendance_status = NULL, time_in = NULL, time_out = NULL WHERE student_id = ?");
            $stmt->bind_param("s", $student_id);
        } 
        elseif ($status === 'barred') {
            $stmt = $conn->prepare("UPDATE exam_attendance_$exam_id SET attendance_status = ?, time_in = NULL, time_out = NULL WHERE student_id = ?");
            $stmt->bind_param("ss", $status, $student_id);
        } 
        elseif ($status === 'present' || $status === 'late') {
            $stmt = $conn->prepare("UPDATE exam_attendance_$exam_id SET attendance_status = ?, time_in = ? WHERE student_id = ?");
            $stmt->bind_param("sss", $status, $current_time, $student_id);
        } 
        elseif ($status === 'absent_mc') {
            try {
                // Validate upload
                if (!isset($_FILES['mc_file']) || $_FILES['mc_file']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('File upload failed with error code: ' . ($_FILES['mc_file']['error'] ?? 'UNKNOWN'));
                }

                // File validation
                $allowed_types = [
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png'
                ];
                
                $file_info = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($file_info, $_FILES['mc_file']['tmp_name']);
                finfo_close($file_info);

                if (!array_key_exists($mime_type, $allowed_types)) {
                    throw new Exception('Invalid file type. Only PDF, JPG, and PNG are allowed.');
                }

                // Size validation (5MB max)
                if ($_FILES['mc_file']['size'] > 5242880) {
                    throw new Exception('File size exceeds 5MB limit.');
                }

                // Prepare upload directory
                $upload_dir = 'uploads/mc/';
                if (!file_exists($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        throw new Exception('Failed to create upload directory.');
                    }
                }

                // Generate safe filename
                $extension = $allowed_types[$mime_type];
                $filename = sprintf('%d_%s_%s.%s',
                    $exam_id,
                    $student_id,
                    bin2hex(random_bytes(8)),
                    $extension
                );
                $target_path = $upload_dir . $filename;

                // Move the file
                if (!move_uploaded_file($_FILES['mc_file']['tmp_name'], $target_path)) {
                    throw new Exception('Failed to move uploaded file.');
                }

                // Update database 
                $stmt = $conn->prepare("UPDATE exam_attendance_$exam_id SET 
                                        attendance_status = 'absent_mc', 
                                        mc_path = ?,
                                        time_in = NULL, 
                                        time_out = NULL 
                                        WHERE student_id = ?");
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $conn->error);
                }
                
                $stmt->bind_param("ss", $target_path, $student_id);
                
                if (!$stmt->execute()) {
                    throw new Exception('Database update failed: ' . $stmt->error);
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'MC uploaded successfully',
                    'file_path' => $target_path
                ]);
                
                exit();

            } catch (Exception $e) {
                // Ensure no output has been sent before this
                if (headers_sent()) {
                    error_log('MC Upload Error after headers sent: ' . $e->getMessage());
                }
                
                echo json_encode([
                    'success' => false,
                    'message' => $e->getMessage()
                ]);
                exit();
            }
        } else { // Regular absent case
            $stmt = $conn->prepare("UPDATE exam_attendance_$exam_id SET attendance_status = ?, time_in = NULL, time_out = NULL WHERE student_id = ?");
            $stmt->bind_param("ss", $status, $student_id);
        }
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'Student attendance updated successfully',
                'active_tab' => $_POST['active_tab'] ?? 'students'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update student attendance: ' . $conn->error]);
        }
        exit();
    }
    
    if ($_POST['action'] === 'update_invigilator_attendance') {
        $invigilator_id = mysqli_real_escape_string($conn, $_POST['invigilator_id']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $current_time = date('H:i:s');
        
        // Get exam date and start_time
        $exam_time_sql = "SELECT exam_date, start_time FROM exam WHERE exam_id = $exam_id";
        $exam_time_result = mysqli_query($conn, $exam_time_sql);
        
        if (!$exam_time_result || mysqli_num_rows($exam_time_result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Exam not found']);
            exit();
        }
        
        $exam_time_row = mysqli_fetch_assoc($exam_time_result);
        $exam_start_datetime = $exam_time_row['exam_date'] . ' ' . $exam_time_row['start_time'];
        $exam_start = strtotime($exam_start_datetime);
        $current_datetime = strtotime(date('Y-m-d') . ' ' . $current_time);
        
        // Calculate if invigilator is late
        $minutes_late = ($current_datetime - $exam_start) / 60;
        
        if ($status === 'present') {
            $status = ($minutes_late > 15) ? 'late' : 'present';
        }
        
        // Handle MC upload for invigilators
        if ($status === 'absent_mc') {
            try {
                // Validate upload
                if (!isset($_FILES['mc_file']) || $_FILES['mc_file']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('File upload failed with error code: ' . ($_FILES['mc_file']['error'] ?? 'UNKNOWN'));
                }

                // File validation
                $allowed_types = [
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png'
                ];
                
                $file_info = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($file_info, $_FILES['mc_file']['tmp_name']);
                finfo_close($file_info);

                if (!array_key_exists($mime_type, $allowed_types)) {
                    throw new Exception('Invalid file type. Only PDF, JPG, and PNG are allowed.');
                }

                // Size validation (5MB max)
                if ($_FILES['mc_file']['size'] > 5242880) {
                    throw new Exception('File size exceeds 5MB limit.');
                }

                // Prepare upload directory
                $upload_dir = 'uploads/mc/';
                if (!file_exists($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        throw new Exception('Failed to create upload directory.');
                    }
                }

                // Generate safe filename
                $extension = $allowed_types[$mime_type];
                $filename = sprintf('invigilator_%d_%d_%s.%s',
                    $exam_id,
                    $invigilator_id,
                    bin2hex(random_bytes(8)),
                    $extension
                );
                $target_path = $upload_dir . $filename;

                // Move the file
                if (!move_uploaded_file($_FILES['mc_file']['tmp_name'], $target_path)) {
                    throw new Exception('Failed to move uploaded file.');
                }

                // Update database
                $stmt = $conn->prepare("UPDATE exam_invigilator SET 
                                        attendance_status = 'absent_mc', 
                                        mc_path = ?,
                                        time_in = NULL, 
                                        time_out = NULL 
                                        WHERE exam_id = ? AND invigilator_id = ?");
                $stmt->bind_param("sii", $target_path, $exam_id, $invigilator_id);
                
                if (!$stmt->execute()) {
                    throw new Exception('Database update failed: ' . $conn->error);
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'MC uploaded successfully',
                    'file_path' => $target_path
                ]);
                exit();

            } catch (Exception $e) {
                echo json_encode([
                    'success' => false,
                    'message' => $e->getMessage()
                ]);
                exit();
            }
        }
        // End of MC upload handling
        
        if ($status === 'present' || $status === 'late') {
            $stmt = $conn->prepare("UPDATE exam_invigilator SET attendance_status = ?, time_in = ? WHERE exam_id = ? AND invigilator_id = ?");
            $stmt->bind_param("ssii", $status, $current_time, $exam_id, $invigilator_id);
        } else {
            $stmt = $conn->prepare("UPDATE exam_invigilator SET attendance_status = ?, time_in = NULL, time_out = NULL WHERE exam_id = ? AND invigilator_id = ?");
            $stmt->bind_param("sii", $status, $exam_id, $invigilator_id);
        }
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'Invigilator attendance updated successfully',
                'active_tab' => $_POST['active_tab'] ?? 'invigilators'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update invigilator attendance: ' . $conn->error]);
        }
        exit();
    }
    
    if ($_POST['action'] === 'mark_student_exit') {
        $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
        $current_time = date('H:i:s');
        
        $stmt = $conn->prepare("UPDATE exam_attendance_$exam_id SET time_out = ? WHERE student_id = ? AND (attendance_status = 'present' OR attendance_status = 'late')");
        $stmt->bind_param("ss", $current_time, $student_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'Student exit time recorded',
                'active_tab' => $_POST['active_tab'] ?? 'students'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to record exit time']);
        }
        exit();
    }
    
    if ($_POST['action'] === 'mark_invigilator_exit') {
        $invigilator_id = mysqli_real_escape_string($conn, $_POST['invigilator_id']);
        $current_time = date('H:i:s');
        
        $stmt = $conn->prepare("UPDATE exam_invigilator SET time_out = ? WHERE exam_id = ? AND invigilator_id = ? AND (attendance_status = 'present' OR attendance_status = 'late')");
        $stmt->bind_param("sii", $current_time, $exam_id, $invigilator_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'Invigilator exit time recorded',
                'active_tab' => $_POST['active_tab'] ?? 'invigilators'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to record exit time']);
        }
        exit();
    }
    
    if ($_POST['action'] === 'reset_student_attendance') {
        $stmt = $conn->prepare("UPDATE exam_attendance_$exam_id SET attendance_status = 'pending', time_in = NULL, time_out = NULL");
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'All student attendance records have been reset',
                'active_tab' => $_POST['active_tab'] ?? 'students'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reset student attendance records']);
        }
        exit();
    }
    
    if ($_POST['action'] === 'reset_invigilator_attendance') {
        $stmt = $conn->prepare("UPDATE exam_invigilator SET attendance_status = 'pending', time_in = NULL, time_out = NULL WHERE exam_id = ?");
        $stmt->bind_param("i", $exam_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'All invigilator attendance records have been reset',
                'active_tab' => $_POST['active_tab'] ?? 'invigilators'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reset invigilator attendance records']);
        }
        exit();
    }

    if ($_POST['action'] === 'import_attendance') {
        header('Content-Type: application/json');
        
        try {
            if (!isset($_FILES['attendance_file'])) {
                throw new Exception('No file uploaded');
            }

            // File validation
            $file = $_FILES['attendance_file'];
            $fileInfo = pathinfo($file['name']);

            if ($fileInfo['extension'] !== 'xlsm') {
                throw new Exception('Only .xlsm files are allowed');
            }

            // Load the Excel file
            $spreadsheet = IOFactory::load($file['tmp_name']);
            $worksheet = $spreadsheet->getActiveSheet();
            $highestRow = $worksheet->getHighestRow();

            // Prepare SQL statement
            $stmt = $conn->prepare("
                INSERT INTO exam_attendance_$exam_id 
                (student_id, student_name, time_in, time_out) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    time_in = VALUES(time_in),
                    time_out = VALUES(time_out)
            ");

            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }

            // Start transaction
            mysqli_begin_transaction($conn);

            $importedRows = 0;
            $updatedRows = 0;
            $skippedRows = 0;
            $errors = [];

            // Start from row 2 (assuming row 1 has headers)
            for ($row = 2; $row <= $highestRow; $row++) {
                try {
                    $student_id = $worksheet->getCell('A' . $row)->getValue();
                    $student_name = $worksheet->getCell('B' . $row)->getValue();
                    $time_in = $worksheet->getCell('C' . $row)->getValue();
                    $time_out = $worksheet->getCell('D' . $row)->getValue();

                    // Skip empty rows
                    if (empty($student_id) && empty($student_name) && empty($time_in) && empty($time_out)) {
                        continue;
                    }

                    // Validate required fields
                    if (empty($student_id)) {
                        $skippedRows++;
                        $errors[] = "Row $row: Student ID is required";
                        continue;
                    }

                    // Convert Excel time values if needed
                    if (is_float($time_in)) {
                        $time_in = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($time_in)->format('H:i:s');
                    }
                    
                    if (is_float($time_out)) {
                        $time_out = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($time_out)->format('H:i:s');
                    }

                    // Bind parameters
                    $stmt->bind_param("ssss", $student_id, $student_name, $time_in, $time_out);

                    // Execute the query
                    if ($stmt->execute()) {
                        if ($stmt->affected_rows == 1) {
                            $importedRows++;
                        } elseif ($stmt->affected_rows == 2) {
                            $updatedRows++;
                        }
                    } else {
                        $skippedRows++;
                        $errors[] = "Row $row: " . $stmt->error;
                    }
                    
                } catch (Exception $e) {
                    $skippedRows++;
                    $errors[] = "Row $row: " . $e->getMessage();
                    continue;
                }
            }

            // Commit transaction
            mysqli_commit($conn);

            echo json_encode([
                'success' => true,
                'message' => 'Import completed successfully',
                'imported' => $importedRows,
                'updated' => $updatedRows,
                'skipped' => $skippedRows,
                'errors' => $errors
            ]);
            exit();

        } catch (Exception $e) {
            if (isset($conn)) {
                mysqli_rollback($conn);
            }
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit();
        }
    }
}

// Fetch exam details
$exam_sql = "SELECT e.*, s.subject_name, p.programme_name 
             FROM exam e 
             LEFT JOIN subject s ON e.subject_id = s.subject_id 
             LEFT JOIN programme p ON e.programme_id = p.programme_id 
             WHERE e.exam_id = $exam_id";
$exam_result = mysqli_query($conn, $exam_sql);
$exam = mysqli_fetch_assoc($exam_result);

if (!$exam) {
    header("Location: examList.php");
    exit();
}

// Fetch students
$students_sql = "SELECT student_id, student_name, programme_id, intake, seat_number, 
                        attendance_status, time_in, time_out
                 FROM exam_attendance_$exam_id 
                 ORDER BY seat_number";
$students_result = mysqli_query($conn, $students_sql);

// Fetch invigilators
$invigilators_sql = "SELECT ei.*, u.full_name as invigilator_name, u.email, u.phone,
                            ei.attendance_status, ei.time_in, ei.time_out
                     FROM exam_invigilator ei 
                     JOIN users u ON ei.invigilator_id = u.user_id 
                     WHERE ei.exam_id = $exam_id";
$invigilators_result = mysqli_query($conn, $invigilators_sql);

// Helper functions
function formatTime($time) {
    if ($time && $time != '00:00:00') {
        return date('H:i', strtotime($time));
    }
    return '-';
}

function getStatusClass($status) {
    switch ($status) {
        case 'present': return 'status-present';
        case 'absent': return 'status-absent';
        case 'absent_mc': return 'status-absent-mc';
        case 'late': return 'status-late';
        case 'barred': return 'status-barred';
        default: return 'status-pending';
    }
}

function getStatusText($status) {
    switch ($status) {
        case 'present': return 'Present';
        case 'absent': return 'Absent';
        case 'absent_mc': return 'Absent(MC)';
        case 'late': return 'Late';
        case 'barred': return 'Barred';
        default: return 'Not Marked';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Attendance - <?php echo $exam['subject_id']; ?></title>
    <?php applyTheme($conn, $userid); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            font-size: var(--base-font-size);
            line-height: 1.6;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 20px;
            background-color: var(--header-bg);
            box-shadow: var(--box-shadow);
        }
        .logo-container {
            width: 25%; 
        }
        .logo-container img {
            width: 140px; 
            height: auto; 
            max-height: 80px; 
        }
        nav.main-nav {
            width: 50%; 
            display: flex;
            justify-content: center; 
            gap: 40px; 
        }
        nav.main-nav a {
            color: var(--text-color);
            padding: 12px 14px;
            display: block;
            text-align: center;
            text-decoration: none;
            font-weight: 500;
            position: relative;
            transition: all 0.3s ease;
            border-radius: 25px; 
            margin: 0 5px; 
        }
        nav.main-nav a:hover {
            transform: scale(1.05);
            color: var(--nav-hover-text);
            background-color: rgba(var(--container-bg-rgb), 0.7); 
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px); 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        header a { 
            color: var(--text-color);
            padding: 12px 14px;
            display: block;
            text-align: center;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        header a:hover {
            transform: scale(1.1);
        }
        .user-actions {
            width: 25%; 
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 15px;
        }
        .profile-icon, .settings-icon, .nofitication-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }
        .settings-icon, .nofitication-icon {
            width: 20px;
            height: 20px;
        }
        .profile-icon:hover, .settings-icon:hover, .nofitication-icon:hover {
            transform: scale(1.1);
        }
        main {
            flex-grow: 1;
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        .main-container {
            background-color: var(--container-bg);
            padding: 30px;
            border-radius: 15px;
            box-shadow: var(--box-shadow);
            width: 100%;
            backdrop-filter: blur(5px);
            border: 1px solid var(--border-color);
        }
        .breadcrumb {
            margin-bottom: 20px;
        }
        .breadcrumb a {
            color: var(--nav-hover-text);
            text-decoration: none;
        }
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        .exam-header {
            text-align: center;
            padding: 20px 0;
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 30px;
        }
        .exam-title {
            font-size: var(--h1-font-size);
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }
        .exam-subtitle {
            color: var(--secondary-text);
            font-size: var(--h3-font-size);
        }
        .attendance-tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
        }
        .tab-button {
            padding: 12px 24px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: var(--base-font-size);
            font-weight: 500;
            color: var(--secondary-text);
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        .tab-button.active {
            color: var(--nav-hover-text);
            border-bottom-color: var(--nav-hover-text);
        }
        .tab-button:hover {
            color: #fbd8bfff
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .attendance-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: var(--small-font-size);
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-success {
            background-color: var(--success-bg);
            color: var(--success-color);
        }
        .btn-success:hover {
            background-color: var(--success-color);
            color: var(--success-bg);
        }
        .btn-warning {
            background-color: var(--orange-bg);
            color: var(--orange-color);
        }
        .btn-warning:hover {
            background-color: var(--orange-hover);
            color: var(--orange-bg);
        }
        .btn-danger {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        .btn-danger:hover {
            background-color: var(--danger-color);
            color: var(--danger-bg);
        }
        .btn-primary {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        .btn-primary:hover {
            background-color: var(--info-color);
            color: var(--info-bg);
        }
        .btn-secondary {
            background-color: var(--secondary-bg);
            color: var(--secondary-text);
        }
        .btn-secondary:hover {
            background-color: var(--secondary-text);
            color: var(--bg-color);
        }
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        .btn-sm {
            padding: 4px 8px;
            font-size: var(--small-font-size);
            margin: 2px;
        }
        .btn-info {
            background-color: var(--info-bg);
            color: var(--info-color);
            border: none;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: var(--container-bg);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
        }
        th {
            background-color: var(--header-bg);
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: var(--text-color);
            text-transform: uppercase;
            font-size: var(--small-font-size);
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border-color);
        }
        td {
            padding: 12px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-color);
        }
        tr:hover {
            background-color: var(--hover-bg);
        }
        .status-present { 
            background-color: var(--alert-bg); 
            color: var(--alert-color); 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: var(--small-font-size); 
        }
        .status-absent { 
            background-color: var(--danger-bg); 
            color: var(--danger-color); 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: var(--small-font-size); 
        }
        .status-late { 
            background-color: var(--warning-bg); 
            color: var(--warning-color); 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: var(--small-font-size); 
        }
        .status-barred { 
            background-color: var(--barred-bg); 
            color: var(--barred-color); 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: var(--small-font-size); 
        }
        .status-pending { 
            background-color: var(--secondary-bg); 
            color: var(--text-color); 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: var(--small-font-size); 
        }
        .status-absent-mc { 
            background-color: var(--orange-bg); 
            color: var(--orange-color); 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: var(--small-font-size); 
        }
        .attendance-actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .time-cell {
            font-family: monospace;
            font-size: var(--small-font-size);
        }
        .alert {
            padding: 10px 15px;
            margin-bottom: 15px;
            border-radius: 4px;
            display: none;
        }
        .alert-success {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }
        .alert-error {
            background-color: var(--danger-bg);
            color: var(--danger-color);
            border: 1px solid var(--border-color);
        }
        .search-box {
            margin-bottom: 15px;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: var(--small-font-size);
            width: 300px;
            background-color: var(--input-bg);
            color: var(--text-color);
        }
        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            z-index: 1000;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: var(--container-bg);
            padding: 25px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: var(--box-shadow);
        }
        .modal-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        .modal {
            z-index: 9999;
        }
        @media (max-width: 768px) {
            .main-container {
                padding: 20px;
                margin: 10px;
            }
            .attendance-controls {
                flex-direction: column;
            }
            .attendance-actions {
                flex-direction: column;
            }
            .btn {
                width: 100%;
                margin-bottom: 5px;
            }
            .search-box {
                width: 100%;
            }
        }
    </style>
</head>
<body <?php echo getThemeAttribute($conn, $userid); ?>>
    <header>
        <div class="logo-container"><img src="logo.png" alt="Logo"></div>
        <nav class="main-nav">
            <a href="adminDashboard.php">Admin Dashboard</a>
            <a href="examList.php">Exam List</a>
            <a href="planForExam.php">Plan for Examination</a>
            <a href="techSupportReq.php">Support Request</a>
        </nav>
        <div class="user-actions">
            <a href="nofitications.php">
                <img src="https://cdn-icons-png.flaticon.com/512/3119/3119338.png" alt="Nofitications" class="nofitication-icon">
            </a>
            <a href="settings.php">
                <img src="https://cdn-icons-png.flaticon.com/512/563/563541.png" alt="Settings" class="settings-icon">
            </a>
            <a href="profile.php">
                <img src="https://static.vecteezy.com/system/resources/thumbnails/020/911/737/small_2x/user-profile-icon-profile-avatar-user-icon-male-icon-face-icon-profile-icon-free-png.png" 
                 alt="Profile Picture" class="profile-icon">
            </a>
        </div>
    </header>

    <main>
        <div class="main-container">
            <div class="breadcrumb">
                <a href="adminDashboard.php">Admin Dashboard</a> > 
                <a href="examList.php">Exam List</a> > 
                <a href="examDetails.php?id=<?php echo $exam_id; ?>">Exam Details</a> > 
                Attendance Management
            </div>

            <div class="exam-header">
                <h1 class="exam-title">Attendance Management</h1>
                <p class="exam-subtitle"><?php echo $exam['subject_id']; ?> <?php echo $exam['subject_name']; ?> - <?php echo date('d M Y', strtotime($exam['exam_date'])); ?></p>
            </div>

            <div class="alert alert-success" id="success-alert"></div>
            <div class="alert alert-error" id="error-alert"></div>

            <div class="attendance-tabs">
                <button class="tab-button <?php echo $active_tab === 'students' ? 'active' : ''; ?>" onclick="switchTab('students')">Students</button>
                <button class="tab-button <?php echo $active_tab === 'invigilators' ? 'active' : ''; ?>" onclick="switchTab('invigilators')">Invigilators</button>
            </div>

            <!-- Students Tab -->
            <div class="tab-content <?php echo $active_tab === 'students' ? 'active' : ''; ?>" id="students-tab">
                <div class="attendance-controls">
                    <button class="btn btn-warning" onclick="showImportModal()">Import Attendance</button>
                    <button class="btn btn-success" onclick="markAllPresent('students')">Mark All Present</button>
                    <button class="btn btn-danger" onclick="markAllAbsent('students')">Mark All Absent</button>
                    <button class="btn btn-secondary" onclick="resetAttendance('students')">Reset All</button>
                    <a href="examDetails.php?id=<?php echo $exam_id; ?>" class="btn btn-primary">Back to Details</a>
                </div>
                
                <input type="text" class="search-box" placeholder="Search students..." onkeyup="searchTable('students-table', this.value)">
                
                <table id="students-table">
                    <thead>
                        <tr>
                            <th>Seat</th>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Programme</th>
                            <th>Status</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = mysqli_fetch_assoc($students_result)): ?>
                        <tr data-student-id="<?php echo htmlspecialchars($student['student_id']); ?>">
                            <td><?php echo htmlspecialchars($student['seat_number']); ?></td>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['programme_id']); ?></td>
                            <td>
                                <span class="<?php echo getStatusClass($student['attendance_status']); ?>">
                                    <?php echo getStatusText($student['attendance_status']); ?>
                                </span>
                            </td>
                            <td class="time-cell"><?php echo formatTime($student['time_in']); ?></td>
                            <td class="time-cell"><?php echo formatTime($student['time_out']); ?></td>
                            <td>
                                <div class="attendance-actions">
                                    <?php if ($student['attendance_status'] === 'barred'): ?>
                                        <!-- Only show Unbarred for barred students -->
                                        <button class="btn btn-secondary btn-sm" 
                                                onclick="updateAttendance('student', '<?php echo $student['student_id']; ?>', 'pending')">
                                            Unbarred
                                        </button>
                                    <?php elseif ($student['attendance_status'] === 'present' || $student['attendance_status'] === 'late'): ?>
                                        <!-- Only show Mark Exit for present/late students -->
                                        <?php if (!$student['time_out']): ?>
                                            <button class="btn btn-secondary btn-sm" 
                                                    onclick="markExit('student', '<?php echo $student['student_id']; ?>')">
                                                Mark Exit
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <!-- Show all actions for unmarked/absent students -->
                                        <button class="btn btn-success btn-sm" 
                                                onclick="updateAttendance('student', '<?php echo $student['student_id']; ?>', 'present')">
                                            Sign In
                                        </button>
                                        <button class="btn btn-danger btn-sm" 
                                                onclick="updateAttendance('student', '<?php echo $student['student_id']; ?>', 'absent')">
                                            Absent
                                        </button>
                                        <button class="btn btn-warning btn-sm" 
                                                onclick="showMcUpload('student', '<?php echo $student['student_id']; ?>')">
                                            Absent(MC)
                                        </button>
                                        <button class="btn btn-secondary btn-sm" 
                                                onclick="updateAttendance('student', '<?php echo $student['student_id']; ?>', 'barred')">
                                            Barred
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Invigilators Tab -->
            <div class="tab-content <?php echo $active_tab === 'invigilators' ? 'active' : ''; ?>" id="invigilators-tab">
                <div class="attendance-controls">
                    <button class="btn btn-warning" onclick="showImportModal()">Import Attendance</button>
                    <button class="btn btn-success" onclick="markAllPresent('students')">Mark All Present</button>
                    <button class="btn btn-danger" onclick="markAllAbsent('students')">Mark All Absent</button>
                    <button class="btn btn-secondary" onclick="resetAttendance('students')">Reset All</button>
                    <a href="examDetails.php?id=<?php echo $exam_id; ?>" class="btn btn-primary">Back to Details</a>
                </div>
                
                <input type="text" class="search-box" placeholder="Search invigilators..." onkeyup="searchTable('invigilators-table', this.value)">
                
                <table id="invigilators-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($invigilator = mysqli_fetch_assoc($invigilators_result)): ?>
                        <tr data-invigilator-id="<?php echo htmlspecialchars($invigilator['invigilator_id']); ?>">
                            <td><?php echo htmlspecialchars($invigilator['invigilator_name']); ?></td>
                            <td><?php echo htmlspecialchars($invigilator['email']); ?></td>
                            <td><?php echo htmlspecialchars($invigilator['phone']); ?></td>
                            <td>
                                <span class="<?php echo getStatusClass($invigilator['attendance_status']); ?>">
                                    <?php echo getStatusText($invigilator['attendance_status']); ?>
                                </span>
                            </td>
                            <td class="time-cell"><?php echo formatTime($invigilator['time_in']); ?></td>
                            <td class="time-cell"><?php echo formatTime($invigilator['time_out']); ?></td>
                            <td>
                                <div class="attendance-actions">
                                    <?php if ($invigilator['attendance_status'] === 'present' || $invigilator['attendance_status'] === 'late'): ?>
                                        <!-- Only show Mark Exit for present/late invigilators if not already exited -->
                                        <?php if (!$invigilator['time_out']): ?>
                                            <button class="btn btn-secondary btn-sm" 
                                                    onclick="markExit('invigilator', '<?php echo $invigilator['invigilator_id']; ?>')">
                                                Mark Exit
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <!-- Show Sign In and Absent buttons for other statuses -->
                                        <button class="btn btn-success btn-sm" 
                                                onclick="updateAttendance('invigilator', '<?php echo $invigilator['invigilator_id']; ?>', 'present')">
                                            Sign In
                                        </button>
                                        <button class="btn btn-danger btn-sm" 
                                                onclick="updateAttendance('invigilator', '<?php echo $invigilator['invigilator_id']; ?>', 'absent')">
                                            Absent
                                        </button>
                                        <button class="btn btn-warning btn-sm" 
                                                onclick="showMcUpload('invigilator', '<?php echo $invigilator['invigilator_id']; ?>')">
                                            Absent(MC)
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- MC Upload Modal -->
            <div id="mcModal" class="modal" style="display:none;">
                <div class="modal-content">
                    <h3>Upload Medical Certificate</h3>
                    <input type="file" id="mcFile" name="mc_file" accept=".pdf,.jpg,.png,.jpeg">
                    <input type="hidden" id="mcStudentId">
                    <div class="modal-actions">
                        <button onclick="uploadMc()" class="btn btn-success">Submit</button>
                        <button onclick="closeMcModal()" class="btn btn-danger">Cancel</button>
                    </div>
                </div>
            </div>

            <!-- Import Attendance Modal -->
            <div id="importModal" class="modal" style="display:none;">
                <div class="modal-content">
                    <h3>Import Attendance Data</h3>
                    <p>Select an Excel file (.xlsm) to import attendance records:</p>
                    <input type="file" id="importFile" name="attendance_file" accept=".xlsm">
                    <div class="modal-actions">
                        <button onclick="importAttendance()" class="btn btn-success">Import</button>
                        <button onclick="closeImportModal()" class="btn btn-danger">Cancel</button>
                    </div>
                    <div id="importStatus" style="margin-top: 15px;"></div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Store active tab when switching
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
            
            // Store the active tab in sessionStorage
            sessionStorage.setItem('activeAttendanceTab', tabName);
        }

        // Check for stored tab on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Restore active tab if one was stored
            const activeTab = sessionStorage.getItem('activeAttendanceTab') || '<?php echo $active_tab; ?>';
            if (activeTab) {
                // Hide all tabs first
                document.querySelectorAll('.tab-content').forEach(tab => {
                    tab.classList.remove('active');
                });
                document.querySelectorAll('.tab-button').forEach(btn => {
                    btn.classList.remove('active');
                });
                
                // Show the stored tab
                document.getElementById(activeTab + '-tab').classList.add('active');
                document.querySelector(`.tab-button[onclick="switchTab('${activeTab}')"]`).classList.add('active');
            }
            
            function updateThemeImages() {
                const theme = window.currentTheme || 'light';
                
                const logoImg = document.querySelector('.logo-container img');
                const notificationIcon = document.querySelector('.nofitication-icon');
                const settingsIcon = document.querySelector('.settings-icon');
                const profileIcon = document.querySelector('.profile-icon');
                
                if (theme === 'dark') {
                    if (logoImg) logoImg.src = 'logo-dark-theme.png';
                    if (notificationIcon) notificationIcon.src = 'nofi-icon.png';
                    if (settingsIcon) settingsIcon.src = 'settings-icon.png';
                    if (profileIcon) profileIcon.src = 'profile-icon.png';
                } else {
                    if (logoImg) logoImg.src = 'logo.png';
                    if (notificationIcon) notificationIcon.src = 'https://cdn-icons-png.flaticon.com/512/3119/3119338.png';
                    if (settingsIcon) settingsIcon.src = 'https://cdn-icons-png.flaticon.com/512/563/563541.png';
                    if (profileIcon) profileIcon.src = 'https://static.vecteezy.com/system/resources/thumbnails/020/911/737/small_2x/user-profile-icon-profile-avatar-user-icon-male-icon-face-icon-profile-icon-free-png.png';
                }
            }
            
            updateThemeImages();
        });

        function updateAttendance(type, id, status) {
            const activeTab = sessionStorage.getItem('activeAttendanceTab') || 'students';
            const action = type === 'student' ? 'update_student_attendance' : 'update_invigilator_attendance';
            const idField = type === 'student' ? 'student_id' : 'invigilator_id';
            
            const formData = new FormData();
            formData.append('action', action);
            formData.append(idField, id);
            formData.append('status', status);
            formData.append('active_tab', activeTab);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showAlert('error', data.message || 'An error occurred while updating attendance');
                }
            })
            .catch(error => {
                showAlert('error', 'Network error occurred');
            });
        }

        function markExit(type, id) {
            const activeTab = sessionStorage.getItem('activeAttendanceTab') || (type === 'student' ? 'students' : 'invigilators');
            const action = type === 'student' ? 'mark_student_exit' : 'mark_invigilator_exit';
            const idField = type === 'student' ? 'student_id' : 'invigilator_id';
            
            const formData = new FormData();
            formData.append('action', action);
            formData.append(idField, id);
            formData.append('active_tab', activeTab);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showAlert('error', data.message);
                }
            })
            .catch(error => {
                showAlert('error', 'An error occurred while marking exit time');
            });
        }

        function markAllPresent(type) {
            if (!confirm('Are you sure you want to mark all ' + type + ' as present?')) {
                return;
            }
            
            const activeTab = sessionStorage.getItem('activeAttendanceTab') || type;
            const tableId = type + '-table';
            const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
            
            rows.forEach((row, index) => {
                let id;
                
                if (type === 'students') {
                    id = row.getAttribute('data-student-id');
                    // Skip barred students
                    const statusCell = row.querySelector('td:nth-child(5)');
                    if (statusCell && statusCell.textContent.trim() === 'Barred') {
                        return;
                    }
                } else {
                    id = row.getAttribute('data-invigilator-id');
                }
                
                if (id) {
                    setTimeout(() => {
                        const formData = new FormData();
                        formData.append('action', type === 'students' ? 'update_student_attendance' : 'update_invigilator_attendance');
                        formData.append(type === 'students' ? 'student_id' : 'invigilator_id', id);
                        formData.append('status', 'present');
                        formData.append('active_tab', activeTab);
                        
                        fetch('', {
                            method: 'POST',
                            body: formData
                        });
                    }, index * 100);
                }
            });
            
            showAlert('success', 'Marking all ' + type + ' as present...');
            setTimeout(() => {
                location.reload();
            }, 1500);
        }

        function markAllAbsent(type) {
            if (!confirm('Are you sure you want to mark all ' + type + ' as absent?')) {
                return;
            }
            
            const activeTab = sessionStorage.getItem('activeAttendanceTab') || type;
            const tableId = type + '-table';
            const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
            
            rows.forEach((row, index) => {
                let id;
                
                if (type === 'students') {
                    id = row.getAttribute('data-student-id');
                } else {
                    id = row.getAttribute('data-invigilator-id');
                }
                
                if (id) {
                    setTimeout(() => {
                        const formData = new FormData();
                        formData.append('action', type === 'students' ? 'update_student_attendance' : 'update_invigilator_attendance');
                        formData.append(type === 'students' ? 'student_id' : 'invigilator_id', id);
                        formData.append('status', 'absent');
                        formData.append('active_tab', activeTab);
                        
                        fetch('', {
                            method: 'POST',
                            body: formData
                        });
                    }, index * 100);
                }
            });
            
            showAlert('success', 'Marking all ' + type + ' as absent...');
            setTimeout(() => {
                location.reload();
            }, 1500);
        }

        function resetAttendance(type) {
            if (!confirm('Are you sure you want to reset all ' + type + ' attendance records? This will clear all attendance status, time in, and time out data.')) {
                return;
            }
            
            const activeTab = sessionStorage.getItem('activeAttendanceTab') || type;
            const action = type === 'students' ? 'reset_student_attendance' : 'reset_invigilator_attendance';
            
            const formData = new FormData();
            formData.append('action', action);
            formData.append('active_tab', activeTab);
            
            const resetButton = event.target;
            const originalText = resetButton.textContent;
            resetButton.textContent = 'Resetting...';
            resetButton.disabled = true;
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showAlert('error', data.message);
                }
            })
            .catch(error => {
                showAlert('error', 'An error occurred while resetting attendance records');
            })
            .finally(() => {
                resetButton.textContent = originalText;
                resetButton.disabled = false;
            });
        }

        function searchTable(tableId, searchTerm) {
            const table = document.getElementById(tableId);
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < cells.length - 1; j++) { // Exclude actions column
                    if (cells[j].textContent.toLowerCase().includes(searchTerm.toLowerCase())) {
                        found = true;
                        break;
                    }
                }
                
                row.style.display = found ? '' : 'none';
            }
        }

        function showMcUpload(type, id) {
            document.getElementById('mcStudentId').value = id;
            document.getElementById('mcModal').dataset.type = type; // Store the type
            document.getElementById('mcModal').style.display = 'flex';
        }

        function closeMcModal() {
            document.getElementById('mcModal').style.display = 'none';
            document.getElementById('mcFile').value = ''; // Clear file input
        }

        function uploadMc() {
            const fileInput = document.getElementById('mcFile');
            const id = document.getElementById('mcStudentId').value;
            const type = document.getElementById('mcModal').dataset.type;
            
            if (!fileInput.files?.length) {
                showAlert('error', 'Please select a Medical Certificate file');
                return;
            }

            const formData = new FormData();
            formData.append('action', type === 'student' ? 'update_student_attendance' : 'update_invigilator_attendance');
            formData.append(type === 'student' ? 'student_id' : 'invigilator_id', id);
            formData.append('status', 'absent_mc');
            formData.append('mc_file', fileInput.files[0]);
            formData.append('active_tab', sessionStorage.getItem('activeAttendanceTab') || (type === 'student' ? 'students' : 'invigilators'));

            // Show loading state
            const submitBtn = document.querySelector('#mcModal .btn-success');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Uploading...';

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(text || 'Network response was not ok');
                    });
                }
                return response.json();
            })
            .then(data => {
                if (!data) {
                    throw new Error('No data returned from server');
                }
                if (data.success) {
                    showAlert('success', data.message);
                    closeMcModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    throw new Error(data.message || 'Unknown server error');
                }
            })
            .catch(error => {
                console.error('Upload error:', error);
                try {
                    // Try to parse as JSON if possible
                    const errorData = JSON.parse(error.message);
                    showAlert('error', errorData.message || error.message);
                } catch (e) {
                    showAlert('error', error.message || 'Failed to upload MC');
                }
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        }

        function showImportModal() {
            document.getElementById('importModal').style.display = 'flex';
        }

        function closeImportModal() {
            document.getElementById('importModal').style.display = 'none';
            document.getElementById('importFile').value = '';
            document.getElementById('importStatus').innerHTML = '';
        }

        function importAttendance() {
            const fileInput = document.getElementById('importFile');
            if (!fileInput.files?.length) {
                document.getElementById('importStatus').innerHTML = '<span style="color:red;">Please select a file to import</span>';
                return;
            }

            const formData = new FormData();
            formData.append('action', 'import_attendance');
            formData.append('attendance_file', fileInput.files[0]);
            formData.append('exam_id', <?php echo $exam_id; ?>);

            const importBtn = document.querySelector('#importModal .btn-success');
            const originalText = importBtn.textContent;
            importBtn.disabled = true;
            importBtn.textContent = 'Importing...';
            document.getElementById('importStatus').innerHTML = '<span>Processing file, please wait...</span>';

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('importStatus').innerHTML = 
                        `<span style="color:green;">Import successful! ${data.imported} records imported, ${data.updated} records updated.</span>`;
                    setTimeout(() => {
                        closeImportModal();
                        location.reload();
                    }, 2000);
                } else {
                    document.getElementById('importStatus').innerHTML = 
                        `<span style="color:red;">Import failed: ${data.message}</span>`;
                }
            })
            .catch(error => {
                document.getElementById('importStatus').innerHTML = 
                    `<span style="color:red;">Error: ${error.message}</span>`;
            })
            .finally(() => {
                importBtn.disabled = false;
                importBtn.textContent = originalText;
            });
        }

        function showAlert(type, message) {
            const alertElement = document.getElementById(type === 'success' ? 'success-alert' : 'error-alert');
            alertElement.textContent = message;
            alertElement.style.display = 'block';
            
            // Hide alert after 5 seconds
            setTimeout(() => {
                alertElement.style.display = 'none';
            }, 5000);
            
            // Hide other alert if showing
            const otherAlert = document.getElementById(type === 'success' ? 'error-alert' : 'success-alert');
            otherAlert.style.display = 'none';
        }

        // Auto-hide alerts on page load
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    alert.style.display = 'none';
                });
            }, 5000);
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>