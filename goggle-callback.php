<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/google-config.php';
require_once 'includes/auth.php';

// Check for errors
if (isset($_GET['error'])) {
    $_SESSION['error'] = 'Google login failed: ' . htmlspecialchars($_GET['error']);
    header('Location: login.php');
    exit();
}

// Verify state token to prevent CSRF
if (!isset($_GET['state']) || $_GET['state'] !== $_SESSION['google_csrf_token']) {
    $_SESSION['error'] = 'Invalid state token. Please try again.';
    header('Location: login.php');
    exit();
}

// Check for authorization code
if (!isset($_GET['code'])) {
    $_SESSION['error'] = 'No authorization code received.';
    header('Location: login.php');
    exit();
}

$code = $_GET['code'];

// Exchange code for access token
$token_url = GOOGLE_TOKEN_URL;
$post_data = array(
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
);

// Make POST request to get token
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $token_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$token_data = json_decode($response, true);

if (isset($token_data['error'])) {
    $_SESSION['error'] = 'Failed to get access token: ' . $token_data['error'];
    header('Location: login.php');
    exit();
}

$access_token = $token_data['access_token'];

// Get user info from Google
$userinfo_url = GOOGLE_USERINFO_URL;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $userinfo_url);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization: Bearer ' . $access_token));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
curl_close($ch);

$user_info = json_decode($response, true);

if (!isset($user_info['sub'])) {
    $_SESSION['error'] = 'Failed to get user information.';
    header('Location: login.php');
    exit();
}

// Extract user data
$google_id = $user_info['sub'];
$email = $user_info['email'];
$name = $user_info['name'] ?? '';
$avatar = $user_info['picture'] ?? '';

// Create or update user in database
$user_id = createOrUpdateGoogleUser($google_id, $email, $name, $avatar);

if ($user_id) {
    // Set session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_avatar'] = $avatar;
    $_SESSION['login_type'] = 'google';
    
    $_SESSION['success'] = 'Logged in successfully with Google!';
    
    // Redirect to dashboard or previous page
    $redirect = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : 'dashboard.php';
    unset($_SESSION['redirect_after_login']);
    
    header('Location: ' . BASE_URL . $redirect);
    exit();
} else {
    $_SESSION['error'] = 'Failed to create account. Please try again.';
    header('Location: login.php');
    exit();
}
?>