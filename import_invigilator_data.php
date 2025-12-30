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

    error_log("Starting invigilator import process. File: " . $_FILES['import_file']['name'] . ", Type: " . $fileType);
    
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
        
        $newInvigilatorsCount = 0;
        $updatedInvigilatorsCount = 0;
        $errorCount = 0;
        $errorMessages = [];
        
        for ($row = 2; $row <= $highestRow; $row++) {
            $user_id = $sheet->getCell('A'.$row)->getValue();
            $full_name = $sheet->getCell('B'.$row)->getValue();
            $email = $sheet->getCell('C'.$row)->getValue();
            $phone = $sheet->getCell('D'.$row)->getValue();
            $password = $sheet->getCell('E'.$row)->getValue();
            $department = $sheet->getCell('F'.$row)->getValue();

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
            if (empty(trim($department))) $validationErrors[] = "department is required";
            
            if (!empty($validationErrors)) {
                $errorMessages[] = "Row $row: " . implode(", ", $validationErrors);
                $errorCount++;
                continue;
            }
            
            // Hash password if provided, otherwise use default
            $password = empty($password) ? 'default123' : $password; // Stores plaintext
            
            try {
                // Insert/update users table with role 'invigilator'
                $user_query = "INSERT INTO users (user_id, full_name, email, phone, password, role) 
                              VALUES (?, ?, ?, ?, ?, 'invigilator') 
                              ON DUPLICATE KEY UPDATE 
                              full_name = VALUES(full_name), 
                              email = VALUES(email), 
                              phone = VALUES(phone), 
                              password = VALUES(password),
                              role = 'invigilator'";
                
                $stmt = mysqli_prepare($conn, $user_query);
                mysqli_stmt_bind_param($stmt, "sssss", $user_id, $full_name, $email, $phone, $password);
                $user_result = mysqli_stmt_execute($stmt);
                
                if (!$user_result) {
                    throw new Exception("User insert/update failed: " . mysqli_error($conn));
                }
                
                $user_affected = mysqli_stmt_affected_rows($stmt);
                
                // Insert/update invigilator table
                $invigilator_query = "INSERT INTO invigilator (invigilator_id, department) 
                                  VALUES (?, ?) 
                                  ON DUPLICATE KEY UPDATE 
                                  department = VALUES(department)";
                
                $stmt = mysqli_prepare($conn, $invigilator_query);
                mysqli_stmt_bind_param($stmt, "ss", $user_id, $department);
                $invigilator_result = mysqli_stmt_execute($stmt);
                
                if (!$invigilator_result) {
                    throw new Exception("Invigilator insert/update failed: " . mysqli_error($conn));
                }
                
                $invigilator_affected = mysqli_stmt_affected_rows($stmt);
                
                // Determine if this was a new insert or update
                if ($user_affected === 1 && $invigilator_affected === 1) {
                    $newInvigilatorsCount++;
                    error_log("NEW invigilator inserted: $user_id");
                } else {
                    $updatedInvigilatorsCount++;
                    error_log("Existing invigilator updated: $user_id");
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
        if ($newInvigilatorsCount > 0 || $updatedInvigilatorsCount > 0) {
            mysqli_commit($conn);
            $message = "";
            
            if ($newInvigilatorsCount > 0) {
                $message .= "Successfully imported $newInvigilatorsCount new invigilators. ";
            }
            if ($updatedInvigilatorsCount > 0) {
                $message .= "Updated $updatedInvigilatorsCount existing invigilators. ";
            }
            if ($errorCount > 0) {
                $message .= "Encountered $errorCount errors.";
            }
            
            $_SESSION['import_message'] = trim($message);
            $_SESSION['import_message_type'] = $errorCount > 0 ? "warning" : "success";
        } else {
            mysqli_rollback($conn);
            if ($errorCount > 0) {
                $_SESSION['import_message'] = "Failed to import any invigilators. Errors:<br>" . implode("<br>", $errorMessages);
                $_SESSION['import_message_type'] = "danger";
            } else {
                $_SESSION['import_message'] = "No valid invigilator data found to import (file may be empty or contain only invalid rows)";
                $_SESSION['import_message_type'] = "warning";
            }
        }

        error_log("Import results: $newInvigilatorsCount new, $updatedInvigilatorsCount updated, $errorCount errors");
        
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