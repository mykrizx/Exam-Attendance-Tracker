<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if user is logged in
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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - Exam Attendance System</title>
    <?php 
    applyTheme($conn, $userid); 
?>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--text-color);
            background-color: var(--bg-color);
            font-size: var(--base-font-size);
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
        .profile-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }
        .profile-icon:hover {
            transform: scale(1.1);
        }
        .settings-icon {
            width: 20px;
            height: 20px;
        }
        .settings-icon:hover {
            transform: scale(1.1);
        }
        .nofitication-icon {
            width: 20px;
            height: 20px;
        }
        .nofitication-icon:hover {
            transform: scale(1.1);
        }
        main {
            flex-grow: 1;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 20px;
        }
        .container {
            background-color: var(--container-bg);
            border-radius: 20px;
            box-shadow: var(--box-shadow);
            max-width: 1200px;
            width: 100%;
            min-height: 80vh;
            display: flex;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        .sidebar {
            width: 280px;
            background-color: var(--nav-hover-bg);
            padding: 0;
            border-radius: 20px 0 0 20px;
        }
        .sidebar-header {
            padding: 30px 25px 20px;
            border-bottom: 1px solid var(--border-color);
        }
        .back-button {
            display: inline-flex;
            align-items: center;
            color: var(--secondary-text);
            text-decoration: none;
            font-size: var(--small-font-size);
            margin-bottom: 15px;
            transition: color 0.3s ease;
        }
        .back-button:hover {
            color: var(--text-color);
        }
        .back-button::before {
            content: "←";
            margin-right: 8px;
            font-size: 16px;
        }
        .page-title {
            font-size: var(--h2-font-size);
            font-weight: 600;
            color: var(--text-color);
            margin: 0;
        }
        .category-nav {
            padding: 0 25px 25px;
        }
        .category-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .category-nav li {
            margin-bottom: 2px;
        }
        .category-nav a {
            color: var(--secondary-text);
            text-decoration: none;
            padding: 12px 16px;
            display: block;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        .category-nav a:hover {
            background-color: var(--hover-bg);
            color: var(--text-color);
        }
        .category-nav a.active {
            background-color: var(--button-bg);
            color: var(--button-text);
        }
        .main-content {
            flex: 1;
            padding: 30px 40px;
            overflow-y: auto;
            width: 100%; 
            box-sizing: border-box; 
        }
        .content-header {
            margin-bottom: 30px;
        }
        .content-title {
            font-size: var(--h1-font-size);
            font-weight: 600;
            color: var(--text-color);
            margin: 0 0 8px 0;
        }
        .content-subtitle {
            font-size: var(--small-font-size);
            color: var(--secondary-text);
            margin: 0 0 25px 0;
        }
        .search-container {
            margin-bottom: 30px;
            width: 100%;
        }
        .search-bar {
            width: calc(100% - 32px); 
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: var(--base-font-size);
            outline: none;
            background-color: var(--input-bg);
            color: var(--text-color);
            transition: all 0.3s ease;
            box-sizing: border-box; 
        }
        .search-bar:focus {
            border-color: var(--button-bg);
            background-color: var(--input-bg);
            box-shadow: 0 0 0 3px rgba(255, 140, 66, 0.1);
        }
        .faq-section {
            margin-bottom: 40px;
        }
        .faq-section h3 {
            color: var(--text-color);
            font-size: var(--h3-font-size);
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-color);
        }
        .faq-item {
            margin-bottom: 12px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            width: 100%; 
            box-sizing: border-box; 
        }
        .faq-item:hover {
            border-color: var(--border-color);
            box-shadow: var(--box-shadow);
        }
        .faq-question {
            background-color: var(--nav-hover-bg);
            padding: 18px 24px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
            color: var(--text-color);
            transition: all 0.3s ease;
        }
        .faq-question:hover {
            background-color: var(--hover-bg);
        }
        .faq-question.active {
            background-color: var(--button-bg);
            color: var(--button-text);
        }
        .faq-question::after {
            content: "+";
            font-size: 20px;
            font-weight: bold;
            transition: transform 0.3s ease;
        }
        .faq-question.active::after {
            transform: rotate(45deg);
            content: "+";
        }
        .faq-answer {
            padding: 0 24px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            background-color: var(--container-bg);
        }
        .faq-answer.show {
            padding: 20px 24px;
            max-height: 2000px;
        }
        .faq-answer p {
            margin: 0;
            color: var(--secondary-text);
            line-height: 1.6;
            font-size: var(--small-font-size);
        }
        .faq-answer::-webkit-scrollbar {
            width: 8px;
        }
        .faq-answer::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        .faq-answer::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }
        .faq-answer::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        .contact-section {
            background: linear-gradient(135deg, var(--button-bg) 0%, var(--button-hover-bg) 100%);
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-top: 40px;
            color: var(--button-text);
        }
        .contact-section h3 {
            color: var(--button-text);
            margin-bottom: 12px;
            font-size: 22px;
            font-weight: 600;
        }
        .contact-section p {
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 20px;
            font-size: 16px;
        }
        .contact-button {
            background-color: var(--button-text);
            color: var(--button-bg);
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        .contact-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                margin: 10px;
            }
            .sidebar {
                width: 100%;
                border-radius: 20px 20px 0 0;
            }
            .main-content {
                padding: 20px 25px;
            }
            .search-bar {
                width: 100%;
            }
        }
    </style>
</head>
<body <?php echo getThemeAttribute($conn, $userid); ?>>
    <header>
        <div class="logo-container"><img src="logo.png" alt="Logo"></div>
        <nav class="main-nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="support.php">Support</a>
        </nav>
        <div class="user-actions">
            <a href="nofitications.php">
                <img src="https://cdn-icons-png.flaticon.com/512/3119/3119338.png" alt="Nofitications" class="nofitication-icon">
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
        <div class="container">
            <div class="sidebar">
                <div class="sidebar-header">
                    <a href="support.php" class="back-button">Back to Support</a>
                    <h1 class="page-title">Frequently Asked Questions</h1>
                </div>
                
                <div class="category-nav">
                    <ul>
                        <br>
                        <li><a href="#general" class="category-link active">General</a></li>
                        <li><a href="#attendance" class="category-link">Attendance</a></li>
                        <li><a href="#account" class="category-link">Account</a></li>
                        <li><a href="#technical" class="category-link">Technical</a></li>
                        <li><a href="#exams" class="category-link">Exams</a></li>
                    </ul>
                </div>
            </div>

            <div class="main-content">
                <div class="content-header">
                    <h2 class="content-title">Frequently Asked Questions</h2>
                    <p class="content-subtitle">Find answers to common questions about the Exam Attendance System</p>
                    
                    <div class="search-container">
                        <input type="text" class="search-bar" placeholder="Search FAQ..." id="faqSearch">
                    </div>
                </div>

                <div class="faq-section" id="general">
                    <h3>General Questions</h3>
                    
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            What is the Exam Attendance System?
                        </div>
                        <div class="faq-answer">
                            <p>The Exam Attendance System is a digital platform designed to streamline the process of recording and managing student attendance during examinations. It provides real-time tracking, automated reporting, and secure data management for educational institutions.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            How do I access the system?
                        </div>
                        <div class="faq-answer">
                            <p>You can access the system through your web browser using your institutional login credentials. Make sure you have a stable internet connection and use a supported browser (Chrome, Firefox, Safari, or Edge).</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            What are the system requirements?
                        </div>
                        <div class="faq-answer">
                            <p>The system works on any device with a modern web browser and internet connection. For optimal performance, we recommend using the latest version of Chrome, Firefox, Safari, or Edge with JavaScript enabled.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-section" id="attendance">
                    <h3>Attendance Questions</h3>
                    
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            How do I mark my attendance?
                        </div>
                        <div class="faq-answer">
                            <p>Navigate to the Attendance page, select your exam session, and click the "Mark Attendance" button. Make sure you're within the designated time window and location if location tracking is enabled.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            What if I'm late to mark attendance?
                        </div>
                        <div class="faq-answer">
                            <p>Contact your exam coordinator or administrator immediately. They may be able to manually mark your attendance with proper justification. Late attendance policies vary by institution.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            Can I view my attendance history?
                        </div>
                        <div class="faq-answer">
                            <p>Yes, you can view your complete attendance history in the Attendance section. This includes all past exam sessions, attendance status, and timestamps.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-section" id="account">
                    <h3>Account Management</h3>
                    
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            How do I reset my password?
                        </div>
                        <div class="faq-answer">
                            <p>On the login page, click "Forgot Password" and enter your registered email address. You'll receive instructions to reset your password. If you don't receive the email, check your spam folder.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            How do I update my profile information?
                        </div>
                        <div class="faq-answer">
                            <p>Go to Settings > Profile to update your personal information, contact details, and preferences. Some information may require administrator approval before changes take effect.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            Why can't I log into my account?
                        </div>
                        <div class="faq-answer">
                            <p>Check that you're using the correct username and password. Ensure Caps Lock is off and try clearing your browser cache. If issues persist, contact technical support for assistance.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-section" id="technical">
                    <h3>Technical Support</h3>
                    
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            The system is running slowly. What should I do?
                        </div>
                        <div class="faq-answer">
                            <p>Try refreshing your browser, clearing cache and cookies, or switching to a different browser. Check your internet connection speed and close unnecessary browser tabs. If problems persist, contact technical support.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            I'm getting an error message. What does it mean?
                        </div>
                        <div class="faq-answer">
                            <p>Error messages usually indicate specific issues like network problems, session timeouts, or permission errors. Take note of the exact error message and contact technical support with the details for faster resolution.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            Can I use the system on my mobile device?
                        </div>
                        <div class="faq-answer">
                            <p>Yes, the system is mobile-responsive and works on smartphones and tablets. However, for the best experience, we recommend using a desktop or laptop computer when possible.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-section" id="exams">
                    <h3>Exam Information</h3>
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            Exam Rules & Regulations
                        </div>
                        <div class="faq-answer">
                            <p>
                                The following rules are to be read in conjunction with programme specific examination rules and regulations. Failure to adhere may result in a student being disqualified from an examination.
                                <br><br>
                                <ul>
                                    <li><b>Arrival Time:</b> Candidates should be at the examination venue at least 30 minutes prior to the time scheduled for the commencement of the examination. Candidates arriving after the allowed time will not be allowed into the examination venue.</li> 
                                    <br>
                                    <li><b>General Instructions:</b> Candidates are required to observe any general instructions which may be given by the Chief Invigilator and to note carefully any instructions that appear on the front of the examination paper.</li>   
                                    <br>
                                    <li><b>Authorised Materials:</b> No writing paper, books or manuscripts may be taken into the examination room/hall, other than those specifically permitted.  Bags must be left at the designated area before a candidate approaches his/her assigned seat.  Caps, pencil cases, calculator cases and all forms of ICT, mobile and smart devices, including watches and music players are not allowed. Only transparent drinking bottles are allowed. Candidates are not allowed to borrow stationery from other candidates.</li> 
                                    <br>
                                    <li><b>Communication in the Examination Venue:</b> No communication between candidates is allowed from the moment a candidate enters the examination venue until the candidate leaves the examination venue. A candidate who wishes to communicate with the Chief Invigilator should raise his/her hand to attract attention.  Any candidate that leaves his/her seat without permission will be disqualified.</li> 
                                    <br>
                                    <li><b>Permission to Leave the Examination Venue:</b> A candidate can only leave the examination venue temporarily during the examination accompanied by an invigilator. A candidate may only leave within the allowed time.</li>
                                    <br>
                                    <li><b>Candidate Behaviour:</b> Smoking and eating are not permitted in the examination venue.</li> 
                                    <br>
                                    <li><b>Examination Materials:</b> A candidate is not permitted to remove examination materials from the examination venue unless permitted by the Chief Invigilator.  All examination scripts remain the property of the Examinations Unit.</li> 
                                    <br>
                                    <li><b>Candidate Responsibilities:</b> A candidate is required to adhere to the instructions for the conduct of the examination as set out in this document and any other instructions which may be issued to candidates through the Chief Invigilator.</li> 
                                    <br>
                                    <li><b>Appeal against Examination Results (excluding external examinations):</b> A student who is dissatisfied with his/her examination results is required to submit a formal application of appeal, with the application fee, to the Head of Programme within the allowable period and in accordance to the specific programmes rules.</li> 
                                    <br>
                                    <li><b>Replacement of Transcript/Docket:</b> A student wanting replacement of such documents where applicable (excluding external examinations) will be required to pay a processing fee.</li>
                                    <br>
                                    <li><b>External Examinations:</b> These are subject to the rules and regulations of the relevant examination board/authority. Examination fees and procedures for appeal as set by the external examination board/authority will apply.</li>
                                </ul>
                            </p>
                        </div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            How do I find my exam schedule?
                        </div>
                        <div class="faq-answer">
                            <p>Your exam schedule is displayed on the main dashboard and in the Attendance section. You can also receive notifications about upcoming exams if you've enabled them in your settings.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            What if my exam information is incorrect?
                        </div>
                        <div class="faq-answer">
                            <p>Contact your academic administrator or exam coordinator immediately to report any discrepancies in your exam schedule, venue, or other details. Do not wait until the exam day to report these issues.</p>
                        </div>
                    </div>
                </div>

                <div class="contact-section">
                    <h3>Still need help?</h3>
                    <p>If you couldn't find the answer to your question, our support team is here to help.</p>
                    <a href="techSupport.php" class="contact-button">Contact Technical Support</a>
                </div>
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

        function toggleFAQ(element) {
            const answer = element.nextElementSibling;
            const isActive = element.classList.contains('active');
            
            // Close all other FAQ items
            document.querySelectorAll('.faq-question.active').forEach(item => {
                item.classList.remove('active');
                item.nextElementSibling.classList.remove('show');
            });
            
            // Toggle current item
            if (!isActive) {
                element.classList.add('active');
                answer.classList.add('show');
            }
        }

        // Category navigation
        document.querySelectorAll('.category-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all links
                document.querySelectorAll('.category-link').forEach(l => l.classList.remove('active'));
                
                // Add active class to clicked link
                this.classList.add('active');
                
                // Scroll to section
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                if (targetElement) {
                    targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Search functionality
        document.getElementById('faqSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const faqItems = document.querySelectorAll('.faq-item');
            
            faqItems.forEach(item => {
                const question = item.querySelector('.faq-question').textContent.toLowerCase();
                const answer = item.querySelector('.faq-answer p').textContent.toLowerCase();
                
                if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = searchTerm === '' ? 'block' : 'none';
                }
            });
        });
    </script>
</body>
</html>