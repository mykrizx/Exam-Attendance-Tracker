<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if user is logged in and is admin
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'admin') {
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

// Get available venues
function getAvailableVenues($conn, $selectedDate, $startTime, $endTime) {
    $date = mysqli_real_escape_string($conn, $selectedDate);
    $start = mysqli_real_escape_string($conn, $startTime);
    $end = mysqli_real_escape_string($conn, $endTime);
    
    // Find venues that are not booked at the given time, or where the previous exam has ended 1 hour before the new start time
    $query = "SELECT v.* FROM venue v
              WHERE v.venue_id NOT IN (
                SELECT e.venue_id FROM exam e
                WHERE e.exam_date = '$date'
                AND (
                    (e.start_time <= '$end' AND e.end_time >= '$start')
                    OR (
                        e.end_time > DATE_SUB('$start', INTERVAL 1 HOUR)
                    )
                )
              )";
    
    $result = mysqli_query($conn, $query);
    return $result;
}

// Check if we're editing an exam
$isEditing = false;
$editExamId = null;
$examData = null;

if (isset($_GET['exam_id'])) {
    $isEditing = true;
    $editExamId = mysqli_real_escape_string($conn, $_GET['exam_id']);
    
    // Fetch exam details
    $examQuery = "SELECT * FROM exam WHERE exam_id = '$editExamId'";
    $examResult = mysqli_query($conn, $examQuery);
    $examData = mysqli_fetch_assoc($examResult);
    
    if (!$examData) {
        header("Location: adminDashboard.php");
        exit();
    }
}

// Get all venues
function getAllVenues($conn) {
    $query = "SELECT * FROM venue ORDER BY venue_name";
    $result = mysqli_query($conn, $query);
    return $result;
}

// Get all programmes
function getProgrammes($conn) {
    $query = "SELECT * FROM programme ORDER BY programme_id";
    $result = mysqli_query($conn, $query);
    return $result;
}

// Get subjects by programme
function getSubjectsByProgramme($conn, $programmeId) {
    $programmeId = mysqli_real_escape_string($conn, $programmeId);
    $query = "SELECT s.* FROM subject s
              JOIN programme_subject ps ON s.subject_id = ps.subject_id
              WHERE ps.programme_id = '$programmeId'
              ORDER BY s.subject_id";
    $result = mysqli_query($conn, $query);
    return $result;
}

// Get intakes for a programme
function getIntakes($conn, $programmeId) {
    $programmeId = mysqli_real_escape_string($conn, $programmeId);
    $query = "SELECT DISTINCT intake FROM student
              WHERE programme_id = '$programmeId'
              ORDER BY intake DESC";
    $result = mysqli_query($conn, $query);
    return $result;
}

// Count students in a specific programme, intake, and subject
function countStudents($conn, $programmeId, $intake, $subjectId) {
    $programmeId = mysqli_real_escape_string($conn, $programmeId);
    $intake = mysqli_real_escape_string($conn, $intake);
    $subjectId = mysqli_real_escape_string($conn, $subjectId);
    
    $query = "SELECT COUNT(*) as count FROM student s
              JOIN student_subject ss ON s.student_id = ss.student_id
              WHERE s.programme_id = '$programmeId'
              AND s.intake = '$intake'
              AND ss.subject_id = '$subjectId'";
    
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'];
}

// Create exam attendance table for a specific exam
function createExamAttendanceTable($conn, $exam_id) {
    $table_name = "exam_attendance_" . $exam_id;
    
    // Drop table if it exists
    $drop_sql = "DROP TABLE IF EXISTS `$table_name`";
    if (!mysqli_query($conn, $drop_sql)) {
        throw new Exception("Error dropping table: " . mysqli_error($conn));
    }
    
    // Create new table
    $create_sql = "CREATE TABLE `$table_name` (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(20) NOT NULL,
        student_name VARCHAR(100) NOT NULL,
        programme_id VARCHAR(20) NOT NULL,
        intake VARCHAR(20) NOT NULL,
        attendance_status ENUM('present','absent','late','barred','absent_mc') DEFAULT NULL,
        time_in TIME DEFAULT NULL,
        time_out TIME DEFAULT NULL,
        seat_number VARCHAR(10) DEFAULT NULL,
        remarks TEXT,
        mc_path VARCHAR(255),
        UNIQUE KEY (student_id)
    )";
    
    if (!mysqli_query($conn, $create_sql)) {
        throw new Exception("Error creating attendance table: " . mysqli_error($conn));
    }
    
    return true;
}

// Enlist students for exam 
function enlistStudentsForExam($conn, $exam_id) {
    // Get exam details
    $exam_query = "SELECT subject_id, programme_id, intake FROM exam WHERE exam_id = ?";
    $stmt = mysqli_prepare($conn, $exam_query);
    mysqli_stmt_bind_param($stmt, 'i', $exam_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$exam_row = mysqli_fetch_assoc($result)) {
        throw new Exception("Exam not found");
    }
    
    $subject_id = $exam_row['subject_id'];
    $programme_id = $exam_row['programme_id'];
    $intake = $exam_row['intake'];
    
    mysqli_stmt_close($stmt);
    
    // Get students for this exam
    $student_query = "SELECT s.student_id, u.full_name, s.programme_id, s.intake
                     FROM student s
                     JOIN student_subject ss ON s.student_id = ss.student_id
                     JOIN users u ON s.student_id = u.user_id
                     WHERE s.programme_id = ? 
                     AND s.intake = ? 
                     AND ss.subject_id = ?";
    
    $stmt = mysqli_prepare($conn, $student_query);
    mysqli_stmt_bind_param($stmt, 'sss', $programme_id, $intake, $subject_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $table_name = "exam_attendance_" . $exam_id;
    $students_added = 0;
    
    // Insert each student into the attendance table
    while ($student = mysqli_fetch_assoc($result)) {
        $insert_query = "INSERT INTO `$table_name` (student_id, student_name, programme_id, intake) 
                        VALUES (?, ?, ?, ?)";
        
        $insert_stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($insert_stmt, 'ssss', 
            $student['student_id'], 
            $student['full_name'], 
            $student['programme_id'], 
            $student['intake']
        );
        
        if (!mysqli_stmt_execute($insert_stmt)) {
            throw new Exception("Error inserting student: " . mysqli_error($conn));
        }
        
        mysqli_stmt_close($insert_stmt);
        $students_added++;
    }
    
    mysqli_stmt_close($stmt);
    
    return $students_added;
}

// Assign seats for exam students
function assignSeatsForExam($conn, $exam_id) {
    $table_name = "exam_attendance_" . $exam_id;
    
    // Get all students for this exam in ascending order by student_id
    $student_query = "SELECT student_id FROM `$table_name` ORDER BY student_id ASC";
    $result = mysqli_query($conn, $student_query);
    
    if (!$result) {
        throw new Exception("Error getting students: " . mysqli_error($conn));
    }
    
    $current_row = 'A';
    $current_seat = 1;
    $seats_assigned = 0;
    
    while ($student = mysqli_fetch_assoc($result)) {
        // Format seat number (e.g., A01, B10)
        $seat = $current_row . str_pad($current_seat, 2, '0', STR_PAD_LEFT);
        
        // Update the student's seat assignment
        $update_query = "UPDATE `$table_name` SET seat_number = ? WHERE student_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, 'ss', $seat, $student['student_id']);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error assigning seat: " . mysqli_error($conn));
        }
        
        mysqli_stmt_close($stmt);
        
        // Move to next seat
        $current_seat++;
        $seats_assigned++;
        
        // If we've filled a row (10 seats), move to next row
        if ($current_seat > 10) {
            $current_seat = 1;
            $current_row = chr(ord($current_row) + 1);
        }
    }
    
    return $seats_assigned;
}

// Assign invigilators for exam (1 per 30 students, minimum 2)
function assignInvigilatorsForExam($conn, $exam_id) {
    $table_name = "exam_attendance_" . $exam_id;
    
    // Count students
    $count_query = "SELECT COUNT(*) as student_count FROM `$table_name`";
    $result = mysqli_query($conn, $count_query);
    $row = mysqli_fetch_assoc($result);
    $student_count = $row['student_count'];
    
    // Calculate required invigilators (1 per 30 students, minimum 2)
    $required_invigilators = max(2, ceil($student_count / 30));
    
    // Clear existing assignments
    $delete_query = "DELETE FROM exam_invigilator WHERE exam_id = ?";
    $stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($stmt, 'i', $exam_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    // Get random invigilators
    $invigilator_query = "SELECT invigilator_id FROM invigilator ORDER BY RAND() LIMIT ?";
    $stmt = mysqli_prepare($conn, $invigilator_query);
    mysqli_stmt_bind_param($stmt, 'i', $required_invigilators);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $assigned_count = 0;
    
    // Assign each invigilator
    while ($invigilator = mysqli_fetch_assoc($result)) {
        $insert_query = "INSERT INTO exam_invigilator (exam_id, invigilator_id) VALUES (?, ?)";
        $insert_stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($insert_stmt, 'is', $exam_id, $invigilator['invigilator_id']);
        
        if (!mysqli_stmt_execute($insert_stmt)) {
            throw new Exception("Error assigning invigilator: " . mysqli_error($conn));
        }
        
        mysqli_stmt_close($insert_stmt);
        $assigned_count++;
    }
    
    mysqli_stmt_close($stmt);
    
    return $assigned_count;
}

// Complete exam setup
function setupCompleteExam($conn, $exam_id) {
    try {
        // 1. Create attendance table
        createExamAttendanceTable($conn, $exam_id);
        
        // 2. Enlist students
        $students_added = enlistStudentsForExam($conn, $exam_id);
        
        // 3. Assign seats
        $seats_assigned = assignSeatsForExam($conn, $exam_id);
        
        // 4. Assign invigilators
        $invigilators_assigned = assignInvigilatorsForExam($conn, $exam_id);
        
        return [
            'success' => true,
            'students_added' => $students_added,
            'seats_assigned' => $seats_assigned,
            'invigilators_assigned' => $invigilators_assigned
        ];
        
    } catch (Exception $e) {
        throw new Exception("Error setting up exam: " . $e->getMessage());
    }
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_exam'])) {

    if (isset($_POST['edit_exam_id'])) {
        // Update existing exam instead of creating new one
        $editExamId = mysqli_real_escape_string($conn, $_POST['edit_exam_id']);
        
        // Delete existing exam and recreate (or update logic as needed)
        $deleteQuery = "DELETE FROM exam WHERE exam_id = '$editExamId'";
        mysqli_query($conn, $deleteQuery);
        
        // Drop existing attendance table
        $attendanceTable = "exam_attendance_" . $editExamId;
        mysqli_query($conn, "DROP TABLE IF EXISTS `$attendanceTable`");
        
        // Delete invigilator assignments
        mysqli_query($conn, "DELETE FROM exam_invigilator WHERE exam_id = '$editExamId'");
    }
    
    $sessions = $_POST['sessions'];
    $success = true;
    
    mysqli_begin_transaction($conn);
    
    try {
        foreach ($sessions as $session) {
            $venue_id = mysqli_real_escape_string($conn, $session['venue_id']);
            $exam_date = mysqli_real_escape_string($conn, $session['exam_date']);
            $start_time = mysqli_real_escape_string($conn, $session['start_time']);
            $end_time = mysqli_real_escape_string($conn, $session['end_time']);
            $exam_type = mysqli_real_escape_string($conn, $session['exam_type']);
            
            // Get venue name for the record
            $venueQuery = "SELECT venue_name FROM venue WHERE venue_id = ?";
            $stmt = mysqli_prepare($conn, $venueQuery);
            mysqli_stmt_bind_param($stmt, 's', $venue_id);
            mysqli_stmt_execute($stmt);
            $venueResult = mysqli_stmt_get_result($stmt);
            $venueRow = mysqli_fetch_assoc($venueResult);
            $venue_name = $venueRow['venue_name'];
            mysqli_stmt_close($stmt);
            
            // Process each course in the session
            foreach ($session['courses'] as $course) {
                $programme_id = mysqli_real_escape_string($conn, $course['course_id']);
                $intake = mysqli_real_escape_string($conn, $course['intake']);
                $subject_id = mysqli_real_escape_string($conn, $course['subject_id']);
                
                // Insert exam record using prepared statement
                $insertQuery = "INSERT INTO exam (subject_id, programme_id, intake, exam_type, exam_date, start_time, end_time, venue, venue_id) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $insertQuery);
                mysqli_stmt_bind_param($stmt, 'sssssssss', 
                    $subject_id, $programme_id, $intake, $exam_type, 
                    $exam_date, $start_time, $end_time, $venue_name, $venue_id
                );
                
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Error creating exam: " . mysqli_error($conn));
                }
                
                $exam_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
                
                // Use PHP functions instead of stored procedures
                $setup_result = setupCompleteExam($conn, $exam_id);
                
                // Optional: Log the results
                error_log("Exam $exam_id setup completed: " . 
                         "{$setup_result['students_added']} students, " .
                         "{$setup_result['seats_assigned']} seats, " .
                         "{$setup_result['invigilators_assigned']} invigilators");
            }
        }
        
        mysqli_commit($conn);
        $successMessage = isset($_POST['edit_exam_id']) ? "Exams have been successfully updated!" : "Exams have been successfully created!";
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $errorMessage = $e->getMessage();
        $success = false;
        error_log("Exam creation error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan for Examination</title>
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
            transition: transform 0.3s;
        }
        
        .profile-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .profile-icon:hover, .settings-icon:hover, .nofitication-icon:hover {
            transform: scale(1.1);
        }
        
        .settings-icon, .nofitication-icon {
            width: 20px;
            height: 20px;
        }
        
        main {
            flex-grow: 1;
            padding: 20px;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 30px;
            color: var(--text-color);
            background-color: var(--container-bg);
            padding: 15px;
            border-radius: 10px;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
        }
        
        .exam-session {
            background-color: var(--container-bg);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
        }
        
        .session-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .course-container {
            background-color: var(--input-readonly-bg);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            box-sizing: border-box;
            width: 100%;
        }

        .form-group {
            margin-bottom: 15px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-col {
            flex: 1;
            min-width: 150px;
            max-width: 100%;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--text-color);
        }

        select:focus,
        input[type="date"]:focus,
        input[type="time"]:focus,
        input[type="text"]:focus {
        outline: none;
        border-color: orange;
        box-shadow: 0 0 5px 2px rgba(255, 165, 0, 0.5);
        }
        
        select, input[type="date"], input[type="time"] {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            box-sizing: border-box;
            background-color: var(--input-bg);
            color: var(--text-color);
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background-color: var(--button-bg);
            color: var(--button-text);
        }
        
        .btn-primary:hover {
            background-color: var(--button-hover-bg);
        }
        
        .btn-danger {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background-color: var(--danger-color);
            color: var(--danger-bg);
        }

        
        .icon-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            border: 1px solid var(--border-color);
            background-color: var(--input-bg);
            cursor: pointer;
            margin-left: 5px;
            font-size: 16px;
            color: var(--text-color);
        }
        
        .icon-btn:hover {
            background-color: var(--hover-bg);
        }
        
        .summary {
            background-color: var(--container-bg);
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--box-shadow);
            margin-top: 30px;
            border: 1px solid var(--border-color);
        }
        
        .summary-title {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .student-count {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .actions {
            margin-top: 30px;
            text-align: right;
        }
        
        .message {
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .success {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }
        
        .error {
            background-color: var(--danger-bg);
            color: var(--danger-color);
            border: 1px solid var(--danger-color);
        }
        
        .add-session-link {
            display: block;
            text-align: left;
            margin: 15px 0;
            color: var(--secondary-text);
            text-decoration: underline;
            cursor: pointer;
        }
        
        .add-session-link:hover {
            color: var(--text-color);
        }
        
        .exam-footer, .summary-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .exam-footer {
            margin-top: 15px;
        }
        
        @media screen and (max-width: 768px) {
            .form-row {
                flex-direction: column;
            }
            
            .form-col {
                width: 100%;
                min-width: 100%;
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
        <div class="page-title">
            <h1><?php echo $isEditing ? 'Edit Examination' : 'Plan for Examination'; ?></h1>
        </div>
        
        <?php if (isset($successMessage)): ?>
            <div class="message success">
                <?php echo $successMessage; ?>
                <span id="countdown">You will be redirected to Admin Dashboard in 3 seconds...</span>
            </div>
            <script>
                let countdownTime = 3;
                const countdownElement = document.getElementById('countdown');
                
                const countdownTimer = setInterval(function() {
                    countdownTime--;
                    countdownElement.textContent = `You will be redirected to Admin Dashboard in ${countdownTime} seconds...`;
                    
                    if (countdownTime <= 0) {
                        clearInterval(countdownTimer);
                        window.location.href = 'adminDashboard.php';
                    }
                }, 1000);
            </script>
        <?php endif; ?>
        
        <?php if (isset($errorMessage)): ?>
            <div class="message error"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        
        <form id="examPlanForm" method="post" action="">
            <?php if ($isEditing): ?>
                <input type="hidden" name="edit_exam_id" value="<?php echo $editExamId; ?>">
            <?php endif; ?>
            <div id="examSessions">
                <!-- First exam session (template) -->
                <div class="exam-session" data-session-index="0">
                    <div class="session-header">
                        <h2>Exam Session</h2>
                        <button type="button" class="btn btn-danger remove-session" style="display: none;">Remove Session</button>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="exam_date_0">Exam Date:</label>
                                <input type="date" id="exam_date_0" name="sessions[0][exam_date]" required 
                                       value="<?php echo $isEditing ? $examData['exam_date'] : ''; ?>" 
                                       onchange="updateVenueAvailability(0)">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="exam_type_0">Exam Type:</label>
                                <select id="exam_type_0" name="sessions[0][exam_type]" required>
                                    <option value="" disabled <?php echo !$isEditing ? 'selected' : ''; ?>>Select Exam Type</option>
                                    <option value="final exam" <?php echo ($isEditing && $examData['exam_type'] == 'final exam') ? 'selected' : ''; ?>>Final Exam</option>
                                    <option value="mock exam" <?php echo ($isEditing && $examData['exam_type'] == 'mock exam') ? 'selected' : ''; ?>>Mock Exam</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="start_time_0">Start Time:</label>
                                <input type="time" id="start_time_0" name="sessions[0][start_time]" required 
                                       value="<?php echo $isEditing ? $examData['start_time'] : ''; ?>" 
                                       onchange="updateVenueAvailability(0)">
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="end_time_0">End Time:</label>
                                <input type="time" id="end_time_0" name="sessions[0][end_time]" required 
                                       value="<?php echo $isEditing ? $examData['end_time'] : ''; ?>" 
                                       onchange="updateVenueAvailability(0)">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="venue_id_0">Venue:</label>
                        <select id="venue_id_0" name="sessions[0][venue_id]" required>
                            <option value="" disabled selected>Select a Venue</option>
                            <?php
                            $venues = getAllVenues($conn);
                            while ($venue = mysqli_fetch_assoc($venues)) {
                                echo "<option value='" . $venue['venue_id'] . "' data-capacity='" . $venue['capacity'] . "'>" . 
                                     $venue['venue_name'] . " (Floor " . $venue['floor'] . ") - Capacity: " . $venue['capacity'] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <br>
                    
                    <div class="courses-container" data-session-index="0">
                        <div class="course-container" data-course-index="0">
                            <div class="form-row">
                                
                                <div class="form-col">
                                    <div class="form-group">
                                        <label for="course_id_0_0">Programme:</label>
                                        <select id="course_id_0_0" name="sessions[0][courses][0][course_id]" required onchange="updateIntakes(0, 0)">
                                            <option value="" disabled selected>Select Programme</option>
                                            <?php
                                            $programmes = getProgrammes($conn);
                                            while ($programme = mysqli_fetch_assoc($programmes)) {
                                                echo "<option value='" . $programme['programme_id'] . "'>" . 
                                                     $programme['programme_id'] . " - " . $programme['programme_name'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-col">
                                    <div class="form-group">
                                        <label for="intake_0_0">Intake:</label>
                                        <select id="intake_0_0" name="sessions[0][courses][0][intake]" required disabled>
                                            <option value="">Select Intake</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="subject_id_0_0">Subject:</label>
                                <select id="subject_id_0_0" name="sessions[0][courses][0][subject_id]" required disabled onchange="updateStudentCount(0, 0)">
                                    <option value="">Select Subject</option>
                                </select>
                            </div>
                            
                            <div class="exam-footer">
                                <span class="student-count-display" id="student_count_0_0">Student Count: 0</span>
                                <div>
                                    <button type="button" class="icon-btn add-course" onclick="addCourse(0)">+</button>
                                    <button type="button" class="icon-btn remove-course" onclick="removeCourse(0, 0)" style="display: none;">-</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="add-session-link" onclick="addSession()">+ Add Another Session</div>
                </div>
            </div>
            
            <div class="summary">
                <div class="summary-title">
                    <h3>Examination Summary</h3>
                </div>
                <div class="summary-footer">
                    <p class="student-count">Total Students: <span id="totalStudentCount">0</span></p>
                    <button type="submit" class="btn btn-primary" name="create_exam" id="submitBtn">
                        <?php echo $isEditing ? 'Update Exam' : 'Apply'; ?>
                    </button>
                </div>
            </div>
        </form>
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

        let sessionCount = 1;
        let courseCountPerSession = [1]; // Track number of courses for each session
        let totalStudents = 0;
        
        // Add a new exam session
        function addSession() {
            const sessionsContainer = document.getElementById('examSessions');
            const newSessionIndex = sessionCount;
            
            // Remove all add-session-link elements from previous sessions
            const existingLinks = document.querySelectorAll('.add-session-link');
            existingLinks.forEach(link => {
                link.remove();
            });
            
            // Clone the first session as a template
            const template = document.querySelector('.exam-session').cloneNode(true);
            template.setAttribute('data-session-index', newSessionIndex);
            
            // Update all the IDs and names in the cloned template
            const inputs = template.querySelectorAll('input, select');
            inputs.forEach(input => {
                const name = input.getAttribute('name');
                if (name) {
                    input.setAttribute('name', name.replace(/\[0\]/, `[${newSessionIndex}]`));
                }
                
                const id = input.getAttribute('id');
                if (id) {
                    input.setAttribute('id', id.replace(/_0/, `_${newSessionIndex}`));
                }
                
                // Clear selected values
                if (input.tagName === 'SELECT') {
                    input.selectedIndex = 0;
                } else if (input.type !== 'button') {
                    input.value = '';
                }
            });
            
            // Update event handlers
            const dateInput = template.querySelector(`#exam_date_${newSessionIndex}`);
            const startTimeInput = template.querySelector(`#start_time_${newSessionIndex}`);
            const endTimeInput = template.querySelector(`#end_time_${newSessionIndex}`);
            
            dateInput.setAttribute('onchange', `updateVenueAvailability(${newSessionIndex})`);
            startTimeInput.setAttribute('onchange', `updateVenueAvailability(${newSessionIndex})`);
            endTimeInput.setAttribute('onchange', `updateVenueAvailability(${newSessionIndex})`);
            
            // Reset courses container for the new session
            const coursesContainer = template.querySelector('.courses-container');
            coursesContainer.setAttribute('data-session-index', newSessionIndex);
            
            // Keep only one course in the new session
            const courseContainers = coursesContainer.querySelectorAll('.course-container');
            for (let i = 1; i < courseContainers.length; i++) {
                coursesContainer.removeChild(courseContainers[i]);
            }
            
            // Update the first course container
            const firstCourseContainer = coursesContainer.querySelector('.course-container');
            firstCourseContainer.setAttribute('data-course-index', '0');
            
            const courseSelect = firstCourseContainer.querySelector(`select[id^="course_id_"]`);
            courseSelect.setAttribute('id', `course_id_${newSessionIndex}_0`);
            courseSelect.setAttribute('name', `sessions[${newSessionIndex}][courses][0][course_id]`);
            courseSelect.setAttribute('onchange', `updateIntakes(${newSessionIndex}, 0)`);
            
            const intakeSelect = firstCourseContainer.querySelector(`select[id^="intake_"]`);
            intakeSelect.setAttribute('id', `intake_${newSessionIndex}_0`);
            intakeSelect.setAttribute('name', `sessions[${newSessionIndex}][courses][0][intake]`);
            intakeSelect.disabled = true;
            intakeSelect.innerHTML = '<option value="">Select Intake</option>';
            
            const subjectSelect = firstCourseContainer.querySelector(`select[id^="subject_id_"]`);
            subjectSelect.setAttribute('id', `subject_id_${newSessionIndex}_0`);
            subjectSelect.setAttribute('name', `sessions[${newSessionIndex}][courses][0][subject_id]`);
            subjectSelect.setAttribute('onchange', `updateStudentCount(${newSessionIndex}, 0)`);
            subjectSelect.disabled = true;
            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
            
            const studentCountDisplay = firstCourseContainer.querySelector('.student-count-display');
            studentCountDisplay.setAttribute('id', `student_count_${newSessionIndex}_0`);
            studentCountDisplay.textContent = 'Student Count: 0';
            
            const addCourseBtn = firstCourseContainer.querySelector('.add-course');
            addCourseBtn.setAttribute('onclick', `addCourse(${newSessionIndex})`);
            
            const removeCourseBtn = firstCourseContainer.querySelector('.remove-course');
            removeCourseBtn.setAttribute('onclick', `removeCourse(${newSessionIndex}, 0)`);
            removeCourseBtn.style.display = 'none';
            
            // Make Remove Session button visible for all sessions
            const removeSessionBtns = document.querySelectorAll('.remove-session');
            removeSessionBtns.forEach(btn => {
                btn.style.display = 'block';
            });
            
            // Update remove session button
            const removeSessionBtn = template.querySelector('.remove-session');
            removeSessionBtn.style.display = 'block';
            removeSessionBtn.setAttribute('onclick', `removeSession(${newSessionIndex})`);
            
            // Keep "+ Add Another Session" link in the newest session only
            let addSessionLink = template.querySelector('.add-session-link');
            if (!addSessionLink) {
                addSessionLink = document.createElement('div');
                addSessionLink.className = 'add-session-link';
                addSessionLink.textContent = '+ Add Another Session';
                template.appendChild(addSessionLink);
            }
            addSessionLink.setAttribute('onclick', 'addSession()');
            
            // Append the new session
            sessionsContainer.appendChild(template);
            
            // Update tracking arrays
            courseCountPerSession[newSessionIndex] = 1;
            sessionCount++;
        }
        
        // Remove an exam session
        function removeSession(sessionIndex) {
            if (sessionCount > 1) {
                const session = document.querySelector(`.exam-session[data-session-index="${sessionIndex}"]`);
                if (session) {
                    // Deduct student count from total
                    const courseContainers = session.querySelectorAll('.course-container');
                    courseContainers.forEach(container => {
                        const courseIndex = container.getAttribute('data-course-index');
                        const countElement = document.getElementById(`student_count_${sessionIndex}_${courseIndex}`);
                        const countText = countElement.textContent;
                        const count = parseInt(countText.match(/\d+/)[0]);
                        totalStudents -= count;
                    });
                    
                    // Check if this is the last session
                    const isLastSession = sessionIndex === sessionCount - 1;
                    
                    // Remove the session
                    session.remove();
                    sessionCount--;
                    
                    // If there's only one session left, hide its remove button
                    if (sessionCount === 1) {
                        const lastRemoveBtn = document.querySelector('.remove-session');
                        if (lastRemoveBtn) {
                            lastRemoveBtn.style.display = 'none';
                        }
                    }
                    
                    // If we removed the last session, add the "+ Add Another Session" link to the new last session
                    if (isLastSession && sessionCount > 0) {
                        const newLastSession = document.querySelector(`.exam-session[data-session-index="${sessionCount-1}"]`);
                        if (newLastSession && !newLastSession.querySelector('.add-session-link')) {
                            const addLink = document.createElement('div');
                            addLink.className = 'add-session-link';
                            addLink.textContent = '+ Add Another Session';
                            addLink.setAttribute('onclick', 'addSession()');
                            newLastSession.appendChild(addLink);
                        }
                    }
                    
                    // Update total student count display
                    document.getElementById('totalStudentCount').textContent = totalStudents;
                }
            }
        }

        function updateVenueAvailability(sessionIndex) {
            const examDate = document.getElementById(`exam_date_${sessionIndex}`).value;
            const startTime = document.getElementById(`start_time_${sessionIndex}`).value;
            const endTime = document.getElementById(`end_time_${sessionIndex}`).value;
            const venueSelect = document.getElementById(`venue_id_${sessionIndex}`);
            
            // Only proceed if all three values are selected
            if (!examDate || !startTime || !endTime) {
                return;
            }
            
            // AJAX request to get available venues
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'get_available_venues.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (this.status === 200) {
                    try {
                        const venues = JSON.parse(this.responseText);
                        // Store current selection if any
                        const currentSelection = venueSelect.value;
                        
                        // Clear select options except the first one (prompt)
                        venueSelect.innerHTML = '<option value="">Select a Venue</option>';
                        
                        // Add available venues
                        venues.forEach(venue => {
                            const option = document.createElement('option');
                            option.value = venue.venue_id;
                            option.setAttribute('data-capacity', venue.capacity);
                            option.textContent = `${venue.venue_name} (Floor ${venue.floor}) - Capacity: ${venue.capacity}`;
                            
                            // If this was previously selected, select it again
                            if (venue.venue_id === currentSelection) {
                                option.selected = true;
                            }
                            
                            venueSelect.appendChild(option);
                        });
                        
                        // If there are no venues available, show an alert
                        if (venues.length === 0) {
                            alert('No venues are available for the selected date and time.');
                        }
                    } catch (e) {
                        console.error('Error parsing JSON response:', e);
                    }
                }
            };
            xhr.send(`exam_date=${encodeURIComponent(examDate)}&start_time=${encodeURIComponent(startTime)}&end_time=${encodeURIComponent(endTime)}`);
        }

        // Update intakes when programme is selected
        function updateIntakes(sessionIndex, courseIndex) {
            const programmeId = document.getElementById(`course_id_${sessionIndex}_${courseIndex}`).value;
            const intakeSelect = document.getElementById(`intake_${sessionIndex}_${courseIndex}`);
            const subjectSelect = document.getElementById(`subject_id_${sessionIndex}_${courseIndex}`);
            
            // Reset and disable intakes and subjects until program is selected
            intakeSelect.innerHTML = '<option value="">Select Intake</option>';
            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
            
            // Reset student count
            document.getElementById(`student_count_${sessionIndex}_${courseIndex}`).textContent = 'Student Count: 0';
            updateTotalStudentCount();
            
            if (!programmeId) {
                intakeSelect.disabled = true;
                subjectSelect.disabled = true;
                return;
            }
            
            // Enable the intake dropdown
            intakeSelect.disabled = false;
            
            // AJAX request to get intakes for the selected programme
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'get_intakes.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (this.status === 200) {
                    try {
                        const intakes = JSON.parse(this.responseText);
                        
                        intakes.forEach(intake => {
                            const option = document.createElement('option');
                            option.value = intake;
                            option.textContent = intake;
                            intakeSelect.appendChild(option);
                        });
                        
                        // Also get subjects for this programme
                        updateSubjects(sessionIndex, courseIndex, programmeId);
                    } catch (e) {
                        console.error('Error parsing JSON response:', e);
                    }
                }
            };
            xhr.send(`programme_id=${encodeURIComponent(programmeId)}`);
        }

        // Update subjects when programme is selected
        function updateSubjects(sessionIndex, courseIndex, programmeId) {
            const subjectSelect = document.getElementById(`subject_id_${sessionIndex}_${courseIndex}`);
            
            // Enable the subject dropdown
            subjectSelect.disabled = false;
            
            // AJAX request to get subjects for the selected programme
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'get_subjects.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (this.status === 200) {
                    try {
                        const subjects = JSON.parse(this.responseText);
                        
                        // Reset dropdown
                        subjectSelect.innerHTML = '<option value="">Select Subject</option>';
                        
                        subjects.forEach(subject => {
                            const option = document.createElement('option');
                            option.value = subject.subject_id;
                            option.textContent = `${subject.subject_id} - ${subject.subject_name}`;
                            subjectSelect.appendChild(option);
                        });
                    } catch (e) {
                        console.error('Error parsing JSON response:', e);
                    }
                }
            };
            xhr.send(`programme_id=${encodeURIComponent(programmeId)}`);
        }

        // Update student count based on programme, intake and subject selection
        function updateStudentCount(sessionIndex, courseIndex) {
            const programmeId = document.getElementById(`course_id_${sessionIndex}_${courseIndex}`).value;
            const intake = document.getElementById(`intake_${sessionIndex}_${courseIndex}`).value;
            const subjectId = document.getElementById(`subject_id_${sessionIndex}_${courseIndex}`).value;
            const countDisplay = document.getElementById(`student_count_${sessionIndex}_${courseIndex}`);
            
            // Get current count from display (for updating total)
            const currentCountText = countDisplay.textContent;
            const match = currentCountText.match(/\d+/);
            const currentCount = match ? parseInt(match[0]) : 0;
            
            // Reset if any value is not selected
            if (!programmeId || !intake || !subjectId) {
                countDisplay.textContent = 'Student Count: 0';
                // Update total by subtracting the previous count
                totalStudents -= currentCount;
                document.getElementById('totalStudentCount').textContent = totalStudents;
                return;
            }
            
            // AJAX request to get student count
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'get_student_count.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (this.status === 200) {
                    try {
                        const response = JSON.parse(this.responseText);
                        const newCount = response.count;
                        
                        // Update the display
                        countDisplay.textContent = `Student Count: ${newCount}`;
                        
                        // Update the total student count
                        totalStudents = parseInt(totalStudents) - parseInt(currentCount) + parseInt(newCount);
                        document.getElementById('totalStudentCount').textContent = totalStudents;
                        
                        // Check if venue capacity is sufficient
                        checkVenueCapacity(sessionIndex);
                    } catch (e) {
                        console.error('Error parsing JSON response:', e);
                    }
                }
            };
            xhr.send(`programme_id=${encodeURIComponent(programmeId)}&intake=${encodeURIComponent(intake)}&subject_id=${encodeURIComponent(subjectId)}`);
        }

        // Add a new course to a session
        function addCourse(sessionIndex) {
            const coursesContainer = document.querySelector(`.courses-container[data-session-index="${sessionIndex}"]`);
            const courseIndex = courseCountPerSession[sessionIndex];
            
            // Create new course container
            const courseContainer = document.createElement('div');
            courseContainer.className = 'course-container';
            courseContainer.setAttribute('data-course-index', courseIndex);
            
            // Set HTML content
            courseContainer.innerHTML = `
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="course_id_${sessionIndex}_${courseIndex}">Programme:</label>
                            <select id="course_id_${sessionIndex}_${courseIndex}" name="sessions[${sessionIndex}][courses][${courseIndex}][course_id]" required onchange="updateIntakes(${sessionIndex}, ${courseIndex})">
                                <option value="">Select Programme</option>
                                ${getProgrammeOptions()}
                            </select>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="intake_${sessionIndex}_${courseIndex}">Intake:</label>
                            <select id="intake_${sessionIndex}_${courseIndex}" name="sessions[${sessionIndex}][courses][${courseIndex}][intake]" required disabled>
                                <option value="">Select Intake</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="subject_id_${sessionIndex}_${courseIndex}">Subject:</label>
                    <select id="subject_id_${sessionIndex}_${courseIndex}" name="sessions[${sessionIndex}][courses][${courseIndex}][subject_id]" required disabled onchange="updateStudentCount(${sessionIndex}, ${courseIndex})">
                        <option value="">Select Subject</option>
                    </select>
                </div>
                
                <div class="exam-footer">
                    <span class="student-count-display" id="student_count_${sessionIndex}_${courseIndex}">Student Count: 0</span>
                    <div>
                        <button type="button" class="icon-btn add-course" onclick="addCourse(${sessionIndex})">+</button>
                        <button type="button" class="icon-btn remove-course" onclick="removeCourse(${sessionIndex}, ${courseIndex})">-</button>
                    </div>
                </div>
            `;
            
            // Append to container
            coursesContainer.appendChild(courseContainer);
            
            // Make all remove buttons visible for this session
            const removeBtns = coursesContainer.querySelectorAll('.remove-course');
            removeBtns.forEach(btn => {
                btn.style.display = 'inline-flex';
            });
            
            // Increment course count
            courseCountPerSession[sessionIndex]++;
        }

        // Remove a course from a session
        function removeCourse(sessionIndex, courseIndex) {
            const coursesContainer = document.querySelector(`.courses-container[data-session-index="${sessionIndex}"]`);
            const courseContainer = coursesContainer.querySelector(`.course-container[data-course-index="${courseIndex}"]`);
            
            // Get current student count to subtract from total
            const countDisplay = document.getElementById(`student_count_${sessionIndex}_${courseIndex}`);
            const countText = countDisplay.textContent;
            const count = parseInt(countText.match(/\d+/)[0]) || 0;
            
            // Remove the course container
            courseContainer.remove();
            
            // Update total student count
            totalStudents -= count;
            document.getElementById('totalStudentCount').textContent = totalStudents;
            
            // If only one course remains, hide its remove button
            if (courseCountPerSession[sessionIndex] === 2) { // 2 because we already decremented
                const lastRemoveBtn = coursesContainer.querySelector('.remove-course');
                if (lastRemoveBtn) {
                    lastRemoveBtn.style.display = 'none';
                }
            }
            
            // Decrement course count
            courseCountPerSession[sessionIndex]--;
            
            // Check venue capacity after removing a course
            checkVenueCapacity(sessionIndex);
        }

        // Helper function to get programme options HTML
        function getProgrammeOptions() {
            // This is a placeholder. In a real implementation, you'd load this from the server
            // For now, we'll get the options from the first programme select
            const firstProgrammeSelect = document.querySelector('select[id^="course_id_"]');
            return firstProgrammeSelect.innerHTML;
        }

        // Check if venue capacity is sufficient for all students
        function checkVenueCapacity(sessionIndex) {
            const venueSelect = document.getElementById(`venue_id_${sessionIndex}`);
            const venueOption = venueSelect.options[venueSelect.selectedIndex];
            
            if (!venueOption || !venueOption.value) {
                return; // No venue selected
            }
            
            const venueCapacity = parseInt(venueOption.getAttribute('data-capacity'));
            let sessionStudentCount = 0;
            
            // Count all students in this session
            const countDisplays = document.querySelectorAll(`.exam-session[data-session-index="${sessionIndex}"] .student-count-display`);
            countDisplays.forEach(display => {
                const countText = display.textContent;
                const count = parseInt(countText.match(/\d+/)[0]) || 0;
                sessionStudentCount += count;
            });
            
            // Check if capacity is exceeded
            if (sessionStudentCount > venueCapacity) {
                alert(`Warning: The selected venue has a capacity of ${venueCapacity}, but you have ${sessionStudentCount} students scheduled. Please select a larger venue or divide the exam into multiple sessions.`);
            }
        }

        // Function to update total student count (used when form loads or is modified)
        function updateTotalStudentCount() {
            totalStudents = 0; 
            const countDisplays = document.querySelectorAll('.student-count-display');
            countDisplays.forEach(display => {
                const countText = display.textContent;
                const match = countText.match(/\d+/);
                const count = match ? parseInt(match[0]) : 0;
                totalStudents = totalStudents + count; 
            });
            document.getElementById('totalStudentCount').textContent = totalStudents;
        }

        // Form validation before submission
        document.getElementById('examPlanForm').addEventListener('submit', function(event) {
            let isValid = true;
            let errorMessage = '';
            
            // Check if all required fields are filled
            const requiredFields = this.querySelectorAll('input[required], select[required]');
            requiredFields.forEach(field => {
                if (!field.value) {
                    isValid = false;
                    errorMessage = 'Please fill in all required fields.';
                    field.classList.add('error');
                } else {
                    field.classList.remove('error');
                }
            });
            
            // Check if end time is after start time for all sessions
            for (let i = 0; i < sessionCount; i++) {
                const startTime = document.getElementById(`start_time_${i}`);
                const endTime = document.getElementById(`end_time_${i}`);
                
                if (startTime && endTime && startTime.value && endTime.value) {
                    if (endTime.value <= startTime.value) {
                        isValid = false;
                        errorMessage = 'End time must be after start time for all sessions.';
                        endTime.classList.add('error');
                    }
                }
            }
            
            // Check if venue capacity is sufficient for all sessions
            for (let i = 0; i < sessionCount; i++) {
                checkVenueCapacity(i);
            }
            
            if (!isValid) {
                event.preventDefault();
                alert(errorMessage);
            }
        });

        // Initialize page when loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize session and course counters
            sessionCount = document.querySelectorAll('.exam-session').length;
            
            // Initialize course counters for each session
            courseCountPerSession = [];
            for (let i = 0; i < sessionCount; i++) {
                const coursesContainer = document.querySelector(`.courses-container[data-session-index="${i}"]`);
                courseCountPerSession[i] = coursesContainer.querySelectorAll('.course-container').length;
            }
            
            // Initialize total student count
            updateTotalStudentCount();
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize all remove buttons (hide for first course in each session)
            document.querySelectorAll('.courses-container').forEach(container => {
                const sessionIndex = container.getAttribute('data-session-index');
                const firstCourseRemoveBtn = container.querySelector('.course-container[data-course-index="0"] .remove-course');
                if (firstCourseRemoveBtn) {
                    firstCourseRemoveBtn.style.display = 'none';
                }
            });
        });

        // Pre-populate form if editing
        <?php if ($isEditing): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Pre-populate programme dropdown
            const programmeSelect = document.getElementById('course_id_0_0');
            programmeSelect.value = '<?php echo $examData['programme_id']; ?>';
            
            // Trigger change to populate intakes and subjects
            updateIntakes(0, 0);
            
            // Set timeout to allow AJAX calls to complete
            setTimeout(function() {
                document.getElementById('intake_0_0').value = '<?php echo $examData['intake']; ?>';
                document.getElementById('subject_id_0_0').value = '<?php echo $examData['subject_id']; ?>';
                document.getElementById('venue_id_0').value = '<?php echo $examData['venue_id']; ?>';
                
                // Trigger student count update
                updateStudentCount(0, 0);
            }, 1000);
        });
        <?php endif; ?>
        </script>
    </body>
</html>