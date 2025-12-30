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
$query = "SELECT u.*, s.programme_id, s.intake 
          FROM users u 
          LEFT JOIN student s ON u.user_id = s.student_id 
          WHERE u.user_id = '$userid'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
} else {
    header("Location: login.php");
    exit();
}

// Determine default back URL based on user role (to be used as fallback)
$fallbackUrl = "dashboard.php"; 
if ($user['role'] == 'admin') {
    $fallbackUrl = "adminDashboard.php";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile UI</title>
    <?php applyTheme($conn, $userid); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            font-family: var(--font-family);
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
        
        .main-content {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-grow: 1;
            padding: 40px 20px;
        }
        
        .profile-card {
            display: flex;
            width: 1000px;
            height: 650px;
            background-color: var(--container-bg);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--box-shadow);
            position: relative;
            border: 1px solid var(--border-color);
        }
        
        .profile-img-container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }
        
        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-info {
            flex: 1;
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background-color: var(--container-bg);
            border-radius: 0 12px 12px 0;
        }
        
        .profile-name {
            color: var(--secondary-text);
            font-size: var(--small-font-size);
            margin-bottom: 5px;
        }
        
        .user-name {
            font-size: var(--h1-font-size);
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--text-color);
        }
        
        .user-role {
            font-size: var(--small-font-size);
            margin-bottom: 40px;
            color: var(--secondary-text);
        }
        
        .profile-stats {
            display: flex;
            flex-wrap: wrap;
            margin-top: auto;
        }
        
        .stat {
            margin-right: 40px;
            margin-bottom: 20px;
            min-width: 80px;
        }
        
        .stat-value {
            font-size: var(--h3-font-size);
            font-weight: 600;
            color: var(--text-color);
        }
        
        .stat-label {
            color: var(--secondary-text);
            font-size: var(--small-font-size);
        }
        
        .back-icon {
            position: absolute;
            top: 20px;
            left: 20px;
            width: 24px;
            height: 24px;
            cursor: pointer;
            transition: transform 0.2s ease;
            filter: var(--icon-filter);
        }
        
        .back-icon:hover {
            transform: scale(1.1);
        }
        
        .logout-icon {
            position: absolute;
            bottom: 20px;
            right: 20px;
            width: 24px;
            height: 24px;
            cursor: pointer;
            transition: transform 0.2s ease;
            filter: var(--icon-filter);
        }
        
        .logout-icon:hover {
            transform: scale(1.1);
        }

        .input-container {
            display: flex;
            align-items: center;
            position: relative;
        }

        .phone-input {
            padding: 12px 15px;
            font-size: var(--base-font-size);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            width: 100%;
            transition: border-color 0.3s;
            margin-top: 10px;
            background-color: var(--input-bg);
            color: var(--text-color);
        }

        .phone-input:focus {
            outline: none;
            border-color: var(--button-bg);
            box-shadow: 0 0 5px rgba(76, 175, 80, 0.5);
        }

        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }

        .alert-success {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }

        .alert-error {
            background-color: var(--danger-bg);
            color: var(--danger-color);
            border: 1px solid var(--danger-bg);
        }

        .forgot-password a {
            color: var(--secondary-text); 
            text-decoration: none; 
            transition: color 0.3s ease; 
            font-size: var(--small-font-size);
        }
        
        .forgot-password a:hover {
            color: var(--button-hover-bg); 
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

    <div class="main-content">
        <div class="profile-card">
            <div class="profile-img-container">
                <img src="https://cdn.pixabay.com/photo/2013/07/13/12/33/man-159847_640.png" alt="Profile Image" class="profile-img">
            </div>
            <div class="profile-info">

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>

                <div>
                    <p class="profile-name">Name</p>
                    <h2 class="user-name"><?php echo $user['full_name']; ?></h2>
                    <p class="user-role"><?php echo $user['role']; ?></p>
                </div>

                <?php if ($user['role'] == 'student'): ?>
                <div class="stat">
                    <p class="stat-label">Programme</p>
                    <p class="stat-value"><?php echo $user['programme_id']; ?></p>
                </div>
                <div class="stat">
                    <p class="stat-label">Intake</p>
                    <p class="stat-value"><?php echo $user['intake']; ?></p>
                </div>

                <?php elseif ($user['role'] == 'invigilator'): ?>
                    <div class="stat">
                        <p class="stat-label">Department</p>
                        <p class="stat-value"><?php 
                            // Get the department from the invigilator table
                            $dept_query = "SELECT department FROM invigilator WHERE invigilator_id = '$userid'";
                            $dept_result = mysqli_query($conn, $dept_query);
                            $dept_data = mysqli_fetch_assoc($dept_result);
                            echo $dept_data['department']; 
                        ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="stat">
                    <p class="stat-label">Email</p>
                    <p class="stat-value"><?php echo $user['email']; ?></p>
                </div>
                <div class="stat">
                    <p class="stat-label">Phone</p>
                    <p class="stat-value"><?php echo $user['phone'] ? $user['phone'] : '-'; ?></p>
                </div>       
                <div class="stat forgot-password">
                    <p><a href="settings.php">Forgot password?</a></p>
                </div>
            </div>
            <img src="https://static.thenounproject.com/png/65506-200.png" alt="Back" class="back-icon" id="back-button">
            <a href="login.php"><img src="https://cdn1.iconfinder.com/data/icons/heroicons-ui/24/logout-512.png" alt="Logout" class="logout-icon"></a>
        </div>
    </div>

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
        // Handle back button click
        document.getElementById('back-button').addEventListener('click', function() {
            // Check if there's a previous page in the browser history
            if (document.referrer && document.referrer !== '') {
                // Go back to the previous page
                window.history.back();
            } else {
                // If there's no previous page or referrer, go to fallback URL
                window.location.href = '<?php echo $fallbackUrl; ?>';
            }
        });
    </script>
</body>
</html>