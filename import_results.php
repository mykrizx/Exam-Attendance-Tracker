<?php
session_start();
if (!isset($_SESSION['userid']) || !isset($_SESSION['import_result'])) {
    header("Location: upload_attendance.php");
    exit();
}

$result = $_SESSION['import_result'];
unset($_SESSION['import_result']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Import Results</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 20px;
        }
        .result-box {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            background-color: #f9f9f9;
        }
        .success { 
            color: #28a745;
            font-weight: bold;
        }
        .warning { 
            color: #ffc107;
            font-weight: bold;
        }
        .error { 
            color: #dc3545;
            font-weight: bold;
        }
        .error-list {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #ddd;
            padding: 10px;
            background-color: #fff;
            margin-top: 10px;
        }
        .btn {
            display: inline-block;
            padding: 8px 15px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-right: 10px;
        }
        .btn:hover {
            background-color: #0069d9;
        }
    </style>
</head>
<body>
    <h1>Import Results</h1>
    
    <div class="result-box">
        <div class="success">Successfully imported <?= $result['imported'] ?> records.</div>
        
        <?php if ($result['skipped'] > 0): ?>
            <div class="warning" style="margin-top: 15px;">
                <?= $result['skipped'] ?> records were skipped due to errors.
            </div>
            
            <?php if (!empty($result['errors'])): ?>
                <h3 style="margin-top: 20px;">Error Details:</h3>
                <div class="error-list">
                    <?php foreach ($result['errors'] as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <div style="margin-top: 20px;">
        <a href="upload_attendance.php" class="btn">Import Another File</a>
        <a href="index.php" class="btn" style="background-color: #6c757d;">Return to Dashboard</a>
    </div>
</body>
</html>