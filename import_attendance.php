<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Debug logging
file_put_contents('debug.log', "Import script accessed at: " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

// Check POST request and file upload
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['attendance_file'])) {
    file_put_contents('debug.log', "Invalid request or no file uploaded\n", FILE_APPEND);
    $_SESSION['error'] = "Please upload an Excel file";
    header("Location: upload_attendance.php");
    exit();
}

// Check loginf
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
    file_put_contents('debug.log', "Database connection failed: " . mysqli_connect_error() . "\n", FILE_APPEND);
    die("Database connection failed: " . mysqli_connect_error());
}

// Set MySQL timezone to match PHP timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

// Load PhpSpreadsheet
require __DIR__ . '/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// File validation
$file = $_FILES['attendance_file'];
$fileInfo = pathinfo($file['name']);

if ($fileInfo['extension'] !== 'xlsm') {
    $_SESSION['error'] = "Only .xlsm files are allowed";
    header("Location: upload_attendance.php");
    exit();
}

// Move uploaded file
$uploadDir = 'uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$filename = 'attendance_import_' . date('Ymd_His') . '.xlsm';
$filepath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    $_SESSION['error'] = "Failed to save uploaded file";
    header("Location: upload_attendance.php");
    exit();
}

try {
    // Load the Excel file
    $spreadsheet = IOFactory::load($filepath);
    $worksheet = $spreadsheet->getActiveSheet();
    $highestRow = $worksheet->getHighestRow();
    
    // Prepare SQL statement - only inserting specific columns
    $stmt = $conn->prepare("
        INSERT INTO exam_attendance_66 
        (student_id, student_name, time_in, time_out) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            time_in = VALUES(time_in),
            time_out = VALUES(time_out)
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    // Start transaction for atomic import
    mysqli_begin_transaction($conn);

    // Start from row 2 (assuming row 1 has headers)
    $importedRows = 0;
    $skippedRows = 0;
    $errors = [];
    $updatedRows = 0;
    
    for ($row = 2; $row <= $highestRow; $row++) {
        try {
            // Get only the required cell values
            $student_id = $worksheet->getCell('A' . $row)->getValue();
            $student_name = $worksheet->getCell('B' . $row)->getValue();
            $time_in = $worksheet->getCell('C' . $row)->getValue();
            $time_out = $worksheet->getCell('D' . $row)->getValue();

            // Skip empty rows
            if (empty($student_id) && empty($student_name) && empty($time_in) && empty($time_out)) {
                continue;
            }

            // Validate required fields
            if (empty($student_id)) {
                $skippedRows++;
                $errors[] = "Row $row: Student ID is required";
                continue;
            }

            // Convert Excel time values if needed
            if (is_float($time_in)) {
                $time_in = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($time_in)->format('H:i:s');
            }
            
            if (is_float($time_out)) {
                $time_out = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($time_out)->format('H:i:s');
            }

            // Bind parameters
            $stmt->bind_param(
                "ssss", 
                $student_id,
                $student_name,
                $time_in,
                $time_out
            );

            // Execute the query
            if ($stmt->execute()) {
                if ($stmt->affected_rows == 1) {
                    $importedRows++; // New row inserted
                } else if ($stmt->affected_rows == 2) {
                    $updatedRows++; // Existing row updated
                }
            } else {
                $skippedRows++;
                $errors[] = "Row $row: " . $stmt->error;
            }
            
        } catch (Exception $e) {
            $skippedRows++;
            $errors[] = "Row $row: " . $e->getMessage();
            continue;
        }
    }

    // Commit transaction if all rows processed
    mysqli_commit($conn);
    
    // Log results
    $logMessage = sprintf(
        "Import completed. Rows imported: %d, Rows skipped: %d, Errors: %d\n",
        $importedRows,
        $skippedRows,
        count($errors)
    );
    file_put_contents('debug.log', $logMessage, FILE_APPEND);
    
    // Set session messages
    $_SESSION['import_result'] = [
        'imported' => $importedRows,
        'updated' => $updatedRows,
        'skipped' => $skippedRows,
        'errors' => $errors
    ];
    
    // Redirect to results page
    header("Location: import_results.php");
    exit();

} catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($conn);
    
    file_put_contents('debug.log', "Import failed: " . $e->getMessage() . "\n", FILE_APPEND);
    
    $_SESSION['error'] = "Import failed: " . $e->getMessage();
    header("Location: upload_attendance.php");
    exit();
} finally {
    // Clean up
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
    if (file_exists($filepath)) unlink($filepath);
}