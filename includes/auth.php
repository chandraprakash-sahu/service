<?php
require_once 'config.php';

// ============ USER AUTHENTICATION FUNCTIONS ============

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Register a new user with email and password
 * @param string $name
 * @param string $email
 * @param string $phone
 * @param string $password
 * @return bool
 */
function registerUser($name, $email, $phone, $password) {
    global $conn;
    
    $name = sanitize($name);
    $email = sanitize($email);
    $phone = sanitize($phone);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $query = "INSERT INTO users (name, email, phone, password, provider) VALUES (?, ?, ?, ?, 'email')";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $phone, $hashed_password);
    
    if (mysqli_stmt_execute($stmt)) {
        return true;
    }
    return false;
}

/**
 * Login user with email and password
 * @param string $email
 * @param string $password
 * @return bool
 */
function loginUser($email, $password) {
    global $conn;
    
    $email = sanitize($email);
    
    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        // Check if user registered with Google (no password)
        if (empty($row['password']) && ($row['provider'] == 'google' || $row['provider'] == 'both')) {
            $_SESSION['error'] = 'This account was created with Google. Please login using Google.';
            return false;
        }
        
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            $_SESSION['user_email'] = $row['email'];
            $_SESSION['user_phone'] = $row['phone'];
            $_SESSION['user_avatar'] = $row['avatar'];
            $_SESSION['login_type'] = $row['provider'];
            return true;
        }
    }
    return false;
}

/**
 * Check if email already exists in database
 * @param string $email
 * @return bool
 */
function emailExists($email) {
    global $conn;
    
    $email = sanitize($email);
    $query = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_num_rows($result) > 0;
}

/**
 * Get user by ID
 * @param int $user_id
 * @return array|null
 */
function getUserById($user_id) {
    global $conn;
    
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_fetch_assoc($result);
}

/**
 * Get user by email
 * @param string $email
 * @return array|null
 */
function getUserByEmail($email) {
    global $conn;
    
    $email = sanitize($email);
    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_fetch_assoc($result);
}

/**
 * Update user profile
 * @param int $user_id
 * @param string $name
 * @param string $phone
 * @return bool
 */
function updateUserProfile($user_id, $name, $phone) {
    global $conn;
    
    $name = sanitize($name);
    $phone = sanitize($phone);
    
    $query = "UPDATE users SET name = ?, phone = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssi", $name, $phone, $user_id);
    
    return mysqli_stmt_execute($stmt);
}

/**
 * Change user password
 * @param int $user_id
 * @param string $current_password
 * @param string $new_password
 * @return bool|string
 */
function changePassword($user_id, $current_password, $new_password) {
    global $conn;
    
    // Get current user
    $user = getUserById($user_id);
    
    if (!$user) {
        return 'User not found';
    }
    
    // Check if user has password (Google users don't)
    if (empty($user['password'])) {
        return 'This account uses Google login. Password cannot be changed.';
    }
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        return 'Current password is incorrect';
    }
    
    // Validate new password
    if (strlen($new_password) < 6) {
        return 'Password must be at least 6 characters';
    }
    
    // Update password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $query = "UPDATE users SET password = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        return true;
    }
    
    return 'Failed to update password';
}

// ============ GOOGLE LOGIN FUNCTIONS ============

/**
 * Check if user exists by Google ID
 * @param string $google_id
 * @return array|null
 */
function getGoogleUser($google_id) {
    global $conn;
    
    $query = "SELECT * FROM users WHERE google_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $google_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_fetch_assoc($result);
}

/**
 * Create or update user from Google login
 * @param string $google_id
 * @param string $email
 * @param string $name
 * @param string $avatar
 * @return int|false
 */
function createOrUpdateGoogleUser($google_id, $email, $name, $avatar) {
    global $conn;
    
    // Check if user exists by Google ID first
    $user = getGoogleUser($google_id);
    
    if ($user) {
        // Update existing user
        $query = "UPDATE users SET name = ?, avatar = ?, last_login = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssi", $name, $avatar, $user['id']);
        mysqli_stmt_execute($stmt);
        return $user['id'];
    }
    
    // Check if user exists by email (maybe registered with email/password)
    $user = getUserByEmail($email);
    
    if ($user) {
        // Link Google account to existing email account
        $query = "UPDATE users SET google_id = ?, avatar = ?, provider = 'both', last_login = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssi", $google_id, $avatar, $user['id']);
        mysqli_stmt_execute($stmt);
        return $user['id'];
    }
    
    // Create new user
    $query = "INSERT INTO users (name, email, google_id, avatar, provider, created_at) 
              VALUES (?, ?, ?, ?, 'google', NOW())";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $google_id, $avatar);
    
    if (mysqli_stmt_execute($stmt)) {
        return mysqli_insert_id($conn);
    }
    
    return false;
}

// ============ ADDITIONAL HELPER FUNCTIONS ============

/**
 * Logout user - clear all session data
 */
function logout() {
    $_SESSION = array();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    if (!isLoggedIn()) {
        return false;
    }
    
    $user = getUserById($_SESSION['user_id']);
    return isset($user['is_admin']) && $user['is_admin'] == 1;
}

/**
 * Get user's full name with fallback
 * @return string
 */
function getUserName() {
    return isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
}

/**
 * Get user's avatar URL
 * @return string|null
 */
function getUserAvatar() {
    return isset($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : null;
}

/**
 * Check if user logged in with Google
 * @return bool
 */
function isGoogleUser() {
    return isset($_SESSION['login_type']) && $_SESSION['login_type'] == 'google';
}

/**
 * Get user's login method
 * @return string
 */
function getLoginMethod() {
    return isset($_SESSION['login_type']) ? $_SESSION['login_type'] : 'email';
}
?>