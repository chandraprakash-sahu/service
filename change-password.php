<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to continue';
    redirect('login.php');
}

// Where to send the user back to after this (dashboard.php or profile.php)
$return_to = isset($_POST['return_to']) && in_array($_POST['return_to'], ['dashboard.php', 'profile.php'])
    ? $_POST['return_to']
    : 'profile.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password !== $confirm_password) {
        $_SESSION['error'] = 'New password and confirmation do not match.';
        redirect($return_to);
    }

    $result = changePassword($_SESSION['user_id'], $current_password, $new_password);

    if ($result === true) {
        $_SESSION['success'] = 'Password changed successfully!';
    } else {
        $_SESSION['error'] = $result;
    }
}

redirect($return_to);
