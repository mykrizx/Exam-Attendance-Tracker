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

// Check if user has enabled system notifications
$settings_query = "SELECT system_notifications FROM user_settings WHERE user_id = '$userid'";
$settings_result = mysqli_query($conn, $settings_query);
$system_notifications_enabled = true;

if (mysqli_num_rows($settings_result) > 0) {
    $settings = mysqli_fetch_assoc($settings_result);
    $system_notifications_enabled = $settings['system_notifications'] == 1;
}

$notifications = [];

// If system notifications are enabled, get notifications
if ($system_notifications_enabled) {
    // Get today's date and upcoming dates
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $next_week = date('Y-m-d', strtotime('+7 days'));
    
    // Add Tech Support Booking Notifications
    $support_bookings_query = "SELECT * FROM tech_support_bookings 
                              WHERE user_id = '$userid' 
                              AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                              ORDER BY updated_at DESC";
    
    $support_result = mysqli_query($conn, $support_bookings_query);
    
    while ($booking = mysqli_fetch_assoc($support_result)) {
        $booking_date = date('M j, Y', strtotime($booking['preferred_date']));
        $booking_time = date('g:i A', strtotime($booking['preferred_time']));
        $updated_time = strtotime($booking['updated_at']);
        $created_time = strtotime($booking['created_at']);
        
        // Only show notification if status was recently updated (not just created)
        if ($updated_time > $created_time + 60) { // 1 minute buffer for creation vs update
            $message = '';
            $type = 'support_booking';
            
            switch ($booking['status']) {
                case 'Confirmed':
                    $message = "Your tech support request has been confirmed! Scheduled for {$booking_date} at {$booking_time}";
                    if ($booking['assigned_technician']) {
                        $message .= " with " . htmlspecialchars($booking['assigned_technician']);
                    }
                    $type = 'support_confirmed';
                    break;
                    
                case 'Rejected':
                    $message = "Your tech support request for {$booking_date} at {$booking_time} has been rejected";
                    if ($booking['notes']) {
                        $message .= ". Reason: " . htmlspecialchars($booking['notes']);
                    }
                    $type = 'support_rejected';
                    break;
                    
                case 'In Progress':
                    $message = "Your tech support session is now in progress";
                    if ($booking['assigned_technician']) {
                        $message .= " with " . htmlspecialchars($booking['assigned_technician']);
                    }
                    $type = 'support_in_progress';
                    break;
                    
                case 'Completed':
                    $message = "Your tech support session has been completed successfully";
                    if ($booking['notes']) {
                        $message .= ". Notes: " . htmlspecialchars($booking['notes']);
                    }
                    $type = 'support_completed';
                    break;
                    
                case 'Cancelled':
                    if ($booking['cancelled_at'] && strtotime($booking['cancelled_at']) > $created_time + 60) {
                        $message = "Your tech support request for {$booking_date} at {$booking_time} has been cancelled";
                        if ($booking['notes']) {
                            $message .= ". Reason: " . htmlspecialchars($booking['notes']);
                        }
                        $type = 'support_cancelled';
                    }
                    break;
            }
            
            if ($message) {
                $notifications[] = [
                    'id' => 'support_' . $booking['booking_id'],
                    'booking_id' => $booking['booking_id'],
                    'message' => $message,
                    'type' => $type,
                    'date' => $booking['preferred_date'],
                    'time' => $booking_time,
                    'issue_category' => $booking['issue_category'],
                    'status' => $booking['status'],
                    'assigned_technician' => $booking['assigned_technician'],
                    'notes' => $booking['notes'],
                    'timestamp' => $booking['updated_at'],
                    'read' => false
                ];
            }
        }
    }
    
    // Get user's role-specific notifications (existing exam notifications)
    if ($user['role'] == 'student') {
        // First, get all exams within the date range
        $all_exams_query = "SELECT e.exam_id, e.exam_date, e.start_time, e.end_time, e.venue, 
                                   s.subject_name, e.exam_type, p.programme_name
                            FROM exam e
                            JOIN subject s ON e.subject_id = s.subject_id
                            JOIN programme p ON e.programme_id = p.programme_id
                            WHERE e.exam_date >= '$today'
                            AND e.exam_date <= '$next_week'
                            ORDER BY e.exam_date ASC, e.start_time ASC";
        
        $all_exams_result = mysqli_query($conn, $all_exams_query);
        
        while ($exam = mysqli_fetch_assoc($all_exams_result)) {
            $exam_id = $exam['exam_id'];
            $attendance_table = "exam_attendance_" . $exam_id;
            
            // Check if the attendance table exists for this exam
            $table_check_query = "SHOW TABLES LIKE '$attendance_table'";
            $table_exists = mysqli_query($conn, $table_check_query);
            
            if (mysqli_num_rows($table_exists) > 0) {
                // Check if current student is in this exam's attendance table
                $student_check_query = "SELECT student_id FROM $attendance_table WHERE student_id = '$userid'";
                $student_exists = mysqli_query($conn, $student_check_query);
                
                if (mysqli_num_rows($student_exists) > 0) {
                    // Student has this exam, create notification
                    $exam_date = $exam['exam_date'];
                    $exam_time = date('g:i A', strtotime($exam['start_time']));
                    $exam_end_time = date('g:i A', strtotime($exam['end_time']));
                    
                    // Create notification message based on date
                    if ($exam_date == $today) {
                        $message = "You have an exam today: {$exam['subject_name']} ({$exam['exam_type']}) at {$exam_time}";
                        $type = 'exam_today';
                    } elseif ($exam_date == $tomorrow) {
                        $message = "Reminder: You have an exam tomorrow: {$exam['subject_name']} ({$exam['exam_type']}) at {$exam_time}";
                        $type = 'exam_tomorrow';
                    } else {
                        $days_until = (strtotime($exam_date) - strtotime($today)) / (60 * 60 * 24);
                        $message = "Upcoming exam in " . round($days_until) . " days: {$exam['subject_name']} ({$exam['exam_type']}) on " . date('M j, Y', strtotime($exam_date)) . " at {$exam_time}";
                        $type = 'exam_upcoming';
                    }
                    
                    $notifications[] = [
                        'id' => $exam['exam_id'],
                        'message' => $message,
                        'type' => $type,
                        'date' => $exam_date,
                        'time' => $exam_time,
                        'venue' => $exam['venue'],
                        'subject' => $exam['subject_name'],
                        'exam_type' => $exam['exam_type'],
                        'programme' => $exam['programme_name'],
                        'timestamp' => date('Y-m-d H:i:s'),
                        'read' => false
                    ];
                }
            }
        }
    } elseif ($user['role'] == 'invigilator') {
        // Get invigilator's exams (unchanged from original)
        $exam_query = "SELECT DISTINCT e.exam_id, e.exam_date, e.start_time, e.end_time, e.venue,
                              s.subject_name, e.exam_type, p.programme_name
                       FROM exam e
                       JOIN exam_invigilator ei ON e.exam_id = ei.exam_id
                       JOIN subject s ON e.subject_id = s.subject_id
                       JOIN programme p ON e.programme_id = p.programme_id
                       WHERE ei.invigilator_id = '$userid'
                       AND e.exam_date >= '$today'
                       AND e.exam_date <= '$next_week'
                       ORDER BY e.exam_date ASC, e.start_time ASC";
        
        $exam_result = mysqli_query($conn, $exam_query);
        
        while ($exam = mysqli_fetch_assoc($exam_result)) {
            $exam_date = $exam['exam_date'];
            $exam_time = date('g:i A', strtotime($exam['start_time']));
            $exam_end_time = date('g:i A', strtotime($exam['end_time']));
            
            // Create notification message based on date
            if ($exam_date == $today) {
                $message = "You have an exam to invigilate today: {$exam['subject_name']} ({$exam['exam_type']}) at {$exam_time}";
                $type = 'exam_today';
            } elseif ($exam_date == $tomorrow) {
                $message = "Reminder: You have an exam to invigilate tomorrow: {$exam['subject_name']} ({$exam['exam_type']}) at {$exam_time}";
                $type = 'exam_tomorrow';
            } else {
                $days_until = (strtotime($exam_date) - strtotime($today)) / (60 * 60 * 24);
                $message = "Upcoming invigilation in " . round($days_until) . " days: {$exam['subject_name']} ({$exam['exam_type']}) on " . date('M j, Y', strtotime($exam_date)) . " at {$exam_time}";
                $type = 'exam_upcoming';
            }
            
            $notifications[] = [
                'id' => $exam['exam_id'],
                'message' => $message,
                'type' => $type,
                'date' => $exam_date,
                'time' => $exam_time,
                'venue' => $exam['venue'],
                'subject' => $exam['subject_name'],
                'exam_type' => $exam['exam_type'],
                'programme' => $exam['programme_name'],
                'timestamp' => date('Y-m-d H:i:s'),
                'read' => false
            ];
        }
    }
    
    // Add system maintenance notifications (example)
    $notifications[] = [
        'id' => 'system_1',
        'message' => 'System maintenance scheduled for this weekend (Saturday 2:00 AM - 4:00 AM). The system may be temporarily unavailable.',
        'type' => 'system_maintenance',
        'timestamp' => date('Y-m-d H:i:s', strtotime('-1 day')),
        'read' => false
    ];
    
    // Sort notifications by timestamp (most recent first)
    usort($notifications, function($a, $b) {
        return strcmp($b['timestamp'], $a['timestamp']);
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Exam Attendance System</title>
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
            filter: none !important;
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
        .notification-icon {
            width: 20px;
            height: 20px;
        }
        .notification-icon:hover {
            transform: scale(1.1);
        }
        main {
            flex-grow: 1;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 20px;
        }
        .container {
            background-color: var(--container-bg);
            border-radius: 20px;
            box-shadow: var(--box-shadow);
            max-width: 1000px;
            width: 100%;
            min-height: 80vh;
            padding: 30px 40px;
            border: 1px solid var(--border-color);
        }
        .page-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
        }
        .back-icon {
            width: 24px;
            height: 24px;
            cursor: pointer;
            transition: transform 0.2s ease;
            margin-right: 15px;
            filter: var(--icon-filter);
        }
        .back-icon:hover {
            transform: scale(1.1);
        }
        .page-title {
            font-size: var(--h1-font-size);
            font-weight: 600;
            color: var(--text-color);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .notification-count {
            background-color: var(--button-bg);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        .disabled-section {
            text-align: center;
            padding: 60px 40px;
            background-color: var(--input-readonly-bg);
            border-radius: 15px;
            border: 2px dashed var(--border-color);
        }
        .disabled-icon {
            font-size: 64px;
            color: var(--secondary-text);
            margin-bottom: 20px;
        }
        .disabled-title {
            font-size: var(--h2-font-size);
            font-weight: 600;
            color: var(--secondary-text);
            margin-bottom: 15px;
        }
        .disabled-message {
            font-size: var(--base-font-size);
            color: var(--secondary-text);
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .enable-button {
            background: linear-gradient(135deg, var(--button-bg) 0%, var(--button-hover-bg) 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        .enable-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(var(--container-bg-rgb), 0.3);
        }
        .notifications-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .notification-item {
            background-color: var(--container-bg);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
        }
        .notification-item:hover {
            border-color: var(--button-bg);
            box-shadow: 0 4px 15px rgba(var(--container-bg-rgb), 0.1);
            transform: translateY(-2px);
        }
        .notification-item.support_confirmed {
            border-left: 4px solid var(--success-color);
            background-color: var(--success-bg);
        }
        .notification-item.support_rejected {
            border-left: 4px solid var(--danger-color);
            background-color: var(--danger-bg);
        }
        .notification-item.support_in_progress {
            border-left: 4px solid var(--info-color);
            background-color: var(--info-bg);
        }
        .notification-item.support_completed {
            border-left: 4px solid var(--success-color);
            background-color: var(--success-bg);
        }
        .notification-item.support_cancelled {
            border-left: 4px solid var(--warning-color);
            background-color: var(--warning-bg);
        }
        .notification-item.system_maintenance {
            border-left: 4px solid var(--secondary-text);
            background-color: var(--secondary-bg);
        }
        .notification-item.exam_today {
            border-left: 4px solid var(--danger-color);
            background-color: var(--danger-bg);
        }
        .notification-item.exam_tomorrow {
            border-left: 4px solid var(--warning-color);
            background-color: var(--warning-bg);
        }
        .notification-item.exam_upcoming {
            border-left: 4px solid var(--info-color);
            background-color: var(--info-bg);
        }
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        .notification-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .notification-type.exam_today {
            background-color: var(--danger-color);
            color: white;
        }
        .notification-type.exam_tomorrow {
            background-color: var(--warning-color);
            color: var(--text-color);
        }
        .notification-type.exam_upcoming {
            background-color: var(--info-color);
            color: white;
        }
        .notification-type.system_maintenance {
            background-color: var(--secondary-text);
            color: white;
        }
        .notification-type.support_confirmed {
            background-color: var(--success-color);
            color: white;
        }
        .notification-type.support_rejected {
            background-color: var(--danger-color);
            color: white;
        }
        .notification-type.support_in_progress {
            background-color: var(--info-color);
            color: white;
        }
        .notification-type.support_completed {
            background-color: var(--success-color);
            color: white;
        }
        .notification-type.support_cancelled {
            background-color: var(--warning-color);
            color: var(--text-color);
        }
        .notification-time {
            font-size: 12px;
            color: var(--secondary-text);
        }
        .notification-message {
            font-size: var(--base-font-size);
            color: var(--text-color);
            line-height: 1.5;
            margin-bottom: 15px;
        }
        .notification-details {
            display: flex;
            gap: 20px;
            font-size: var(--small-font-size);
            color: var(--secondary-text);
        }
        .notification-detail {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .notification-actions {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }
        .view-details-btn {
            background-color: var(--button-bg);
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 20px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-right: 10px;
        }
        .view-details-btn:hover {
            background-color: var(--button-hover-bg);
            transform: translateY(-1px);
        }
        .empty-state {
            text-align: center;
            padding: 60px 40px;
            color: var(--secondary-text);
        }
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
            color: var(--secondary-text);
        }
        .empty-state-title {
            font-size: var(--h2-font-size);
            font-weight: 600;
            margin-bottom: 10px;
        }
        .empty-state-message {
            font-size: var(--base-font-size);
            line-height: 1.6;
        }
        @media (max-width: 768px) {
            .container {
                margin: 10px;
                padding: 20px 25px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .notification-item {
                padding: 15px;
            }
            .notification-details {
                flex-direction: column;
                gap: 8px;
            }
        }
    </style>
</head>
<body <?php echo getThemeAttribute($conn, $userid); ?>>
    <header>
        <div class="logo-container"><img src="logo.png" alt="Logo"></div>
        <nav class="main-nav">
            <?php if ($user['role'] == 'admin'): ?>
                <a href="adminDashboard.php">Admin Dashboard</a>
            <a href="examList.php">Exam List</a>
            <a href="planForExam.php">Plan for Examination</a>
            <a href="techSupportReq.php">Support Request</a>
            <?php else: ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="support.php">Support</a>
            <?php endif; ?>
        </nav>
        <div class="user-actions">
            <a href="nofitications.php">
                <img src="https://cdn-icons-png.flaticon.com/512/3119/3119338.png" alt="Notifications" class="notification-icon">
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
            <div class="page-header">
                <img src="https://static.thenounproject.com/png/65506-200.png" alt="Back" class="back-icon" id="back-button">
                <h1 class="page-title">
                    🔔 Notifications
                    <?php if ($system_notifications_enabled && !empty($notifications)): ?>
                        <span class="notification-count"><?php echo count($notifications); ?></span>
                    <?php endif; ?>
                </h1>
            </div>

            <?php if (!$system_notifications_enabled): ?>
                <div class="disabled-section">
                    <div class="disabled-icon">🔕</div>
                    <h2 class="disabled-title">System Notifications Disabled</h2>
                    <p class="disabled-message">
                        You have not enabled system notifications in your settings. To receive important updates about your exams, tech support requests, maintenance schedules, and other system announcements, please enable system notifications.
                    </p>
                    <a href="settings.php#notifications" class="enable-button">Go to Settings</a>
                </div>
            <?php elseif (empty($notifications)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h2 class="empty-state-title">No New Notifications</h2>
                    <p class="empty-state-message">
                        You're all caught up! We'll notify you here when there are important updates about your exams, support requests, or system announcements.
                    </p>
                </div>
            <?php else: ?>
                <div class="notifications-list">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-item <?php echo $notification['type']; ?>" 
                             <?php if (isset($notification['date']) && strpos($notification['type'], 'exam') === 0): ?>
                                 onclick="window.location.href='exam_info.php?id=<?php echo $notification['id']; ?>'" 
                             <?php endif; ?>>
                            <div class="notification-header">
                                <span class="notification-type <?php echo $notification['type']; ?>">
                                    <?php 
                                    switch($notification['type']) {
                                        case 'exam_today':
                                            echo 'Exam Today';
                                            break;
                                        case 'exam_tomorrow':
                                            echo 'Exam Tomorrow';
                                            break;
                                        case 'exam_upcoming':
                                            echo 'Upcoming Exam';
                                            break;
                                        case 'system_maintenance':
                                            echo 'System Maintenance';
                                            break;
                                        case 'support_confirmed':
                                            echo 'Support Confirmed';
                                            break;
                                        case 'support_rejected':
                                            echo 'Support Rejected';
                                            break;
                                        case 'support_in_progress':
                                            echo 'Support In Progress';
                                            break;
                                        case 'support_completed':
                                            echo 'Support Completed';
                                            break;
                                        case 'support_cancelled':
                                            echo 'Support Cancelled';
                                            break;
                                        default:
                                            echo 'Notification';
                                    }
                                    ?>
                                </span>
                                <span class="notification-time"><?php echo date('M j, g:i A', strtotime($notification['timestamp'])); ?></span>
                            </div>
                            
                            <div class="notification-message">
                                <?php echo htmlspecialchars($notification['message']); ?>
                            </div>
                            
                            <?php if (isset($notification['venue']) && strpos($notification['type'], 'exam') === 0): ?>
                                <div class="notification-details">
                                    <div class="notification-detail">
                                        <strong>📍 Venue:</strong> <?php echo htmlspecialchars($notification['venue']); ?>
                                    </div>
                                    <div class="notification-detail">
                                        <strong>📚 Subject:</strong> <?php echo htmlspecialchars($notification['subject']); ?>
                                    </div>
                                    <div class="notification-detail">
                                        <strong>🎓 Programme:</strong> <?php echo htmlspecialchars($notification['programme']); ?>
                                    </div>
                                </div>
                                
                                <div class="notification-actions">
                                    <a href="exam_info.php?id=<?php echo $notification['id']; ?>" class="view-details-btn">
                                        View Exam Details
                                    </a>
                                </div>
                            <?php elseif (strpos($notification['type'], 'support') === 0): ?>
                                <div class="notification-details">
                                    <div class="notification-detail">
                                        <strong>📋 Category:</strong> <?php echo htmlspecialchars($notification['issue_category']); ?>
                                    </div>
                                    <div class="notification-detail">
                                        <strong>📅 Date:</strong> <?php echo date('M j, Y', strtotime($notification['date'])); ?>
                                    </div>
                                    <div class="notification-detail">
                                        <strong>⏰ Time:</strong> <?php echo $notification['time']; ?>
                                    </div>
                                    <?php if ($notification['assigned_technician']): ?>
                                    <div class="notification-detail">
                                        <strong>👨‍💻 Technician:</strong> <?php echo htmlspecialchars($notification['assigned_technician']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="notification-actions">
                                    <a href="techSupport.php" class="view-details-btn">
                                        View Support Request
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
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

        // Add click handler for notification items
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', function(e) {
                // Only trigger if not clicking on a button/link
                if (!e.target.closest('a, button')) {
                    const onclick = this.getAttribute('onclick');
                    if (onclick) {
                        eval(onclick);
                    }
                }
            });
        });

        // Handle back button click
        const backButton = document.getElementById('back-button');
        if (backButton) {
            backButton.addEventListener('click', function() {
                    console.log('Back button clicked'); 
                
                    // Check if there's a previous page in the browser history
                    if (document.referrer && document.referrer !== '') {
                        console.log('Going back to previous page');
                        window.history.back();
                    } else {
                        console.log('No referrer, going to fallback URL'); 
                        window.location.href = 'dashboard.php'; 
                    }
                });
            } else {
                console.log('Back button element not found'); 
            }

        // Mark notification as read when clicked 
        function markAsRead(notificationId) {
            console.log('Marking notification as read:', notificationId);
        }
    </script>
</body>
</html>