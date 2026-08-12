<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$term = isset($_GET['term']) ? trim($_GET['term']) : '';

if (strlen($term) < 2) {
    echo json_encode([]);
    exit();
}

$like = '%' . mysqli_real_escape_string($conn, $term) . '%';
$results = [];

// Matching services
$service_query = "SELECT s.id, s.service_name, s.price, c.category_name, c.category_icon
                   FROM services s
                   JOIN categories c ON s.category_id = c.id
                   WHERE s.is_active = 1 AND (s.service_name LIKE ? OR s.description LIKE ? OR c.category_name LIKE ?)
                   ORDER BY s.featured DESC, s.service_name ASC
                   LIMIT 6";
$stmt = mysqli_prepare($conn, $service_query);
mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
mysqli_stmt_execute($stmt);
$service_result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($service_result)) {
    $results[] = [
        'type' => 'service',
        'id' => $row['id'],
        'display' => $row['service_name'],
        'category_name' => $row['category_name'],
        'icon' => !empty($row['category_icon']) ? $row['category_icon'] : 'fa fa-cog',
        'price' => number_format($row['price'], 0)
    ];
}

// Matching providers
$provider_query = "SELECT p.id, p.name, c.category_icon
                    FROM providers p
                    JOIN services s ON p.service_id = s.id
                    JOIN categories c ON s.category_id = c.id
                    WHERE p.name LIKE ?
                    ORDER BY p.rating DESC
                    LIMIT 4";
$stmt = mysqli_prepare($conn, $provider_query);
mysqli_stmt_bind_param($stmt, "s", $like);
mysqli_stmt_execute($stmt);
$provider_result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($provider_result)) {
    $results[] = [
        'type' => 'provider',
        'id' => $row['id'],
        'display' => $row['name'],
        'icon' => !empty($row['category_icon']) ? $row['category_icon'] : 'fa fa-user-tie'
    ];
}

echo json_encode($results);
