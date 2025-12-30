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

// Handle form submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $issue_category = mysqli_real_escape_string($conn, $_POST['issue_category']);
    $issue_priority = mysqli_real_escape_string($conn, $_POST['issue_priority']);
    $issue_description = mysqli_real_escape_string($conn, $_POST['issue_description']);
    $preferred_date = mysqli_real_escape_string($conn, $_POST['preferred_date']);
    $preferred_time = mysqli_real_escape_string($conn, $_POST['preferred_time']);
    
    // Validate required fields
    if (empty($full_name) || empty($email) || empty($issue_category) || empty($issue_description) || empty($preferred_date) || empty($preferred_time)) {
        $message = "All required fields must be filled.";
        $messageType = "error";
    } else {
        // Check if the selected date is not in the past
        $selected_datetime = $preferred_date . ' ' . $preferred_time;
        $current_datetime = date('Y-m-d H:i:s');
        
        if ($selected_datetime < $current_datetime) {
            $message = "Please select a future date and time.";
            $messageType = "error";
        } else {
            // Insert booking into database
            $insert_query = "INSERT INTO tech_support_bookings (user_id, full_name, email, phone, issue_category, issue_priority, issue_description, preferred_date, preferred_time) 
                           VALUES ('$userid', '$full_name', '$email', '$phone', '$issue_category', '$issue_priority', '$issue_description', '$preferred_date', '$preferred_time')";
            
            if (mysqli_query($conn, $insert_query)) {
                $message = "Your tech support request has been submitted successfully! Check nofitications for update.";
                $messageType = "success";
                
                // Clear form data on success
                $_POST = array();
            } else {
                $message = "Error submitting your request. Please try again.";
                $messageType = "error";
            }
        }
    }
}

// Get user's existing bookings
$bookings_query = "SELECT * FROM tech_support_bookings WHERE user_id = '$userid' ORDER BY created_at DESC LIMIT 5";
$bookings_result = mysqli_query($conn, $bookings_query);

// Display cancellation success/error messages
$cancellationMessage = '';
$cancellationMessageType = '';

if (isset($_GET['cancel_success'])) {
    $cancellationMessage = "Support request cancelled successfully";
    $cancellationMessageType = "success";
} elseif (isset($_GET['error'])) {
    switch($_GET['error']) {
        case 'cancel_failed': 
            $cancellationMessage = "Cancellation failed. Please try again.";
            break;
        case 'invalid_booking': 
            $cancellationMessage = "Invalid booking request.";
            break;
        default: 
            $cancellationMessage = "An error occurred.";
    }
    $cancellationMessageType = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Attendance System - Technical Support</title>
    <?php applyTheme($conn, $userid); ?>
    <style>
        body {
            font-family: Arial, sans-serif;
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
        main {
            flex-grow: 1;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }
        .container {
            background-color: var(--container-bg);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--box-shadow);
            max-width: 800px;
            width: 100%;
            margin-top: 20px;
            border: 1px solid var(--border-color);
        }
        .page-title {
            font-size: var(--h1-font-size);
            font-weight: bold;
            color: var(--text-color);
            margin-bottom: 10px;
            text-align: center;
        }
        .page-subtitle {
            font-size: var(--small-font-size);
            color: var(--secondary-text);
            margin-bottom: 30px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: var(--text-color);
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: var(--base-font-size);
            box-sizing: border-box;
            background-color: var(--input-bg);
            color: var(--text-color);
        }
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        .form-group.half {
            width: 48%;
            display: inline-block;
            vertical-align: top;
        }
        .form-group.half:nth-child(odd)  {
            margin-right: 4%;
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        .submit-btn {
            background-color: var(--button-bg);
            color: var(--button-text);
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: var(--base-font-size);
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }
        .submit-btn:hover {
            background-color: var(--button-hover-bg);
        }
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .message.success {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }
        .message.error {
            background-color: var(--danger-bg);
            color: var(--danger-color);
            border: 1px solid var(--danger-bg);
        }
        .bookings-section {
            margin-top: 40px;
            border-top: 2px solid var(--border-color);
            padding-top: 30px;
        }
        .bookings-title {
            font-size: var(--h2-font-size);
            font-weight: bold;
            color: var(--text-color);
            margin-bottom: 20px;
        }
        .booking-item {
            display: flex;
            background-color: var(--booking-item-bg);
            border-radius: 8px;
            margin-bottom: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid var(--button-bg);
        }
        .booking-content {
            flex: 1;
            padding: 15px;
        }
        .cancel-area {
            width: 0;
            background-color: var(--cancel-area-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
        }
        .booking-item:hover .cancel-area {
            width: 60px;
        }
        .cancel-text {
            color: transparent;
            font-size: 14px;
            font-weight: 500;
            transform: rotate(-90deg);
            white-space: nowrap;
            transition: all 0.3s ease;
        }
        .booking-item:hover .cancel-text {
            color: #333;
            transform: rotate(0deg);
        }
        .cancel-area:hover .cancel-text {
            color: #ff0000;
        }
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .booking-date {
            font-weight: bold;
            color: var(--text-color);
        }
        .booking-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending {
            background-color: var(--warning-bg);
            color: var(--warning-color);
        }
        .status-confirmed {
            background-color: var(--alert-bg);
            color: var(--alert-color);
        }
        .status-completed {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        .status-rejected {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        .status-cancelled {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        .booking-details {
            font-size: var(--small-font-size);
            color: var(--secondary-text);
        }
        .required {
            color: var(--danger-color);
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .alert-success {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }
        .alert-danger {
            background-color: var(--danger-bg);
            color: var(--danger-color);
            border: 1px solid var(--danger-border);
        }
        .alert, .message {
            transition: opacity 1s ease;
            opacity: 1;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--button-bg);
            text-decoration: none;
            font-weight: bold;
        }
        .back-link:hover {
            text-decoration: underline;
            color: var(--button-hover-bg);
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
            <a href="support.php" class="back-link">← Back to Support</a>
            
            <div class="page-title">Technical Support</div>
            <div class="page-subtitle">Schedule a meeting with our IT Services team</div>

            <!-- Display cancellation messages -->
            <?php if (!empty($cancellationMessage)): ?>
                <div class="alert alert-<?php echo $cancellationMessageType; ?>">
                    <?php echo $cancellationMessage; ?>
                </div>
            <?php endif; ?>

            <!-- Display form submission messages -->
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="required">*</span></label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="issue_category">Issue Category <span class="required">*</span></label>
                        <select id="issue_category" name="issue_category" required>
                            <option value="">Select Category</option>
                            <option value="Hardware" <?php echo (isset($_POST['issue_category']) && $_POST['issue_category'] == 'Hardware') ? 'selected' : ''; ?>>Hardware</option>
                            <option value="Software" <?php echo (isset($_POST['issue_category']) && $_POST['issue_category'] == 'Software') ? 'selected' : ''; ?>>Software</option>
                            <option value="Network" <?php echo (isset($_POST['issue_category']) && $_POST['issue_category'] == 'Network') ? 'selected' : ''; ?>>Network</option>
                            <option value="Account Issues" <?php echo (isset($_POST['issue_category']) && $_POST['issue_category'] == 'Account Issues') ? 'selected' : ''; ?>>Account Issues</option>
                            <option value="System Access" <?php echo (isset($_POST['issue_category']) && $_POST['issue_category'] == 'System Access') ? 'selected' : ''; ?>>System Access</option>
                            <option value="Other" <?php echo (isset($_POST['issue_category']) && $_POST['issue_category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                
                    <div class="form-group">
                        <label for="issue_priority">Priority Level</label>
                        <select id="issue_priority" name="issue_priority">
                            <option value="Low" <?php echo (isset($_POST['issue_priority']) && $_POST['issue_priority'] == 'Low') ? 'selected' : ''; ?>>Low</option>
                            <option value="Medium" <?php echo (!isset($_POST['issue_priority']) || $_POST['issue_priority'] == 'Medium') ? 'selected' : ''; ?>>Medium</option>
                            <option value="High" <?php echo (isset($_POST['issue_priority']) && $_POST['issue_priority'] == 'High') ? 'selected' : ''; ?>>High</option>
                            <option value="Critical" <?php echo (isset($_POST['issue_priority']) && $_POST['issue_priority'] == 'Critical') ? 'selected' : ''; ?>>Critical</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="issue_description">Issue Description <span class="required">*</span></label>
                    <textarea id="issue_description" name="issue_description" placeholder="Please describe your technical issue in detail..." required><?php echo isset($_POST['issue_description']) ? htmlspecialchars($_POST['issue_description']) : ''; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="preferred_date">Preferred Date <span class="required">*</span></label>
                        <input type="date" id="preferred_date" name="preferred_date" value="<?php echo isset($_POST['preferred_date']) ? $_POST['preferred_date'] : ''; ?>" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="preferred_time">Preferred Time <span class="required">*</span></label>
                        <select id="preferred_time" name="preferred_time" required>
                            <option value="">Select Time</option>
                            <option value="09:00:00" <?php echo (isset($_POST['preferred_time']) && $_POST['preferred_time'] == '09:00:00') ? 'selected' : ''; ?>>9:00 AM</option>
                            <option value="10:00:00" <?php echo (isset($_POST['preferred_time']) && $_POST['preferred_time'] == '10:00:00') ? 'selected' : ''; ?>>10:00 AM</option>
                            <option value="11:00:00" <?php echo (isset($_POST['preferred_time']) && $_POST['preferred_time'] == '11:00:00') ? 'selected' : ''; ?>>11:00 AM</option>
                            <option value="14:00:00" <?php echo (isset($_POST['preferred_time']) && $_POST['preferred_time'] == '14:00:00') ? 'selected' : ''; ?>>2:00 PM</option>
                            <option value="15:00:00" <?php echo (isset($_POST['preferred_time']) && $_POST['preferred_time'] == '15:00:00') ? 'selected' : ''; ?>>3:00 PM</option>
                            <option value="16:00:00" <?php echo (isset($_POST['preferred_time']) && $_POST['preferred_time'] == '16:00:00') ? 'selected' : ''; ?>>4:00 PM</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="submit-btn">Schedule Support Request</button>
            </form>
            
            <?php if (mysqli_num_rows($bookings_result) > 0): ?>
            <div class="bookings-section">
                <div class="bookings-title">Your Recent Support Requests</div>
                <?php while ($booking = mysqli_fetch_assoc($bookings_result)): ?>
                <div class="booking-item" data-booking-id="<?php echo $booking['booking_id']; ?>">
                    <div class="booking-content">
                        <div class="booking-header">
                            <div class="booking-date">
                                <?php echo date('M j, Y - g:i A', strtotime($booking['preferred_date'] . ' ' . $booking['preferred_time'])); ?>
                            </div>
                            <div class="booking-status status-<?php echo strtolower($booking['status']); ?>">
                                <?php echo $booking['status']; ?>
                            </div>
                        </div>
                        <div class="booking-details">
                            <strong><?php echo htmlspecialchars($booking['issue_category']); ?></strong> - 
                            <?php echo htmlspecialchars(substr($booking['issue_description'], 0, 100)) . (strlen($booking['issue_description']) > 100 ? '...' : ''); ?>
                            <?php if ($booking['assigned_technician']): ?>
                            <br><strong>Assigned to:</strong> <?php echo htmlspecialchars($booking['assigned_technician']); ?>
                            <?php endif; ?>
                            <?php if ($booking['status'] == 'Rejected' && !empty($booking['notes'])): ?>
                            <br><strong>Notes:</strong> <?php echo htmlspecialchars($booking['notes']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($booking['status'] == 'Pending' || $booking['status'] == 'Confirmed'): ?>
                    <a href="cancel_booking.php?id=<?php echo $booking['booking_id']; ?>" 
                    class="cancel-area" 
                    onclick="return confirm('Are you sure you want to cancel this support request?')">
                        <span class="cancel-text">Cancel</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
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

            // Set minimum date to today
            const preferredDateInput = document.getElementById('preferred_date');
            if (preferredDateInput) {
                preferredDateInput.min = new Date().toISOString().split('T')[0];
            }
            
            // Auto-fill user data if available
            const fullNameField = document.getElementById('full_name');
            const emailField = document.getElementById('email');
            
            // Focus on the first empty required field
            if (fullNameField && !fullNameField.value) {
                fullNameField.focus();
            } else if (emailField && !emailField.value) {
                emailField.focus();
            }

            // Fade out messages after 3 seconds
            const fadeOutMessages = () => {
                const messages = document.querySelectorAll('.alert, .message');
                messages.forEach(msg => {
                    setTimeout(() => {
                        msg.style.transition = 'opacity 1s ease';
                        msg.style.opacity = '0';
                        setTimeout(() => {
                            msg.style.display = 'none';
                        }, 1000);
                    }, 3000);
                });
            };
            
            fadeOutMessages();
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>