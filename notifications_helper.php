<?php
require_once 'PHPMailer/PHPMailer-master/src/PHPMailer.php';
require_once 'PHPMailer/PHPMailer-master/src/SMTP.php';
require_once 'PHPMailer/PHPMailer-master/src/Exception.php';

/**
 * Notify user about support booking status update
 * 
 * @param mysqli $conn Database connection
 * @param int $booking_id Support booking ID
 * @param string $new_status New status (Confirmed, Rejected, etc.)
 * @param string $admin_notes Optional admin notes
 * @return bool True if notifications were sent successfully
 */
function notifyUserSupportBookingUpdate($conn, $booking_id, $new_status, $admin_notes = '') {
    // 1. Get booking details and user information
    $booking_id = mysqli_real_escape_string($conn, $booking_id);
    $query = "SELECT tsb.*, u.user_id, u.full_name, u.email 
              FROM tech_support_bookings tsb
              JOIN users u ON tsb.user_id = u.user_id
              WHERE tsb.booking_id = '$booking_id'";
    
    $result = mysqli_query($conn, $query);
    if (!$result || mysqli_num_rows($result) === 0) {
        return false;
    }
    
    $booking = mysqli_fetch_assoc($result);
    $user_id = $booking['user_id'];
    $user_email = $booking['email'];
    $user_name = $booking['full_name'];
    
    // 2. Call stored procedure to create system notification
    $notification_sent = callNotificationProcedure(
        $conn,
        $user_id,
        $booking_id,
        $new_status,
        $booking['assigned_technician'],
        $admin_notes,
        $booking['preferred_date'],
        $booking['preferred_time']
    );
    
    // 3. Check if user wants email notifications
    $email_enabled = getUserNotificationPreference($conn, $user_id, 'email_notifications');
    
    // 4. Send email notification if enabled
    $email_sent = true; // Default to true if email not enabled
    if ($email_enabled) {
        $email_sent = sendSupportStatusEmail(
            $user_email,
            $user_name,
            $booking_id,
            $new_status,
            $admin_notes,
            $booking['issue_description'],
            $booking['preferred_date'],
            $booking['preferred_time'],
            $booking['assigned_technician']
        );
    }
    
    return $notification_sent && $email_sent;
}

/**
 * Send email notification about support status update
 * Using PHPMailer configuration similar to your login example
 */
/**
 * Send email notification about support status update
 * Using PHPMailer configuration similar to your login example
 */
function sendSupportStatusEmail($to_email, $to_name, $booking_id, $status, $admin_notes, $issue_description, $preferred_date, $preferred_time, $technician) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings (using your SMTP configuration from login example)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'bestytanmeiyuh@gmail.com'; // Your email
        $mail->Password   = 'gofl fmqn uqpl vnok';      // Your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8'; // Ensure proper character encoding
        
        // Recipients
        $mail->setFrom('bestytanmeiyuh@gmail.com', 'Technical Support Team');
        $mail->addAddress($to_email, $to_name);
        
        // Reply-to address
        $mail->addReplyTo('support@yourdomain.com', 'Support Team');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = "Support Request #$booking_id Status Update: $status";
        $mail->Body    = buildSupportEmailBody($to_name, $booking_id, $status, $admin_notes, $issue_description, $preferred_date, $preferred_time, $technician);
        $mail->AltBody = strip_tags($mail->Body);
        
        // Enable verbose debug output if needed
        // $mail->SMTPDebug = 2; 
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the full error including backtrace
        error_log("PHPMailer Error: " . $e->getMessage());
        error_log("Stack Trace: " . $e->getTraceAsString());
        
        // Additional debugging for SMTP
        if ($mail->ErrorInfo) {
            error_log("SMTP Error Info: " . $mail->ErrorInfo);
        }
        
        return false;
    }
}

/**
 * Build HTML email content for support status updates
 */
function buildSupportEmailBody($name, $booking_id, $status, $admin_notes, $issue_description, $preferred_date, $preferred_time, $technician) {
    // Status colors matching your UI
    $status_colors = [
        'Confirmed' => '#28a745',
        'Rejected' => '#dc3545',
        'In Progress' => '#17a2b8',
        'Completed' => '#6c757d',
        'Cancelled' => '#ffc107',
    ];
    
    $color = $status_colors[$status] ?? '#007bff';
    $formatted_date = date('F j, Y', strtotime($preferred_date));
    $formatted_time = date('g:i A', strtotime($preferred_time));
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #f8f9fa; padding: 20px; text-align: center; border-bottom: 1px solid #e1e1e1; }
            .content { padding: 20px; }
            .status-badge { 
                display: inline-block; 
                padding: 6px 12px; 
                border-radius: 20px; 
                color: white; 
                background-color: $color;
                font-weight: bold;
                margin: 5px 0;
            }
            .details { 
                margin: 20px 0; 
                padding: 15px; 
                background-color: #f9f9f9; 
                border-radius: 8px; 
                border-left: 4px solid $color;
            }
            .footer { 
                margin-top: 30px; 
                padding-top: 20px; 
                border-top: 1px solid #eee; 
                font-size: 12px; 
                color: #6c757d; 
                text-align: center;
            }
            .button {
                display: inline-block;
                padding: 10px 20px;
                background-color: $color;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                margin-top: 15px;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Support Request Update</h2>
            </div>
            
            <div class='content'>
                <p>Dear $name,</p>
                
                <p>The status of your support request <strong>#$booking_id</strong> has been updated to:</p>
                <span class='status-badge'>$status</span>
                
                <div class='details'>
                    <h3 style='margin-top: 0;'>Request Details:</h3>
                    <p><strong>Issue Description:</strong><br>$issue_description</p>
                    <p><strong>Scheduled Time:</strong><br>$formatted_date at $formatted_time</p>
                    " . ($technician ? "<p><strong>Assigned Technician:</strong><br>$technician</p>" : "") . "
                    " . ($admin_notes ? "<p><strong>Admin Notes:</strong><br>$admin_notes</p>" : "") . "
                </div>
                
                <p>You can view the details of your request by logging into your account.</p>
                
                <a href='https://yourdomain.com/techSupportReq.php' class='button'>View Support Request</a>
                
                <p>If you have any questions, please reply to this email.</p>
                
                <p>Best regards,<br>
                Technical Support Team</p>
            </div>
            
            <div class='footer'>
                <p>This is an automated message. Please do not reply directly to this email.</p>
                <p>&copy; " . date('Y') . " ExamTrack System. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Call the stored procedure to insert notification
 */
function callNotificationProcedure($conn, $user_id, $booking_id, $status, $technician, $notes, $preferred_date, $preferred_time) {
    $stmt = $conn->prepare("CALL InsertSupportNotification(?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "sisssts", 
        $user_id, 
        $booking_id, 
        $status, 
        $technician, 
        $notes, 
        $preferred_date, 
        $preferred_time
    );
    
    return $stmt->execute();
}

/**
 * Get user notification preferences
 */
function getUserNotificationPreference($conn, $user_id, $preference_type) {
    $query = "SELECT $preference_type FROM user_settings WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (bool)$row[$preference_type];
    }
    
    // Return true as default if no preferences found
    return true;
}

/**
 * Get unread notifications count for a user
 */
function getUnreadNotificationsCount($conn, $user_id) {
    $query = "SELECT COUNT(*) as count FROM notifications 
              WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['count'] ?? 0;
}

/**
 * Mark notifications as read
 */
function markNotificationsAsRead($conn, $user_id, $notification_ids = []) {
    if (empty($notification_ids)) {
        return false;
    }
    
    $placeholders = implode(',', array_fill(0, count($notification_ids), '?'));
    $types = str_repeat('i', count($notification_ids));
    
    $query = "UPDATE notifications SET is_read = 1, read_at = NOW() 
              WHERE user_id = ? AND notification_id IN ($placeholders)";
    
    $stmt = $conn->prepare($query);
    $params = array_merge([$user_id], $notification_ids);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    
    return $stmt->execute();
}