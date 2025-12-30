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
    <title>Exam Attendance System - Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: url('https://www.sunway.edu.my/sites/default/files/img-list-w-desc/content/img/DSC07491.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            background-color: white;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        header {
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 20px;
            background-color: #f5f5f5;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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
        header a { 
            color: black;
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
            background-color: rgba(255, 255, 255, 0.85);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        main {
            flex-grow: 1;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
</style>
<body>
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
    </main>
</body>
</html>