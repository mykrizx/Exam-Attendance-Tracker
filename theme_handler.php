<?php

// Function to get user theme settings
function getUserThemeSettings($conn, $userid = null) {
    // If no userid provided, try to get from session
    if (!$userid && isset($_SESSION['userid'])) {
        $userid = $_SESSION['userid'];
    }
    
    // Default settings
    $defaultSettings = [
        'theme' => 'light',
        'font_size' => 'medium'
    ];
    
    if (!$userid) {
        return $defaultSettings;
    }
    
    $userid = mysqli_real_escape_string($conn, $userid);
    $query = "SELECT theme, font_size FROM user_settings WHERE user_id = '$userid'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $settings = mysqli_fetch_assoc($result);
        return [
            'theme' => $settings['theme'] ?? 'light',
            'font_size' => $settings['font_size'] ?? 'medium'
        ];
    }
    
    return $defaultSettings;
}

// Function to generate theme CSS
function generateThemeCSS($theme = 'light', $font_size = 'medium') {
    $css = "
    <style>
        /* Universal Theme Variables */
        :root {
            --tooltip-bg: #333;
            --tooltip-text: #fff;
            --bg-color: " . ($theme === 'dark' ? '#222' : 'white') . ";
            --text-color: " . ($theme === 'dark' ? '#e0e0e0' : '#333') . ";
            --header-bg: " . ($theme === 'dark' ? '#333' : '#f5f5f5') . ";
            --container-bg: " . ($theme === 'dark' ? 'rgba(40, 40, 40, 0.95)' : 'rgba(255, 255, 255, 0.95)') . ";
            --border-color: " . ($theme === 'dark' ? '#444' : '#ddd') . ";
            --input-bg: " . ($theme === 'dark' ? '#333' : '#fff') . ";
            --input-readonly-bg: " . ($theme === 'dark' ? '#3a3a3a' : '#f5f5f5') . ";
            --button-bg: #f58d42;
            --button-hover-bg: #ff7c1f;
            --button-text: white;
            --nav-hover-bg: " . ($theme === 'dark' ? '#444' : '#f7f7f7') . ";
            --nav-hover-text: #f58d42;
            --alert-bg: " . ($theme === 'dark' ? '#264c2e' : '#d4edda') . ";
            --alert-color: " . ($theme === 'dark' ? '#a7dbb6' : '#155724') . ";
            --alert-border: " . ($theme === 'dark' ? '#3a7a47' : '#c3e6cb') . ";
            --warning-bg: " . ($theme === 'dark' ? '#4d3c10' : '#fff3cd') . ";
            --warning-color: " . ($theme === 'dark' ? '#e4ab00ff' : '#f7bf45') . ";
            --warning-border: " . ($theme === 'dark' ? '#ffeeba' : '#856404') . ";
            --orange-bg: " . ($theme === 'dark' ? '#634518ff' : '#ffe9c7ff') . ";
            --orange-color: " . ($theme === 'dark' ? '#f8b654ff' : '#c07300ff') . ";
            --orange-hover: " . ($theme === 'dark' ? '#f8b654ff' : '#c77a06ff') . ";
            --barred-bg: " . ($theme === 'dark' ? '#3b3b3b' : '#cdd1d4') . ";
            --barred-color: " . ($theme === 'dark' ? '#cdd1d4' : '#3b3b3b') . ";
            --section-link-color: " . ($theme === 'dark' ? '#ddd' : '#333') . ";
            --secondary-text: " . ($theme === 'dark' ? '#aaa' : '#4a4a4a') . ";
            --secondary-bg: " . ($theme === 'dark' ? '#3b3b3b' : '#cdd1d4') . ";
            --box-shadow: " . ($theme === 'dark' ? '0 2px 4px rgba(0, 0, 0, 0.3)' : '0 2px 4px rgba(0, 0, 0, 0.1)') . ";
            --card-bg: " . ($theme === 'dark' ? '#2a2a2a' : '#ffffff') . ";
            --hover-bg: " . ($theme === 'dark' ? '#3a3a3a' : '#f8f9fa') . ";
            --success-bg: " . ($theme === 'dark' ? '#1e4d2b' : '#d1f2d9') . ";
            --success-color: " . ($theme === 'dark' ? '#7bc98e' : '#0f5132') . ";
            --danger-bg: " . ($theme === 'dark' ? '#4d1e1e' : '#f8d7da') . ";
            --danger-color: " . ($theme === 'dark' ? '#e57373' : '#721c24') . ";
            --danger-hover: " . ($theme === 'dark' ? '#d18181ff' : '#f18181ff') . ";
            --info-bg: " . ($theme === 'dark' ? '#1e3a4d' : '#e3f2fd') . ";
            --info-color: " . ($theme === 'dark' ? '#64b5f6' : '#1976d2') . ";
            --info-hover-bg: " . ($theme === 'dark' ? '#64b5f6' : '#1976d2') . ";
            --info-hover-color: " . ($theme === 'dark' ? '#1e3a4d' : '#e3f2fd') . ";
            --clear-bg: " . ($theme === 'dark' ? '#594a23' : '#fff3cd') . ";
            --clear-color: " . ($theme === 'dark' ? '#f7d160' : '#cf8e00') . ";
            --clear-hover-bg: " . ($theme === 'dark' ? '#d6ab29' : '#cf8e00') . ";
            --clear-hover-color: " . ($theme === 'dark' ? '#594a23' : '#fff3cd') . ";
            --container-bg-rgb: " . ($theme === 'dark' ? '40, 40, 40;' : '255, 255, 255') . ";
            --border-color-rgb: " . ($theme === 'dark' ? '68, 68, 68;' : '221, 221, 221') . ";
            --booking-item-bg: " . ($theme === 'dark' ? '#2d2d2d' : '#f5f5f5') . ";
            --cancel-area-bg: " . ($theme === 'dark' ? '#3d3d3d' : '#e0e0e0') . ";
            --icon-filter: " . ($theme === 'dark' ? 'invert(1)' : 'none') . ";
            
            /* Font Size Variables */
            --base-font-size: " . ($font_size === 'small' ? '14px' : ($font_size === 'large' ? '18px' : '16px')) . ";
            --h1-font-size: " . ($font_size === 'small' ? '24px' : ($font_size === 'large' ? '32px' : '28px')) . ";
            --h2-font-size: " . ($font_size === 'small' ? '20px' : ($font_size === 'large' ? '28px' : '24px')) . ";
            --h3-font-size: " . ($font_size === 'small' ? '18px' : ($font_size === 'large' ? '24px' : '20px')) . ";
            --small-font-size: " . ($font_size === 'small' ? '12px' : ($font_size === 'large' ? '16px' : '14px')) . ";
        }

        /* Universal Base Styles */
        * {
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-size: var(--base-font-size);
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        /* Typography */
        h1 { font-size: var(--h1-font-size); color: var(--text-color); }
        h2 { font-size: var(--h2-font-size); color: var(--text-color); }
        h3 { font-size: var(--h3-font-size); color: var(--text-color); }
        h4, h5, h6 { color: var(--text-color); }
        p, span, label, li, td, th { font-size: var(--base-font-size); }
        small, .small-text { font-size: var(--small-font-size); }

        /* Header Styles */
        header {
            background-color: var(--header-bg);
            color: var(--text-color);
            box-shadow: var(--box-shadow);
        }

        header a {
            color: var(--text-color);
        }

        header a:hover {
            color: var(--nav-hover-text);
        }

        /* Container and Card Styles */
        .container, .card, .panel, .box {
            background-color: var(--container-bg);
            border: 1px solid var(--border-color);
            box-shadow: var(--box-shadow);
        }

        /* Form Elements */
        input[type='text'], 
        input[type='email'], 
        input[type='password'], 
        input[type='tel'], 
        input[type='number'],
        input[type='date'],
        input[type='time'],
        textarea, 
        select {
            background-color: var(--input-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
            font-size: var(--base-font-size);
        }

        input[readonly], 
        .read-only {
            background-color: var(--input-readonly-bg);
        }

        /* Button Styles */
        button, 
        .btn, 
        input[type='submit'], 
        input[type='button'] {
            background-color: var(--button-bg);
            color: var(--button-text);
            border: none;
            font-size: var(--base-font-size);
        }

        button:hover, 
        .btn:hover, 
        input[type='submit']:hover, 
        input[type='button']:hover {
            background-color: var(--button-hover-bg);
        }

        /* Alert Styles */
        .alert, .alert-success {
            background-color: var(--alert-bg);
            color: var(--alert-color);
            border: 1px solid var(--alert-border);
        }

        .alert-warning {
            background-color: var(--warning-bg);
            color: var(--warning-color);
            border: 1px solid var(--warning-border);
        }

        .alert-danger {
            background-color: var(--danger-bg);
            color: var(--danger-color);
        }

        .alert-info {
            background-color: var(--info-bg);
            color: var(--info-color);
        }

        /* Navigation Styles */
        nav a, .nav-link {
            color: var(--text-color);
        }

        nav a:hover, .nav-link:hover {
            background-color: var(--nav-hover-bg);
            color: var(--nav-hover-text);
        }

        /* Table Styles */
        table {
            background-color: var(--container-bg);
            border: 1px solid var(--border-color);
        }

        th {
            background-color: var(--header-bg);
            color: var(--text-color);
            border-bottom: 1px solid var(--border-color);
        }

        td {
            border-bottom: 1px solid var(--border-color);
            color: var(--text-color);
        }

        tr:hover {
            background-color: var(--hover-bg);
        }

        /* Sidebar and Menu Styles */
        .sidebar, .menu {
            background-color: var(--container-bg);
            border-right: 1px solid var(--border-color);
        }

        .sidebar a, .menu a {
            color: var(--section-link-color);
        }

        .sidebar a:hover, .menu a:hover {
            background-color: var(--nav-hover-bg);
            color: var(--nav-hover-text);
        }

        /* Footer Styles */
        footer {
            background-color: var(--header-bg);
            color: var(--text-color);
            border-top: 1px solid var(--border-color);
        }

        /* Modal and Popup Styles */
        .modal, .popup {
            background-color: var(--container-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
            box-shadow: var(--box-shadow);
        }

        /* Link Styles */
        a {
            color: var(--nav-hover-text);
        }

        a:hover {
            color: var(--button-hover-bg);
        }

        /* Secondary Text */
        .secondary-text, .text-muted, .user-info {
            color: var(--secondary-text);
            font-size: var(--small-font-size);
        }
        
        /* Dark Theme Specific Styles */
        [data-theme=\"dark\"] .info-item {
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Background Image Overlay for Dark Theme */
        " . ($theme === 'dark' ? "
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('https://cloudmy.betterlandingpage.com/Unbounce_Images/Sunway/Open%20Day/Gallery/Hero_02.jpg') no-repeat center center fixed !important;
            background-size: cover !important;
        }
        " : "
        body {
            background: linear-gradient(rgba(255, 255, 255, 0.6), rgba(255, 255, 255, 0.1)), url('https://cloudmy.betterlandingpage.com/Unbounce_Images/Sunway/Open%20Day/Gallery/Hero_02.jpg') no-repeat center center fixed !important;
            background-size: cover !important;
        }
        ") . "

        /* Responsive adjustments */
        @media (max-width: 768px) {
            :root {
                --base-font-size: " . ($font_size === 'small' ? '13px' : ($font_size === 'large' ? '17px' : '15px')) . ";
                --h1-font-size: " . ($font_size === 'small' ? '22px' : ($font_size === 'large' ? '30px' : '26px')) . ";
                --h2-font-size: " . ($font_size === 'small' ? '18px' : ($font_size === 'large' ? '26px' : '22px')) . ";
                --h3-font-size: " . ($font_size === 'small' ? '16px' : ($font_size === 'large' ? '22px' : '18px')) . ";
            }
        }
    </style>";
    
    return $css;
}

// Function to generate theme-aware JavaScript
function generateThemeJS($theme = 'light', $font_size = 'medium') {
    $js = "
    <script>
        // Global theme variables
        window.currentTheme = '" . $theme . "';
        window.currentFontSize = '" . $font_size . "';
        
        // Function to update image sources based on theme
        function updateThemeImages() {
            const theme = window.currentTheme;
            
            // Update logo
            const logoImg = document.querySelector('.logo-container img, .logo img');
            if (logoImg) {
                logoImg.src = theme === 'dark' ? 'logo-dark-theme.png' : 'logo.png';
            }
            
            // Update notification icon
            const notificationIcon = document.querySelector('.nofitication-icon, .notification-icon');
            if (notificationIcon) {
                notificationIcon.src = theme === 'dark' ? 'nofi-icon.png' : 'https://cdn-icons-png.flaticon.com/512/3119/3119338.png';
            }
            
            // Update settings icon
            const settingsIcon = document.querySelector('.settings-icon');
            if (settingsIcon) {
                settingsIcon.src = theme === 'dark' ? 'settings-icon.png' : 'https://cdn-icons-png.flaticon.com/512/563/563541.png';
            }
            
            // Update profile icon
            const profileIcon = document.querySelector('.profile-icon');
            if (profileIcon) {
                profileIcon.src = theme === 'dark' ? 'profile-icon.png' : 'https://static.vecteezy.com/system/resources/thumbnails/020/911/737/small_2x/user-profile-icon-profile-avatar-user-icon-male-icon-face-icon-profile-icon-free-png.png';
            }
        }
        
        // Apply theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateThemeImages();
            
            // Store theme in localStorage for consistency
            localStorage.setItem('theme', '" . $theme . "');
            localStorage.setItem('font_size', '" . $font_size . "');
        });
        
        // Function to dynamically change theme (for settings page)
        function applyTheme(themeName, fontSize) {
            if (themeName) window.currentTheme = themeName;
            if (fontSize) window.currentFontSize = fontSize;
            
            // This would typically trigger a page reload or AJAX update
            // For immediate effect, you might want to reload the page
            if (themeName || fontSize) {
                localStorage.setItem('theme', window.currentTheme);
                localStorage.setItem('font_size', window.currentFontSize);
                location.reload();
            }
        }
    </script>";
    
    return $js;
}

// Function to apply theme to current page
function applyTheme($conn, $userid = null) {
    $settings = getUserThemeSettings($conn, $userid);
    echo generateThemeCSS($settings['theme'], $settings['font_size']);
    echo generateThemeJS($settings['theme'], $settings['font_size']);
}

// Function to get theme data attribute for body tag
function getThemeAttribute($conn, $userid = null) {
    $settings = getUserThemeSettings($conn, $userid);
    return 'data-theme="' . $settings['theme'] . '" data-font-size="' . $settings['font_size'] . '"';
}
?>