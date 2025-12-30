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
        case 'exam_updated':
            $success_message = 'Exam has been successfully updated.';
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
        case 'delete_failed':
            $error_message = 'Failed to delete exam. Please try again.';
            break;
        default:
            $error_message = htmlspecialchars($_GET['error']);
            break;
    }
}

// Filter parameters
$filter_date = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';
$filter_programme = isset($_GET['programme_filter']) ? $_GET['programme_filter'] : 'all';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build the WHERE clause based on filters
$where_conditions = array();

// Date picker filters
$filter_start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$filter_end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$filter_specific_date = isset($_GET['specific_date']) ? $_GET['specific_date'] : '';

// Date filter
if (!empty($filter_specific_date)) {
    // Single specific date
    $specific_date = mysqli_real_escape_string($conn, $filter_specific_date);
    $where_conditions[] = "e.exam_date = '$specific_date'";
} elseif (!empty($filter_start_date) && !empty($filter_end_date)) {
    // Date range
    $start_date = mysqli_real_escape_string($conn, $filter_start_date);
    $end_date = mysqli_real_escape_string($conn, $filter_end_date);
    $where_conditions[] = "e.exam_date BETWEEN '$start_date' AND '$end_date'";
} elseif (!empty($filter_start_date)) {
    // From start date onwards
    $start_date = mysqli_real_escape_string($conn, $filter_start_date);
    $where_conditions[] = "e.exam_date >= '$start_date'";
} elseif (!empty($filter_end_date)) {
    // Up to end date
    $end_date = mysqli_real_escape_string($conn, $filter_end_date);
    $where_conditions[] = "e.exam_date <= '$end_date'";
} else {
    // Keep the original predefined filters as backup options
    switch ($filter_date) {
        case 'today':
            $today = date('Y-m-d');
            $where_conditions[] = "e.exam_date = '$today'";
            break;
        case 'upcoming':
            $today = date('Y-m-d');
            $where_conditions[] = "e.exam_date > '$today'";
            break;
        case 'past':
            $today = date('Y-m-d');
            $where_conditions[] = "e.exam_date < '$today'";
            break;
        case 'this_week':
            $start_week = date('Y-m-d', strtotime('monday this week'));
            $end_week = date('Y-m-d', strtotime('sunday this week'));
            $where_conditions[] = "e.exam_date BETWEEN '$start_week' AND '$end_week'";
            break;
        case 'next_week':
            $start_week = date('Y-m-d', strtotime('monday next week'));
            $end_week = date('Y-m-d', strtotime('sunday next week'));
            $where_conditions[] = "e.exam_date BETWEEN '$start_week' AND '$end_week'";
            break;
    }
}

// Programme filter
if ($filter_programme !== 'all') {
    $filter_programme = mysqli_real_escape_string($conn, $filter_programme);
    $where_conditions[] = "e.programme_id = '$filter_programme'";
}

// Search filter
if (!empty($search_query)) {
    $search_query = mysqli_real_escape_string($conn, $search_query);
    $where_conditions[] = "(s.subject_name LIKE '%$search_query%' OR e.subject_id LIKE '%$search_query%' OR e.venue LIKE '%$search_query%' OR p.programme_name LIKE '%$search_query%')";
}

// Construct the final query
$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$exams_query = "
    SELECT e.*, s.subject_name, p.programme_name 
    FROM exam e 
    LEFT JOIN subject s ON e.subject_id = s.subject_id 
    LEFT JOIN programme p ON e.programme_id = p.programme_id 
    $where_clause
    ORDER BY e.exam_date ASC, e.start_time ASC
";

$exams_result = mysqli_query($conn, $exams_query);

// Get all programmes for filter dropdown
$programmes_query = "SELECT DISTINCT programme_id, programme_name FROM programme ORDER BY programme_name";
$programmes_result = mysqli_query($conn, $programmes_query);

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
    $attendance_query = "SELECT COUNT(*) as count FROM `$table_name` WHERE attendance_status = 'present' OR attendance_status = 'late'";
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
        return 0;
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

// Function to get exam status
function getExamStatus($exam_date, $start_time, $end_time) {
    $today = date('Y-m-d');
    $current_time = date('H:i:s');
    
    if ($exam_date < $today) {
        return 'completed';
    } elseif ($exam_date == $today) {
        if ($current_time < $start_time) {
            return 'upcoming';
        } elseif ($current_time >= $start_time && $current_time <= $end_time) {
            return 'ongoing';
        } else {
            return 'completed';
        }
    } else {
        return 'upcoming';
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam List - Exam Attendance System</title>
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
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        h1 {
            color: var(--text-color);
            font-size: var(--h1-font-size);
            margin-bottom: 20px;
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
        .filters-section {
            background-color: var(--nav-hover-bg);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: var(--box-shadow);
        }
        .filter-group input[type="date"] {
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: var(--small-font-size);
            height: 40px;
            box-sizing: border-box;
            background-color: var(--input-bg);
            color: var(--text-color);
        }
        .filters-row {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
            min-height: 60px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 150px;
        }
        .filter-group label {
            font-weight: bold;
            color: var(--text-color);
            font-size: var(--small-font-size);
            white-space: nowrap;
        }
        .filter-group select,
        .filter-group input {
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: var(--small-font-size);
            height: 40px;
            box-sizing: border-box;
            background-color: var(--input-bg);
            color: var(--text-color);
        }
        .search-group {
            flex: 1;
            min-width: 250px;
        }
        .search-group input {
            width: 100%;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-shrink: 0;
        }
        .btn {
            padding: 10px 20px; 
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: var(--small-font-size);
            transition: all 0.3s ease;
            white-space: nowrap; 
            min-width: 80px; 
            text-align: center;
            height: 40px; 
            line-height: 20px; 
            box-sizing: border-box;
        }
        .filter {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        .filter:hover {
            background-color: var(--info-hover-bg);
            color: var(--info-hover-color);
        }
        .clear {
            background-color: var(--clear-bg);
            color: var(--clear-color);
        }
        .clear:hover {
            background-color: var(--clear-hover-bg);
            color: var(--clear-hover-color);
        }
        .view {
            padding: 5px 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            background-color: var(--info-bg);
            color: var(--info-color);
            font-size: 12px;
            min-width: 50px;      
            text-align: center; 
        }
        .view:hover{
            background-color: var(--info-hover-bg);
            color: var(--info-hover-color);
        }
        .delete {
            padding: 5px 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            background-color: var(--danger-bg);
            color: var(--danger-color);
            font-size: 12px;
            min-width: 50px;      
            text-align: center; 
        }
        .delete:hover {
            background-color: var(--danger-color);
            color: var(--danger-bg);
        }
        .exam-table {
            width: 100%;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            margin-bottom: 30px;
            background-color: var(--container-bg);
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
            background-color: var(--hover-bg);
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
        .exam-cell.actions {
            flex: 0.5;
            justify-content: center;
            gap: 10px;
            flex-direction: column; 
            align-items: center;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-upcoming {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        .status-ongoing {
            background-color: var(--alert-bg);
            color: var(--alert-color);
        }
        .status-completed {
            background-color: var(--input-readonly-bg);
            color: var(--secondary-text);
        }
        .progress-container {
            width: 80%;
            background-color: var(--input-readonly-bg);
            border-radius: 10px;
            height: 8px;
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
        .exam-stats {
            display: flex;
            gap: 30px;
            margin-bottom: 30px;
        }
        .stat-card {
            background-color: var(--container-bg);
            padding: 20px;
            border-radius: 8px;
            box-shadow: var(--box-shadow);
            flex: 1;
            text-align: center;
            border: 1px solid var(--border-color);
        }
        .stat-number {
            font-size: var(--h2-font-size);
            font-weight: bold;
            color: var(--button-bg);
        }
        .stat-label {
            color: var(--secondary-text);
            font-size: var(--small-font-size);
            margin-top: 5px;
        }
        @media (max-width: 768px) {
            .filters-row {
                flex-direction: column;
                align-items: stretch;
            }
            .filter-group {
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
                <img src="https://cdn-icons-png.flaticon.com/512/3119/3119338.png" alt="Notifications" class="nofitication-icon">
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
            <h1>Exam List Management</h1>
            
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

            <!-- Statistics Cards -->
            <?php
            $total_exams = mysqli_num_rows($exams_result);
            
            // Reset result pointer for counting
            mysqli_data_seek($exams_result, 0);
            
            $upcoming_count = 0;
            $ongoing_count = 0;
            $completed_count = 0;
            
            while ($exam = mysqli_fetch_assoc($exams_result)) {
                $status = getExamStatus($exam['exam_date'], $exam['start_time'], $exam['end_time']);
                switch ($status) {
                    case 'upcoming':
                        $upcoming_count++;
                        break;
                    case 'ongoing':
                        $ongoing_count++;
                        break;
                    case 'completed':
                        $completed_count++;
                        break;
                }
            }
            
            // Reset result pointer for display
            mysqli_data_seek($exams_result, 0);
            ?>
            
            <div class="exam-stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_exams; ?></div>
                    <div class="stat-label">Total Exams</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $upcoming_count; ?></div>
                    <div class="stat-label">Upcoming</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $ongoing_count; ?></div>
                    <div class="stat-label">Ongoing</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $completed_count; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="filters-section">
                <form method="GET" action="">
                    <div class="filters-row">
                        <!-- Date Filter Options -->
                        <div class="filter-group">
                            <label for="date_filter_type">Date Filter Type:</label>
                            <select name="date_filter_type" id="date_filter_type" onchange="toggleDateFilters()">
                                <option value="predefined" <?php echo (!empty($filter_specific_date) || !empty($filter_start_date) || !empty($filter_end_date)) ? '' : 'selected'; ?>>Quick Options</option>
                                <option value="specific" <?php echo !empty($filter_specific_date) ? 'selected' : ''; ?>>Specific Date</option>
                                <option value="range" <?php echo (!empty($filter_start_date) || !empty($filter_end_date)) ? 'selected' : ''; ?>>Date Range</option>
                            </select>
                        </div>

                        <!-- Predefined Date Options -->
                        <div class="filter-group" id="predefined_dates">
                            <label for="date_filter">Quick Date Filter:</label>
                            <select name="date_filter" id="date_filter">
                                <option value="all" <?php echo $filter_date == 'all' ? 'selected' : ''; ?>>All Dates</option>
                                <option value="today" <?php echo $filter_date == 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="upcoming" <?php echo $filter_date == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                <option value="past" <?php echo $filter_date == 'past' ? 'selected' : ''; ?>>Past</option>
                                <option value="this_week" <?php echo $filter_date == 'this_week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="next_week" <?php echo $filter_date == 'next_week' ? 'selected' : ''; ?>>Next Week</option>
                            </select>
                        </div>

                        <!-- Specific Date Picker -->
                        <div class="filter-group" id="specific_date" style="display: none;">
                            <label for="specific_date_input">Choose Date:</label>
                            <input type="date" name="specific_date" id="specific_date_input" 
                                value="<?php echo htmlspecialchars($filter_specific_date); ?>">
                        </div>

                        <!-- Date Range Pickers -->
                        <div class="filter-group" id="date_range_start" style="display: none;">
                            <label for="start_date">From Date:</label>
                            <input type="date" name="start_date" id="start_date" 
                                value="<?php echo htmlspecialchars($filter_start_date); ?>">
                        </div>

                        <div class="filter-group" id="date_range_end" style="display: none;">
                            <label for="end_date">To Date:</label>
                            <input type="date" name="end_date" id="end_date" 
                                value="<?php echo htmlspecialchars($filter_end_date); ?>">
                        </div>
                        
                        <!-- Programme Filter -->
                        <div class="filter-group">
                            <label for="programme_filter">Programme:</label>
                            <select name="programme_filter" id="programme_filter">
                                <option value="all">All Programmes</option>
                                <?php while ($programme = mysqli_fetch_assoc($programmes_result)): ?>
                                    <option value="<?php echo htmlspecialchars($programme['programme_id']); ?>" 
                                            <?php echo $filter_programme == $programme['programme_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($programme['programme_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <!-- Search Filter -->
                        <div class="filter-group search-group">
                            <label for="search">Search:</label>
                            <input type="text" name="search" id="search" 
                                   placeholder="Search by subject, venue, or programme..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        
                        <!-- Filter Actions -->
                        <div class="filter-actions">
                            <button type="submit" class="btn filter">Filter</button>
                            <a href="examList.php" class="btn clear">Clear</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Exam Table -->
            <div class="exam-table">
                <div class="exam-header">
                    <div class="exam-cell">Status</div>
                    <div class="exam-cell">Course</div>
                    <div class="exam-cell">Subject</div>
                    <div class="exam-cell">Subject ID</div>
                    <div class="exam-cell">Date</div>
                    <div class="exam-cell">Time</div>
                    <div class="exam-cell">Venue</div>
                    <div class="exam-cell">Attendance</div>
                    <div class="exam-cell actions">Actions</div>
                </div>
                
                <?php if (mysqli_num_rows($exams_result) > 0): ?>
                    <?php while ($exam = mysqli_fetch_assoc($exams_result)): ?>
                        <?php 
                            $attendance_count = getAttendanceCount($conn, $exam['exam_id']);
                            $total_students = getTotalStudents($conn, $exam['exam_id']);
                            $attendance_percentage = $total_students > 0 ? ($attendance_count / $total_students) * 100 : 0;
                            $status = getExamStatus($exam['exam_date'], $exam['start_time'], $exam['end_time']);
                        ?>
                        <div class="exam-row">
                            <div class="exam-cell">
                                <span class="status-badge status-<?php echo $status; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </div>
                            <div class="exam-cell"><?php echo htmlspecialchars($exam['programme_id']); ?></div>
                            <div class="exam-cell"><?php echo htmlspecialchars($exam['subject_name'] ?? 'Unknown Subject'); ?></div>
                            <div class="exam-cell"><?php echo htmlspecialchars($exam['subject_id']); ?></div>
                            <div class="exam-cell"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></div>
                            <div class="exam-cell"><?php echo date('H:i', strtotime($exam['start_time'])) . ' - ' . date('H:i', strtotime($exam['end_time'])); ?></div>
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
                            <div class="exam-cell actions">
                                <a href="examDetails.php?id=<?php echo $exam['exam_id']; ?>" class="view">View</a>
                                <a href="exam_delete.php?id=<?php echo $exam['exam_id']; ?>&source=examList" class="delete" onclick="return confirm('Are you sure you want to delete this exam?')">Delete</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-exams">No exams found matching your criteria</div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function toggleDateFilters() {
            const filterType = document.getElementById('date_filter_type').value;
            const predefinedDates = document.getElementById('predefined_dates');
            const specificDate = document.getElementById('specific_date');
            const rangeStart = document.getElementById('date_range_start');
            const rangeEnd = document.getElementById('date_range_end');
            
            // Hide all date filter options first
            predefinedDates.style.display = 'none';
            specificDate.style.display = 'none';
            rangeStart.style.display = 'none';
            rangeEnd.style.display = 'none';
            
            // Show relevant options based on selection
            switch(filterType) {
                case 'predefined':
                    predefinedDates.style.display = 'flex';
                    break;
                case 'specific':
                    specificDate.style.display = 'flex';
                    break;
                case 'range':
                    rangeStart.style.display = 'flex';
                    rangeEnd.style.display = 'flex';
                    break;
            }
        }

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

        // Initialize the correct filter display on page load
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!empty($filter_specific_date)): ?>
                document.getElementById('date_filter_type').value = 'specific';
            <?php elseif (!empty($filter_start_date) || !empty($filter_end_date)): ?>
                document.getElementById('date_filter_type').value = 'range';
            <?php endif; ?>
            
            toggleDateFilters();
        });

        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.message');
            
            messages.forEach(function(message) {
                setTimeout(function() {
                    message.style.transition = 'opacity 0.5s ease-out';
                    message.style.opacity = '0';
                    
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