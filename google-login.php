<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/google-config.php';

// Generate CSRF token for security
if (empty($_SESSION['google_csrf_token'])) {
    $_SESSION['google_csrf_token'] = bin2hex(random_bytes(32));
}

// Build Google OAuth URL
$params = array(
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => GOOGLE_SCOPES,
    'access_type' => 'offline',
    'state' => $_SESSION['google_csrf_token'],
    'prompt' => 'consent'
);

$auth_url = GOOGLE_AUTH_URL . '?' . http_build_query($params);

// Redirect to Google
header('Location: ' . $auth_url);
exit();
?>