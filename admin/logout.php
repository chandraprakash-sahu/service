<?php
session_start();

// Clear all session data
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to homepage
header("Location: /websites/service-booking/index.php");
exit();
?>