<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "exam_management";

$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Include theme handler
require_once 'theme_handler.php';

// Set MySQL timezone to match PHP timezone
mysqli_query($conn, "SET time_zone = '+08:00'");

// Get user data
$userid = mysqli_real_escape_string($conn, $_SESSION['userid']);
$query = "SELECT * FROM users WHERE user_id = '$userid'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
} else {
    header("Location: login.php");
    exit();
}

// Get exam ID from URL
$exam_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($exam_id <= 0) {
    header("Location: examList.php");
    exit();
}

// Fetch exam details with subject and programme names
$exam_sql = "SELECT e.*, s.subject_name, p.programme_name 
             FROM exam e 
             LEFT JOIN subject s ON e.subject_id = s.subject_id 
             LEFT JOIN programme p ON e.programme_id = p.programme_id 
             WHERE e.exam_id = $exam_id";
$exam_result = mysqli_query($conn, $exam_sql);
$exam = mysqli_fetch_assoc($exam_result);

if (!$exam) {
    header("Location: examList.php");
    exit();
}

// Check if exam is completed before allowing report generation
$today = date('Y-m-d');
$current_time = date('H:i:s');
$is_exam_completed = false;

if ($exam['exam_date'] < $today) {
    $is_exam_completed = true;
} elseif ($exam['exam_date'] == $today && $current_time > $exam['end_time']) {
    $is_exam_completed = true;
}

// If exam is not completed, redirect back with error message
if (!$is_exam_completed) {
    echo "<script>
            alert('Report cannot be generated. The exam has not ended yet.');
            window.location.href = 'adminDashboard.php';
          </script>";
    exit();
}

// Fetch enrolled students with attendance status
$students_sql = "SELECT student_id, student_name, programme_id, intake, seat_number, 
                        attendance_status, time_in, time_out, remarks
                 FROM exam_attendance_$exam_id 
                 ORDER BY seat_number";
$students_result = mysqli_query($conn, $students_sql);

// Fetch invigilators with attendance status
$invigilators_sql = "SELECT ei.*, u.full_name as invigilator_name, u.email, u.phone,
                            ei.attendance_status, ei.time_in, ei.time_out
                     FROM exam_invigilator ei 
                     JOIN users u ON ei.invigilator_id = u.user_id 
                     WHERE ei.exam_id = $exam_id";
$invigilators_result = mysqli_query($conn, $invigilators_sql);

// Calculate statistics
$total_students = mysqli_num_rows($students_result); 
$present_students = 0;
$absent_students = 0;
$absent_mc_students = 0; 
$barred_students = 0;

mysqli_data_seek($students_result, 0);
while ($student = mysqli_fetch_assoc($students_result)) {
    switch ($student['attendance_status']) {
        case 'present':
            $present_students++;
            break;
        case 'late':
            $present_students++; 
            break;
        case 'absent':
            $absent_students++;
            break;
        case 'absent_mc':
            $absent_students++; 
            break;
        case 'barred':
            $barred_students++;
            break;
    }
}

// Count invigilators
$total_invigilators = mysqli_num_rows($invigilators_result);
$present_invigilators = 0;
$absent_invigilators = 0;
$not_marked_invigilators = 0;

mysqli_data_seek($invigilators_result, 0);
while ($invigilator = mysqli_fetch_assoc($invigilators_result)) {
    if ($invigilator['attendance_status'] == 'present') {
        $present_invigilators++;
    } elseif ($invigilator['attendance_status'] == 'late') {
        $present_invigilators++; 
    } elseif ($invigilator['attendance_status'] == 'absent') {
        $absent_invigilators++;
    } elseif ($invigilator['attendance_status'] == 'absent_mc') {
        $absent_invigilators++; 
    }
}

// Determine exam status
$today = date('Y-m-d');
$current_time = date('H:i:s');
$status = 'upcoming';
$status_text = 'Upcoming';

if ($exam['exam_date'] < $today) {
    $status = 'completed';
    $status_text = 'Completed';
} elseif ($exam['exam_date'] == $today) {
    if ($current_time >= $exam['start_time'] && $current_time <= $exam['end_time']) {
        $status = 'ongoing';
        $status_text = 'Ongoing';
    } elseif ($current_time > $exam['end_time']) {
        $status = 'completed';
        $status_text = 'Completed';
    }
}

// Helper functions
function formatTime($time) {
    if ($time && $time != '00:00:00') {
        return date('H:i', strtotime($time));
    }
    return '-';
}

function getStatusText($status) {
    switch ($status) {
        case 'present':
            return 'Present';
        case 'absent':
            return 'Absent';
        case 'absent_mc':
            return 'Absent(MC)';
        case 'late':
            return 'Late';
        case 'barred':
            return 'Barred';
        default:
            return 'Barred';
    }
}

// Check if PDF generation is requested
if (isset($_GET['format']) && $_GET['format'] == 'pdf') {
    // Generate PDF using TCPDF or similar library
    // For now, we'll create a downloadable HTML version
    $filename = "Exam_Report_" . $exam['subject_id'] . "_" . date('Y-m-d') . ".html";
    
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Transfer-Encoding: binary');
    
    // Output the HTML content for download
    ob_start();
}

// Check if Excel export is requested
if (isset($_GET['format']) && $_GET['format'] == 'excel') {
    require __DIR__ . '/vendor/autoload.php';
    
    $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set document properties
    $spreadsheet->getProperties()
        ->setCreator("Exam Management System")
        ->setTitle("Exam Report - " . $exam['subject_id'])
        ->setSubject("Exam Attendance Report");
    
    // Set default font
    $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
    
    // Report Header
    $sheet->mergeCells('A1:G1');
    $sheet->setCellValue('A1', 'EXAMINATION REPORT - ' . $exam['subject_id'] . ' ' . $exam['subject_name']);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    $sheet->mergeCells('A2:G2');
    $sheet->setCellValue('A2', 'Generated on: ' . date('Y-m-d H:i:s'));
    $sheet->getStyle('A2')->getFont()->setItalic(true);
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    
    // Exam Details 
    $sheet->setCellValue('A4', 'EXAM DETAILS')->getStyle('A4')->getFont()->setBold(true);
    $sheet->fromArray([
        ['Exam ID:', $exam['exam_id']],
        ['Subject:', $exam['subject_id'] . ' - ' . $exam['subject_name']],
        ['Programme:', $exam['programme_id']],
        ['Intake:', $exam['intake']],
        ['Date:', date('Y-m-d', strtotime($exam['exam_date']))],
        ['Start Time:', date('H:i', strtotime($exam['start_time']))],
        ['End Time:', date('H:i', strtotime($exam['end_time']))],
        ['Venue:', $exam['venue']],
        ['Status:', $status_text]
    ], null, 'A5');
    
    // Statistics
    $sheet->setCellValue('A15', 'ATTENDANCE STATISTICS')->getStyle('A15')->getFont()->setBold(true);
    $sheet->fromArray([
        ['Total Students:', ($total_students == 0) ? '0' : $total_students],
        ['Students Present:', ($present_students == 0) ? '0' : $present_students],
        ['Students Absent:', ($absent_students == 0) ? '0' : $absent_students],
        ['Students Barred:', ($barred_students == 0) ? '0' : $barred_students],
        ['Total Invigilators:', ($total_invigilators == 0) ? '0' : $total_invigilators],
        ['Invigilators Present:', ($present_invigilators == 0) ? '0' : $present_invigilators],
        ['Invigilators Absent:', ($absent_invigilators == 0) ? '0' : $absent_invigilators],
    ], null, 'A16');
    
    // Student Attendance
    $studentHeaderRow = 24;
    $sheet->setCellValue('A' . $studentHeaderRow, 'STUDENT ATTENDANCE')->getStyle('A' . $studentHeaderRow)->getFont()->setBold(true);
    $sheet->fromArray([
        ['Student ID', 'Student Name', 'Programme', 'Intake', 'Seat Number', 'Status', 'Time In', 'Time Out', 'Remarks']
    ], null, 'A' . ($studentHeaderRow + 1));
    
    $studentData = [];
    mysqli_data_seek($students_result, 0);
    while ($student = mysqli_fetch_assoc($students_result)) {
        $studentData[] = [
            $student['student_id'],
            $student['student_name'],
            $student['programme_id'],
            $student['intake'],
            $student['seat_number'],
            getStatusText($student['attendance_status']),
            formatTime($student['time_in']),
            formatTime($student['time_out']),
            !empty($student['remarks']) ? $student['remarks'] : ''
        ];
    }
    $sheet->fromArray($studentData, null, 'A' . ($studentHeaderRow + 2));
    
    // Format student table
    $studentLastRow = $studentHeaderRow + 1 + count($studentData);
    $studentHeaderRange = 'A' . ($studentHeaderRow + 1) . ':I' . ($studentHeaderRow + 1);
    $sheet->getStyle($studentHeaderRange)->getFont()->setBold(true);
    $sheet->getStyle($studentHeaderRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle($studentHeaderRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9D9D9');
    
    // Auto-size columns for student data
    foreach (range('A', 'I') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Invigilator Attendance
    $invigilatorHeaderRow = $studentLastRow + 3;
    $sheet->setCellValue('A' . $invigilatorHeaderRow, 'INVIGILATOR ATTENDANCE')->getStyle('A' . $invigilatorHeaderRow)->getFont()->setBold(true);
    $sheet->fromArray([
        ['Name', 'Email', 'Phone', 'Status', 'Time In', 'Time Out']
    ], null, 'A' . ($invigilatorHeaderRow + 1));
    
    $invigilatorData = [];
    mysqli_data_seek($invigilators_result, 0);
    while ($invigilator = mysqli_fetch_assoc($invigilators_result)) {
        $invigilatorData[] = [
            $invigilator['invigilator_name'],
            $invigilator['email'],
            $invigilator['phone'],
            getStatusText($invigilator['attendance_status']),
            formatTime($invigilator['time_in']),
            formatTime($invigilator['time_out'])
        ];
    }
    $sheet->fromArray($invigilatorData, null, 'A' . ($invigilatorHeaderRow + 2));
    
    // Format invigilator table
    $invigilatorLastRow = $invigilatorHeaderRow + 1 + count($invigilatorData);
    $invigilatorHeaderRange = 'A' . ($invigilatorHeaderRow + 1) . ':F' . ($invigilatorHeaderRow + 1);
    $sheet->getStyle($invigilatorHeaderRange)->getFont()->setBold(true);
    $sheet->getStyle($invigilatorHeaderRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle($invigilatorHeaderRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9D9D9');
    
    // Auto-size columns for invigilator data
    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Add borders to all data tables
    $allDataRange = 'A5:B13'; // Exam details
    $sheet->getStyle($allDataRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
    
    $statsRange = 'A16:B22'; // Statistics
    $sheet->getStyle($statsRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
    
    $studentTableRange = 'A' . ($studentHeaderRow + 1) . ':I' . $studentLastRow;
    $sheet->getStyle($studentTableRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
    
    $invigilatorTableRange = 'A' . ($invigilatorHeaderRow + 1) . ':F' . $invigilatorLastRow;
    $sheet->getStyle($invigilatorTableRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
    
    // Set output headers
    $filename = "Exam_Report_" . $exam['subject_id'] . "_" . date('Y-m-d') . ".xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Report - <?php echo $exam['subject_id']; ?></title>
    <?php applyTheme($conn, $userid); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-size: var(--base-font-size);
            line-height: 1.6;
            color: var(--text-color);
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 20px;
            background-color: var(--header-bg);
            box-shadow: var(--box-shadow);
        }
        
        .logo-container {
            width: 25%;
        }
        
        .logo-container img {
            width: 140px;
            height: auto;
            max-height: 80px;
        }
        
        nav.main-nav {
            width: 50%;
            display: flex;
            justify-content: center;
            gap: 40px;
        }
        
        nav.main-nav a {
            color: var(--text-color);
            padding: 12px 14px;
            display: block;
            text-align: center;
            text-decoration: none;
            font-weight: 500;
            position: relative;
            transition: all 0.3s ease;
            border-radius: 25px; 
            margin: 0 5px; 
        }

        nav.main-nav a:hover {
            transform: scale(1.05);
            color: var(--nav-hover-text);
            background-color: rgba(var(--container-bg-rgb), 0.7); 
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px); 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        header a { 
            color: var(--text-color);
            padding: 12px 14px;
            display: block;
            text-align: center;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        header a:hover {
            transform: scale(1.1);
        }
        
        .user-actions {
            width: 25%;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 15px;
        }
        
        .profile-icon, .settings-icon, .nofitication-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .settings-icon, .nofitication-icon {
            width: 20px;
            height: 20px;
        }
        
        .profile-icon:hover, .settings-icon:hover, .nofitication-icon:hover {
            transform: scale(1.1);
        }
        
        main {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        
        .main-container {
            background-color: var(--container-bg);
            padding: 30px;
            border-radius: 15px;
            box-shadow: var(--box-shadow);
            backdrop-filter: blur(5px);
        }
        
        .report-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--nav-hover-text);
        }
        
        .report-title {
            font-size: var(--h1-font-size);
            color: var(--text-color);
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .report-subtitle {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 5px;
        }
        
        .report-date {
            font-size: 1rem;
            color: #888;
        }
        
        .export-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            cursor: pointer;
            border: none;
            font-size: var(--base-font-size);
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            Background-color: var(--button-bg);
            color: var(--button-text);
        }
        
        .btn-primary:hover {
            background-color: var(--button-hover-bg);
            transform: translateY(-2px);
        }
        
        .export {
            background-color: var(--success-bg);
            color: var(--success-color);
        }
        
        .export:hover {
            background-color: var(--success-color);
            color: var(--success-bg);
            transform: translateY(-2px);
        }
        
        .print {
            background-color: var(--info-bg);
            color: var(--info-color);
        }
        
        .print:hover {
            background-color: var(--info-color);
            color: var(--info-bg);
            transform: translateY(-2px);
        }
        
        .back {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }
        
        .back:hover {
            background-color: var(--danger-color);
            color: var(--danger-bg);
            transform: translateY(-2px);
        }
        
        .report-section {
            background: var(--card-bg);
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }
        
        .section-header {
            background: linear-gradient(135deg, var(--button-bg), var(--button-hover-bg));
            color: var(--button-text);
            padding: 20px;
            font-size: var(--h3-font-size);
            font-weight: 600;
            margin: 0;
        }
        
        .attendance-section .section-content {
            padding: 0; 
        }

        .section-content {
            padding: 25px;
        }
        
        .exam-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .detail-group {
            background: var(--nav-hover-bg);
            padding: 20px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 5px 5px 9px rgba(var(--border-color-rgb), 0.3);
        }
        
        .detail-group h4 {
            color: var(--text-color);
            margin-bottom: 15px;
            font-size: var(--h3-font-size);
            font-weight: 600;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding: 8px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--secondary-text);
        }
        
        .detail-value {
            color: var(--text-color);
            font-weight: 500;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: var(--small-font-size);
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-upcoming { 
            background-color: var(--warning-bg); 
            color: var(--warning-color); 
        }
        
        .status-ongoing { 
            background-color: var(--info-bg); 
            color: var(--info-color); 
        }

        .status-completed { 
            background-color: var(--secondary-bg); 
            color: var(--text-color); 
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns:repeat(6, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        
        .stat-card {
            background:  var(--nav-hover-bg);
            padding: 20px 15px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: transform 0.3s ease;
            min-width: 0;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 30px;
            font-weight: 700px;
            margin-bottom: 10px;
            line-height: 1;
            color: var(--text-color);
        }
        
        .stat-label {
            font-size: var(--small-font-size);
            color: var(--secondary-text);
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
            background: var(--card-bg);
            border-radius: 0;
            overflow: hidden;
            box-shadow: none;
        }
        
        .data-table th {
            background: linear-gradient(135deg, var(--button-bg), var(--button-hover-bg));
            color: var(--button-text);
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            font-size: var(--small-font-size);
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
            color: var(--text-color);
        }
        
        .data-table tbody tr:hover {
            background-color: var(--hover-bg);
        }
        
        .data-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .status-present { 
            background-color: var(--alert-bg); 
            color: var(--alert-color); 
            padding: 6px 12px; 
            border-radius: 15px; 
            font-size: var(--small-font-size); 
            font-weight: 600; 
            display: inline-block;
        }

        .status-absent { 
            background-color: var(--danger-bg); 
            color: var(--danger-color); 
            padding: 6px 12px; 
            border-radius: 15px; 
            font-size: var(--small-font-size); 
            font-weight: 600; 
            display: inline-block;
        }

        .status-absent-mc { 
            background-color: var(--orange-bg); 
            color: var(--orange-color); 
            padding: 6px 12px; 
            border-radius: 15px; 
            font-size: var(--small-font-size); 
            font-weight: 600; 
            display: inline-block;
        }

        .status-late { 
            background-color:var(--warning-bg); 
            color: var(--warning-color); 
            padding: 6px 12px; 
            border-radius: 15px; 
            font-size: var(--small-font-size);
            font-weight: 600; 
            display: inline-block;
        }

        .status-pending { 
            background-color: var(--secondary-bg);
            color: var(--text-color); 
            padding: 6px 12px; 
            border-radius: 15px; 
            font-size: var(--small-font-size); 
            font-weight: 600; 
            display: inline-block;
        }

        .status-barred { 
            background-color: var(--barred-bg); 
            color: var(--barred-color); 
            padding: 6px 12px; 
            border-radius: 15px; 
            font-size: var(--small-font-size); 
            font-weight: 600; 
            display: inline-block;
        }
        
        .time-cell {
            font-family: 'Courier New', monospace;
            font-size: var(--small-font-size);
            font-weight: 600;
        }
        
        .breadcrumb {
            margin-bottom: 20px;
        }
        
        .breadcrumb a {
            color: var(--nav-hover-text);
            text-decoration: none;
            font-weight: 500;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .remarks-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .remarks-table th {
            background: var(--header-bg);
            padding: 10px;
            text-align: left;
        }

        .remarks-table td {
            padding: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .remarks-table tr:last-child td {
            border-bottom: none;
        }

        .remarks-cell {
            text-align: center;
            font-size: 16px;
        }
        
        @media print {
            * {
                color: black !important;
                background: white !important;
                text-shadow: none !important;
                box-shadow: none !important;
                filter: none !important;
                -webkit-print-color-adjust: economy !important;
                print-color-adjust: economy !important;
            }
            
            body {
                font-family: Arial, sans-serif !important;
                font-size: 12pt !important;
                line-height: 1.5 !important;
                margin: 1cm !important;
            }
            
            header, .export-actions, .breadcrumb, .no-print {
                display: none !important;
            }
            
            .main-container {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            
            .report-section {
                break-inside: avoid;
                page-break-inside: avoid;
                margin-bottom: 20px !important;
            }
            
            .report-header {
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 2px solid black !important;
            }
            
            .report-title {
                font-size: 18pt !important;
                margin-bottom: 15px;
            }
            
            .report-subtitle {
                font-size: var(--h3-font-size);
                color: var(--secondary-text);
                margin-bottom: 5px;
            }
            
            .report-date {
                font-size: var(--small-font-size);
                color: var(--secondary-text);
            }

            .export-actions {
                display: flex;
                justify-content: center;
                gap: 15px;
                margin-bottom: 30px;
                flex-wrap: wrap;
            }
            
            .section-header {
                border-bottom: 2px solid black !important;
                padding: 10px 0 !important;
                font-size: 14pt !important;
                font-weight: bold;
                margin-bottom: 15px !important;
            }
            
            .detail-group {
                border: 1px solid black !important;
                padding: 15px !important;
                margin-bottom: 15px !important;
            }
            
            .stats-grid {
                display: block !important;
            }
            
            .stat-card {
                display: inline-block;
                width: 46%;
                margin-right: 3%;
                margin-bottom: 15px;
                vertical-align: top;
                border: 1px solid black !important;
                padding: 10px !important;
            }
            
            .stat-number {
                font-size: 16pt !important;
                font-weight: bold;
            }
            
            .page-break {
                page-break-before: always;
            }
            
            [class*="border"], 
            .detail-group, 
            .data-table, 
            .data-table th, 
            .data-table td,
            .report-header {
                border-color: black !important;
            }

            .remarks-cell {
                text-align: center !important;
            }
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr); 
                gap: 20px;
            }
            
            .stat-card {
                padding: 25px;
            }
            
            .stat-number {
                font-size: 2.2rem;
            }
            
            .stat-label {
                font-size: 0.9rem;
            }
        }
        
        @media (max-width: 768px) {
            .main-container {
                padding: 20px;
                margin: 10px;
            }
            
            .export-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .exam-details {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .stat-card {
                padding: 20px 15px;
            }
            
            .stat-number {
                font-size: 1.8rem;
            }
            
            .stat-label {
                font-size: 0.8rem;
            }

            .data-table {
                font-size: 0.85rem;
            }
            
            .data-table th, .data-table td {
                padding: 8px 6px;
            }

            .section-header {
                padding: 15px;
                font-size: 1.2rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 20px;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .stat-label {
                font-size: 0.85rem;
            }
            
            .report-title {
                font-size: 1.8rem;
            }
            
            .data-table {
                font-size: 0.75rem;
            }

            .data-table th, .data-table td {
                padding: 6px 4px;
            }
            
            .section-header {
                padding: 12px;
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body <?php echo getThemeAttribute($conn, $userid); ?>>
    <header>
        <div class="logo-container"><img src="logo.png" alt="Logo"></div>
        <nav class="main-nav">
            <a href="adminDashboard.php">Admin Dashboard</a>
            <a href="examList.php">Exam List</a>
            <a href="planForExam.php">Plan for Examination</a>
            <a href="techSupportReq.php">Support Request</a>
        </nav>
        <div class="user-actions">
            <a href="nofitications.php">
                <img src="https://cdn-icons-png.flaticon.com/512/3119/3119338.png" alt="Notifications" class="nofitication-icon">
            </a>
            <a href="settings.php">
                <img src="https://cdn-icons-png.flaticon.com/512/563/563541.png" alt="Settings" class="settings-icon">
            </a>
            <a href="profile.php">
                <img src="https://static.vecteezy.com/system/resources/thumbnails/020/911/737/small_2x/user-profile-icon-profile-avatar-user-icon-male-icon-face-icon-profile-icon-free-png.png" 
                 alt="Profile Picture" class="profile-icon">
            </a>
        </div>
    </header>

    <main>
        <div class="main-container">
            <div class="breadcrumb">
                <a href="adminDashboard.php">Admin Dashboard</a> > 
                <a href="examList.php">Exam List</a> > 
                <a href="examDetails.php?id=<?php echo $exam_id; ?>">Exam Details</a> > 
                Report
            </div>

            <div class="report-header">
                <br>
                <h1 class="report-title">EXAMINATION REPORT</h1>
                <p class="report-subtitle"><?php echo $exam['subject_id']; ?> - <?php echo $exam['subject_name']; ?></p>
                <p class="report-subtitle"><?php echo $exam['programme_id']; ?> | Intake: <?php echo $exam['intake']; ?></p>
                <p class="report-date">Generated on: <?php echo date('l, F d, Y - H:i:s'); ?></p>
            </div>

            <!-- Exam Information Section -->
            <div class="report-section">
                <div class="section-header">
                    📋 Examination Details
                </div>
                <div class="section-content">
                    <div class="exam-details">
                        <div class="detail-group">
                            <h4>Basic Information</h4>
                            <div class="detail-item">
                                <span class="detail-label">Exam ID:</span>
                                <span class="detail-value"><?php echo $exam['exam_id']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Subject:</span>
                                <span class="detail-value"><?php echo $exam['subject_id']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Subject Name:</span>
                                <span class="detail-value"><?php echo $exam['subject_name']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Programme:</span>
                                <span class="detail-value"><?php echo $exam['programme_id']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Intake:</span>
                                <span class="detail-value"><?php echo $exam['intake']; ?></span>
                            </div>
                        </div>

                        <div class="detail-group">
                            <h4>Schedule & Venue</h4>
                            <div class="detail-item">
                                <span class="detail-label">Date:</span>
                                <span class="detail-value"><?php echo date('l, F d, Y', strtotime($exam['exam_date'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Start Time:</span>
                                <span class="detail-value"><?php echo date('H:i', strtotime($exam['start_time'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">End Time:</span>
                                <span class="detail-value"><?php echo date('H:i', strtotime($exam['end_time'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Duration:</span>
                                <span class="detail-value">
                                    <?php
                                    $start = new DateTime($exam['start_time']);
                                    $end = new DateTime($exam['end_time']);
                                    $duration = $start->diff($end);
                                    echo $duration->format('%h hours %i minutes');
                                    ?>
                                </span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Venue:</span>
                                <span class="detail-value"><?php echo $exam['venue']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Status:</span>
                                <span class="detail-value">
                                    <span class="status-badge status-<?php echo $status; ?>"><?php echo $status_text; ?></span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Section -->
            <div class="report-section">
                <div class="section-header">
                    📊 Attendance Statistics
                </div>
                <div class="section-content">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-number" style="color: #17a2b8;"><?php echo $total_students; ?></div>
                            <div class="stat-label">Total Students</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number" style="color: #28a745;"><?php echo $present_students; ?></div>
                            <div class="stat-label">Students Present</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number" style="color: #dc3545;"><?php echo $absent_students; ?></div>
                            <div class="stat-label">Students Absent</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number" style="color: #6c757d;"><?php echo $barred_students; ?></div>
                            <div class="stat-label">Students Barred</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number" style="color: #17a2b8;"><?php echo $total_invigilators; ?></div>
                            <div class="stat-label">Total Invigilators</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number" style="color: #28a745;"><?php echo $present_invigilators; ?></div>
                            <div class="stat-label">Invigilators Present</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number" style="color: #dc3545;"><?php echo $absent_invigilators; ?></div>
                            <div class="stat-label">Invigilators Absent</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Attendance Section -->
            <div class="report-section attendance-section">
                <div class="section-header">
                    👥 Student Attendance Details (<?php echo $total_students; ?> students)
                </div>
                <div class="section-content">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>STUDENT ID</th>
                                <th>STUDENT NAME</th>
                                <th>COURSE</th>
                                <th>INTAKE</th>
                                <th>SEAT</th>
                                <th>STATUS</th>
                                <th>TIME IN</th>
                                <th>TIME OUT</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            mysqli_data_seek($students_result, 0);
                            while ($student = mysqli_fetch_assoc($students_result)) {
                                echo "<tr>";
                                echo "<td>" . $student['student_id'] . "</td>";
                                echo "<td>" . $student['student_name'] . "</td>";
                                echo "<td>" . $student['programme_id'] . "</td>";
                                echo "<td>" . $student['intake'] . "</td>";
                                echo "<td>" . $student['seat_number'] . "</td>";
                                echo "<td>";
                                $status_class = '';
                                switch ($student['attendance_status']) {
                                    case 'present':
                                        $status_class = 'status-present';
                                        break;
                                    case 'absent':
                                        $status_class = 'status-absent';
                                        break;
                                    case 'absent_mc':
                                        $status_class = 'status-absent-mc';
                                        break;
                                    case 'late':
                                        $status_class = 'status-late';
                                        break;
                                    case 'barred':
                                        $status_class = 'status-barred';
                                        break;
                                    default:
                                        $status_class = 'status-barred'; 
                                }
                                echo "<span class='$status_class'>" . getStatusText($student['attendance_status']) . "</span>";
                                echo "</td>";
                                echo "<td class='time-cell'>" . formatTime($student['time_in']) . "</td>";
                                echo "<td class='time-cell'>" . formatTime($student['time_out']) . "</td>";
                                echo "<td class='remarks-cell'>";
                                echo !empty($student['remarks']) ? "❗" : "";
                                echo "</td>";
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Invigilator Attendance Section -->
            <div class="report-section attendance-section">
                <div class="section-header">
                    👨‍🏫 Invigilator Attendance Details (<?php echo $total_invigilators; ?> invigilators)
                </div>
                <div class="section-content">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NAME</th>
                                <th>EMAIL</th>
                                <th>PHONE</th>
                                <th>STATUS</th>
                                <th>TIME IN</th>
                                <th>TIME OUT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            mysqli_data_seek($invigilators_result, 0);
                            while ($invigilator = mysqli_fetch_assoc($invigilators_result)) {
                                echo "<tr>";
                                echo "<td>" . $invigilator['invigilator_name'] . "</td>";
                                echo "<td>" . $invigilator['email'] . "</td>";
                                echo "<td>" . $invigilator['phone'] . "</td>";
                                echo "<td>";
                                $status_class = '';
                                switch ($invigilator['attendance_status']) {
                                    case 'present':
                                        $status_class = 'status-present';
                                        break;
                                    case 'late':
                                        $status_class = 'status-late';
                                        break;
                                    case 'absent':
                                        $status_class = 'status-absent';
                                        break;
                                    case 'absent_mc':
                                        $status_class = 'status-absent-mc';
                                        break;
                                    default:
                                        $status_class = 'status-pending';
                                }
                                echo "<span class='$status_class'>" . getStatusText($invigilator['attendance_status']) . "</span>";
                                echo "</td>";
                                echo "<td class='time-cell'>" . formatTime($invigilator['time_in']) . "</td>";
                                echo "<td class='time-cell'>" . formatTime($invigilator['time_out']) . "</td>";
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Report Footer -->
            <div class="report-section">
                <div class="section-header">
                    📝 Report Summary
                </div>
                <div class="section-content">
                    <div class="detail-group">
                        <h4>Attendance Summary</h4>
                        <div class="detail-item">
                            <span class="detail-label">Student Attendance Rate:</span>
                            <span class="detail-value">
                                <?php 
                                if ($total_students > 0) {
                                    $attendance_rate = ($present_students / $total_students) * 100;
                                    echo number_format($attendance_rate, 1) . '%';
                                    echo " ($present_students/$total_students)"; 
                                } else {
                                    echo 'N/A (No students)';
                                }
                                ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Invigilator Attendance Rate:</span>
                            <span class="detail-value">
                                <?php 
                                if ($total_invigilators > 0) {
                                    $inv_attendance_rate = ($present_invigilators / $total_invigilators) * 100;
                                    echo number_format($inv_attendance_rate, 1) . '%';
                                    echo " ($present_invigilators/$total_invigilators)"; 
                                } else {
                                    echo 'N/A (No invigilators)';
                                }
                                ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Report Generated By:</span>
                            <span class="detail-value">Exam Management System</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Generated On:</span>
                            <span class="detail-value"><?php echo date('Y-m-d H:i:s'); ?></span>
                        </div>
                    </div>
                </div>
                <div class="section-content">
                    <?php
                    mysqli_data_seek($students_result, 0);
                    $has_remarks = false;
                    
                    // First check if there are any remarks
                    while ($student = mysqli_fetch_assoc($students_result)) {
                        if (!empty($student['remarks'])) {
                            $has_remarks = true;
                            break;
                        }
                    }
                    
                    if ($has_remarks) {
                        echo "<table class='data-table'>";
                        echo "<thead><tr><th>Student ID</th><th>Student Name</th><th>Remarks</th></tr></thead><tbody>";
                        
                        mysqli_data_seek($students_result, 0);
                        while ($student = mysqli_fetch_assoc($students_result)) {
                            if (!empty($student['remarks'])) {
                                echo "<tr>";
                                echo "<td>" . $student['student_id'] . "</td>";
                                echo "<td>" . $student['student_name'] . "</td>";
                                echo "<td>" . nl2br(htmlspecialchars($student['remarks'])) . "</td>";
                                echo "</tr>";
                            }
                        }
                        
                        echo "</tbody></table>";
                    } else {
                        echo "<p>No remarks recorded for this exam.</p>";
                    }
                    ?>
                </div>
            </div>

            <div class="export-actions">
                <a href="examDetails.php?id=<?php echo $exam_id; ?>" class="btn back">< Back</a>
                <a href="?id=<?php echo $exam_id; ?>&format=excel" class="btn export"> Export to Excel</a>
                <a href="javascript:window.print()" class="btn print"> Print Report</a>
            </div>

        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to update images based on theme
            function updateThemeImages() {
                const theme = window.currentTheme || 'light';
                
                const logoImg = document.querySelector('.logo-container img');
                const notificationIcon = document.querySelector('.nofitication-icon');
                const settingsIcon = document.querySelector('.settings-icon');
                const profileIcon = document.querySelector('.profile-icon');
                
                if (theme === 'dark') {
                    if (logoImg) logoImg.src = 'logo-dark-theme.png';
                    if (notificationIcon) notificationIcon.src = 'nofi-icon.png';
                    if (settingsIcon) settingsIcon.src = 'settings-icon.png';
                    if (profileIcon) profileIcon.src = 'profile-icon.png';
                } else {
                    if (logoImg) logoImg.src = 'logo.png';
                    if (notificationIcon) notificationIcon.src = 'https://cdn-icons-png.flaticon.com/512/3119/3119338.png';
                    if (settingsIcon) settingsIcon.src = 'https://cdn-icons-png.flaticon.com/512/563/563541.png';
                    if (profileIcon) profileIcon.src = 'https://static.vecteezy.com/system/resources/thumbnails/020/911/737/small_2x/user-profile-icon-profile-avatar-user-icon-male-icon-face-icon-profile-icon-free-png.png';
                }
            }
            
            updateThemeImages();
        });

        // Auto-refresh for ongoing exams
        <?php if ($status == 'ongoing'): ?>
        setTimeout(function() {
            location.reload();
        }, 60000); // Refresh every minute for ongoing exams
        <?php endif; ?>
        
        // Print functionality
        function printReport() {
            window.print();
        }
        
        // Enhanced table sorting (optional)
        document.addEventListener('DOMContentLoaded', function() {
            // Add any additional JavaScript functionality here
            console.log('Exam Report loaded successfully');
        });
    </script>
</body>
</html>

<?php
// Close database connection
mysqli_close($conn);

// If PDF generation was requested, end output buffering and send content
if (isset($_GET['format']) && $_GET['format'] == 'pdf') {
    $content = ob_get_clean();
    echo $content;
    exit();
}
?>