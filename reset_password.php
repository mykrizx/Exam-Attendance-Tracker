<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management";

// Connect to database
$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$error = "";
$success = "";
$valid_token = false;

// Verify token
if (isset($_GET['token'])) {
    $token = mysqli_real_escape_string($conn, $_GET['token']);
    
    // Check if token is valid and not expired
    $sql = "SELECT user_id FROM password_resets WHERE token = ? AND expiry > NOW()";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $userid);
            mysqli_stmt_fetch($stmt);
            $_SESSION['reset_user_id'] = $userid;
            $valid_token = true;
        } else {
            $error = "Invalid or expired reset link.";
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $error = "No reset token provided.";
}

// Handle password reset form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['reset_user_id'])) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Update password in database
        $update_sql = "UPDATE users SET password = ? WHERE user_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        
        if ($update_stmt) {
            mysqli_stmt_bind_param($update_stmt, "ss", $new_password, $_SESSION['reset_user_id']);
            mysqli_stmt_execute($update_stmt);
            
            // Delete used token
            $delete_sql = "DELETE FROM password_resets WHERE user_id = ?";
            $delete_stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($delete_stmt, "s", $_SESSION['reset_user_id']);
            mysqli_stmt_execute($delete_stmt);
            
            $success = "Password updated successfully. Redirecting back to login page in <span id='countdown'>5</span> seconds...";
            unset($_SESSION['reset_user_id']);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - ExamTrack</title>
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
            justify-content: center;
            align-items: center;
            padding: 40px;
        }

        .form-container {
            background-color: rgba(255, 255, 255, 0.95);
            padding: 40px;                    
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            width: 600px;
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

        .countdown {
            font-weight: bold;
            color: #218838;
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
            <h2>Reset Password</h2>
            
            <?php if ($error): ?>
                <p class="error"><?php echo $error; ?></p>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <p class="success"><?php echo $success; ?></p>
            <?php endif; ?>
            
            <?php if ($valid_token && !$success): ?>
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]).'?token='.$_GET['token']; ?>">
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <div class="password-container">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Enter new password" 
                                required
                                minlength="6"
                            >
                            <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('password')"></i>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <div class="password-container">
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                placeholder="Confirm new password" 
                                required
                                minlength="6"
                            >
                            <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('confirm_password')"></i>
                        </div>
                    </div>
                    
                    <button type="submit">Reset Password</button>
                </form>
            <?php endif; ?>
            
            <div class="back-link">
                <a href="login.php">Back to Login</a>
            </div>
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

        // Only run the countdown if the success message exists
        const successMessage = document.querySelector('.success');
        if (successMessage) {
            setTimeout(function() {
                window.location.href = 'login.php';
            }, 5000);
            
            // Update countdown every second
            let seconds = 5;
            const countdownElement = document.getElementById('countdown');
            const countdownInterval = setInterval(function() {
                seconds--;
                countdownElement.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(countdownInterval);
                }
            }, 1000);
        }
    </script>
</body>
</html>