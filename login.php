<?php
// PHPMailer includes and use statements at the top
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer\PHPMailer-master\src\PHPMailer.php';
require 'PHPMailer\PHPMailer-master\src\SMTP.php';
require 'PHPMailer\PHPMailer-master\src\Exception.php';

session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management";

// Set PHP timezone explicitly
date_default_timezone_set('Asia/Kuala_Lumpur');

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set MySQL timezone to match PHP timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

$error = "";
$submitted_userid = ""; 
$submitted_password = "";
$show_tfa = false; // Flag to control when to show TFA form
$tfa_method = "email"; // Default method

// Handle resend code request
if (isset($_GET['resend']) && $_GET['resend'] == 'true') {
    $resend_message = resendCode();
    $show_tfa = true; 
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if the form submitted is the verification code form
    if (isset($_POST['verification_code'])) {
        $submitted_code = mysqli_real_escape_string($conn, $_POST['verification_code']);
        $userid = $_SESSION['temp_userid'];
        
        // Verify the code
        $verify_query = "SELECT * FROM verification_codes 
                         WHERE user_id = ? AND code = ? AND expiry > NOW() 
                         ORDER BY created_at DESC LIMIT 1";
        $stmt = mysqli_prepare($conn, $verify_query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "si", $userid, $submitted_code);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            
            if (mysqli_stmt_num_rows($stmt) > 0) {
                // Code is valid, complete login
                $_SESSION['userid'] = $_SESSION['temp_userid'];
                $_SESSION['fullname'] = $_SESSION['temp_fullname'];
                $_SESSION['email'] = $_SESSION['temp_email'];
                $_SESSION['role'] = $_SESSION['temp_role'];
                
                // Clean up session temp variables
                unset($_SESSION['temp_userid']);
                unset($_SESSION['temp_fullname']);
                unset($_SESSION['temp_email']);
                unset($_SESSION['temp_role']);
                unset($_SESSION['verification_code']);
                
                // Redirect based on role
                if ($_SESSION['role'] == 'admin') {
                    header("Location: adminDashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid or expired verification code";
                $show_tfa = true;
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        // Main login form submission
        $submitted_userid = mysqli_real_escape_string($conn, $_POST['userid']); 
        $submitted_password = $_POST['password'];

        // Check if user exists
        $sql = "SELECT user_id, full_name, email, password, role FROM users WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $submitted_userid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            
            if (mysqli_stmt_num_rows($stmt) > 0) {
                mysqli_stmt_bind_result($stmt, $db_userid, $db_fullname, $db_email, $db_password, $db_role);
                mysqli_stmt_fetch($stmt);
                
                if ($submitted_password === $db_password) {               
                    // Check TFA settings
                    $tfa_query = "SELECT tfa_enabled, tfa_method FROM user_settings WHERE user_id = ?";
                    $tfa_stmt = mysqli_prepare($conn, $tfa_query);
                    
                    if ($tfa_stmt) {
                        mysqli_stmt_bind_param($tfa_stmt, "s", $db_userid);
                        mysqli_stmt_execute($tfa_stmt);
                        mysqli_stmt_store_result($tfa_stmt);
                        
                        if (mysqli_stmt_num_rows($tfa_stmt) > 0) {
                            mysqli_stmt_bind_result($tfa_stmt, $tfa_enabled, $tfa_method);
                            mysqli_stmt_fetch($tfa_stmt);
                            
                            if ($tfa_enabled == 1) {
                                // TFA is enabled
                                $verification_code = rand(100000, 999999);
                                
                                // Store session data
                                $_SESSION['temp_userid'] = $db_userid;
                                $_SESSION['temp_fullname'] = $db_fullname;
                                $_SESSION['temp_email'] = $db_email;
                                $_SESSION['temp_role'] = $db_role;
                                $_SESSION['verification_code'] = $verification_code;
                                $_SESSION['tfa_method'] = $tfa_method;
                                
                                // Store code in database
                                $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                                $insert_code = "INSERT INTO verification_codes (user_id, code, expiry) 
                                            VALUES (?, ?, ?)";
                                $code_stmt = mysqli_prepare($conn, $insert_code);
                                
                                if ($code_stmt) {
                                    mysqli_stmt_bind_param($code_stmt, "sis", $db_userid, $verification_code, $expiry);
                                    mysqli_stmt_execute($code_stmt);
                                    mysqli_stmt_close($code_stmt);
                                }
                                
                                // Send verification email
                                $mail = new PHPMailer(true);
                                try {
                                    $mail->isSMTP();
                                    $mail->Host       = 'smtp.gmail.com';
                                    $mail->SMTPAuth   = true;
                                    $mail->Username   = 'bestytanmeiyuh@gmail.com';
                                    $mail->Password   = 'gofl fmqn uqpl vnok';
                                    $mail->SMTPSecure = 'tls';
                                    $mail->Port       = 587;
                                
                                    $mail->setFrom('bestytanmeiyuh@gmail.com', 'DipScan System');
                                    $mail->addAddress($db_email);
                                    $mail->isHTML(true);
                                    $mail->Subject = 'Your DipScan Verification Code';
                                    $mail->Body    = 'Hello '.$db_fullname.',<br><br>'
                                                    .'Your verification code is: <strong>'.$verification_code.'</strong><br><br>'
                                                    .'This code will expire in 15 minutes.<br><br>'
                                                    .'If you didn\'t request this, please ignore this email.<br><br>'
                                                    .'Thanks,<br>DipScan Team';
                                
                                    $mail->send();
                                } catch (Exception $e) {
                                    error_log("Mailer Error: {$mail->ErrorInfo}");
                                }
                                
                                $show_tfa = true;
                            } else {
                                // TFA not enabled
                                completeLogin($db_userid, $db_fullname, $db_email, $db_role);
                            }
                        } else {
                            // No TFA settings found
                            completeLogin($db_userid, $db_fullname, $db_email, $db_role);
                        }
                        mysqli_stmt_close($tfa_stmt);
                    }
                } else {
                    $error = "Invalid password";
                    $submitted_password = "";
                }
            } else {
                $error = "User doesn't exist";
                $submitted_userid = "";
                $submitted_password = "";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

function completeLogin($userid, $fullname, $email, $role) {
    $_SESSION['userid'] = $userid;
    $_SESSION['fullname'] = $fullname;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = $role;
    
    if ($role == 'admin') {
        header("Location: adminDashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

function resendCode() {
    global $conn;
    
    if (isset($_SESSION['temp_userid']) && isset($_SESSION['temp_email'])) {
        $verification_code = rand(100000, 999999);
        $_SESSION['verification_code'] = $verification_code;
        
        // Store new code in database
        $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        $insert_code = "INSERT INTO verification_codes (user_id, code, expiry) 
                       VALUES (?, ?, ?)";
        $code_stmt = mysqli_prepare($conn, $insert_code);
        
        if ($code_stmt) {
            mysqli_stmt_bind_param($code_stmt, "sis", $_SESSION['temp_userid'], $verification_code, $expiry);
            mysqli_stmt_execute($code_stmt);
            mysqli_stmt_close($code_stmt);
            
            // Send new verification email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'bestytanmeiyuh@gmail.com';
                $mail->Password   = 'gofl fmqn uqpl vnok';
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;
            
                $mail->setFrom('bestytanmeiyuh@gmail.com', 'DipScan System');
                $mail->addAddress($_SESSION['temp_email']);
                $mail->isHTML(true);
                $mail->Subject = 'Your New DipScan Verification Code';
                $mail->Body    = 'Hello '.$_SESSION['temp_fullname'].',<br><br>'
                                .'Your new verification code is: <strong>'.$verification_code.'</strong><br><br>'
                                .'This code will expire in 15 minutes.<br><br>'
                                .'If you didn\'t request this, please ignore this email.<br><br>'
                                .'Thanks,<br>DipScan Team';
            
                $mail->send();
            } catch (Exception $e) {
                error_log("Mailer Error: {$mail->ErrorInfo}");
            }
            
            if (isset($_SESSION['tfa_method']) && $_SESSION['tfa_method'] == 'phone') {
                return "A new verification code has been sent to your phone.";
            } else {
                return "A new verification code has been sent to your email.";
            }
        }
    }
    return false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DipScan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)),
                        url('https://www.sunway.edu.my/sites/default/files/img-list-w-desc/content/img/DSC07491.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            position: relative;
        }

        .page-container {
            display: flex;
            min-height: 100vh;
            justify-content: flex-end;
            align-items: center;
            padding: 40px;
        }

        .welcome-text {
            position: absolute;
            left: 5%;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            max-width: 500px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        .welcome-text h1 {
            font-size: 3.5rem;
        }

        .welcome-text p {
            font-size: 1.2rem;
            line-height: 1.6;
            opacity: 0.9;
        }

        .login-container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 40px;                    
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            width: 500px;
            max-height: 800px;  
            backdrop-filter: blur(10px);
            animation: slideIn 0.5s ease-out;
            display: flex;                    
            flex-direction: column;          
            justify-content: center;  
            gap: 20px;  
            overflow: hidden;   
        }

        @keyframes slideIn {
            from {
                transform: translateX(100px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        h2 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
            font-size: 2rem;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            outline: none;
        }

        input:focus {
            border-color: #4CAF50;
        }

        button {
            width: 100%;
            padding: 14px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #45a049;
        }

        .password{
            display: block; 
            text-align: right; 
            margin-top: 8px; 
            font-size: 0.85rem; 
            color: #4CAF50; 
            text-decoration: none;
        }

        .error {
            color: #dc3545;
            background-color: #ffe6e6;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.9rem;
        }

        .success {
            color: #28a745;
            background-color: #d4edda;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.9rem;
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #777;
        }

        .resend-link {
            display: block;
            text-align: right;
            margin-top: 8px;
            font-size: 0.85rem;
            color: #4CAF50;
            text-decoration: none;
        }

        .resend-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .page-container {
                justify-content: center;
                padding: 20px;
            }

            .welcome-text {
                display: none;
            }

            .login-container {
                padding: 30px;
            }

            h2 {
                font-size: 1.75rem;
            } 
        }
    </style>
</head>
<body>
    <div class="page-container">
        <div class="welcome-text">
            <h1>Smart attendance, seamless exams, brighter results.</h1>
            <p>Simplify your exam experience with DipScan. Tap in, track your schedule, and stay updated in real time.</p>
        </div>

        <div class="login-container">
            <div style="text-align: center; margin-bottom: 10px;">
                <h2>Welcome to DipScan</h2>
                <p style="margin-bottom: 5px;">Access Your Exam Attendance with Ease.</p>
            </div>
            
            <?php if ($error): ?>
                <p class="error"><?php echo $error; ?></p>
            <?php endif; ?>
            
            <?php if (isset($resend_message) && $resend_message): ?>
                <p class="success"><?php echo $resend_message; ?></p>
            <?php endif; ?>
            
            <?php if ($show_tfa): ?>
                <!-- TFA Verification Form -->
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <h3>Two-Factor Authentication</h3>
                        <p>A verification code has been sent to your email.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="verification_code">Verification Code</label>
                        <input 
                            type="text" 
                            id="verification_code" 
                            name="verification_code" 
                            placeholder="Enter 6-digit code" 
                            required
                            pattern="[0-9]{6}"
                            maxlength="6"
                        >
                        <a href="?resend=true" class="resend-link">Resend code</a>
                    </div>
                    
                    <button type="submit">Verify</button>
                </form>
            <?php else: ?>
                <!-- Regular Login Form -->
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>">
                    <div class="form-group">
                        <label for="userid">User ID</label>
                        <input 
                            type="text" 
                            id="userid" 
                            name="userid" 
                            placeholder="Enter your user id" 
                            required
                            value="<?php echo htmlspecialchars($submitted_userid); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-container">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Enter your password" 
                                required 
                                minlength="6" 
                                maxlength="16"
                                value="<?php echo htmlspecialchars($submitted_password); ?>"
                            >
                            <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('password')"></i>
                        </div>
                        <a href="forgot_password.php" class="password">Forgot Password?</a>
                    </div>
                    <button type="submit">Login</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<script>
    function togglePassword(fieldId) {
        const passwordField = document.getElementById(fieldId);
        const eyeIcon = passwordField.nextElementSibling;
        
        if (passwordField.type === "password") {
            passwordField.type = "text";
            eyeIcon.classList.remove("fa-eye-slash");
            eyeIcon.classList.add("fa-eye");
        } else {
            passwordField.type = "password";
            eyeIcon.classList.remove("fa-eye");
            eyeIcon.classList.add("fa-eye-slash");
        }
    }
</script>
</body>
</html>