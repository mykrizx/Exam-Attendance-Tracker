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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Attendance System - Support</title>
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

        main {
            flex-grow: 1;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background-color: var(--container-bg);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--box-shadow);
            max-width: 1000px;
            width: 100%;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: background-color 0.3s, box-shadow 0.3s;
        }

        .support-title {
            font-size: 40px;
            font-weight: bold;
            color: var(--text-color);
            margin-bottom: 20px;
            transition: color 0.3s;
        }

        .support-title h2 {
            font-size: inherit; 
            color: var(--text-color);
            margin: 0;
            transition: color 0.3s;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .category-box {
            background-color: var(--card-bg);
            padding: 25px 15px;
            border-radius: 15px;
            box-shadow: var(--box-shadow);
            text-align: center;
            transition: transform 0.2s ease, background-color 0.3s, box-shadow 0.3s;
            cursor: pointer;
            border: 1px solid var(--border-color);
        }

        .category-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            background-color: var(--hover-bg);
        }

        .category-box a {
            text-decoration: none;
            color: inherit;
            display: block;
            width: 100%;
            height: 100%;
        }

        .category-img {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 15px;
            height: 80px;
        }

        .category-img img {
            width: 60px;
            height: 60px;
            object-fit: contain;
            transition: filter 0.3s;
        }

        /* Dark theme image filtering */
        [data-theme="dark"] .category-img img {
            filter: brightness(0.8) contrast(1.2);
        }

        .category-value {
            font-size: 14px;
            color: var(--secondary-text);
            margin-top: 8px;
            transition: color 0.3s;
        }

        .category-label {
            font-size: 20px;
            font-weight: bold;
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
            <div class="support-title"><h2>How can we help?</h2></div>
            <br>
            <div class="category-grid">
                <div class="category-box" onclick="window.location.href='settings.php'">
                    <a href="settings.php#profile">
                        <div class="category-img"><img src="https://cdn-icons-png.flaticon.com/512/9815/9815472.png"></div>
                        <div class="category-label">My Account</div>
                        <div class="category-value">Manage your account</div>
                    </a>
                </div>
                <div class="category-box" onclick="window.location.href='faq.php'">
                    <a href="faq.php">
                        <div class="category-img"><img src="https://cdn-icons-png.flaticon.com/512/5726/5726716.png"></div>
                        <div class="category-label">FAQ</div>
                        <div class="category-value">Find Frequently Asked Question Here</div>
                    </a>
                </div>
                <div class="category-box" onclick="window.location.href='techSupport.php'">
                    <a href="techSupport.php">
                        <div class="category-img"><img src="https://cdn-icons-png.flaticon.com/512/641/641825.png"></div>
                        <div class="category-label">Technical Support</div>
                        <div class="category-value">Schedule a meeting</div>
                    </a>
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
    </script>
</body>
</html>