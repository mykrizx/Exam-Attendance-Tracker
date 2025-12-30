<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'PHPMailer/PHPMailer-master/src/PHPMailer.php';
require_once 'PHPMailer/PHPMailer-master/src/SMTP.php';
require_once 'PHPMailer/PHPMailer-master/src/Exception.php';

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

require_once 'theme_handler.php';
require_once 'notifications_helper.php';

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

// Get technicians from database
$technicians_query = "SELECT technician_name FROM technicians WHERE status = 'Active' ORDER BY technician_name";
$technicians_result = mysqli_query($conn, $technicians_query);
$technicians = [];
if ($technicians_result) {
    while ($tech = mysqli_fetch_assoc($technicians_result)) {
        $technicians[] = $tech['technician_name'];
    }
}

// If no technicians in database, use default list
if (empty($technicians)) {
    $technicians = ['Mr. Davis', 'Mr. John', 'Ms. Sarah'];
}

// Handle status updates
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $booking_id = mysqli_real_escape_string($conn, $_POST['booking_id']);
    $action = $_POST['action'];
    $admin_notes = mysqli_real_escape_string($conn, $_POST['admin_notes'] ?? '');
    $assigned_technician = mysqli_real_escape_string($conn, $_POST['assigned_technician'] ?? '');
    
    $new_status = '';
    switch ($action) {
        case 'accept':
            $new_status = 'Confirmed';
            break;
        case 'reject':
            $new_status = 'Rejected';
            break;
        case 'complete':
            $new_status = 'Completed';
            break;
        case 'cancel':
            $new_status = 'Cancelled';
            break;
    }
    
    if ($new_status) {
        $update_query = "UPDATE tech_support_bookings SET 
                status = '$new_status', 
                notes = '$admin_notes',
                assigned_technician = '$assigned_technician',
                updated_at = NOW() 
                WHERE booking_id = '$booking_id'";
        
        if (mysqli_query($conn, $update_query)) {
            // Add notification here
            notifyUserSupportBookingUpdate($conn, $booking_id, $new_status, $admin_notes);
            
            $message = "Support request has been updated successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating support request. Please try again.";
            $messageType = "error";
        }
    }
}

// Handle booking status update (from first snippet)
$update_message = '';
$update_type = '';

if (isset($_POST['update_booking_status'])) {
    $booking_id = mysqli_real_escape_string($conn, $_POST['booking_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $technician = !empty($_POST['assigned_technician']) ? mysqli_real_escape_string($conn, $_POST['assigned_technician']) : null;
    
    // Update the booking
    $update_query = "UPDATE tech_support_bookings 
                     SET status = ?, assigned_technician = ?, notes = ?, updated_at = NOW() 
                     WHERE booking_id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, "sssi", $new_status, $technician, $notes, $booking_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Send notification to user (both system notification and email)
        notifyUserSupportBookingUpdate($conn, $booking_id, $new_status, $notes);
        
        $update_message = "Booking status updated to '{$new_status}' and user notified successfully!";
        $update_type = "success";
    } else {
        $update_message = "Error updating booking status: " . mysqli_error($conn);
        $update_type = "error";
    }
    
    mysqli_stmt_close($stmt);
}

// Handle bulk status updates (optional)
if (isset($_POST['bulk_update'])) {
    $booking_ids = $_POST['booking_ids'] ?? [];
    $bulk_status = mysqli_real_escape_string($conn, $_POST['bulk_status']);
    $bulk_notes = mysqli_real_escape_string($conn, $_POST['bulk_notes']);
    
    $success_count = 0;
    $total_count = count($booking_ids);
    
    foreach ($booking_ids as $booking_id) {
        $booking_id = mysqli_real_escape_string($conn, $booking_id);
        
        $update_query = "UPDATE tech_support_bookings 
                        SET status = ?, notes = ?, updated_at = NOW() 
                        WHERE booking_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "ssi", $bulk_status, $bulk_notes, $booking_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Send notification for each updated booking
            notifyUserSupportBookingUpdate($conn, $booking_id, $bulk_status, $bulk_notes);
            $success_count++;
        }
        
        mysqli_stmt_close($stmt);
    }
    
    $update_message = "Updated {$success_count} out of {$total_count} bookings and sent notifications.";
    $update_type = $success_count == $total_count ? "success" : "warning";
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$priority_filter = isset($_GET['priority']) ? mysqli_real_escape_string($conn, $_GET['priority']) : '';

// Build query with filters
$where_conditions = array();
if (!empty($status_filter)) {
    $where_conditions[] = "status = '$status_filter'";
}
if (!empty($category_filter)) {
    $where_conditions[] = "issue_category = '$category_filter'";
}
if (!empty($priority_filter)) {
    $where_conditions[] = "issue_priority = '$priority_filter'";
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get all support requests
$bookings_query = "SELECT tsb.*, tsb.booking_id as id, u.full_name as user_full_name, u.email as user_email 
                   FROM tech_support_bookings tsb 
                   LEFT JOIN users u ON tsb.user_id = u.user_id 
                   $where_clause
                   ORDER BY 
                   tsb.booking_id ASC,
                   CASE 
                       WHEN tsb.status = 'Pending' THEN 1
                       WHEN tsb.status = 'Confirmed' THEN 2
                       ELSE 3
                   END,
                   CASE 
                       WHEN tsb.issue_priority = 'Critical' THEN 1
                       WHEN tsb.issue_priority = 'High' THEN 2
                       WHEN tsb.issue_priority = 'Medium' THEN 3
                       ELSE 4
                   END,
                   tsb.created_at DESC";

$bookings_result = mysqli_query($conn, $bookings_query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_requests,
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_requests,
                SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed_requests,
                SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_requests,
                SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_requests
                FROM tech_support_bookings";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Admin - Technical Support Management</title>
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
        .container {
            background-color: var(--container-bg);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            max-width: 1400px;
            margin: 0 auto;
        }
        .page-title {
            font-size: 28px;
            font-weight: bold;
            color: var(--text-color);
            margin-bottom: 10px;
            text-align: center;
        }
        .page-subtitle {
            font-size: 16px;
            color: var(--secondary-text);
            margin-bottom: 30px;
            text-align: center;
        }
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            transition: opacity 1s ease;
            opacity: 1;
        }
        .message.success {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }
        .message.error {
            background-color: var(--danger-bg);
            color: var(--danger-color);
            border: 1px solid var(--danger-color);
        }
        .stats-container {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        .stat-card {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--box-shadow);
            flex: 1;
            min-width: 150px;
            text-align: center;
            border: 1px solid var(--border-color);
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: var(--button-bg);
        }
        .stat-label {
            font-size: 12px;
            color: var(--secondary-text);
            margin-top: 5px;
        }   
        .filters-container {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
        }
        .filters-row {
            display: flex;
            gap: 20px;
            align-items: end;
            flex-wrap: wrap;
        }
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: var(--text-color);
        }
        .filter-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            background-color: var(--input-bg);
            color: var(--text-color);
        } 
        .filter-btn {
            background-color: var(--info-bg);
            color: var(--info-color);
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            height: fit-content;
        }
        .filter-btn:hover {
            background-color: var(--info-hover-bg);
            color: var(--info-hover-color);
        }
        .clear-btn {
            background-color: var(--clear-bg);
            color: var(--clear-color);
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 10px;
            text-decoration: none;
        }
        .clear-btn:hover {
            background-color: var(--clear-hover-bg);
            color: var(--clear-hover-color);
        }
        .requests-table {
            width: 100%;
            border-collapse: collapse;
            background-color: var(--card-bg);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
        }
        .requests-table th {
            background-color: var(--header-bg);
            padding: 15px;
            text-align: center;
            font-weight: bold;
            color: var(--text-color);
            vertical-align: middle;
        }
        .requests-table td {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
            text-align: center;
            color: var(--text-color);
        }
        .requests-table tr:hover {
            background-color: var(--hover-bg);
        }
        .requests-table td:nth-child(2) {
            text-align: left;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            display: inline-block;
            min-width: 80px;
        }
        .status-pending {
            background-color: var(--clear-bg);
            color: var(--clear-color);
        } 
        .status-confirmed {
            background-color: var(--success-bg);
            color: var(--success-color);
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
        .priority-badge {
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: bold;
        }
        .priority-low {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .priority-medium {
            background-color: #fff3cd;
            color: #856404;
        }
        .priority-high {
            background-color: #f8d7da;
            color: #721c24;
        }
        .priority-critical {
            background-color: #f5c6cb;
            color: #495057;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: center; 
            align-items: center;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        .btn-info {
            background-color: #17a2b8;
            color: white;
        }
        .btn-sm {
            padding: 4px 8px;
            font-size: 0.875rem;
        }
        .bulk-update-section {
            margin-top: 30px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        .bulk-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .bulk-actions select, .bulk-actions input {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
        }
        .btn-accept {
            background-color: var(--success-color);
            color: white;
        }
        .btn-accept:hover {
            background-color: #218838;
        }
        .btn-reject {
            background-color: var(--danger-color);
            color: white;
        }
        .btn-reject:hover {
            background-color: #c82333;
        }
        .btn-complete {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        .btn-complete:hover {
            background-color: var(--info-hover-bg);
            color: var(--info-hover-color);
        }
        .btn-view {
            background-color: var(--secondary-text);
            color: white;
        }
        .action-icon {
            width: 20px;
            height: 20px;
            cursor: pointer;
            margin: 0 5px;
            transition: transform 0.2s ease;
            background-color: transparent !important;
            border: none !important;
            padding: 0 !important;
        }
        .action-icon:hover {
            transform: scale(1.2);
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(var(--border-color-rgb), 0.5);
        }
        .modal-content {
            background-color: var(--container-bg);
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 80%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            border: 1px solid var(--border-color);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 15px;
        }  
        .modal-title {
            font-size: 20px;
            font-weight: bold;
            color: var(--text-color);
        }       
        .close {
            color: var(--secondary-text);
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }        
        .close:hover {
            color: var(--text-color);
        }    
        .booking-update-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 1px solid #dee2e6;
        }    
        .form-group {
            margin-bottom: 15px;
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
            padding: 8px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            box-sizing: border-box;
            background-color: var(--input-bg);
            color: var(--text-color);
        }       
        .form-actions {
            display: flex;
            gap: 10px;
        }
        .form-group textarea {
            height: 80px;
            resize: vertical;
        }        
        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }       
        .detail-label {
            font-weight: bold;
            width: 150px;
            color: var(--text-color);
        }      
        .detail-value {
            flex: 1;
            color: var(--secondary-text);
        }        
        .no-requests {
            text-align: center;
            padding: 40px;
            color: var(--secondary-text);
            background-color: var(--card-bg);
            border-radius: 10px;
            border: 1px solid var(--border-color);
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
            <div class="page-title">Technical Support Management</div>
            <div class="page-subtitle">Manage and respond to technical support requests</div>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($update_message)): ?>
                <div class="alert alert-<?php echo $update_type; ?>">
                    <?php echo $update_message; ?>
                </div>
            <?php endif; ?>

            <!-- Individual Booking Update Form -->
            <div class="booking-update-form" style="display:none;" id="updateForm">
                <h3>Update Booking Status</h3>
                <form method="POST" action="">
                    <input type="hidden" id="update_booking_id" name="booking_id" value="">
                    
                    <div class="form-group">
                        <label for="status">Status:</label>
                        <select name="status" id="update_status" required>
                            <option value="Pending">Pending</option>
                            <option value="Confirmed">Confirmed</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                            <option value="Rejected">Rejected</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="assigned_technician">Assigned Technician:</label>
                        <input type="text" name="assigned_technician" id="update_technician" placeholder="Technician name (optional)">
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes:</label>
                        <textarea name="notes" id="update_notes" rows="3" placeholder="Additional notes (optional)"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_booking_status" class="btn btn-primary">
                            Update & Notify User
                        </button>
                        <button type="button" onclick="closeUpdateForm()" class="btn btn-secondary">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Statistics -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_requests']; ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['pending_requests']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['confirmed_requests']; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['completed_requests']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['rejected_requests']; ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters-container">
                <form method="GET" action="">
                    <div class="filters-row">
                        <div class="filter-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="">All Status</option>
                                <option value="Pending" <?php echo ($status_filter == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="Confirmed" <?php echo ($status_filter == 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="Completed" <?php echo ($status_filter == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                <option value="Rejected" <?php echo ($status_filter == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                                <option value="Cancelled" <?php echo ($status_filter == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="category">Category</label>
                            <select id="category" name="category">
                                <option value="">All Categories</option>
                                <option value="Hardware" <?php echo ($category_filter == 'Hardware') ? 'selected' : ''; ?>>Hardware</option>
                                <option value="Software" <?php echo ($category_filter == 'Software') ? 'selected' : ''; ?>>Software</option>
                                <option value="Network" <?php echo ($category_filter == 'Network') ? 'selected' : ''; ?>>Network</option>
                                <option value="Account Issues" <?php echo ($category_filter == 'Account Issues') ? 'selected' : ''; ?>>Account Issues</option>
                                <option value="System Access" <?php echo ($category_filter == 'System Access') ? 'selected' : ''; ?>>System Access</option>
                                <option value="Other" <?php echo ($category_filter == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="priority">Priority</label>
                            <select id="priority" name="priority">
                                <option value="">All Priorities</option>
                                <option value="Low" <?php echo ($priority_filter == 'Low') ? 'selected' : ''; ?>>Low</option>
                                <option value="Medium" <?php echo ($priority_filter == 'Medium') ? 'selected' : ''; ?>>Medium</option>
                                <option value="High" <?php echo ($priority_filter == 'High') ? 'selected' : ''; ?>>High</option>
                                <option value="Critical" <?php echo ($priority_filter == 'Critical') ? 'selected' : ''; ?>>Critical</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="filter-btn">Filter</button>
                            <a href="admin_tech_support.php" class="clear-btn">Clear</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Requests Table -->
            <?php if (mysqli_num_rows($bookings_result) > 0): ?>
            <table class="requests-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"></th>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Scheduled</th>
                        <th>Status</th>
                        <th>Technician</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($booking = mysqli_fetch_assoc($bookings_result)): ?>
                    <tr>
                        <td><input type="checkbox" name="booking_ids[]" value="<?php echo $booking['booking_id']; ?>"></td>
                        <td><?php echo $booking['booking_id']; ?></td>
                        <td><?php echo htmlspecialchars($booking['user_full_name']); ?></td>
                        <td><?php echo htmlspecialchars($booking['user_email']); ?></td>
                        <td><?php echo htmlspecialchars($booking['issue_category']); ?></td>
                        <td>
                            <span class="priority-badge priority-<?php echo strtolower($booking['issue_priority']); ?>">
                                <?php echo $booking['issue_priority']; ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date('M j, Y', strtotime($booking['preferred_date'])); ?><br>
                            <small><?php echo date('g:i A', strtotime($booking['preferred_time'])); ?></small>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $booking['status'])); ?>">
                                <?php echo $booking['status']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($booking['assigned_technician'] ?? 'Not assigned'); ?></td>
                        <td><?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></td>
                        <td>
                            <?php if ($booking['status'] == 'Pending'): ?>
                                <!-- Tick (Accept) and Cross (Reject) icons for pending requests -->
                                <img src="https://cdn-icons-png.flaticon.com/512/190/190411.png" 
                                    alt="Accept" 
                                    class="action-icon" 
                                    onclick="updateStatus('<?php echo $booking['booking_id']; ?>', 'accept')"
                                    title="Accept Request">
                                    
                                <img src="https://cdn-icons-png.flaticon.com/512/1828/1828843.png" 
                                    alt="Reject" 
                                    class="action-icon" 
                                    onclick="updateStatus('<?php echo $booking['booking_id']; ?>', 'reject')"
                                    title="Reject Request">
                            <?php else: ?>
                                <!-- Regular Update and View buttons for non-pending requests -->
                                <button onclick="openUpdateForm('<?php echo $booking['booking_id']; ?>', '<?php echo $booking['status']; ?>', '<?php echo htmlspecialchars($booking['assigned_technician'] ?? ''); ?>', '<?php echo htmlspecialchars($booking['notes'] ?? ''); ?>')" 
                                        class="btn btn-sm btn-primary">
                                    Update
                                </button>
                                <button onclick="viewBookingDetails('<?php echo $booking['booking_id']; ?>')" 
                                        class="btn btn-sm btn-info">
                                    View
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-requests">
                <h3>No support requests found</h3>
                <p>There are no support requests matching your current filters.</p>
            </div>
            <?php endif; ?>
            <!-- Bulk Update Form -->
            <div class="bulk-update-section">
                <h4>Bulk Actions</h4>
                <form method="POST" action="" id="bulkForm">
                    <div class="bulk-actions">
                        <select name="bulk_status" required>
                            <option value="">Select Action</option>
                            <option value="Confirmed">Mark as Confirmed</option>
                            <option value="Rejected">Mark as Rejected</option>
                            <option value="Cancelled">Mark as Cancelled</option>
                        </select>
                        
                        <input type="text" name="bulk_notes" placeholder="Bulk notes (optional)">
                        
                        <button type="submit" name="bulk_update" class="btn btn-warning" onclick="return confirmBulkUpdate()">
                            Update Selected & Notify
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <!-- Modal for viewing/updating requests -->
    <div id="requestModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Support Request Details</div>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div id="modalContent">
                <!-- Content will be loaded here -->
            </div>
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

        // Store booking data for JavaScript access
        const bookingsData = {};
        <?php 
        mysqli_data_seek($bookings_result, 0);
        while ($booking = mysqli_fetch_assoc($bookings_result)): 
        ?>
        <?php if (isset($booking['id'])): ?>
        bookingsData[<?php echo $booking['id']; ?>] = {
            id: <?php echo $booking['id']; ?>,
            full_name: "<?php echo addslashes($booking['full_name']); ?>",
            email: "<?php echo addslashes($booking['email']); ?>",
            phone: "<?php echo addslashes($booking['phone'] ?? ''); ?>",
            issue_category: "<?php echo addslashes($booking['issue_category']); ?>",
            issue_priority: "<?php echo addslashes($booking['issue_priority']); ?>",
            issue_description: "<?php echo addslashes($booking['issue_description']); ?>",
            preferred_date: "<?php echo $booking['preferred_date']; ?>",
            preferred_time: "<?php echo $booking['preferred_time']; ?>",
            status: "<?php echo addslashes($booking['status']); ?>",
            assigned_technician: "<?php echo addslashes($booking['assigned_technician'] ?? ''); ?>",
            admin_notes: "<?php echo addslashes($booking['admin_notes'] ?? $booking['notes'] ?? ''); ?>",
            created_at: "<?php echo $booking['created_at']; ?>",
            user_full_name: "<?php echo addslashes($booking['user_full_name'] ?? ''); ?>"
        };
        <?php endif; ?>
        <?php endwhile; ?>
        
        function updateStatus(bookingId, action) {
            const booking = bookingsData[bookingId];
            if (!booking) return;
            
            let title = '';
            let statusText = '';
            
            switch(action) {
                case 'accept':
                    title = 'Accept Support Request';
                    statusText = 'Confirmed';
                    break;
                case 'reject':
                    title = 'Reject Support Request';
                    statusText = 'Rejected';
                    break;
                case 'complete':
                    title = 'Complete Support Request';
                    statusText = 'Completed';
                    break;
                case 'cancel':
                    title = 'Cancel Support Request';
                    statusText = 'Cancelled';
                    break;
            }

            // Only show technician select for accept and complete actions
            let technicianSelect = '';
            if (action === 'accept' || action === 'complete') {
                const technicianOptions = <?php echo json_encode($technicians); ?>;
                technicianSelect = `
                    <div class="form-group">
                        <label for="assigned_technician">Assign Technician:</label>
                        <select id="assigned_technician" name="assigned_technician" ${action === 'accept' ? 'required' : ''}>
                            <option value="">Select Technician</option>
                            ${technicianOptions.map(tech => 
                                `<option value="${tech}" ${booking.assigned_technician === tech ? 'selected' : ''}>${tech}</option>`
                            ).join('')}
                        </select>
                    </div>`;
            }

            const modalContent = document.getElementById('modalContent');
            modalContent.innerHTML = `
                <form method="POST" action="">
                    <input type="hidden" name="booking_id" value="${bookingId}">
                    <input type="hidden" name="action" value="${action}">
                    
                    <div class="detail-row">
                        <div class="detail-label">Request ID:</div>
                        <div class="detail-value">#${booking.id}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">User:</div>
                        <div class="detail-value">${booking.user_full_name || booking.full_name}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">New Status:</div>
                        <div class="detail-value">
                            <span class="status-badge status-${statusText.toLowerCase()}">${statusText}</span>
                        </div>
                    </div>
                    
                    ${technicianSelect}
                    
                    <div class="form-group">
                        <label for="admin_notes">Admin Notes:</label>
                        <textarea id="admin_notes" name="admin_notes" 
                                placeholder="Add any notes or comments...">${booking.admin_notes || ''}</textarea>
                    </div>
                    
                    <div style="text-align: right; margin-top: 20px;">
                        <button type="button" onclick="closeModal()" 
                                style="background-color: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 5px; margin-right: 10px; cursor: pointer;">
                            Cancel
                        </button>
                        <button type="submit" 
                                style="background-color: #f58d42; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">
                            Update Status
                        </button>
                    </div>
                </form>
            `;
            
            document.querySelector('.modal-title').textContent = title;
            document.getElementById('requestModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('requestModal').style.display = 'none';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('requestModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        function handleIconClick(bookingId, action) {
            updateStatus(bookingId, action);
        }

        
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

        function openUpdateForm(bookingId, currentStatus, technician, notes) {
            document.getElementById('update_booking_id').value = bookingId;
            document.getElementById('update_status').value = currentStatus;
            document.getElementById('update_technician').value = technician;
            document.getElementById('update_notes').value = notes;
            document.getElementById('updateForm').style.display = 'block';
        }

        function closeUpdateForm() {
            document.getElementById('updateForm').style.display = 'none';
        }

        function confirmBulkUpdate() {
            const checkedBoxes = document.querySelectorAll('input[name="booking_ids[]"]:checked');
            if (checkedBoxes.length === 0) {
                alert('Please select at least one booking to update.');
                return false;
            }
            
            return confirm(`Are you sure you want to update ${checkedBoxes.length} booking(s)? Users will be notified via email.`);
        }

        // Select all checkbox functionality
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('input[name="booking_ids[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>