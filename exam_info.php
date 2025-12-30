<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit();
}

// Check if exam ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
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

// Include theme handler
require_once 'theme_handler.php';

// Set MySQL timezone to match PHP timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

// Get user data
$userid = mysqli_real_escape_string($conn, $_SESSION['userid']);
$examId = mysqli_real_escape_string($conn, $_GET['id']);

$userQuery = "SELECT * FROM users WHERE user_id = '$userid'";
$userResult = mysqli_query($conn, $userQuery);

if (mysqli_num_rows($userResult) > 0) {
    $user = mysqli_fetch_assoc($userResult);
    $userRole = $user['role'];
} else {
    header("Location: login.php");
    exit();
}

// Initialize variables
$isStudent = ($userRole === 'student');
$isInvigilator = ($userRole === 'invigilator');
$hasAccess = false;

if ($isStudent) {
    // Get student data
    $studentQuery = "SELECT programme_id, intake FROM student WHERE student_id = '$userid'";
    $studentResult = mysqli_query($conn, $studentQuery);

    if (mysqli_num_rows($studentResult) > 0) {
        $studentData = mysqli_fetch_assoc($studentResult);
        $student_programme_id = $studentData['programme_id'];
        $student_intake = $studentData['intake'];
        
        // Get exam details for student with access check
        $examQuery = "SELECT e.*, s.subject_name, s.subject_id as subject_code, p.programme_name
                      FROM exam e
                      JOIN subject s ON e.subject_id = s.subject_id
                      JOIN programme p ON e.programme_id = p.programme_id
                      WHERE e.exam_id = '$examId' 
                      AND e.programme_id = '$student_programme_id' 
                      AND e.intake = '$student_intake'";
        
        $examResult = mysqli_query($conn, $examQuery);
        if (mysqli_num_rows($examResult) > 0) {
            $hasAccess = true;
        }
    }
} elseif ($isInvigilator) {
    // Check if invigilator is assigned to this exam
    $invigilatorAccessQuery = "SELECT 1 FROM exam_invigilator WHERE exam_id = '$examId' AND invigilator_id = '$userid'";
    $invigilatorAccessResult = mysqli_query($conn, $invigilatorAccessQuery);
    
    if (mysqli_num_rows($invigilatorAccessResult) > 0) {
        // Get exam details for invigilator
        $examQuery = "SELECT e.*, s.subject_name, s.subject_id as subject_code, p.programme_name
                      FROM exam e
                      JOIN subject s ON e.subject_id = s.subject_id
                      JOIN programme p ON e.programme_id = p.programme_id
                      WHERE e.exam_id = '$examId'";
        
        $examResult = mysqli_query($conn, $examQuery);
        if (mysqli_num_rows($examResult) > 0) {
            $hasAccess = true;
        }
    }
}

// If no access, redirect to dashboard
if (!$hasAccess) {
    header("Location: dashboard.php");
    exit();
}

$exam = mysqli_fetch_assoc($examResult);

// Get attendance information based on user role
$attendanceData = null;
$attendanceStatus = 'Not Available';
$statusClass = 'unavailable';
$seatNumber = 'Not assigned';

if ($isStudent) {
    // Student attendance logic (existing code)
    $tableName = "exam_attendance_" . $examId;
    $tableCheckQuery = "SHOW TABLES LIKE '$tableName'";
    $tableExists = mysqli_query($conn, $tableCheckQuery);

    if ($tableExists && mysqli_num_rows($tableExists) > 0) {
        $attendanceQuery = "SELECT * FROM $tableName WHERE student_id = '$userid'";
        $attendanceResult = mysqli_query($conn, $attendanceQuery);
        
        if ($attendanceResult && mysqli_num_rows($attendanceResult) > 0) {
            $attendanceData = mysqli_fetch_assoc($attendanceResult);
            $seatNumber = $attendanceData['seat_number'] ? $attendanceData['seat_number'] : 'Not assigned';
            
            if ($attendanceData['time_in']) {
                $signInTime = strtotime($attendanceData['time_in']);
                $examDateTime = strtotime($exam['exam_date'] . ' ' . $exam['start_time']);
                $graceTime = $examDateTime + (15 * 60); // 15 minutes grace period
                
                if ($signInTime <= $graceTime) {
                    $attendanceStatus = 'Present';
                    $statusClass = 'present';
                } else {
                    $attendanceStatus = 'Late';
                    $statusClass = 'late';
                }
            } else {
                // Check if exam has ended
                $examEndTime = strtotime($exam['exam_date'] . ' ' . $exam['end_time']);
                if (time() > $examEndTime) {
                    $attendanceStatus = 'Absent';
                    $statusClass = 'absent';
                } else {
                    $attendanceStatus = 'Registered';
                    $statusClass = 'registered';
                }
            }
        } else {
            // No attendance record found
            $examEndTime = strtotime($exam['exam_date'] . ' ' . $exam['end_time']);
            if (time() > $examEndTime) {
                $attendanceStatus = 'Absent';
                $statusClass = 'absent';
            }
        }
    } else {
        // No attendance table exists
        $examEndTime = strtotime($exam['exam_date'] . ' ' . $exam['end_time']);
        if (time() > $examEndTime) {
            $attendanceStatus = 'Missed';
            $statusClass = 'missed';
        }
    }
} elseif ($isInvigilator) {
    // Invigilator attendance logic
    $invigilatorAttendanceQuery = "SELECT * FROM exam_invigilator WHERE exam_id = '$examId' AND invigilator_id = '$userid'";
    $invigilatorAttendanceResult = mysqli_query($conn, $invigilatorAttendanceQuery);
    
    if (mysqli_num_rows($invigilatorAttendanceResult) > 0) {
        $attendanceData = mysqli_fetch_assoc($invigilatorAttendanceResult);
        
        if ($attendanceData['time_in']) {
            $signInTime = strtotime($exam['exam_date'] . ' ' . $attendanceData['time_in']);
            $examDateTime = strtotime($exam['exam_date'] . ' ' . $exam['start_time']);
            $graceTime = $examDateTime - (30 * 60); // Invigilators should arrive 30 minutes before exam
            
            if ($signInTime <= $examDateTime) {
                $attendanceStatus = 'Present';
                $statusClass = 'present';
            } else {
                $attendanceStatus = 'Late';
                $statusClass = 'late';
            }
        } else {
            // Check if exam has ended
            $examEndTime = strtotime($exam['exam_date'] . ' ' . $exam['end_time']);
            if (time() > $examEndTime) {
                $attendanceStatus = 'Absent';
                $statusClass = 'absent';
            } else {
                $attendanceStatus = 'Assigned';
                $statusClass = 'registered';
            }
        }
    }
    
    // For invigilators, get department info
    $invigilatorQuery = "SELECT department FROM invigilator WHERE invigilator_id = '$userid'";
    $invigilatorResult = mysqli_query($conn, $invigilatorQuery);
    $invigilatorInfo = mysqli_fetch_assoc($invigilatorResult);
}

// Format date and time
$examDate = date('l, d F Y', strtotime($exam['exam_date']));
$examTime = date('h:i A', strtotime($exam['start_time']));
$endTime = date('h:i A', strtotime($exam['end_time']));
$duration = (strtotime($exam['end_time']) - strtotime($exam['start_time'])) / 60;

// Determine if exam is today, upcoming, or past
$today = date('Y-m-d');
$examDateOnly = $exam['exam_date'];
$currentTime = time();
$examStartTime = strtotime($exam['exam_date'] . ' ' . $exam['start_time']);
$examEndTime = strtotime($exam['exam_date'] . ' ' . $exam['end_time']);

if ($examDateOnly == $today) {
    $examTimingStatus = 'Today';
    $timingClass = 'today';
} elseif ($examStartTime > $currentTime) {
    $examTimingStatus = 'Upcoming';
    $timingClass = 'upcoming';
} else {
    $examTimingStatus = 'Past';
    $timingClass = 'past';
}

// QR Code generation for invigilators & students
$qrCodeUrl = '';
$timeUntilRefresh = 0;

if ($isStudent || $isInvigilator) {
    // Generate time-based token that changes every 10 minutes
    $currentTime = time();
    $tenMinuteSlot = floor($currentTime / 600); 
    $token = $isStudent ? hash('sha256', $examId . '_' . $tenMinuteSlot . '_student_attendance'): hash('sha256', $examId . '_' . $tenMinuteSlot . '_invigilator_attendance');
    
    // Create QR code data
    $qrData = "exam_id=$examId&token=$token&type=$userRole&user_id=$userid&timestamp=" . $currentTime;
    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($qrData);
    
    // Calculate next refresh time
    $nextRefresh = ($tenMinuteSlot + 1) * 600;
    $timeUntilRefresh = $nextRefresh - $currentTime;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Information - <?php echo $exam['subject_code']; ?></title>
    <?php applyTheme($conn, $userid); ?>
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }
    header {
        color: var(--text-color);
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
        max-width: 1200px;
        margin: 0 auto;
        width: 100%;
    }
    .container {
        background-color: var(--container-bg);
        padding: 20px;
        border-radius: 10px;
        box-shadow: var(--box-shadow);
    }
    .back-icon {
        position: relative;
        width: 24px;
        height: 24px;
        cursor: pointer;
        transition: transform 0.2s ease;
        filter: var(--icon-filter);
    }        
    .back-icon:hover {
        transform: scale(1.1);
    }
    .exam-header {
        text-align: center;
        margin-bottom: 30px;
        padding: 20px;
        background-color: var(--card-bg);
        border-radius: 10px;
        box-shadow: var(--box-shadow);
    }
    .exam-title {
        font-size: var(--h1-font-size) !important;
        color: var(--text-color);
        margin: 0.5em 0; 
        align-items: center;
        justify-content: center;
        gap: 15px;
        font-family: Arial, sans-serif;
        font-weight: bold; 
        line-height: 1.2; 
    }
    .exam-title > span:first-child  {
        font-size: inherit; 
    }
    .exam-subtitle {
        font-size: var(--h3-font-size);
        color: var(--secondary-text);
        margin-bottom: 15px;
    }
    .role-badge {
        background-color: var(--warning-bg);
        color: var(--warning-color);
        padding: 6px 14px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: bold;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .role-badge.invigilator {
        background-color: var(--info-bg);
        color: var(--info-color);
    }
    .status-badge {
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
        display: inline-block;
        margin: 5px;
    }
    .status-badge.present {
        background-color: var(--alert-bg);
        color: var(--alert-color);
    }
    .status-badge.late {
        background-color: var(--warning-bg);
        color: var(--warning-color);
    }
    .status-badge.absent {
        background-color: var(--danger-bg);
        color: var(--danger-color);
    }
    .status-badge.barred {
        background-color: var(--barred-bg);
        color: var(--barred-color);
    }
    .status-badge.registered, .status-badge.assigned {
        background-color: var(--info-bg);
        color: var(--info-color);
    }
    .status-badge.today {
        background-color: var(--alert-bg);
        color: var(--alert-color);
    }
    .status-badge.upcoming {
        background-color: var(--info-bg);
        color: var(--info-color);
    }
    .status-badge.past {
        background-color: var(--input-readonly-bg);
        color: var(--secondary-text);
    }
    .status-badge.missed {
        background-color: var(--input-readonly-bg);
        color: var(--secondary-text);
    }
    .status-badge.unavailable {
        background-color: var(--input-readonly-bg);
        color: var(--secondary-text);
    }
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .info-card {
        background-color: var(--card-bg);
        padding: 20px;
        border-radius: 10px;
        box-shadow: var(--box-shadow);
    }
    .info-card h3 {
        margin-top: 0;
        color: var(--text-color);
        border-bottom: 2px solid var(--button-bg);
        padding-bottom: 10px;
    }
    .info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 6px 0;
        border-bottom: 1px solid var(--border-color);
    }
    .info-row:last-child {
        border-bottom: none;
    }
    .info-label {
        font-weight: bold;
        color: var(--secondary-text);
    }
    .info-value {
        color: var(--text-color);
        text-align: right;
    }
    .attendance-details {
        background-color: var(--card-bg);
        padding: 20px;
        border-radius: 10px;
        box-shadow: var(--box-shadow);
        margin-bottom: 20px;
    }
    .no-attendance {
        text-align: center;
        color: var(--secondary-text);
        font-style: italic;
        padding: 20px;
    }
    .time-display {
        font-family: 'Courier New', monospace;
        font-weight: bold;
        color: var(--text-color);
    }
    .highlight {
        background-color: var(--warning-bg);
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: bold;
    }
    .qr-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        align-items: start;
    }
    .qr-code-container {
        text-align: center;
        padding: 20px;
        background: var(--input-readonly-bg);
        border-radius: 10px;
        margin: 15px 0;
    }
    .qr-code-image {
        max-width: 200px;
        width: 100%;
        height: auto;
        border-radius: 8px;
        border: 2px solid var(--border-color);
    }
    .qr-refresh-info {
        background: var(--info-bg);
        padding: 10px;
        border-radius: 8px;
        margin-top: 15px;
        text-align: center;
        font-size: 14px;
    }
    .qr-instructions {
        background: var(--warning-bg);
        padding: 15px;
        border-radius: 8px;
        border-left: 4px solid var(--warning-color);
    }
    .qr-instructions h4 {
        margin-top: 0;
        color: var(--warning-color);
    }
    .qr-instructions ul {
        margin: 10px 0;
        padding-left: 20px;
    }
    .qr-instructions li {
        margin: 5px 0;
        color: var(--text-color);
        font-size: 14px;
    }
    .countdown {
        font-weight: bold;
        color: var(--info-color);
        margin-top: 5px;
    }
    .status-indicator {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--alert-color);
        display: inline-block;
        margin-right: 5px;
        animation: pulse 2s infinite;
    }
    .student-row {
        background-color: var(--card-bg);
        display: table-row !important;
        border-radius: 8px;
        margin-bottom: 15px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .report-cell {
        padding: 0 !important;
        width: 40px;
        position: relative;
    }
    .report-area {
        width: 0;
        height: 100%;
        background-color: var(--danger-bg);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        transition: all 0.3s ease;
        cursor: pointer;
        position: absolute;
        top: 0;
        right: 0;
    }
    .student-row:hover .report-area {
        width: 40px;
    }
    .report-text {
        color: transparent;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    .student-row:hover .report-text {
        color: #fff;
    }
    .report-area:hover {
        background-color: var(--danger-hover) !important;
    }
    .student-table {
        width: 100%;
        border-collapse: collapse;
    }
    .student-table thead {
        background-color: var(--header-bg);
    }
    .student-table th {
        background-color: var(--header-bg);
        position: sticky;
        top: 0;
    }
    .student-table th, .student-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid var(--border-color);
        display: table-cell;
    }
    .student-row:hover {
        background-color: rgba(var(--button-bg-rgb), 0.1);
    }
    /* Popup modal styles */
    .report-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    .report-modal-content {
        background-color: var(--container-bg);
        padding: 30px;
        border-radius: 10px;
        width: 90%;
        max-width: 500px;
        box-shadow: var(--box-shadow);
    }
    .report-modal h3 {
        margin-top: 0;
        color: var(--text-color);
        border-bottom: 2px solid var(--warning-color);
        padding-bottom: 10px;
    }
    .report-modal textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        font-size: var(--base-font-size);
        box-sizing: border-box;
        background-color: var(--input-bg);
        color: var(--text-color);
        margin: 15px 0;
        height: 150px;
        resize: vertical;
    }
    .report-modal-buttons {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .report-modal-btn {
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
    }
    .report-modal-btn.cancel {
        background-color: var(--input-readonly-bg);
        color: var(--text-color);
    }
    .report-modal-btn.submit {
        background-color: var(--button-bg);
        color: var(--button-text);
    }
    .report-modal-btn.submit:hover {
        background-color: var(--button-hover-bg);
    }
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }
    @media (max-width: 768px) {
        .qr-section {
            grid-template-columns: 1fr;
        }
        .back-icon {
            top: 140px;
            left: 20px;
        }
    }
</style>
</head>
<body <?php echo getThemeAttribute($conn, $userid); ?>>
    <header>
        <div class="logo-container"><img src="logo.png" alt="Logo"></div>
        <nav class="main-nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="support.php">Support</a>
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
        <div class="container">
            <img src="https://static.thenounproject.com/png/65506-200.png" alt="Back" class="back-icon" id="back-button">
            
            <div class="exam-header">
                <h1 class="exam-title">
                    <span><?php echo $exam['subject_code'] . ' - ' . $exam['subject_name']; ?></span>
                    <span class="role-badge <?php echo $userRole; ?>"><?php echo ucfirst($userRole); ?></span>
                </h1>
                <div class="exam-subtitle">
                    <?php echo $exam['programme_name']; ?> | Intake: <?php echo $exam['intake']; ?>
                    <?php if ($isInvigilator && isset($invigilatorInfo['department'])): ?>
                        | Department: <?php echo $invigilatorInfo['department']; ?>
                    <?php endif; ?>
                </div>
                <div>
                    <span class="status-badge <?php echo $timingClass; ?>"><?php echo $examTimingStatus; ?></span>
                    <span class="status-badge <?php echo $statusClass; ?>"><?php echo $attendanceStatus; ?></span>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <h3>Exam Schedule</h3>
                    <div class="info-row">
                        <span class="info-label">Date:</span>
                        <span class="info-value"><?php echo $examDate; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Start Time:</span>
                        <span class="info-value time-display"><?php echo $examTime; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">End Time:</span>
                        <span class="info-value time-display"><?php echo $endTime; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Duration:</span>
                        <span class="info-value"><?php echo $duration; ?> minutes</span>
                    </div>
                </div>

                <div class="info-card">
                    <h3><?php echo $isStudent ? 'Venue & Seating' : 'Venue Information'; ?></h3>
                    <div class="info-row">
                        <span class="info-label">Venue:</span>
                        <span class="info-value"><?php echo $exam['venue']; ?></span>
                    </div>
                    <?php if ($isStudent): ?>
                    <div class="info-row">
                        <span class="info-label">Seat Number:</span>
                        <span class="info-value <?php echo $seatNumber != 'Not assigned' ? 'highlight' : ''; ?>">
                            <?php echo $seatNumber; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <span class="info-label">Exam ID:</span>
                        <span class="info-value"><?php echo $examId; ?></span>
                    </div>
                </div>
            </div>

            <div class="attendance-details">
                <h3><?php echo $isStudent ? 'Attendance Information' : 'Invigilator Attendance'; ?></h3>
                <?php if ($attendanceData && (($isStudent && $attendanceData['time_in']) || ($isInvigilator && $attendanceData['time_in']))): ?>
                    <div class="info-row">
                        <span class="info-label">Sign-in Time:</span>
                        <span class="info-value time-display">
                            <?php 
                            if ($isStudent) {
                                echo date('h:i:s A', strtotime($attendanceData['time_in']));
                            } else {
                                echo date('h:i:s A', strtotime($attendanceData['time_in']));
                            }
                            ?>
                        </span>
                    </div>
                    <?php if ($attendanceData['time_out']): ?>
                    <div class="info-row">
                        <span class="info-label">Sign-out Time:</span>
                        <span class="info-value time-display">
                            <?php 
                            if ($isStudent) {
                                echo date('h:i:s A', strtotime($attendanceData['time_out']));
                            } else {
                                echo date('h:i:s A', strtotime($attendanceData['time_out']));
                            }
                            ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Sign-in Date:</span>
                        <span class="info-value">
                            <?php 
                            if ($isStudent) {
                                echo date('l, d F Y', strtotime($attendanceData['time_in']));
                            } else {
                                echo date('l, d F Y', strtotime($exam['exam_date']));
                            }
                            ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="status-badge <?php echo $statusClass; ?>"><?php echo $attendanceStatus; ?></span>
                        </span>
                    </div>
                <?php else: ?>
                    <div class="no-attendance">
                        <?php if ($examTimingStatus == 'Upcoming'): ?>
                            <p><?php echo $isStudent ? 'Attendance tracking will be available closer to the exam date.' : 'Invigilator attendance will be tracked on exam day.'; ?></p>
                        <?php elseif ($examTimingStatus == 'Today'): ?>
                            <p><?php echo $isStudent ? 'No attendance record found. Please check in when you arrive at the exam venue.' : 'Please check in when you arrive at the exam venue.'; ?></p>
                        <?php else: ?>
                            <p>No attendance record available for this exam.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php
            // Calculate time conditions
            $currentTime = time();
            $examStartTime = strtotime($exam['exam_date'] . ' ' . $exam['start_time']);
            $examEndTime = strtotime($exam['exam_date'] . ' ' . $exam['end_time']);
            $oneHourAfterExam = $examEndTime + 3600; // 1 hour after exam ends

            // Determine if QR should be shown
            $showQR = false;
            $allowSignIn = false;
            $allowSignOut = false;

            if ($isStudent || $isInvigilator) {
                // Different sign-in windows for students vs invigilators
                if ($isStudent) {
                    $signInWindowStart = $examStartTime - 900; // 15 minutes before for students
                    $signInWindowEnd = $examEndTime; // Until exam ends for students
                } else {
                    $signInWindowStart = $examStartTime - 1800; // 30 minutes before for invigilators
                    $signInWindowEnd = $examEndTime; // Until exam ends for invigilators
                }
                
                $allowSignIn = ($currentTime >= $signInWindowStart) && 
                            ($currentTime <= $signInWindowEnd) && 
                            (!$attendanceData || !$attendanceData['time_in']);
                
                $allowSignOut = ($currentTime <= $oneHourAfterExam) && 
                            $attendanceData && 
                            $attendanceData['time_in'] && 
                            !$attendanceData['time_out'];
                
                $showQR = $allowSignIn || $allowSignOut;
                
                // Special case: Always show QR during exam if student hasn't signed in yet
                if ($isStudent && !$attendanceData && $currentTime >= $examStartTime && $currentTime <= $examEndTime) {
                    $showQR = true;
                }
            }

            if ($showQR): ?>
                <div class="attendance-details">
                    <h3><?php echo $isStudent ? 'Student QR Code' : 'Invigilator QR Code'; ?></h3>
                    <div class="qr-section">
                        <div class="qr-info">
                            <p>
                                <?php if ($attendanceData && $attendanceData['time_in']): ?>
                                    Use this QR code to sign out from the exam session.
                                <?php else: ?>
                                    Use this QR code to sign in for the exam session.
                                    <?php 
                                    // Calculate if current time is 15 minutes after exam start
                                    $lateThreshold = $examStartTime + (15 * 60); // 15 minutes after exam start
                                    if ($currentTime > $lateThreshold): ?>
                                        <span style="color: var(--warning-color);">(LATE ARRIVAL)</span>
                                    <?php endif; ?>
                                    <?php if ($isInvigilator && $currentTime < $examStartTime && $currentTime >= ($examStartTime - 900)): ?>
                                        <span style="color: var(--warning-color);">(LAST 15 MINUTES TO SIGN IN)</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </p>
                            <!-- Rest of the QR code section remains the same -->
                            <div class="qr-code-container">
                                <img id="qr-code-img" src="<?php echo $qrCodeUrl; ?>" alt="<?php echo $isStudent ? 'Student' : 'Invigilator'; ?> QR Code" class="qr-code-image">
                            </div>
                            <div class="qr-refresh-info">
                                <span class="status-indicator"></span>
                                <span>QR Code refreshes every 10 minutes</span>
                                <div class="countdown" id="countdown">Next refresh in: <span id="timer"><?php echo floor($timeUntilRefresh/60) . ':' . str_pad($timeUntilRefresh%60, 2, '0', STR_PAD_LEFT); ?></span></div>
                            </div>
                            <?php if (!$attendanceData && $currentTime > $examEndTime): ?>
                                <p style="color: var(--danger-color); margin-top: 10px;">
                                    Sign-in period has ended. You will be marked as absent.
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="qr-instructions">
                            <h4>Instructions:</h4>
                            <ul>
                                <?php if ($attendanceData && $attendanceData['time_in']): ?>
                                    <li>Scan this QR code when leaving the exam venue</li>
                                    <li>Your sign-out will be recorded</li>
                                <?php else: ?>
                                    <li>Scan this QR code when arriving at the exam venue</li>
                                    <li>Your attendance will be automatically recorded</li>
                                    <?php if ($isStudent): ?>
                                        <li>Students must sign in between 15 minutes before and exam end time</li>
                                        <li>Scan within 15 minutes of exam start to avoid being marked late</li>
                                    <?php else: ?>
                                        <li>Invigilators must sign in between 30 minutes before and exam end time</li>
                                        <li>Signing in during last 15 minutes will be flagged</li>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <li>The QR code refreshes automatically for security</li>
                                <li>Keep this QR code private - don't share it with others</li>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php elseif (($isStudent || $isInvigilator) && !$attendanceData && $currentTime > $examEndTime): ?>
                <div class="attendance-details">
                    <h3>Attendance Status</h3>
                    <div class="no-attendance">
                        <p>You did not sign in before the exam ended. Your status has been marked as <span class="status-badge absent">Absent</span>.</p>
                        <?php if ($isInvigilator): ?>
                            <p>Please contact exam administration if this is incorrect.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($exam['instructions']) && !empty($exam['instructions'])): ?>
            <div class="info-card">
                <h3>Special Instructions</h3>
                <p><?php echo nl2br(htmlspecialchars($exam['instructions'])); ?></p>
            </div>
            <?php endif; ?>

            <?php if ($isInvigilator): ?>
            <div class="attendance-details">
                <h3>Enrolled Students</h3>
                <?php
                // Fetch enrolled students with attendance status, time_in, and time_out
                $students_sql = "SELECT student_id, student_name, seat_number, 
                                        attendance_status, time_in, time_out, remarks
                                 FROM exam_attendance_$examId 
                                 ORDER BY seat_number";
                $students_result = mysqli_query($conn, $students_sql);
                $total_students = mysqli_num_rows($students_result);
                
                // Count present, absent, barred and not marked students
                $present_students = 0;
                $absent_students = 0;
                $barred_students = 0;
                $not_marked_students = 0;
                
                mysqli_data_seek($students_result, 0);
                while ($student = mysqli_fetch_assoc($students_result)) {
                    if ($student['attendance_status'] == 'present' || $student['attendance_status'] == 'late') {
                        $present_students++;
                    } elseif ($student['attendance_status'] == 'absent') {
                        $absent_students++;
                    } elseif ($student['attendance_status'] == 'barred') {
                        $barred_students++;
                    } else {
                        $not_marked_students++;
                    }
                }
                ?>
                
                <div class="info-grid">
                    <div class="info-card">
                        <h3>Attendance Statistics</h3>
                        <div class="info-row">
                            <span class="info-label">Total Students:</span>
                            <span class="info-value"><?php echo $total_students; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Present:</span>
                            <span class="info-value"><?php echo $present_students; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Absent:</span>
                            <span class="info-value"><?php echo $absent_students; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Barred:</span>
                            <span class="info-value"><?php echo $barred_students; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Not Marked:</span>
                            <span class="info-value"><?php echo $not_marked_students; ?></span>
                        </div>
                    </div>
                </div>
                
                <div style="overflow-x: auto; margin-top: 20px; border-radius: 10px;">
                    <table class="student-table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Seat</th>
                                <th>Status</th>
                                <th>Time In</th>
                                <th>Time Out</th>
                                <th style="width: 40px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($students_result, 0);
                            while ($student = mysqli_fetch_assoc($students_result)): 
                            ?>
                            <tr class="student-row" data-student-id="<?php echo $student['student_id']; ?>"
                                <?php if ($student['remarks']): ?>style="border-left: 4px solid var(--danger-color);"<?php endif; ?>>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['seat_number']); ?></td>
                                <td>
                                    <span class="status-badge <?php 
                                        if ($student['attendance_status'] == 'present') echo 'present';
                                        elseif ($student['attendance_status'] == 'absent') echo 'absent';
                                        elseif ($student['attendance_status'] == 'late') echo 'late';
                                        elseif ($student['attendance_status'] == 'barred') echo 'barred';
                                        else echo 'unavailable';
                                    ?>">
                                    <?php 
                                        if ($student['attendance_status'] == 'present') echo 'Present';
                                        elseif ($student['attendance_status'] == 'absent') echo 'Absent';
                                        elseif ($student['attendance_status'] == 'late') echo 'Late';
                                        elseif ($student['attendance_status'] == 'barred') echo 'Barred';
                                        else echo 'Not Marked';
                                    ?>
                                    </span>
                                </td>
                                <td style="font-family: monospace;">
                                    <?php echo $student['time_in'] ? date('H:i', strtotime($student['time_in'])) : '-'; ?>
                                </td>
                                <td style="font-family: monospace;">
                                    <?php echo $student['time_out'] ? date('H:i', strtotime($student['time_out'])) : '-'; ?>
                                </td>
                                <td class="report-cell">
                                    <div class="report-area" 
                                        <?php if ($student['remarks']): ?>style="background-color: var(--danger-color);"<?php endif; ?>
                                        onclick="showReportModal('<?php echo $student['student_id']; ?>', '<?php echo htmlspecialchars($student['student_name']); ?>')">
                                        <span class="report-text">❗</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Report Modal -->
                <div id="reportModal" class="report-modal">
                    <div class="report-modal-content">
                        <h3>Report Student</h3>
                        <p><b>Reporting:</b> <span id="reportStudentName"></span> (<span id="reportStudentId"></span>)</p>
                        <input type="hidden" id="reportStudentIdInput">
                        <textarea id="reportReason" placeholder="Please describe the reason for reporting this student..."></textarea>
                        <div class="report-modal-buttons">
                            <button class="report-modal-btn cancel" onclick="closeReportModal()">Cancel</button>
                            <button class="report-modal-btn submit" onclick="submitReport()">Submit Report</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to update images based on theme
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

        // QR Code countdown functionality
        let timeLeft = <?php echo $timeUntilRefresh; ?>;
        
        function updateCountdown() {
            const timerElement = document.getElementById('timer');
            if (timerElement) {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft <= 0) {
                    location.reload(); // Refresh page to get new QR code
                } else {
                    timeLeft--;
                }
            }
        }
        
        // Update countdown every second
        if (document.getElementById('timer')) {
            setInterval(updateCountdown, 1000);
            updateCountdown(); // Initial call
        }

        // Handle back button click
        document.getElementById('back-button').addEventListener('click', function() {
        // Check if there's browser history to go back to
           if (window.history.length > 1) {
                window.history.back();
            } else {
                // Fallback to dashboard if no history
                window.location.href = 'dashboard.php';
            }
        });

        // Report modal functions
        function showReportModal(studentId, studentName) {
            document.getElementById('reportStudentId').textContent = studentId;
            document.getElementById('reportStudentName').textContent = studentName;
            document.getElementById('reportStudentIdInput').value = studentId;
            document.getElementById('reportModal').style.display = 'flex';
            document.getElementById('reportReason').focus();
        }

        function closeReportModal() {
            document.getElementById('reportModal').style.display = 'none';
            document.getElementById('reportReason').value = '';
        }

        function submitReport() {
            const studentId = document.getElementById('reportStudentIdInput').value;
            const reason = document.getElementById('reportReason').value.trim();
            
            if (!reason) {
                alert('Please enter a reason for the report');
                return;
            }

            // Create a formatted report string with timestamp and reporter info
            const reportText = `[REPORT - ${new Date().toLocaleString()}] Reported by invigilator <?php echo $_SESSION['userid']; ?>: ${reason}`;
            
            fetch('submit_report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `exam_id=<?php echo $examId; ?>&student_id=${studentId}&report=${encodeURIComponent(reportText)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Report submitted successfully');
                    
                    // Update the UI to show the report was made
                    const studentRow = document.querySelector(`.student-row[data-student-id="${studentId}"]`);
                    if (studentRow) {
                        studentRow.style.borderLeft = '4px solid var(--danger-color)';
                        studentRow.querySelector('.report-area').style.backgroundColor = 'var(--danger-color)';
                    }
                    
                    closeReportModal();
                } else {
                    alert('Error submitting report: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while submitting the report');
            });
        }

        // Close modal when clicking outside the content
        document.getElementById('reportModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReportModal();
            }
        });

        // Close modal with ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('reportModal').style.display === 'flex') {
                closeReportModal();
            }
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>