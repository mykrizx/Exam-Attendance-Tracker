<?php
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

date_default_timezone_set('Asia/Kuala_Lumpur');

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_query($conn, "SET time_zone = '+08:00'");

$error = "";
$success = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Check if email exists
    $sql = "SELECT user_id, full_name FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $userid, $fullname);
            mysqli_stmt_fetch($stmt);
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $insert_token = "INSERT INTO password_resets (user_id, token, expiry) 
                           VALUES (?, ?, ?)";
            $token_stmt = mysqli_prepare($conn, $insert_token);
            
            if ($token_stmt) {
                mysqli_stmt_bind_param($token_stmt, "sss", $userid, $token, $expiry);
                mysqli_stmt_execute($token_stmt);
                mysqli_stmt_close($token_stmt);
                
                // Send reset email
                $reset_link = "http://".$_SERVER['HTTP_HOST']."/fyp/reset_password.php?token=$token";
                
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'bestytanmeiyuh@gmail.com';
                    $mail->Password   = 'gofl fmqn uqpl vnok';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port       = 587;
                
                    $mail->setFrom('bestytanmeiyuh@gmail.com', 'ExamTrack System');
                    $mail->addAddress($email);
                    $mail->isHTML(true);
                    $mail->Subject = 'Password Reset Request';
                    $mail->Body    = 'Hello '.$fullname.',<br><br>'
                                    .'We received a request to reset your password. Click the link below to reset it:<br><br>'
                                    .'<a href="'.$reset_link.'">'.$reset_link.'</a><br><br>'
                                    .'This link will expire in 1 hour.<br><br>'
                                    .'If you didn\'t request this, please ignore this email.<br><br>'
                                    .'Thanks,<br>ExamTrack Team';
                
                    $mail->send();
                    $success = "Password reset link has been sent to your email.";
                } catch (Exception $e) {
                    $error = "Failed to send email. Please try again later.";
                    error_log("Mailer Error: {$mail->ErrorInfo}");
                }
            }
        } else {
            $error = "No account found with that email address.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - ExamTrack</title>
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
            justify-content: center;
            align-items: center;
            padding: 40px;
        }

        .form-container {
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
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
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

        .back-link {
            display: block;
            text-align: center;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #666;
        }

        .back-link a {
            color: #4CAF50;
            text-decoration: none;
            font-weight: 500;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .page-container {
                padding: 20px;
            }

            .form-container {
                padding: 30px;
                width: 100%;
            }

            h2 {
                font-size: 1.75rem;
            } 
        }
    </style>
</head>
<body>
    <div class="page-container">
        <div class="form-container">
            <h2>Forgot Password</h2>
            <p style="text-align: center; margin-bottom: 20px;">Enter your email to receive a password reset link</p>
            
            <?php if ($error): ?>
                <p class="error"><?php echo $error; ?></p>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <p class="success"><?php echo $success; ?></p>
            <?php endif; ?>
            
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="Enter your registered email" 
                        required
                        value="<?php echo htmlspecialchars($email); ?>"
                    >
                </div>
                
                <button type="submit">Send Reset Link</button>
            </form>
            
            <div class="back-link">
                Remember your password? <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>