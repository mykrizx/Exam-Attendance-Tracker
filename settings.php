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

// Process form submissions
$message = "";
$message_type = "";
$active_section = isset($_POST['active_section']) ? $_POST['active_section'] : 'profile';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Update profile information
    if (isset($_POST['update_profile'])) {
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        
        // Update only the phone field in the users table
        $update_query = "UPDATE users SET phone = '$phone' WHERE user_id = '$userid'";
        
        if (mysqli_query($conn, $update_query)) {
            $message = "Phone number updated successfully!";
            // Refresh user data
            $result = mysqli_query($conn, $query);
            $user = mysqli_fetch_assoc($result);
        } else {
            $message = "Error updating phone number: " . mysqli_error($conn);
            $message_type = "warning";
        }
        $active_section = 'profile';
    }
    
    // Change password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password 
        if ($current_password == $user['password']) {
            if ($new_password == $confirm_password) {
                $update_query = "UPDATE users SET password = '$new_password' WHERE user_id = '$userid'";
                
                if (mysqli_query($conn, $update_query)) {
                    $message = "Password changed successfully!";
                } else {
                    $message = "Error changing password: " . mysqli_error($conn);
                    $message_type = "warning";
                }
            } else {
                $message = "New passwords do not match!";
                $message_type = "warning";
            }
        } else {
            $message = "Current password is incorrect!";
            $message_type = "warning";
        }
        $active_section = 'security';
    }
    
    // Update notification settings
    if (isset($_POST['update_notifications'])) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $system_notifications = isset($_POST['system_notifications']) ? 1 : 0;
        
        // Check if user has settings record
        $check_query = "SELECT * FROM user_settings WHERE user_id = '$userid'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $update_query = "UPDATE user_settings SET 
                             email_notifications = '$email_notifications', 
                             system_notifications = '$system_notifications' 
                             WHERE user_id = '$userid'";
        } else {
            $update_query = "INSERT INTO user_settings (user_id, email_notifications, system_notifications) 
                            VALUES ('$userid', '$email_notifications', '$system_notifications')";
        }
                         
        if (mysqli_query($conn, $update_query)) {
            $message = "Notification settings updated successfully!";
        } else {
            $message = "Error updating notification settings: " . mysqli_error($conn);
            $message_type = "warning";
        }
        $active_section = 'notifications';
    }
    
    // Update appearance settings
    if (isset($_POST['update_appearance'])) {
        $theme = mysqli_real_escape_string($conn, $_POST['theme']);
        $font_size = mysqli_real_escape_string($conn, $_POST['font_size']);
        
        // Check if user has settings record
        $check_query = "SELECT * FROM user_settings WHERE user_id = '$userid'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $update_query = "UPDATE user_settings SET 
                             theme = '$theme', 
                             font_size = '$font_size' 
                             WHERE user_id = '$userid'";
        } else {
            $update_query = "INSERT INTO user_settings (user_id, theme, font_size) 
                            VALUES ('$userid', '$theme', '$font_size')";
        }
                         
        if (mysqli_query($conn, $update_query)) {
            $message = "Appearance settings updated successfully! Changes will be applied across all pages.";
        } else {
            $message = "Error updating appearance settings: " . mysqli_error($conn);
            $message_type = "warning";
        }
        $active_section = 'appearance';
    }

    // Handle TFA enable/disable
    if (isset($_POST['toggle_tfa'])) {
        $tfa_method = mysqli_real_escape_string($conn, $_POST['tfa_method']);
        $enable = (int)$_POST['enable'];
        
        $settings_query = "SELECT * FROM user_settings WHERE user_id = '$userid'";
        
        // Update TFA settings
        $update_query = "UPDATE user_settings SET 
                        tfa_enabled = '$enable', 
                        tfa_method = " . ($enable ? "'$tfa_method'" : "NULL") . " 
                        WHERE user_id = '$userid'";
                        
        if (mysqli_query($conn, $update_query)) {
            $message = "Two-Factor Authentication " . ($enable ? "enabled" : "disabled") . " successfully!";
        } else {
            $message = "Error updating TFA settings: " . mysqli_error($conn);
            $message_type = "warning";
        }
        
        // Refresh settings data
        $settings_result = mysqli_query($conn, $settings_query);
        $settings = mysqli_fetch_assoc($settings_result);
        
        $active_section = 'security';
    }
}

// Check for import message
if (isset($_SESSION['import_message'])) {
    $message = $_SESSION['import_message'];
    $message_type = isset($_SESSION['import_message_type']) ? $_SESSION['import_message_type'] : '';
    $active_section = 'account';
    
    unset($_SESSION['import_message']);
    unset($_SESSION['import_message_type']);
}

// Get user settings
$settings_query = "SELECT * FROM user_settings WHERE user_id = '$userid'";
$settings_result = mysqli_query($conn, $settings_query);

// Check if user has settings record, create one if not exists
if (mysqli_num_rows($settings_result) > 0) {
    $settings = mysqli_fetch_assoc($settings_result);
} else {
    // Create default settings
    $create_settings = "INSERT INTO user_settings (user_id, email_notifications, system_notifications, theme, font_size) 
                       VALUES ('$userid', 0, 1, 'light', 'medium')";
    mysqli_query($conn, $create_settings);
    
    // Fetch the created settings
    $settings_result = mysqli_query($conn, $settings_query);
    $settings = mysqli_fetch_assoc($settings_result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Exam Attendance System</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 20px;
            background-color: var(--header-bg);
            box-shadow: var(--box-shadow);
            transition: background-color 0.3s;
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
        .container {
            background-color: var(--container-bg);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--box-shadow);
            max-width: 1000px;
            width: 100%;
            transition: background-color 0.3s, box-shadow 0.3s;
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
        .settings-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        .settings-header h1 {
            margin: 0;
        }
        h1, h2, h3 {
            color: var(--text-color);
            transition: color 0.3s;
        }
        .nav-settings li a {
            display: block;
            padding: 10px 15px;
            color: var(--section-link-color);
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s, color 0.3s;
        }
        .nav-settings li a:hover, .nav-settings li a.active {
            background-color: var(--nav-hover-bg);
            color: var(--nav-hover-text);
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
        input[type="text"], input[type="email"], input[type="password"], input[type="tel"], select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            box-sizing: border-box;
            background-color: var(--input-bg);
            color: var(--text-color);
            transition: background-color 0.3s, color 0.3s, border-color 0.3s;
        }
        .read-only {
            background-color: var(--input-readonly-bg);
            cursor: not-allowed;
        }
        button {
            background-color: var(--button-bg);
            color: var(--button-text);
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: var(--button-hover-bg);
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 15px;
            color: var(--alert-color);
            background-color: var(--alert-bg);
            border: 1px solid var(--alert-border);
            opacity: 1;
            transition: opacity 0.5s ease, background-color 0.3s, color 0.3s;
        }
        .alert-warning {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 15px;
            color: var(--warning-color);
            background-color: var(--warning-bg);
            border: 1px solid var(--warning-border);
            opacity: 1;
            transition: opacity 0.5s ease, background-color 0.3s, color 0.3s;
            display: flex;
            align-items: center;
        }
        .alert-warning:before {
            content: "⚠️";
            font-size: 18px;
            margin-right: 10px;
            margin-bottom:5px;
        }
        .user-info {
            color: var(--secondary-text);
            font-size: 14px;
            margin-top: 5px;
            transition: color 0.3s;
        }
        .settings-content {
            flex: 1;
            padding-left: 20px;
            border-left: 1px solid var(--border-color);
            transition: border-color 0.3s;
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
            align-items: flex-start;
        }
        .settings-grid {
            display: flex;
            flex-wrap: wrap;
        }
        .settings-sidebar {
            width: 25%;
            min-width: 200px;
            padding-right: 20px;
        }
        .nav-settings {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .nav-settings li {
            margin-bottom: 10px;
        }
        .settings-section {
            display: none;
            padding: 20px 0;
        }
        .settings-section.active {
            display: block;
        }
        .settings-container {
            display: flex;
            align-items: flex-start;
        }
        .settings-nav {
            flex: 0 0 250px; 
            padding-right: 20px;
        }
        .settings-content {
            flex: 1;
            padding-top: 0; 
        }
        .settings-section h2 {
            margin-top: 0; 
            padding-top: 0; 
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
        }
        .checkbox-group input {
            margin-right: 10px;
        }
        .tfa-options {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-top: 20px;
        }
        .tfa-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            border-radius: 8px;
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
        }
        .tfa-icon {
            flex: 0 0 40px;
        }
        .tfa-icon img {
            width: 40px;
            height: 40px;
            object-fit: contain;
        }
        .tfa-label {
            flex: 1;
            margin-left: 15px;
        }
        .tfa-label p {
            margin: 0;
        }
        .option-name {
            font-size: 16px;
        }
        .status-text {
            color: #aaa;
        }
        .enable-button {
            background-color: transparent;
            border: 1px solid #FF8C42;
            color: #FF8C42;
            font-weight: bold;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        .enable-button:hover {
            background-color: rgba(255, 140, 69, 0.2);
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
    
    <main>
        <div class="container">

            <div class="settings-header">
                <img src="https://static.thenounproject.com/png/65506-200.png" alt="Back" class="back-icon" id="back-button">
                <h1>Settings</h1>
            </div>
            
            <?php if (!empty($message)): ?>
                <div id="alert-message" class="<?php echo ($message_type == 'warning') ? 'alert-warning' : 'alert'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
                        
            <div class="settings-grid">
                <div class="settings-sidebar">
                    <ul class="nav-settings">
                        <li><a href="#" class="section-link active" data-section="profile">Profile Settings</a></li>
                        <li><a href="#" class="section-link" data-section="security">Security</a></li>
                        <li><a href="#" class="section-link" data-section="notifications">Notifications</a></li>
                        <li><a href="#" class="section-link" data-section="appearance">Appearance</a></li>
                        <li><a href="#" class="section-link" data-section="account">Account Management</a></li>
                    </ul>
                </div>
                
                <div class="settings-content">
                    <!-- Profile Settings Section -->
                    <div id="profile" class="settings-section active">
                        <h2>Profile Settings</h2>
                        <form method="post" action="">
                            <div class="form-group">
                                <label for="full_name">Full Name</label>
                                <input type="text" id="full_name" name="full_name" value="<?php echo $user['full_name']; ?>" class="read-only" readonly>
                                <p class="user-info">Full name cannot be changed. Contact administration if you need to update this information.</p>
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo $user['phone']; ?>" placeholder="Enter your phone number">
                                <p class="user-info">Update your phone number.</p>
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" value="<?php echo $user['email']; ?>" class="read-only" readonly>
                                <p class="user-info">Email cannot be changed.</p>
                            </div>
                            <div class="form-group">
                                <label for="user_id">User ID</label>
                                <input type="text" id="user_id" name="user_id" value="<?php echo $user['user_id']; ?>" class="read-only" readonly>
                                <p class="user-info">User ID cannot be changed.</p>
                            </div>
                            <div class="form-group">
                                <label for="role">Role</label>
                                <input type="text" id="role" name="role" value="<?php echo ucfirst($user['role']); ?>" class="read-only" readonly>
                                <p class="user-info">Role cannot be changed.</p>
                            </div>
                            <button type="submit" name="update_profile">Update Phone Number</button>
                        </form>
                    </div>
                    
                    <!-- Security Section -->
                    <div id="security" class="settings-section">
                        <h2>Security Settings</h2>
                        <form method="post" action="">
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" required>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" required>
                            </div>
                            <button type="submit" name="change_password">Change Password</button>
                        </form>
                        
                        <div style="margin-top: 40px;">
                            <h3>Two-Factor Authentication</h3>
                            <p>Enhance your account security by enabling two-factor authentication.</p>
                            
                            <div class="tfa-options">
                                <div class="tfa-option">
                                    <div class="tfa-icon">
                                        <img src="https://www.pngplay.com/wp-content/uploads/6/Email-Logo-PNG-Clipart-Background.png" alt="Email" width="40" height="40">
                                    </div>
                                    <div class="tfa-label">
                                        <p class="option-name"><strong>Email</strong></p>
                                        <p class="status-text"><?php echo ($settings['tfa_enabled'] == 1 && $settings['tfa_method'] == 'email') ? 'Enabled' : 'Disabled'; ?></p>
                                    </div>
                                    <form method="post" action="" class="tfa-form">
                                        <input type="hidden" name="tfa_method" value="email">
                                        <input type="hidden" name="enable" value="<?php echo ($settings['tfa_enabled'] == 1 && $settings['tfa_method'] == 'email') ? '0' : '1'; ?>">
                                        <button type="submit" name="toggle_tfa" class="enable-button">
                                            <?php echo ($settings['tfa_enabled'] == 1 && $settings['tfa_method'] == 'email') ? 'Disable' : 'Enable'; ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notifications Section -->
                    <div id="notifications" class="settings-section">
                        <h2>Notification Settings</h2>
                        <form method="post" action="">
                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="email_notifications" name="email_notifications" <?php echo ($settings['email_notifications'] == 1) ? 'checked' : ''; ?>>
                                <label for="email_notifications">Email Notifications</label>
                            </div>
                            <p>Receive notifications about exam schedules, changes, and important announcements via email.</p>
                            
                            <div class="form-group checkbox-group" style="margin-top: 20px;">
                                <input type="checkbox" id="system_notifications" name="system_notifications" <?php echo ($settings['system_notifications'] == 1) ? 'checked' : ''; ?>>
                                <label for="system_notifications">System Notifications</label>
                            </div>
                            <p>Receive in-website notifications about exam schedules, changes, and important announcements.</p>
                            
                            <button type="submit" name="update_notifications">Save Notification Settings</button>
                        </form>
                    </div>
                    
                    <!-- Appearance Section -->
                    <div id="appearance" class="settings-section">
                        <h2>Appearance Settings</h2>
                        <form method="post" action="">
                            <div class="form-group">
                                <label for="theme">Theme</label>
                                <select id="theme" name="theme">
                                    <option value="light" <?php echo ($settings['theme'] == 'light') ? 'selected' : ''; ?>>Light</option>
                                    <option value="dark" <?php echo ($settings['theme'] == 'dark') ? 'selected' : ''; ?>>Dark</option>
                                </select>
                                <p class="user-info">Choose between light and dark theme for the application.</p>
                            </div>
                            
                            <div class="form-group">
                                <label for="font_size">Font Size</label>
                                <select id="font_size" name="font_size">
                                    <option value="small" <?php echo ($settings['font_size'] == 'small') ? 'selected' : ''; ?>>Small</option>
                                    <option value="medium" <?php echo ($settings['font_size'] == 'medium') ? 'selected' : ''; ?>>Medium</option>
                                    <option value="large" <?php echo ($settings['font_size'] == 'large') ? 'selected' : ''; ?>>Large</option>
                                </select>
                                <p class="user-info">Adjust the text size throughout the application.</p>
                            </div>

                            <button type="submit" name="update_appearance">Save Appearance Settings</button>
                        </form>
                    </div>
                    
                    <!-- Account Management Section -->
                    <div id="account" class="settings-section">
                        <h2>Account Management</h2>
                        <div class="form-group" style="margin-top: 30px;">
                            <h3>Account Status</h3>
                            <p>Your account is <strong>Active</strong></p>
                        </div>
                        <br>
                        
                        <?php if ($user['role'] == 'admin'): ?>
                            <!-- Admin specific options -->
                            <div class="form-group">
                                <h3>Data Management</h3>
                                <p>Download student's list templates or import data files.</p>
                                <div style="display: flex; gap: 15px; margin-top: 15px;">
                                    <form method="post" action="download_student_template.php" style="display: inline;">
                                        <button type="submit" id="templateBtn">📄 Download Student Template</button>
                                    </form>
                                    <form method="post" action="import_data.php" enctype="multipart/form-data" id="importForm" style="display: inline;">
                                        <input type="file" name="import_file" id="import_file" style="display: none;" accept=".csv, .xlsx, .xls" required>
                                        <button type="button" id="importBtn" onclick="document.getElementById('import_file').click()">📤 Import Students</button>
                                    </form>
                                </div>
                                <p>Download invigilator's list templates or import data files.</p>
                                <div style="display: flex; gap: 15px; margin-top: 15px;">
                                    <form method="post" action="download_invigilator_template.php" style="display: inline;">
                                        <button type="submit" id="templateBtn">📄 Download Invigilator Template</button>
                                    </form>
                                    <form method="post" action="import_invigilator_data.php" enctype="multipart/form-data" style="display: inline;">
                                        <input type="file" name="import_file" id="import_invigilator_file" style="display: none;" accept=".csv, .xlsx, .xls">
                                        <button type="button" id="importInvigilatorBtn" onclick="document.getElementById('import_invigilator_file').click()">📤 Import Invigilators</button>
                                        <button type="submit" id="submitInvigilatorImportBtn" style="display: none;">Submit Import</button>
                                    </form>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Student/Invigilator export option -->
                            <div class="form-group">
                                <h3>Export Your Data</h3>
                                <p>Download a complete copy of your personal data including:</p>
                                <ul style="margin: 10px 0; padding-left: 20px;">
                                    <?php if ($user['role'] == 'invigilator'): ?>
                                        <li>Personal information (Name, Email, Invigilator ID)</li>
                                        <li>Department</li>
                                        <li>Attendance statistics (Punctual, Late, Absent counts)</li>
                                    <?php else: ?>
                                        <li>Personal information (Name, Email, Student ID)</li>
                                        <li>Programme and intake details</li>
                                        <li>Enrolled subjects and enrollment dates</li>
                                        <li>Attendance statistics (Punctual, Late, Absent counts)</li>
                                    <?php endif; ?>
                                </ul>
                                <br>
                                <form id="exportForm" method="POST" action="export_data.php" style="display: inline;">
                                    <button type="submit" id="exportBtn">📁 Export Data</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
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
                const emailIcon = document.querySelector('.tfa-option:nth-child(1) .tfa-icon img');
                const phoneIcon = document.querySelector('.tfa-option:nth-child(3) .tfa-icon img');
                
                if (theme === 'dark') {
                    if (logoImg) logoImg.src = 'logo-dark-theme.png';
                    if (notificationIcon) notificationIcon.src = 'nofi-icon.png';
                    if (settingsIcon) settingsIcon.src = 'settings-icon.png';
                    if (profileIcon) profileIcon.src = 'profile-icon.png';
                    if (emailIcon) emailIcon.src = 'email-dark-theme.png';
                    if (phoneIcon) phoneIcon.src = 'phone-dark-theme.png';
                } else {
                    if (logoImg) logoImg.src = 'logo.png';
                    if (notificationIcon) notificationIcon.src = 'https://cdn-icons-png.flaticon.com/512/3119/3119338.png';
                    if (settingsIcon) settingsIcon.src = 'https://cdn-icons-png.flaticon.com/512/563/563541.png';
                    if (profileIcon) profileIcon.src = 'https://static.vecteezy.com/system/resources/thumbnails/020/911/737/small_2x/user-profile-icon-profile-avatar-user-icon-male-icon-face-icon-profile-icon-free-png.png';
                    if (emailIcon) emailIcon.src = 'https://www.pngplay.com/wp-content/uploads/6/Email-Logo-PNG-Clipart-Background.png';
                    if (phoneIcon) phoneIcon.src = 'phone-icon.png';
                }
            }
            
            updateThemeImages();
            
            // Update your existing script for section activation and form handling
            const sectionLinks = document.querySelectorAll('.section-link');
            
            // Get active section from URL hash or stored value
            let activeSection = window.location.hash.substring(1);
            if (!activeSection) {
                activeSection = localStorage.getItem('activeSettingsSection') || 'profile';
            }

            // Override with PHP active section if set (for form submissions)
            const phpActiveSection = '<?php echo $active_section; ?>';
            if (phpActiveSection && phpActiveSection !== 'profile') {
                activeSection = phpActiveSection;
            }
            
            // Function to activate a section
            function activateSection(sectionId) {
                // Remove active class from all links and sections
                sectionLinks.forEach(l => l.classList.remove('active'));
                document.querySelectorAll('.settings-section').forEach(section => {
                    section.classList.remove('active');
                });
                
                // Add active class to the link for this section
                const link = document.querySelector(`.section-link[data-section="${sectionId}"]`);
                if (link) link.classList.add('active');
                
                // Show corresponding section
                const section = document.getElementById(sectionId);
                if (section) section.classList.add('active');
                
                // Store active section
                localStorage.setItem('activeSettingsSection', sectionId);
                
                // Update URL hash without page reload
                window.history.replaceState(null, null, `#${sectionId}`);
            }
            
            // Activate initial section
            activateSection(activeSection);
            
            // Set up click handlers for section links
            sectionLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const sectionId = this.getAttribute('data-section');
                    activateSection(sectionId);
                });
            });
            
            // Update forms to include active section
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function() {
                    const activeSection = localStorage.getItem('activeSettingsSection') || 'profile';
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'active_section';
                    hiddenInput.value = activeSection;
                    this.appendChild(hiddenInput);
                });
            });

            // Import file
            document.getElementById('import_file').addEventListener('change', function(e) {
                if (this.files.length > 0) {
                    document.getElementById('importForm').submit();
                }
            });

            // Invigilator file import
            document.getElementById('import_invigilator_file').addEventListener('change', function(e) {
                if (this.files.length > 0) {
                    document.querySelector('form[action="import_invigilator_data.php"]').submit();
                }
            });

            // Export file
            document.querySelectorAll('form').forEach(form => {
                if (form.id === 'exportForm') {
                    form.addEventListener('submit', function(e) {
                        const button = document.getElementById('exportBtn');
                        const originalText = button.innerHTML;
                        button.innerHTML = '⏳ Preparing Export...';
                        button.disabled = true;
                        
                        setTimeout(function() {
                            button.innerHTML = originalText;
                            button.disabled = false;
                        }, 3000);
                    });
                }
            });
            
            // Alert fade out
            const alertElement = document.getElementById('alert-message');
            if (alertElement) {
                setTimeout(function() {
                    alertElement.style.opacity = '0';
                    // Remove the element after the transition completes
                    setTimeout(function() {
                        alertElement.style.display = 'none';
                    }, 500); // This should match your transition duration
                }, 3000);
            }
        });

        // Handle back button click
            const backButton = document.getElementById('back-button');
            if (backButton) {
                backButton.addEventListener('click', function() {
                    console.log('Back button clicked'); // Add this for debugging
                    
                    // Check if there's a previous page in the browser history
                    if (document.referrer && document.referrer !== '') {
                        console.log('Going back to previous page'); // Debug log
                        window.history.back();
                    } else {
                        console.log('No referrer, going to fallback URL'); // Debug log
                        window.location.href = 'dashboard.php'; // Changed to a specific page since $fallbackUrl might not be defined
                    }
                });
            } else {
                console.log('Back button element not found'); // Debug log
            }
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>