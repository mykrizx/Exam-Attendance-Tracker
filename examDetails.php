<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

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

// Fetch exam details with subject and programme names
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

// Fetch enrolled students with attendance status, time_in, and time_out
$students_sql = "SELECT student_id, student_name, programme_id, intake, seat_number, 
                        attendance_status, time_in, time_out, remarks, mc_path
                 FROM exam_attendance_$exam_id 
                 ORDER BY seat_number";
$students_result = mysqli_query($conn, $students_sql);

// Fetch invigilators with attendance status, time_in, and time_out
$invigilators_sql = "SELECT ei.*, u.full_name as invigilator_name, u.email, u.phone,
                            ei.attendance_status, ei.time_in, ei.time_out, ei.mc_path
                     FROM exam_invigilator ei 
                     JOIN users u ON ei.invigilator_id = u.user_id 
                     WHERE ei.exam_id = $exam_id";
$invigilators_result = mysqli_query($conn, $invigilators_sql);

// Calculate statistics
$total_students = mysqli_num_rows($students_result);

// Count present students
$present_students = 0;
$absent_students = 0;
$barred_students = 0;
$not_marked_students = 0;

mysqli_data_seek($students_result, 0); 
while ($student = mysqli_fetch_assoc($students_result)) {
    if ($student['attendance_status'] == 'present' || $student['attendance_status'] == 'late') {
        $present_students++;
    } elseif ($student['attendance_status'] == 'absent' || $student['attendance_status'] == 'absent_mc') {
        $absent_students++;
    } elseif ($student['attendance_status'] == 'barred') {
        $barred_students++;
    } else {
        $not_marked_students++;
    }
}

// Reset pointer to beginning for accurate counting
mysqli_data_seek($invigilators_result, 0);

$total_invigilators = 0;
$present_invigilators = 0;
$absent_invigilators = 0;
$late_invigilators = 0;
$absent_mc_invigilators = 0;
$not_marked_invigilators = 0;

while ($invigilator = mysqli_fetch_assoc($invigilators_result)) {
    $total_invigilators++;
    
    switch ($invigilator['attendance_status']) {
    case 'present':
    case 'late':             
        $present_invigilators++;
        break;
    case 'absent':
    case 'absent_mc':         
        $absent_invigilators++;
        break;
    default:
        $not_marked_invigilators++;
        break;
}
}

// Reset pointer again for display
mysqli_data_seek($invigilators_result, 0);

$today = date('Y-m-d');
$current_time = date('H:i:s');

function markUnmarkedAsAbsent($conn, $exam_id) {
    // First check if table exists
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'exam_attendance_$exam_id'");
    if (mysqli_num_rows($table_check) == 0) {
        return false;
    }
    
    // Mark students who are not already marked (NULL or empty) and not barred
    $update_sql = "UPDATE exam_attendance_$exam_id 
                   SET attendance_status = 'absent' 
                   WHERE (attendance_status IS NULL OR attendance_status = '')
                   AND student_id NOT IN (
                       SELECT student_id FROM exam_attendance_$exam_id 
                       WHERE attendance_status = 'barred'
                   )";
    return mysqli_query($conn, $update_sql);
}

function markUnmarkedInvigilatorsAsAbsent($conn, $exam_id) {
    // Check if exam exists
    $exam_check = mysqli_query($conn, "SELECT 1 FROM exam WHERE exam_id = $exam_id");
    if (mysqli_num_rows($exam_check) == 0) return false;
    
    $update_sql = "UPDATE exam_invigilator 
                   SET attendance_status = 'absent' 
                   WHERE exam_id = $exam_id 
                   AND (attendance_status IS NULL OR attendance_status = '')";
    return mysqli_query($conn, $update_sql);
}

// Only mark if exam is completed AND not already marked
if ($exam['exam_date'] < $today || 
    ($exam['exam_date'] == $today && $current_time > $exam['end_time'])) {
    
    // Mark unmarked students as absent (if table exists)
    if (mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'exam_attendance_$exam_id'")) > 0) {
        markUnmarkedAsAbsent($conn, $exam_id);
    }
    
    // Force-mark unmarked invigilators (no table check needed)
    markUnmarkedInvigilatorsAsAbsent($conn, $exam_id);
}

// Determine exam status
$status = 'upcoming';
$status_text = 'Upcoming';
$status_class = 'upcoming';

if ($exam['exam_date'] < $today) {
    // Exam is in the past (completed)
    $status = 'completed';
    $status_text = 'Completed';
    $status_class = 'completed';
    markUnmarkedAsAbsent($conn, $exam_id); // Mark unmarked as absent
} elseif ($exam['exam_date'] == $today) {
    if ($current_time < $exam['start_time']) {
        $status = 'upcoming';
        $status_text = 'Upcoming';
        $status_class = 'upcoming';
    } elseif ($current_time >= $exam['start_time'] && $current_time <= $exam['end_time']) {
        $status = 'ongoing';
        $status_text = 'Ongoing';
        $status_class = 'ongoing';
    } else {
        // Exam is today but time has passed (completed)
        $status = 'completed';
        $status_text = 'Completed';
        $status_class = 'completed';
        markUnmarkedAsAbsent($conn, $exam_id); // Mark unmarked as absent
        // Need to also call markUnmarkedInvigilatorsAsAbsent() here
        markUnmarkedInvigilatorsAsAbsent($conn, $exam_id);
    }
}

// Function to format time display
function formatTime($time) {
    if ($time && $time != '00:00:00') {
        return date('H:i', strtotime($time));
    }
    return '-';
}

// Function to get attendance status badge class
function getStatusClass($status) {
    switch ($status) {
        case 'present':
            return 'status-present';
        case 'absent':
            return 'status-absent';
        case 'absent_mc':
            return 'status-absent-mc';
        case 'late':
            return 'status-late';
        case 'barred':
            return 'status-barred';
        default:
            return 'status-pending';
    }
}

function getStatusText($status) {
    switch ($status) {
        case 'present':
            return 'Present';
        case 'absent':
            return 'Absent';
        case 'absent_mc':
            return 'Absent(MC)';
        case 'late':
            return 'Late';
        case 'barred':
            return 'Barred';
        default:
            return 'Not Marked';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Details - <?php echo $exam['subject_id']; ?></title>
    <?php applyTheme($conn, $userid); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 20px;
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
        
        .profile-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .profile-icon:hover {
            transform: scale(1.1);
        }
        
        .settings-icon {
            width: 20px;
            height: 20px;
        }
        
        .settings-icon:hover {
            transform: scale(1.1);
        }
        
        .nofitication-icon {
            width: 20px;
            height: 20px;
        }
        
        .nofitication-icon:hover {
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
        
        .container {
            background-color: var(--container-bg);
            border-radius: 8px;
            box-shadow: var(--box-shadow);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .exam-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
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
        
        .status-badge {
            padding: 0.5rem 2rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .upcoming {
            background-color: var(--clear-bg);
            color: var(--clear-color);
        }
        
        .ongoing {
            background-color: var(--success-bg);
            color: var(--success-color);
        }
        
        .completed {
            background-color: var(--secondary-bg);
            color: var(--secondary-text);
        }
        
        .exam-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .info-section {
            background-color: var(--nav-hover-bg);
            padding: 1.5rem;
            border-radius: 8px;
        }
        
        .info-section h3 {
            color: var(--text-color);
            margin-bottom: 1rem;
            font-size: var(--h3-font-size);
            border-bottom: 2px solid var(--nav-hover-text);
            padding-bottom: 0.5rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.3rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--secondary-text);
        }
        
        .info-value {
            color: var(--text-color);
        }
        
        .exam-type {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .final-exam {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        
        .mock-exam {
            background-color: var(--success-bg);
            color: var(--success-color);
        }
        
        .actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 4px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            cursor: pointer;
            border: none;
            font-size: var(--base-font-size);
        }
        
        .btn-primary {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        
        .btn-primary:hover {
            background-color: var(--info-hover-bg);
            color: var(--info-hover-color);
        }
        
        .btn-success {
            background-color: var(--success-bg);
            color: var(--success-color);
        }
        
        .btn-success:hover {
            background-color: var(--success-color);
            color: var(--success-bg);
        }
        
        .btn-danger {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background-color: var(--danger-color);
            color: var(--danger-bg);
        }
        
        .btn-secondary {
            background-color: var(--secondary-bg);
            color: var(--secondary-text);
        }

        .btn-secondary:hover {
            background-color: var(--secondary-text);
            color: var(--bg-color);
        }
        
        .section-title {
            font-size: var(--h2-font-size);
            color: var(--text-color);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--nav-hover-text);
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

        .status-absent-mc { 
            background-color: var(--orange-bg); 
            color: var(--orange-color); 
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
            background-color: var(--input-readonly-bg); 
            color: var(--text-color); 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: var(--small-font-size); 
        }
        
        .attendance-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .stat-card {
            background: var(--container-bg);
            padding: 20px 15px;
            border-radius: 8px;
            box-shadow: var(--box-shadow);
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
            line-height: 1;
        }
        
        .stat-label {
            font-size: var(--small-font-size);
            color: var(--secondary-text);
            text-transform: uppercase;
            font-weight: 500;
            line-height: 1.2;
        }
        
        .table-container {
            margin: 20px 0;
            background: var(--container-bg);
            border-radius: 8px;
            position: relative;
            overflow: visible;
            box-shadow: var(--box-shadow);
        }
        
        .table-container h3 {
            margin: 0;
            padding: 15px;
            background-color: var(--header-bg);
            font-size: var(--h3-font-size);
            color: var(--text-color);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table thead th {
            background-color: var(--header-bg);
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
            color: var(--text-color);
            text-transform: uppercase;
            font-size: var(--small-font-size);
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-color);
        }
        
        tr:hover {
            background-color: var(--hover-bg);
        }
        
        .time-cell {
            font-family: monospace;
            font-size: var(--small-font-size);
        }

        .remarks-icon {
            color: var(--warning-color);
            cursor: help;
            margin-left: 5px;
            font-size: 16px;
        }

        .remarks-box {
            position: relative;
            display: inline-block;
            z-index: 100;
        }

        .remarks-content {
            visibility: hidden;
            width: 200px;
            background-color: var(--warning-bg);
            color: var(--warning-border);
            text-align: left;
            border-radius: 6px;
            padding: 10px;
            position: absolute;
            z-index: 1000;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0;
            transition: opacity 0.3s;
            font-size: var(--small-font-size);
            box-shadow: var(--box-shadow);
            word-wrap: break-word;
            white-space: normal;
        }

        .remarks-box:hover .remarks-content {
            visibility: visible;
            opacity: 1;
        }

        .mc-icon {
            cursor: pointer;
            font-size: 16px;
            transition: transform 0.2s;
        }
        
        .mc-icon:hover {
            transform: scale(1.1);
        }
        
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
        
        .mc-pdf-container {
            width: 100%;
            height: 70vh;
        }
        
        .mc-image {
            max-width: 100%;
            max-height: 70vh;
            display: block;
            margin: 0 auto;
        }

        .zoom-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 10px 0;
            padding: 8px 12px;
            background-color: var(--header-bg);
            border-radius: 4px;
        }

        .zoom-btn {
            background-color: var(--info-bg);
            color: var(--info-color);
            border: none;
            border-radius: 4px;
            width: 30px;
            height: 30px;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .zoom-btn:hover {
            background-color: var(--info-hover-bg);
            color: var(--info-hover-color);
        }

        .zoom-input {
            width: 60px;
            padding: 5px;
            text-align: center;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-family: monospace;
            background-color: var(--input-bg);
            color: var(--text-color);
        }

        .zoom-reset {
            background: none;
            border: none;
            width: 30px;
            height: 30px;
            padding: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary-text);
            border-radius: 4px;
        }

        .zoom-reset:hover {
            background-color: var(--hover-bg);
            color: var(--text-color);
        }

        .zoom-reset svg {
            width: 16px;
            height: 16px;
        }

        #zoom-level {
            min-width: 50px;
            text-align: center;
            font-family: monospace;
        }

        .zoom-page {
            margin-left: auto;
            color: var(--secondary-text);
            font-size: var(--small-font-size);
        }

        .mc-content-container {
            position: relative;
            width: 100%;
            height: 100%;
            overflow: auto;
        }

        .zoomable {
            transition: transform 0.1s ease;
            transform-origin: 0 0;
        }
        
        @media (max-width: 768px) {
            .main-container {
                padding: 20px;
                margin: 10px;
            }
            
            .exam-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .exam-info {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-wrap: wrap;
            }
            
            .info-item {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .attendance-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .attendance-stats {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .stat-card {
                padding: 15px 10px;
            }
            
            .stat-number {
                font-size: 24px;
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
                <a href="adminDashboard.php">Exams</a> > Exam Details
            </div>

            <div class="container">
                <div class="exam-header">
                    <div>
                        <h1 class="exam-title"><?php echo $exam['subject_id']; ?> <?php echo $exam['subject_name']; ?> - (<?php echo ucfirst($exam['exam_type']); ?>)</h1>
                        <p class="exam-subtitle"><?php echo $exam['programme_id']; ?> | Intake: <?php echo $exam['intake']; ?></p>
                    </div>
                    <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                </div>

                <div class="actions">
                    <a href="exam_edit.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-primary">Edit Exam</a>
                    <a href="exam_attendance.php?id=<?php echo $exam_id; ?>" class="btn btn-success">Manage Attendance</a>
                    <a href="generate_report.php?id=<?php echo $exam_id; ?>" class="btn btn-secondary">Generate Report</a>
                    <a href="exam_delete.php?id=<?php echo $exam_id; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this exam?')">Delete Exam</a>
                </div>

                <div class="exam-info">
                    <div class="info-section">
                        <h3>Exam Information</h3>
                        <div class="info-item">
                            <span class="info-label">Exam ID:</span>
                            <span class="info-value"><?php echo $exam['exam_id']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Subject:</span>
                            <span class="info-value"><?php echo $exam['subject_id']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Programme:</span>
                            <span class="info-value"><?php echo $exam['programme_id']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Intake:</span>
                            <span class="info-value"><?php echo $exam['intake']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Type:</span>
                            <span class="info-value">
                                <span class="exam-type <?php echo str_replace(' ', '-', $exam['exam_type']); ?>">
                                    <?php echo ucfirst($exam['exam_type']); ?>
                                </span>
                            </span>
                        </div>
                    </div>

                    <div class="info-section">
                        <h3>Schedule & Venue</h3>
                        <div class="info-item">
                            <span class="info-label">Date:</span>
                            <span class="info-value"><?php echo date('l, d F Y', strtotime($exam['exam_date'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Start Time:</span>
                            <span class="info-value"><?php echo date('H:i', strtotime($exam['start_time'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">End Time:</span>
                            <span class="info-value"><?php echo date('H:i', strtotime($exam['end_time'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Duration:</span>
                            <span class="info-value">
                                <?php
                                $start = new DateTime($exam['start_time']);
                                $end = new DateTime($exam['end_time']);
                                $duration = $start->diff($end);
                                echo $duration->format('%h hours %i minutes');
                                ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Venue:</span>
                            <span class="info-value"><?php echo $exam['venue']; ?></span>
                        </div>
                    </div>

                    <div class="info-section">
                        <h3>Statistics</h3>
                        <div class="info-item">
                            <span class="info-label">Total Students:</span>
                            <span class="info-value"><?php echo $total_students; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Invigilators:</span>
                            <span class="info-value"><?php echo mysqli_num_rows($invigilators_result); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status:</span>
                            <span class="info-value"><?php echo $status_text; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="attendance-stats">
                <div class="stat-card">
                    <div class="stat-number" style="color: #7bc98e;"><?php echo $present_students; ?></div>
                    <div class="stat-label">Students Present</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #e57373;"><?php echo $absent_students; ?></div>
                    <div class="stat-label">Students Absent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #ff9800;"><?php echo $barred_students; ?></div>
                    <div class="stat-label">Students Barred</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #aaa;"><?php echo $not_marked_students; ?></div>
                    <div class="stat-label">Students Not Marked</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #64b5f6;"><?php echo $total_students; ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
            </div>

            <div class="table-container">
                <h3>Enrolled Students (<?php echo $total_students; ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Programme</th>
                            <th>Intake</th>
                            <th>Seat</th>
                            <th>Status</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($students_result, 0); 
                        while ($student = mysqli_fetch_assoc($students_result)): 
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['programme_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['intake']); ?></td>
                            <td><?php echo htmlspecialchars($student['seat_number']); ?></td>
                            <td>
                                <span class="<?php echo getStatusClass($student['attendance_status']); ?>">
                                    <?php echo getStatusText($student['attendance_status']); ?>
                                </span>
                            </td>
                            <td class="time-cell"><?php echo formatTime($student['time_in']); ?></td>
                            <td class="time-cell">
                                <?php echo formatTime($student['time_out']); ?>
                            </td>
                            <td class="time-cell">
                                <?php if ($student['attendance_status'] === 'absent_mc' && !empty($student['mc_path'])): ?>
                                    <div class="mc-box">
                                        <span class="mc-icon" onclick="showMc('<?php echo htmlspecialchars($student['mc_path']); ?>')">📄</span>
                                    </div>
                                <?php elseif (!empty($student['remarks'])): ?>
                                    <div class="remarks-box">
                                        <span class="remarks-icon">❗</span>
                                        <div class="remarks-content">
                                            <?php 
                                            $formattedRemarks = nl2br(htmlspecialchars($student['remarks']));
                                            echo trim($formattedRemarks, '<br>');
                                            ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- MC View Modal -->
            <div id="mcViewModal" class="modal" style="display:none;">
                <div class="modal-content" style="max-width: 800px;">
                    <h3>Medical Certificate</h3>
                    <div class="zoom-controls">
                        <button class="zoom-btn" onclick="zoomOut()" title="Zoom Out">-</button>
                        <input type="text" id="zoom-input" class="zoom-input" value="100%" 
                            onblur="setCustomZoom()" onkeypress="handleZoomInputKey(event)">
                        <button class="zoom-btn" onclick="zoomIn()" title="Zoom In">+</button>
                        <button class="zoom-reset" onclick="resetZoom()" title="Reset Zoom">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2.5 2v6h6M21.5 22v-6h-6M22 11.5A10 10 0 0 0 5.2 7.2M2 12.5a10 10 0 0 0 16.8 4.8"/>
                            </svg>
                        </button>
                        <span class="zoom-page" id="zoom-page">1/1</span>
                    </div>
                    <div id="mcViewContent" style="max-height: 70vh; overflow: auto;">
                        <!-- MC content will be loaded here -->
                    </div>
                    <div class="modal-actions">
                        <button onclick="closeMcViewModal()" class="btn btn-danger">Close</button>
                    </div>
                </div>
            </div>

            <!-- Invigilators Statistics -->
            <div class="attendance-stats">
                <div class="stat-card">
                    <div class="stat-number" style="color: #7bc98e;"><?php echo $present_invigilators; ?></div>
                    <div class="stat-label">Invigilators Present</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #e57373;"><?php echo $absent_invigilators; ?></div>
                    <div class="stat-label">Invigilators Absent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #64b5f6;"><?php echo $total_invigilators; ?></div>
                    <div class="stat-label">Total Invigilators</div>
                </div>
            </div>

            <!-- Invigilators Table -->
            <div class="table-container">
                <h3>Assigned Invigilators (<?php echo $total_invigilators; ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th></th> <!-- For MC icon if needed -->
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($invigilators_result, 0);
                        while ($invigilator = mysqli_fetch_assoc($invigilators_result)): 
                        ?>
                        <tr>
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
                                <?php if (($invigilator['attendance_status'] === 'absent_mc') && !empty($invigilator['mc_path'])): ?>
                                    <span class="mc-icon" onclick="showMc('<?php echo htmlspecialchars($invigilator['mc_path']); ?>')">📄</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script>
        // Force refresh page when clicking anywhere (optional: exclude buttons/links)
        document.addEventListener('click', function(event) {
            // Ignore clicks on buttons, links, and inputs to prevent unwanted refreshes
            if (
                event.target.tagName === 'A' || 
                event.target.tagName === 'BUTTON' || 
                event.target.tagName === 'INPUT'
            ) {
                return; // Don't refresh if clicking interactive elements
            }
            
            // Reload the page (force server-side refresh)
            location.reload(true); // `true` ensures a hard reload (no cache)
        });

        let currentZoom = 1;
        let currentMcElement = null;
        const zoomSteps = [0.5, 0.75, 1, 1.25, 1.5, 2];
        let isCustomZoom = false;

        function showMc(mcPath) {
            event.stopPropagation();
            const modal = document.getElementById('mcViewModal');
            const content = document.getElementById('mcViewContent');
            
            // Clear previous content and reset zoom
            content.innerHTML = '';
            currentZoom = 1;
            currentZoomStep = 2;
            updateZoomDisplay();
            
            // Create container for zoomable content
            const container = document.createElement('div');
            container.className = 'mc-content-container';
            content.appendChild(container);
            
            // Check file extension to determine how to display
            const extension = mcPath.split('.').pop().toLowerCase();
            
            if (extension === 'pdf') {
                // Create PDF embed
                const pdfEmbed = document.createElement('embed');
                pdfEmbed.src = mcPath;
                pdfEmbed.type = 'application/pdf';
                pdfEmbed.className = 'mc-pdf-container zoomable';
                applyZoom();
                container.appendChild(pdfEmbed);
                currentMcElement = pdfEmbed;
                
                // For PDFs, we can't track pages, so hide page counter
                document.getElementById('zoom-page').style.display = 'none';
            } else if (['jpg', 'jpeg', 'png'].includes(extension)) {
                // Create image element
                const img = document.createElement('img');
                img.src = mcPath;
                img.className = 'mc-image zoomable';
                applyZoom();
                img.alt = 'Medical Certificate';
                container.appendChild(img);
                currentMcElement = img;
                
                // For images, show 1/1 since there's only one "page"
                document.getElementById('zoom-page').style.display = 'inline';
                document.getElementById('zoom-page').textContent = '1/1';
            } else {
                // Unsupported file type
                const message = document.createElement('p');
                message.textContent = 'Unsupported file type. Please download the file to view it.';
                container.appendChild(message);
                
                const downloadLink = document.createElement('a');
                downloadLink.href = mcPath;
                downloadLink.textContent = 'Download File';
                downloadLink.className = 'btn btn-primary';
                downloadLink.style.marginTop = '10px';
                downloadLink.download = '';
                container.appendChild(downloadLink);
                currentMcElement = null;
            }
            
            modal.style.display = 'flex';
        }

        function zoomIn() {
            if (!currentMcElement) return;
            
            if (isCustomZoom) {
                // If currently using custom zoom, find the next step above current zoom
                let newZoom = currentZoom + 0.25;
                if (newZoom > 2) newZoom = 2;
                currentZoom = newZoom;
            } else {
                // Use predefined steps
                if (currentZoomStep < zoomSteps.length - 1) {
                    currentZoomStep++;
                    currentZoom = zoomSteps[currentZoomStep];
                }
            }
            isCustomZoom = false;
            applyZoom();
        }

        function zoomOut() {
            if (!currentMcElement) return;
            
            if (isCustomZoom) {
                // If currently using custom zoom, find the next step below current zoom
                let newZoom = currentZoom - 0.25;
                if (newZoom < 0.5) newZoom = 0.5;
                currentZoom = newZoom;
            } else {
                // Use predefined steps
                if (currentZoomStep > 0) {
                    currentZoomStep--;
                    currentZoom = zoomSteps[currentZoomStep];
                }
            }
            isCustomZoom = false;
            applyZoom();
        }

        function resetZoom() {
            if (currentMcElement) {
                currentZoom = 1;
                currentZoomStep = 2; // Index of 100% in zoomSteps
                isCustomZoom = false;
                applyZoom();
            }
        }

        function applyZoom() {
            if (currentMcElement) {
                currentMcElement.style.transform = `scale(${currentZoom})`;
                updateZoomDisplay();
            }
        }

        function updateZoomDisplay() {
            const zoomInput = document.getElementById('zoom-input');
            zoomInput.value = `${Math.round(currentZoom * 100)}%`;
        }

        function setCustomZoom() {
            if (!currentMcElement) return;
            
            const zoomInput = document.getElementById('zoom-input');
            let value = zoomInput.value.replace('%', '');
            value = parseFloat(value);
            
            // Validate input
            if (isNaN(value) || value < 10 || value > 500) {
                updateZoomDisplay(); // Reset to current value
                return;
            }
            
            // Set custom zoom
            currentZoom = value / 100;
            isCustomZoom = true;
            applyZoom();
        }

        function handleZoomInputKey(event) {
            if (event.key === 'Enter') {
                setCustomZoom();
                event.preventDefault();
            }
        }
        
        // Ctrl+Scroll zoom functionality
        document.getElementById('mcViewContent').addEventListener('wheel', function(e) {
            if (currentMcElement && e.ctrlKey) {
                e.preventDefault();
                if (e.deltaY < 0) {
                    zoomIn();
                } else {
                    zoomOut();
                }
            }
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('mcViewModal');
            if (event.target === modal) {
                closeMcViewModal();
            }
        }
    </script>
</body>
</body>
</html>

<?php
mysqli_close($conn);
?>