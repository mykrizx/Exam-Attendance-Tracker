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

// Handle success and error messages
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'exam_deleted':
            $success_message = 'Exam has been successfully deleted.';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $error_message = 'Invalid exam ID provided.';
            break;
        case 'exam_not_found':
            $error_message = 'Exam not found.';
            break;
        default:
            $error_message = htmlspecialchars($_GET['error']);
            break;
    }
}

// Get today's exams
$today = date('Y-m-d');
$current_time = date('H:i:s');

$today_exams_query = "
    SELECT e.*, s.subject_name, p.programme_name 
    FROM exam e 
    LEFT JOIN subject s ON e.subject_id = s.subject_id 
    LEFT JOIN programme p ON e.programme_id = p.programme_id 
    WHERE e.exam_date = '$today' 
    AND e.end_time >= '$current_time'
    ORDER BY e.start_time ASC
";

$today_exams_result = mysqli_query($conn, $today_exams_query);

// Get upcoming exams (next 7 days, excluding today)
$next_week = date('Y-m-d', strtotime('+7 days'));

$upcoming_exams_query = "
    SELECT e.*, s.subject_name, p.programme_name 
    FROM exam e 
    LEFT JOIN subject s ON e.subject_id = s.subject_id 
    LEFT JOIN programme p ON e.programme_id = p.programme_id 
    WHERE e.exam_date > '$today' 
    AND e.exam_date <= '$next_week'
    ORDER BY e.exam_date ASC, e.start_time ASC
";

$upcoming_exams_result = mysqli_query($conn, $upcoming_exams_query);

// Function to check if attendance table exists for an exam
function attendanceTableExists($conn, $exam_id) {
    $table_name = "exam_attendance_" . $exam_id;
    $check_query = "SHOW TABLES LIKE '$table_name'";
    $result = mysqli_query($conn, $check_query);
    return mysqli_num_rows($result) > 0;
}

// Function to get attendance count for an exam
function getAttendanceCount($conn, $exam_id) {
    if (!attendanceTableExists($conn, $exam_id)) {
        return 0; 
    }
    
    $table_name = "exam_attendance_" . $exam_id;
    $attendance_query = "SELECT COUNT(*) as count FROM `$table_name` 
                         WHERE attendance_status = 'present' OR attendance_status = 'late'";
    $attendance_result = mysqli_query($conn, $attendance_query);
    if ($attendance_result && mysqli_num_rows($attendance_result) > 0) {
        $row = mysqli_fetch_assoc($attendance_result);
        return $row['count'];
    }
    return 0;
}

// Function to get total registered students for an exam
function getTotalStudents($conn, $exam_id) {
    if (!attendanceTableExists($conn, $exam_id)) {
        return 0; // Table doesn't exist yet, no students registered
    }
    
    $table_name = "exam_attendance_" . $exam_id;
    $total_query = "SELECT COUNT(*) as count FROM `$table_name`";
    $total_result = mysqli_query($conn, $total_query);
    if ($total_result && mysqli_num_rows($total_result) > 0) {
        $row = mysqli_fetch_assoc($total_result);
        return $row['count'];
    }
    return 0;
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--text-color);
            background-color: var(--bg-color);
            font-size: var(--base-font-size);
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
        .container {
            background-color: var(--container-bg);
            padding: 30px 50px;
            border-radius: 10px;
            box-shadow: var(--box-shadow);
            width: auto;
            border: 1px solid var(--border-color);
        }
        main {
            flex-grow: 1;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }
        .message {
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .success-message {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }
        .error-message {
            background-color: var(--danger-bg);
            color: var(--danger-color);
            border: 1px solid var(--danger-bg);
        }
        .exam-table {
            width: 100%;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            margin-bottom: 30px;
        }
        .exam-header {
            display: flex;
            background-color: var(--nav-hover-bg);
            font-weight: bold;
            border-bottom: 2px solid var(--border-color);
        }
        .exam-row {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        .exam-row:hover {
            transform: translateY(-5px);
            box-shadow: var(--box-shadow);
            background-color: var(--hover-bg);
            cursor: pointer;
        }
        .exam-row:last-child {
            border-bottom: none;
        }
        .exam-cell {
            padding: 16px;
            flex: 1;
            display: flex;
            align-items: center;
            color: var(--text-color);
        }
        .course-link {
            color: var(--nav-hover-text);
            text-decoration: none;
        }
        .course-link:hover {
            text-decoration: underline;
        }
        .progress-container {
            width: 90%;
            background-color: var(--input-readonly-bg);
            border-radius: 10px;
            height: 10px;
            position: relative;
            display: flex;
            align-items: center;
        }
        .progress-bar {
            height: 100%;
            background-color: var(--button-bg);
            border-radius: 10px;
        }
        .attendance-count {
            margin-left: 10px;
            font-size: var(--small-font-size);
            color: var(--secondary-text);
        }
        .no-exams {
            text-align: center;
            padding: 40px;
            color: var(--secondary-text);
            font-style: italic;
        }
        .exam-date {
            font-size: var(--small-font-size);
            color: var(--secondary-text);
            margin-left: 5px;
        }
        h2 {
            color: var(--text-color);
            font-size: var(--h2-font-size);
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
        <div class="container">
            <?php if (!empty($success_message)): ?>
                <div class="message success-message">
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="message error-message">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            <!-- For the exam section -->
            <div class="exam-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>Today's Exams</h2>
                </div>
                
                <div class="exam-table">
                    <div class="exam-header">
                        <div class="exam-cell">Course</div>
                        <div class="exam-cell">Subject</div>
                        <div class="exam-cell">Subject ID</div>
                        <div class="exam-cell">Time</div>
                        <div class="exam-cell">Venue</div>
                        <div class="exam-cell">Attendances</div>
                    </div>
                    
                    <?php if (mysqli_num_rows($today_exams_result) > 0): ?>
                        <?php while ($exam = mysqli_fetch_assoc($today_exams_result)): ?>
                            <?php 
                                $attendance_count = getAttendanceCount($conn, $exam['exam_id']);
                                $total_students = getTotalStudents($conn, $exam['exam_id']);
                                $attendance_percentage = $total_students > 0 ? ($attendance_count / $total_students) * 100 : 0;
                            ?>
                            <div class="exam-row" onclick="window.location.href='examDetails.php?id=<?php echo $exam['exam_id']; ?>'">
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['programme_id']); ?></div>
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['subject_name'] ?? 'Unknown Subject'); ?></div>
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['subject_id']); ?></div>
                                <div class="exam-cell"><?php echo date('H:i', strtotime($exam['start_time'])) . '-' . date('H:i', strtotime($exam['end_time'])); ?></div>
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['venue']); ?></div>
                                <div class="exam-cell">
                                    <?php if ($total_students > 0): ?>
                                        <div class="progress-container">
                                            <div class="progress-bar" style="width: <?php echo $attendance_percentage; ?>%"></div>
                                        </div>
                                        <span class="attendance-count"><?php echo $attendance_count; ?>/<?php echo $total_students; ?></span>
                                    <?php else: ?>
                                        <span class="attendance-count" style="color: #999;">Not Started</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-exams">No exams scheduled for today</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- For the upcoming exams -->
            <div class="exam-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>Upcoming Exam Sessions</h2>
                </div>

                <div class="exam-table">
                    <div class="exam-header">
                        <div class="exam-cell">Course</div>
                        <div class="exam-cell">Subject</div>
                        <div class="exam-cell">Subject ID</div>
                        <div class="exam-cell">Date</div>
                        <div class="exam-cell">Time</div>
                        <div class="exam-cell">Venue</div>
                        <div class="exam-cell">Attendances</div>
                    </div>
                    
                    <?php if (mysqli_num_rows($upcoming_exams_result) > 0): ?>
                        <?php while ($exam = mysqli_fetch_assoc($upcoming_exams_result)): ?>
                            <?php 
                                $attendance_count = getAttendanceCount($conn, $exam['exam_id']);
                                $total_students = getTotalStudents($conn, $exam['exam_id']);
                                $attendance_percentage = $total_students > 0 ? ($attendance_count / $total_students) * 100 : 0;
                            ?>
                            <div class="exam-row" onclick="window.location.href='examDetails.php?id=<?php echo $exam['exam_id']; ?>'">
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['programme_id']); ?></div>
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['subject_name'] ?? 'Unknown Subject'); ?></div>
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['subject_id']); ?></div>
                                <div class="exam-cell"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></div>
                                <div class="exam-cell"><?php echo date('H:i', strtotime($exam['start_time'])) . '-' . date('H:i', strtotime($exam['end_time'])); ?></div>
                                <div class="exam-cell"><?php echo htmlspecialchars($exam['venue']); ?></div>
                                <div class="exam-cell">
                                    <?php if ($total_students > 0): ?>
                                        <div class="progress-container">
                                            <div class="progress-bar" style="width: <?php echo $attendance_percentage; ?>%"></div>
                                        </div>
                                        <span class="attendance-count"><?php echo $attendance_count; ?>/<?php echo $total_students; ?></span>
                                    <?php else: ?>
                                        <span class="attendance-count" style="color: #999;">Not Started</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-exams">No upcoming exams in the next 7 days</div>
                    <?php endif; ?>
                </div>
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

    document.addEventListener('DOMContentLoaded', function() {
        const messages = document.querySelectorAll('.message');
        
        messages.forEach(function(message) {
            // Add fade-out animation after 4.5 seconds
            setTimeout(function() {
                message.style.transition = 'opacity 0.5s ease-out';
                message.style.opacity = '0';
                
                // Remove the message completely after fade-out
                setTimeout(function() {
                    message.remove();
                }, 500);
            }, 4500);
        });
    });
</script>
</body>
</html>

<?php
mysqli_close($conn);
?>