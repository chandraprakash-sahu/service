<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Accept either JSON body (used by the header "Add to Cart" button) or a
// regular form POST.
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$service_id = isset($input['service_id']) ? (int)$input['service_id'] : 0;
$quantity = isset($input['quantity']) ? max(1, (int)$input['quantity']) : 1;

if (!$service_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid service selected.']);
    exit();
}

// Verify the service actually exists and is active before adding it
$stmt = mysqli_prepare($conn, "SELECT id, service_name, price FROM services WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($stmt, "i", $service_id);
mysqli_stmt_execute($stmt);
$service = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$service) {
    echo json_encode(['success' => false, 'message' => 'This service is not available right now.']);
    exit();
}

if (isset($_SESSION['cart'][$service_id])) {
    $_SESSION['cart'][$service_id]['quantity'] += $quantity;
} else {
    $_SESSION['cart'][$service_id] = [
        'quantity' => $quantity
    ];
}

echo json_encode([
    'success' => true,
    'message' => htmlspecialchars($service['service_name']) . ' added to cart!',
    'cart_count' => count($_SESSION['cart'])
]);
