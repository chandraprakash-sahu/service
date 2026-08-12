<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$_SESSION['recent_searches'] = [];

echo json_encode(['success' => true]);
