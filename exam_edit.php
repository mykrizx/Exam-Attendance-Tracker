<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Check if exam_id is provided
if (!isset($_GET['exam_id'])) {
    header("Location: adminDashboard.php");
    exit();
}

// Redirect to planForExam.php with exam_id parameter
$examId = $_GET['exam_id'];
header("Location: planForExam.php?exam_id=" . urlencode($examId));
exit();

?>