<?php
// invigilator_qr.php - Generate QR code for invigilator attendance
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if user is logged in and is an admin/coordinator
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'invigilator') {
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

// Get exam ID from URL
$examId = isset($_GET['exam_id']) ? mysqli_real_escape_string($conn, $_GET['exam_id']) : '';
if (empty($examId)) {
    die("Exam ID is required");
}

// Get exam details
$examQuery = "SELECT e.*, s.subject_name FROM exam e 
              JOIN subject s ON e.subject_id = s.subject_id 
              WHERE e.exam_id = '$examId'";
$examResult = mysqli_query($conn, $examQuery);
if (mysqli_num_rows($examResult) == 0) {
    die("Exam not found");
}
$exam = mysqli_fetch_assoc($examResult);

// Generate time-based token that changes every 10 minutes
$currentTime = time();
$tenMinuteSlot = floor($currentTime / 600); // 600 seconds = 10 minutes
$token = hash('sha256', $examId . '_' . $tenMinuteSlot . '_invigilator_attendance');

// Create QR code data
$qrData = "exam_id=$examId&token=$token&type=invigilator&timestamp=" . $currentTime;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qrData);

// Calculate next refresh time
$nextRefresh = ($tenMinuteSlot + 1) * 600;
$timeUntilRefresh = $nextRefresh - $currentTime;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invigilator QR Code - <?php echo $exam['subject_name']; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .qr-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 100%;
        }
        .exam-info {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        .exam-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        .exam-details {
            color: #666;
            font-size: 16px;
        }
        .qr-code {
            margin: 30px 0;
            padding: 20px;
            background: #fff;
            border: 3px solid #e0e0e0;
            border-radius: 15px;
            display: inline-block;
        }
        .qr-code img {
            border-radius: 10px;
        }
        .refresh-info {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #2196f3;
        }
        .countdown {
            font-size: 18px;
            font-weight: bold;
            color: #1976d2;
        }
        .instructions {
            background: #fff3e0;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border-left: 4px solid #ff9800;
            text-align: left;
        }
        .instructions h3 {
            margin-top: 0;
            color: #f57c00;
        }
        .instructions ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        .instructions li {
            margin: 8px 0;
            color: #666;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #4caf50;
            display: inline-block;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255,255,255,0.9);
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }
        .back-btn:hover {
            background: white;
        }
    </style>
</head>
<body>
    <button class="back-btn" onclick="window.history.back()">← Back</button>
    
    <div class="qr-container">
        <div class="exam-info">
            <div class="exam-title"><?php echo $exam['subject_name']; ?></div>
            <div class="exam-details">
                Exam ID: <?php echo $examId; ?><br>
                Date: <?php echo date('l, d F Y', strtotime($exam['exam_date'])); ?><br>
                Time: <?php echo date('h:i A', strtotime($exam['start_time'])); ?> - <?php echo date('h:i A', strtotime($exam['end_time'])); ?><br>
                Venue: <?php echo $exam['venue']; ?>
            </div>
        </div>

        <h2><span class="status-indicator"></span>Invigilator QR Code</h2>
        
        <div class="qr-code">
            <img src="<?php echo $qrCodeUrl; ?>" alt="Invigilator QR Code">
        </div>

        <div class="refresh-info">
            <div>QR Code refreshes every 10 minutes</div>
            <div class="countdown" id="countdown">Next refresh in: <span id="timer"><?php echo $timeUntilRefresh; ?></span> seconds</div>
        </div>

        <div class="instructions">
            <h3>📋 Instructions for Invigilators</h3>
            <ul>
                <li>Scan this QR code when you arrive at the exam venue</li>
                <li>The QR code automatically refreshes every 10 minutes for security</li>
                <li>Your attendance will be automatically recorded</li>
                <li>If you're more than 15 minutes late, your status will be marked as "Late"</li>
                <li>Scan again when leaving to record sign-out time</li>
            </ul>
        </div>
    </div>

    <script>
        let timeLeft = <?php echo $timeUntilRefresh; ?>;
        
        function updateCountdown() {
            const timerElement = document.getElementById('timer');
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                location.reload(); // Refresh page to get new QR code
            } else {
                timeLeft--;
            }
        }
        
        // Update countdown every second
        setInterval(updateCountdown, 1000);
        updateCountdown(); // Initial call
        
        // Auto-refresh page every 10 minutes
        setTimeout(() => {
            location.reload();
        }, <?php echo $timeUntilRefresh * 1000; ?>);
    </script>
</body>
</html>