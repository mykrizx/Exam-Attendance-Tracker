<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if user is logged in and is admin
if (!isset($_SESSION['userid']) || $_SESSION['role'] != 'admin') {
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

// Process imported file
if (isset($_FILES['import_file'])) {
    $file = $_FILES['import_file']['tmp_name'];
    $originalName = $_FILES['import_file']['name'];
    $fileType = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    
    // Check file extension
    $allowedExtensions = ['xls', 'xlsx', 'csv'];
    if (!in_array($fileType, $allowedExtensions)) {
        $_SESSION['import_message'] = "Error: Only Excel files (XLS, XLSX, CSV) are allowed.";
        $_SESSION['import_message_type'] = "warning";
        header("Location: settings.php#account");
        exit();
    }
    
    // Verify file is actually uploaded
    if (!is_uploaded_file($file)) {
        $_SESSION['import_message'] = "Error: File upload failed.";
        $_SESSION['import_message_type'] = "danger";
        header("Location: settings.php#account");
        exit();
    }

    error_log("Starting import process. File: " . $_FILES['import_file']['name'] . ", Type: " . $fileType);
    
    // Include PhpSpreadsheet
    require __DIR__ . '/vendor/autoload.php';
    
    try {
        // Disable XML entity loading (for PHP < 8.0)
        if (PHP_VERSION_ID < 80000 && function_exists('libxml_disable_entity_loader')) {
            libxml_disable_entity_loader(true);
        }
        
        // Create appropriate reader based on file type
        if ($fileType === 'csv') {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();
            $reader->setInputEncoding('UTF-8');
            $reader->setDelimiter(',');
            $reader->setEnclosure('"');
        } elseif ($fileType === 'xlsx') {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        } elseif ($fileType === 'xls') {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();
        }
        
        // Set security options
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        
        // Verify file can be read
        if (!$reader->canRead($file)) {
            throw new Exception("The file is not a valid spreadsheet file or is corrupted.");
        }
        
        // Load the spreadsheet file
        $spreadsheet = $reader->load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();
        
        // Start transaction
        mysqli_begin_transaction($conn);
        
        $newStudentsCount = 0;
        $updatedStudentsCount = 0;
        $errorCount = 0;
        $errorMessages = [];
        
        for ($row = 2; $row <= $highestRow; $row++) {
            $user_id = $sheet->getCell('A'.$row)->getValue();
            $full_name = $sheet->getCell('B'.$row)->getValue();
            $email = $sheet->getCell('C'.$row)->getValue();
            $phone = $sheet->getCell('D'.$row)->getValue();
            $password = $sheet->getCell('E'.$row)->getValue();
            $programme_id = $sheet->getCell('F'.$row)->getValue();
            $intake = $sheet->getCell('G'.$row)->getValue();

            error_log("Processing row $row - UserID: $user_id, Name: $full_name, Email: $email");
            
            // Skip empty rows
            if (empty(trim($user_id)) && empty(trim($full_name)) && empty(trim($email))) {
                continue;
            }
            
            // Validate required fields
            $validationErrors = [];
            if (empty(trim($user_id))) $validationErrors[] = "user_id is required";
            if (empty(trim($full_name))) $validationErrors[] = "full_name is required";
            if (empty(trim($email))) $validationErrors[] = "email is required";
            if (empty(trim($programme_id))) $validationErrors[] = "programme_id is required";
            if (empty(trim($intake))) $validationErrors[] = "intake is required";
            
            if (!empty($validationErrors)) {
                $errorMessages[] = "Row $row: " . implode(", ", $validationErrors);
                $errorCount++;
                continue;
            }
            
            // Hash password if provided, otherwise use default
            $password = empty($password) ? 'default123' : $password; // Stores plaintext
            
            try {
                // Insert/update users table
                $user_query = "INSERT INTO users (user_id, full_name, email, phone, password, role) 
                              VALUES (?, ?, ?, ?, ?, 'student') 
                              ON DUPLICATE KEY UPDATE 
                              full_name = VALUES(full_name), 
                              email = VALUES(email), 
                              phone = VALUES(phone), 
                              password = VALUES(password)";
                
                $stmt = mysqli_prepare($conn, $user_query);
                mysqli_stmt_bind_param($stmt, "sssss", $user_id, $full_name, $email, $phone, $password);
                $user_result = mysqli_stmt_execute($stmt);
                
                if (!$user_result) {
                    throw new Exception("User insert/update failed: " . mysqli_error($conn));
                }
                
                $user_affected = mysqli_stmt_affected_rows($stmt);
                
                // Insert/update student table
                $student_query = "INSERT INTO student (student_id, programme_id, intake) 
                                  VALUES (?, ?, ?) 
                                  ON DUPLICATE KEY UPDATE 
                                  programme_id = VALUES(programme_id), 
                                  intake = VALUES(intake)";
                
                $stmt = mysqli_prepare($conn, $student_query);
                mysqli_stmt_bind_param($stmt, "sss", $user_id, $programme_id, $intake);
                $student_result = mysqli_stmt_execute($stmt);
                
                if (!$student_result) {
                    throw new Exception("Student insert/update failed: " . mysqli_error($conn));
                }
                
                $student_affected = mysqli_stmt_affected_rows($stmt);
                
                // Determine if this was a new insert or update
                if ($user_affected === 1 && $student_affected === 1) {
                    $newStudentsCount++;
                    error_log("NEW student inserted: $user_id");
                } else {
                    $updatedStudentsCount++;
                    error_log("Existing student updated: $user_id");
                }
                
            } catch (Exception $e) {
                $errorMessages[] = "Row $row: " . $e->getMessage();
                $errorCount++;
                mysqli_rollback($conn);
                mysqli_begin_transaction($conn);
                continue;
            }
        }
        
        // Final transaction handling
        if ($newStudentsCount > 0 || $updatedStudentsCount > 0) {
            mysqli_commit($conn);
            $message = "";
            
            if ($newStudentsCount > 0) {
                $message .= "Successfully imported $newStudentsCount new students. ";
            }
            if ($updatedStudentsCount > 0) {
                $message .= "Updated $updatedStudentsCount existing students. ";
            }
            if ($errorCount > 0) {
                $message .= "Encountered $errorCount errors.";
            }
            
            $_SESSION['import_message'] = trim($message);
            $_SESSION['import_message_type'] = $errorCount > 0 ? "warning" : "success";
        } else {
            mysqli_rollback($conn);
            if ($errorCount > 0) {
                $_SESSION['import_message'] = "Failed to import any students. Errors:<br>" . implode("<br>", $errorMessages);
                $_SESSION['import_message_type'] = "danger";
            } else {
                $_SESSION['import_message'] = "No valid student data found to import (file may be empty or contain only invalid rows)";
                $_SESSION['import_message_type'] = "warning";
            }
        }

        error_log("Import results: $newStudentsCount new, $updatedStudentsCount updated, $errorCount errors");
        
    } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
        error_log("Spreadsheet Reader Error: " . $e->getMessage());
        mysqli_rollback($conn);
        $_SESSION['import_message'] = "Error reading spreadsheet: " . $e->getMessage();
        $_SESSION['import_message_type'] = "danger";
    } catch (Exception $e) {
        error_log("Import Process Error: " . $e->getMessage());
        mysqli_rollback($conn);
        $_SESSION['import_message'] = "Error: " . $e->getMessage();
        $_SESSION['import_message_type'] = "danger";
    }
    
    header("Location: settings.php#account");
    exit();
}
?>