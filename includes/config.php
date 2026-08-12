<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============ AUTO-DETECT BASE URL ============
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $script_name = $_SERVER['SCRIPT_NAME'];
    $path = dirname($script_name);
    
    if ($path == '/' || $path == '\\') {
        return $protocol . $host . '/';
    }
    return $protocol . $host . $path . '/';
}

define('BASE_URL', getBaseUrl());

// ============ INCLUDE GOOGLE CONFIG ============
if (file_exists(__DIR__ . '/google-config.php')) {
    require_once __DIR__ . '/google-config.php';
}

// ============ INCLUDE AUTH FUNCTIONS ============
if (file_exists(__DIR__ . '/auth.php')) {
    require_once __DIR__ . '/auth.php';
}

// ============ DATABASE CONFIGURATION ============
// !!! IMPORTANT: UPDATE THESE WITH YOUR HOSTING DATABASE DETAILS !!!
define('DB_HOST', '');
define('DB_USER', '');
define('DB_PASS', '');
define('DB_NAME', '');

// Create database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("Connection failed: Please check your database configuration.");
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// ============ SITE CONFIGURATION ============
define('SITE_NAME', 'ServiceBooking');
define('WHATSAPP_NUMBER', '919876543210');

// ============ TIMEZONE CONFIGURATION ============
date_default_timezone_set('Asia/Kolkata');

// ============ HELPER FUNCTIONS ============
function redirect($url) {
    header("Location: " . BASE_URL . ltrim($url, '/'));
    exit();
}

function sanitize($input) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8'));
}

function displayFlashMessage() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-error">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
}

function getServiceIcon($category_name) {
    $icons = [
        'Plumbing' => 'fa fa-wrench',
        'Electrical' => 'fa fa-bolt',
        'Mechanic' => 'fa fa-car',
        'Cleaning' => 'fa fa-broom',
        'Salon' => 'fa fa-cut',
        'AC Repair' => 'fa fa-snowflake',
        'Painting' => 'fa fa-paint-brush',
        'Carpentry' => 'fa fa-hammer',
        'Default' => 'fa fa-cog'
    ];
    
    foreach ($icons as $key => $icon) {
        if (stripos($category_name, $key) !== false) {
            return $icon;
        }
    }
    return $icons['Default'];
}

// ============ SETTINGS FUNCTIONS ============
function getSetting($key, $default = '') {
    global $conn;
    
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'settings'");
    if (mysqli_num_rows($table_check) == 0) {
        return $default;
    }
    
    $query = "SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return $row['setting_value'];
    }
    return $default;
}
?>