<?php
session_start();
if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Import Exam Attendance</title>
    <style>
        .error { color: red; }
        .success { color: green; }
        .requirements { 
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <h1>Import Exam Attendance Data</h1>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="error"><?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <form action="import_attendance.php" method="post" enctype="multipart/form-data">
        <div style="margin-bottom: 15px;">
            <label for="attendance_file" style="display: block; margin-bottom: 5px; font-weight: bold;">
                Select Excel File (.xlsm):
            </label>
            <input type="file" name="attendance_file" id="attendance_file" accept=".xlsm" required>
        </div>
        <div>
            <button type="submit" style="padding: 8px 15px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
                Import Data
            </button>
        </div>
    </form>
    
    <div class="requirements">
        <h3>Excel File Requirements:</h3>
        <ul>
            <li>File must be in <strong>.xlsm</strong> format</li>
            <li>First row must contain headers</li>
            <li>Columns must be in this exact order:
                <ol>
                    <li><strong>User ID</strong> (will be imported as Student ID)</li>
                    <li><strong>Name</strong> (will be imported as Student Name)</li>
                    <li><strong>Time In</strong> (format: HH:MM:SS or Excel time value)</li>
                    <li><strong>Time Out</strong> (format: HH:MM:SS or Excel time value)</li>
                </ol>
            </li>
            <li>Example structure:
                <table border="1" cellpadding="5" style="margin-top: 10px;">
                    <tr>
                        <th>User ID</th>
                        <th>Name</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                    </tr>
                    <tr>
                        <td>1001</td>
                        <td>John Doe</td>
                        <td>09:00:00</td>
                        <td>11:30:00</td>
                    </tr>
                </table>
            </li>
        </ul>
    </div>
</body>
</html>