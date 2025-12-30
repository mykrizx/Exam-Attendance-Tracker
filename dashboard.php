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

// Get student data (programme_id and intake)
$studentQuery = "SELECT programme_id, intake FROM student WHERE student_id = '$userid'";
$studentResult = mysqli_query($conn, $studentQuery);

if (mysqli_num_rows($studentResult) > 0) {
    $studentData = mysqli_fetch_assoc($studentResult);
    $student_programme_id = $studentData['programme_id'];
    $student_intake = $studentData['intake'];
} else {
    // Handle case where student data is not found
    $student_programme_id = '';
    $student_intake = '';
}

// Time-based greeting function
function getTimeBasedGreeting() {
    $hour = date('H');
    if ($hour >= 5 && $hour < 12) {
        return "Good morning";
    } elseif ($hour >= 12 && $hour < 18) {
        return "Good afternoon";
    } else {
        return "Good evening";
    }
}

// Get punctual count
function getPunctualCount($conn) {
    $userId = mysqli_real_escape_string($conn, $_SESSION['userid']);
    $count = 0;
    
    // Check user role
    $roleQuery = "SELECT role FROM users WHERE user_id = '$userId'";
    $roleResult = mysqli_query($conn, $roleQuery);
    $role = mysqli_fetch_assoc($roleResult)['role'];
    
    if ($role == 'student') {
        $studentQuery = "SELECT programme_id, intake FROM student WHERE student_id = '$userId'";
        $studentResult = mysqli_query($conn, $studentQuery);
        
        if (mysqli_num_rows($studentResult) > 0) {
            $studentData = mysqli_fetch_assoc($studentResult);
            $programme_id = $studentData['programme_id'];
            $intake = $studentData['intake'];
            
            $examQuery = "SELECT e.exam_id, e.exam_date, e.start_time 
                         FROM exam e
                         WHERE e.programme_id = '$programme_id' 
                         AND e.intake = '$intake' 
                         AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
            $examResult = mysqli_query($conn, $examQuery);
            
            while ($exam = mysqli_fetch_assoc($examResult)) {
                $examId = $exam['exam_id'];
                $tableName = "exam_attendance_" . $examId;
                
                $tableCheckQuery = "SHOW TABLES LIKE '$tableName'";
                $tableExists = mysqli_query($conn, $tableCheckQuery);
                
                if (mysqli_num_rows($tableExists) > 0) {
                    $graceTime = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $exam['start_time'] . ' +15 minutes'));
                    
                    $query = "SELECT COUNT(*) as exam_count FROM $tableName 
                              WHERE student_id = '$userId' 
                              AND time_in IS NOT NULL 
                              AND time_in <= '$graceTime'";
                    $result = mysqli_query($conn, $query);
                    
                    if ($result && mysqli_num_rows($result) > 0) {
                        $row = mysqli_fetch_assoc($result);
                        $count += $row['exam_count'];
                    }
                }
            }
        }
    } elseif ($role == 'invigilator') {
        $examQuery = "SELECT e.exam_id, e.exam_date, e.start_time, ei.time_in
                     FROM exam e
                     JOIN exam_invigilator ei ON e.exam_id = ei.exam_id
                     WHERE ei.invigilator_id = '$userId' 
                     AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()
                     AND ei.time_in IS NOT NULL";
        $examResult = mysqli_query($conn, $examQuery);
        
        while ($exam = mysqli_fetch_assoc($examResult)) {
            // Convert time_in to full datetime for comparison
            $signInDateTime = $exam['exam_date'] . ' ' . $exam['time_in'];
            $graceDateTime = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $exam['start_time'] . ' +15 minutes'));
            
            if ($signInDateTime <= $graceDateTime) {
                $count++;
            }
        }
    }
    
    return $count;
}

// Get late count
function getLateCount($conn) {
    $userId = mysqli_real_escape_string($conn, $_SESSION['userid']);
    $count = 0;
    
    // Check user role
    $roleQuery = "SELECT role FROM users WHERE user_id = '$userId'";
    $roleResult = mysqli_query($conn, $roleQuery);
    $role = mysqli_fetch_assoc($roleResult)['role'];
    
    if ($role == 'student') {
        $studentQuery = "SELECT programme_id, intake FROM student WHERE student_id = '$userId'";
        $studentResult = mysqli_query($conn, $studentQuery);
        
        if (mysqli_num_rows($studentResult) > 0) {
            $studentData = mysqli_fetch_assoc($studentResult);
            $programme_id = $studentData['programme_id'];
            $intake = $studentData['intake'];
            
            $examQuery = "SELECT e.exam_id, e.exam_date, e.start_time, e.end_time 
                         FROM exam e
                         WHERE e.programme_id = '$programme_id' 
                         AND e.intake = '$intake' 
                         AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
            $examResult = mysqli_query($conn, $examQuery);
            
            while ($exam = mysqli_fetch_assoc($examResult)) {
                $examId = $exam['exam_id'];
                $tableName = "exam_attendance_" . $examId;
                
                $tableCheckQuery = "SHOW TABLES LIKE '$tableName'";
                $tableExists = mysqli_query($conn, $tableCheckQuery);
                
                if (mysqli_num_rows($tableExists) > 0) {
                    $graceTime = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $exam['start_time'] . ' +15 minutes'));
                    $examEndTime = $exam['exam_date'] . ' ' . $exam['end_time'];
                    
                    $query = "SELECT COUNT(*) as exam_count FROM $tableName 
                              WHERE student_id = '$userId' 
                              AND time_in IS NOT NULL 
                              AND time_in > '$graceTime' 
                              AND time_in < '$examEndTime'";
                    $result = mysqli_query($conn, $query);
                    
                    if ($result && mysqli_num_rows($result) > 0) {
                        $row = mysqli_fetch_assoc($result);
                        $count += $row['exam_count'];
                    }
                }
            }
        }
    } elseif ($role == 'invigilator') {
        $examQuery = "SELECT e.exam_id, e.exam_date, e.start_time, e.end_time, ei.time_in
                     FROM exam e
                     JOIN exam_invigilator ei ON e.exam_id = ei.exam_id
                     WHERE ei.invigilator_id = '$userId' 
                     AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()
                     AND ei.time_in IS NOT NULL";
        $examResult = mysqli_query($conn, $examQuery);
        
        while ($exam = mysqli_fetch_assoc($examResult)) {
            // Convert time_in to full datetime for comparison
            $signInDateTime = $exam['exam_date'] . ' ' . $exam['time_in'];
            $graceDateTime = date('Y-m-d H:i:s', strtotime($exam['exam_date'] . ' ' . $exam['start_time'] . ' +15 minutes'));
            $examEndDateTime = $exam['exam_date'] . ' ' . $exam['end_time'];
            
            if ($signInDateTime > $graceDateTime && $signInDateTime < $examEndDateTime) {
                $count++;
            }
        }
    }
    
    return $count;
}

// Get absent count
function getAbsentCount($conn) {
    $userId = mysqli_real_escape_string($conn, $_SESSION['userid']);
    $count = 0;
    
    // Check user role
    $roleQuery = "SELECT role FROM users WHERE user_id = '$userId'";
    $roleResult = mysqli_query($conn, $roleQuery);
    $role = mysqli_fetch_assoc($roleResult)['role'];
    
    if ($role == 'student') {
        $studentQuery = "SELECT programme_id, intake FROM student WHERE student_id = '$userId'";
        $studentResult = mysqli_query($conn, $studentQuery);
        
        if (mysqli_num_rows($studentResult) > 0) {
            $studentData = mysqli_fetch_assoc($studentResult);
            $programme_id = $studentData['programme_id'];
            $intake = $studentData['intake'];
            
            $examQuery = "SELECT e.exam_id 
                         FROM exam e
                         WHERE e.programme_id = '$programme_id' 
                         AND e.intake = '$intake' 
                         AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
            $examResult = mysqli_query($conn, $examQuery);
            
            while ($exam = mysqli_fetch_assoc($examResult)) {
                $examId = $exam['exam_id'];
                $tableName = "exam_attendance_" . $examId;
                
                $tableCheckQuery = "SHOW TABLES LIKE '$tableName'";
                $tableExists = mysqli_query($conn, $tableCheckQuery);
                
                if (mysqli_num_rows($tableExists) > 0) {
                    $query = "SELECT COUNT(*) as has_attended FROM $tableName 
                              WHERE student_id = '$userId' 
                              AND time_in IS NOT NULL";
                    $result = mysqli_query($conn, $query);
                    
                    if ($result && mysqli_num_rows($result) > 0) {
                        $row = mysqli_fetch_assoc($result);
                        if ($row['has_attended'] == 0) {
                            $count++;
                        }
                    }
                } else {
                    $count++;
                }
            }
        }
    } elseif ($role == 'invigilator') {
        $examQuery = "SELECT e.exam_id, ei.time_in
                     FROM exam e
                     JOIN exam_invigilator ei ON e.exam_id = ei.exam_id
                     WHERE ei.invigilator_id = '$userId' 
                     AND CONCAT(e.exam_date, ' ', e.start_time) < NOW()";
        $examResult = mysqli_query($conn, $examQuery);
        
        while ($exam = mysqli_fetch_assoc($examResult)) {
            // If time_in is NULL, count as absent
            if ($exam['time_in'] === NULL || $exam['time_in'] === '') {
                $count++;
            }
        }
    }
    
    return $count;
}

// Function to calculate duration in minutes
function calculateDurationInMinutes($startTime, $endTime) {
    $start = strtotime($startTime);
    $end = strtotime($endTime);
    return ($end - $start) / 60;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Attendance System - Dashboard</title>
    <?php applyTheme($conn, $userid); ?> 
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 20px;
            background-color: var(--header-bg);
            box-shadow: var(--box-shadow);
            transition: background-color 0.3s;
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
            border-radius: 25px; /* Rounder corners */
            margin: 0 5px; /* Add some spacing between items */
        }
        nav.main-nav a:hover {
            transform: scale(1.05);
            color: var(--nav-hover-text);
            background-color: rgba(var(--container-bg-rgb), 0.7); /* Semi-transparent bg */
            backdrop-filter: blur(8px); /* Blur effect */
            -webkit-backdrop-filter: blur(8px); /* For Safari */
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
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }
        .welcome-section {
            text-align: left;
            margin: 20px 0;
            padding: 5px 20px;
        }
        .welcome-section h1 {
            color: var(--text-color);
            transition: color 0.3s;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-box {
            background-color: var(--container-bg);
            padding: 15px;
            border-radius: 8px;
            box-shadow: var(--box-shadow);
            text-align: center;
            border: 1px solid var(--border-color);
            transition: background-color 0.3s, box-shadow 0.3s;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #f58d42;
            transition: color 0.3s;
        }
        .stat-label {
            font-size: 12px;
            color: var(--secondary-text);
            margin-top: 5px;
            transition: color 0.3s;
        }
        .container {
            background-color: var(--container-bg);
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            transition: background-color 0.3s, box-shadow 0.3s;
        }
        .exam-card {
            background-color: var(--card-bg);
            border-radius: 8px;
            box-shadow: var(--box-shadow);
            margin-bottom: 15px;
            padding: 15px;
            border: 1px solid var(--border-color);
            transition: background-color 0.3s, box-shadow 0.3s;
        }
        .exam-card h3 {
            margin-top: 0;
            color: var(--text-color);
            transition: color 0.3s;
        }
        .exam-details {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .exam-details p {
            margin: 5px 0;
            color: var(--text-color);
            transition: color 0.3s;
        }
        .exam-info, .exam-location {
            flex: 1;
            min-width: 250px;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            margin-left: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-badge.today {
            background-color: var(--success-bg);
            color: var(--success-color);
        }
        .status-badge.upcoming {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        .status-badge.present {
            background-color: var(--success-bg);
            color: var(--success-color);
        }
        .status-badge.late {
            background-color: var(--warning-bg);
            color: var(--warning-color);
        }
        .status-badge.absent {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        .status-badge.missed {
            background-color: var(--secondary-text);
            color: var(--bg-color);
        }
        .exam-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        .exam-status {
            font-weight: bold;
        }
        .exam-status.present {
            color: var(--success-color);
        }
        .exam-status.late {
            color: var(--warning-color);
        }
        .exam-status.absent {
            color: var(--danger-color);
        }
        .exam-status.today {
            color: var(--success-color);
        }
        .exam-status.upcoming {
            color: var(--info-color);
        }
        .exam-actions {
            margin-top: 15px;
            text-align: right;
        }
        .exam-actions-inline {
            flex: 1;
            min-width: 120px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }
        .exam-actions-inline .btn {
            margin: 0;
            white-space: nowrap;
        }
        .btn {
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            font-weight: bold;
            cursor: pointer;
        }
        .details {
            background-color: var(--button-bg);
            color: var(--button-text) !important; 
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .details:hover {
            background-color: var(--button-hover-bg);
            color: var(--button-text) !important; 
        }
        .view {
            background-color: var(--button-bg);
            color: var(--button-text);
        }
        .no-exam {
            background-color: var(--card-bg);
            border-radius: 8px;
            box-shadow: var(--box-shadow);
            padding: 20px;
            text-align: center;
            color: var(--secondary-text);
            border: 1px solid var(--border-color);
            transition: background-color 0.3s, color 0.3s;
        }
        .exam-section h2 {
            color: var(--text-color);
            transition: color 0.3s;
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
            <div class="welcome-section">
                <h1><?php echo getTimeBasedGreeting(); ?>, <?php echo $user['full_name']; ?></h1>
            </div>

            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-value"><?php echo getPunctualCount($conn); ?></div>
                    <div class="stat-label">Punctual</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo getLateCount($conn); ?></div>
                    <div class="stat-label">Late</div>
                </div>
                <div class="stat-box">
                    <div class="stat-value"><?php echo getAbsentCount($conn); ?></div>
                    <div class="stat-label">Absent</div>
                </div>
            </div>
                
            <!-- For the exam section -->
            <div class="exam-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>Today's Exam Sessions</h2>
                </div>
                <?php 
                // Get today's exams for the logged-in user
                $today = date('Y-m-d');
                $userId = $_SESSION['userid']; 
                
                if ($user['role'] == 'student') {
                    $examQuery = "SELECT e.exam_id, s.subject_id as code, s.subject_name as name, 
                                e.exam_date as date, e.start_time as time, e.end_time as end_time, e.venue as location
                                FROM exam e
                                JOIN subject s ON e.subject_id = s.subject_id
                                JOIN student st ON e.programme_id = st.programme_id AND e.intake = st.intake
                                WHERE e.exam_date = '$today' AND st.student_id = '$userId'
                                ORDER BY e.start_time ASC";
                } else if ($user['role'] == 'invigilator') {
                    $examQuery = "SELECT e.exam_id, s.subject_id as code, s.subject_name as name, 
                                e.exam_date as date, e.start_time as time, e.end_time as end_time, e.venue as location
                                FROM exam e
                                JOIN subject s ON e.subject_id = s.subject_id
                                JOIN exam_invigilator ei ON e.exam_id = ei.exam_id
                                WHERE e.exam_date = '$today' AND ei.invigilator_id = '$userId'
                                ORDER BY e.start_time ASC";
                }
                
                $examResult = mysqli_query($conn, $examQuery);
                
                if ($examResult && mysqli_num_rows($examResult) > 0) {
                    while ($exam = mysqli_fetch_assoc($examResult)) {
                        // Format date for display - FIXED: Define $examDate here
                        $examDate = date('l, d F Y', strtotime($exam['date']));
                        
                        // Format time for display
                        $examTime = date('h:i A', strtotime($exam['time']));
                        $endTime = date('h:i A', strtotime($exam['end_time']));
                        
                        // Calculate duration
                        $duration = calculateDurationInMinutes($exam['time'], $exam['end_time']);

                        // Get attendance status based on user role
                        $seatNumber = '';
                        $attendanceStatus = '';
                        $statusText = '';

                        if ($user['role'] == 'student') {
                            // Student logic (existing code)
                            $seatNumber = 'Not assigned';
                            $tableName = "exam_attendance_" . $exam['exam_id'];
                            $tableCheckQuery = "SHOW TABLES LIKE '$tableName'";
                            $tableExists = mysqli_query($conn, $tableCheckQuery);
                            
                            if ($tableExists && mysqli_num_rows($tableExists) > 0) {
                                $seatQuery = "SELECT seat_number, time_in FROM $tableName WHERE student_id = '$userId'";
                                $seatResult = mysqli_query($conn, $seatQuery);
                                if ($seatResult && mysqli_num_rows($seatResult) > 0) {
                                    $seatRow = mysqli_fetch_assoc($seatResult);
                                    $seatNumber = $seatRow['seat_number'] ? $seatRow['seat_number'] : 'Not assigned';
                                    
                                    if ($seatRow['time_in']) {
                                        $signInTime = strtotime($seatRow['time_in']);
                                        $examDateTime = strtotime($exam['date'] . ' ' . $exam['time']);
                                        
                                        if ($signInTime <= $examDateTime + (15 * 60)) {
                                            $attendanceStatus = 'present';
                                            $statusText = 'Present';
                                        } else {
                                            $attendanceStatus = 'late';
                                            $statusText = 'Late';
                                        }
                                    }
                                }
                            }
                        } else if ($user['role'] == 'invigilator') {
                            // Invigilator logic
                            $seatNumber = '-';
                            $invQuery = "SELECT attendance_status, time_in FROM exam_invigilator WHERE exam_id = '{$exam['exam_id']}' AND invigilator_id = '$userId'";
                            $invResult = mysqli_query($conn, $invQuery);
                            
                            if ($invResult && mysqli_num_rows($invResult) > 0) {
                                $invRow = mysqli_fetch_assoc($invResult);
                                if ($invRow['time_in']) {
                                    $signInTime = strtotime($exam['date'] . ' ' . $invRow['time_in']);
                                    $examDateTime = strtotime($exam['date'] . ' ' . $exam['time']);
                                    
                                    if ($signInTime <= $examDateTime + (15 * 60)) {
                                        $attendanceStatus = 'present';
                                        $statusText = 'Present';
                                    } else {
                                        $attendanceStatus = 'late';
                                        $statusText = 'Late';
                                    }
                                }
                            }
                        }
                        
                        // If no attendance record and exam time has passed, mark as absent
                        if (!$attendanceStatus && strtotime($exam['date'] . ' ' . $exam['end_time']) < time()) {
                            $attendanceStatus = 'absent';
                            $statusText = 'Absent';
                        } elseif (!$attendanceStatus) {
                            $attendanceStatus = 'today';
                            $statusText = 'Today';
                        }

                        ?>
                        <div class="exam-card">
                            <div class="exam-header">
                                <h3><?php echo $exam['code'] . ' - ' . $exam['name']; ?>
                                    <span class="status-badge <?php echo $attendanceStatus; ?>"><?php echo $statusText; ?></span>
                                </h3>
                            </div>
                            <div class="exam-details">
                                <div class="exam-info">
                                    <p><b>Date:</b> <?php echo $examDate; ?></p>
                                    <p><b>Time:</b> <?php echo $examTime . ' - ' . $endTime . ' (' . $duration . ' minutes)'; ?></p>
                                </div>
                                
                                <div class="exam-location">
                                    <p><b>Venue:</b> <?php echo $exam['location']; ?></p>
                                    <p><b>Seat Number:</b> <?php echo $seatNumber; ?></p>
                                </div>
                                
                                <div class="exam-actions-inline">
                                    <a href="exam_info.php?id=<?php echo $exam['exam_id']; ?>" class="btn details">View Details</a>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="no-exam">
                        <p>No exam sessions scheduled for today</p>
                    </div>
                    <?php
                }
                ?>
            </div>

            <!-- For the upcoming exams -->
            <div class="exam-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>Upcoming Exam Sessions</h2>
                </div>
                <?php 
                // Get the logged in user information
                $userId = $_SESSION['userid'];
                
                // Get current date
                $today = date('Y-m-d');
                
                // Updated query for upcoming exams using programme_id and intake
                if ($user['role'] == 'student') {
                    $examQuery = "SELECT e.exam_id, s.subject_id AS subject_code, s.subject_name, 
                                e.exam_date AS date, e.start_time AS time, e.end_time AS end_time, e.venue AS location
                                FROM exam e
                                JOIN subject s ON e.subject_id = s.subject_id
                                JOIN student st ON e.programme_id = st.programme_id AND e.intake = st.intake
                                WHERE st.student_id = '$userId' AND e.exam_date > '$today'
                                ORDER BY e.exam_date ASC, e.start_time ASC
                                LIMIT 5";
                } else if ($user['role'] == 'invigilator') {
                    $examQuery = "SELECT e.exam_id, s.subject_id AS subject_code, s.subject_name, 
                                e.exam_date AS date, e.start_time AS time, e.end_time AS end_time, e.venue AS location
                                FROM exam e
                                JOIN subject s ON e.subject_id = s.subject_id
                                JOIN exam_invigilator ei ON e.exam_id = ei.exam_id
                                WHERE ei.invigilator_id = '$userId' AND e.exam_date > '$today'
                                ORDER BY e.exam_date ASC, e.start_time ASC
                                LIMIT 5";
                }
                
                $examResult = mysqli_query($conn, $examQuery);
                
                if ($examResult && mysqli_num_rows($examResult) > 0) {
                    while ($exam = mysqli_fetch_assoc($examResult)) {
                        // Format date
                        $examDate = date('l, d F Y', strtotime($exam['date']));
                        
                        // Format time
                        $examTime = date('h:i A', strtotime($exam['time']));
                        $endTime = date('h:i A', strtotime($exam['end_time']));
                        
                        // Calculate duration
                        $duration = calculateDurationInMinutes($exam['time'], $exam['end_time']);
                        
                        // Get attendance status based on user role
                        $seatNumber = '';
                        $attendanceStatus = 'upcoming';
                        $statusText = 'Upcoming';

                        if ($user['role'] == 'student') {
                            // Student logic
                            $seatNumber = 'Not assigned';
                            $tableName = "exam_attendance_" . $exam['exam_id'];
                            $tableCheckQuery = "SHOW TABLES LIKE '$tableName'";
                            $tableExists = mysqli_query($conn, $tableCheckQuery);
                            
                            if ($tableExists && mysqli_num_rows($tableExists) > 0) {
                                $statusQuery = "SELECT * FROM $tableName WHERE student_id = '$userId'";
                                $statusResult = mysqli_query($conn, $statusQuery);
                                
                                if ($statusResult && mysqli_num_rows($statusResult) > 0) {
                                    $attendance = mysqli_fetch_assoc($statusResult);
                                    $seatNumber = $attendance['seat_number'] ? $attendance['seat_number'] : 'Not assigned';
                                    
                                    if ($attendance['time_in']) {
                                        $signInTime = strtotime($attendance['time_in']);
                                        $examDateTime = strtotime($exam['date'] . ' ' . $exam['time']);
                                        
                                        if ($signInTime <= $examDateTime + (15 * 60)) {
                                            $attendanceStatus = 'present';
                                            $statusText = 'Present';
                                        } else {
                                            $attendanceStatus = 'late';
                                            $statusText = 'Late';
                                        }
                                    }
                                } else {
                                    $seatQuery = "SELECT seat_number FROM $tableName WHERE student_id = '$userId'";
                                    $seatResult = mysqli_query($conn, $seatQuery);
                                    if ($seatResult && mysqli_num_rows($seatResult) > 0) {
                                        $seatRow = mysqli_fetch_assoc($seatResult);
                                        $seatNumber = $seatRow['seat_number'] ? $seatRow['seat_number'] : 'Not assigned';
                                    }
                                    
                                    if ($exam['date'] < $today) {
                                        $attendanceStatus = 'absent';
                                        $statusText = 'Absent';
                                    }
                                }
                            } else {
                                if ($exam['date'] < $today) {
                                    $attendanceStatus = 'missed';
                                    $statusText = 'Missed';
                                }
                            }
                        } else if ($user['role'] == 'invigilator') {
                            // Invigilator logic
                            $seatNumber = 'Invigilator';
                            $invQuery = "SELECT attendance_status, time_in FROM exam_invigilator WHERE exam_id = '{$exam['exam_id']}' AND invigilator_id = '$userId'";
                            $invResult = mysqli_query($conn, $invQuery);
                            
                            if ($invResult && mysqli_num_rows($invResult) > 0) {
                                $invRow = mysqli_fetch_assoc($invResult);
                                if ($invRow['time_in']) {
                                    $signInTime = strtotime($exam['date'] . ' ' . $invRow['time_in']);
                                    $examDateTime = strtotime($exam['date'] . ' ' . $exam['time']);
                                    
                                    if ($signInTime <= $examDateTime + (15 * 60)) {
                                        $attendanceStatus = 'present';
                                        $statusText = 'Present';
                                    } else {
                                        $attendanceStatus = 'late';
                                        $statusText = 'Late';
                                    }
                                } else if ($exam['date'] < $today) {
                                    $attendanceStatus = 'absent';
                                    $statusText = 'Absent';
                                }
                            } else if ($exam['date'] < $today) {
                                $attendanceStatus = 'missed';
                                $statusText = 'Missed';
                            }
                        }
                        ?>
                        <div class="exam-card">
                            <div class="exam-header">
                                <h3><?php echo $exam['subject_code'] . ': ' . $exam['subject_name']; ?>
                                    <span class="status-badge <?php echo $attendanceStatus; ?>"><?php echo $statusText; ?></span>
                                </h3>
                            </div>
                            
                            <div class="exam-details">
                                <div class="exam-info">
                                    <p><b>Date:</b> <?php echo $examDate; ?></p>
                                    <p><b>Time:</b> <?php echo $examTime . ' - ' . $endTime . ' (' . $duration . ' minutes)'; ?></p>
                                </div>
                                
                                <div class="exam-location">
                                    <p><b>Venue:</b> <?php echo $exam['location']; ?></p>
                                    <?php if ($user['role'] == 'student'): ?>
                                        <p><b>Seat Number:</b> <?php echo $seatNumber; ?></p>
                                    <?php else: ?>
                                        <p><b>Role:</b> <?php echo $seatNumber; ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="exam-actions-inline">
                                    <a href="exam_info.php?id=<?php echo $exam['exam_id']; ?>" class="btn details">View Details</a>
                                </div>
                            </div>
                        </div>                                
                        <?php
                    }
                } else {
                    ?>
                    <div class="no-exam">
                        <p>No upcoming exam sessions scheduled</p>
                    </div>
                    <?php
                }
                ?>
            </div>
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
    </script>
</body>
</html>