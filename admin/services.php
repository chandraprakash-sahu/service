<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

require_once '../includes/config.php';

// Handle add service
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_service'])) {
    $category_id = (int)$_POST['category_id'];
    $service_name = sanitize($_POST['service_name']);
    $description = sanitize($_POST['description']);
    $price = (float)$_POST['price'];
    $discount_price = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
    $duration = sanitize($_POST['duration']) ?: '60';
    $is_active = isset($_POST['is_active']) ? 1 : 1; // Default to 1 if not set
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['service_image']) && $_FILES['service_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['service_image']['type'], $allowed_types) && $_FILES['service_image']['size'] <= $max_size) {
            $upload_dir = '../assets/images/services/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $extension = pathinfo($_FILES['service_image']['name'], PATHINFO_EXTENSION);
            $filename = 'service_' . time() . '_' . uniqid() . '.' . $extension;
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['service_image']['tmp_name'], $target_path)) {
                $image = $filename;
            }
        }
    }
    
    // Check if columns exist
    $columns_check = mysqli_query($conn, "SHOW COLUMNS FROM services LIKE 'discount_price'");
    $has_discount = mysqli_num_rows($columns_check) > 0;
    
    $columns_check = mysqli_query($conn, "SHOW COLUMNS FROM services LIKE 'duration'");
    $has_duration = mysqli_num_rows($columns_check) > 0;
    
    $columns_check = mysqli_query($conn, "SHOW COLUMNS FROM services LIKE 'is_active'");
    $has_active = mysqli_num_rows($columns_check) > 0;
    
    $columns_check = mysqli_query($conn, "SHOW COLUMNS FROM services LIKE 'featured'");
    $has_featured = mysqli_num_rows($columns_check) > 0;
    
    // Build query dynamically based on existing columns
    $fields = ['category_id', 'service_name', 'description', 'price', 'image'];
    $values = [$category_id, $service_name, $description, $price, $image];
    $types = "issds";
    
    if ($has_discount) {
        $fields[] = 'discount_price';
        $values[] = $discount_price;
        $types .= "d";
    }
    
    if ($has_duration) {
        $fields[] = 'duration';
        $values[] = $duration;
        $types .= "s";
    }
    
    if ($has_active) {
        $fields[] = 'is_active';
        $values[] = $is_active;
        $types .= "i";
    }
    
    if ($has_featured) {
        $fields[] = 'featured';
        $values[] = $featured;
        $types .= "i";
    }
    
    $query = "INSERT INTO services (" . implode(', ', $fields) . ") VALUES (" . implode(', ', array_fill(0, count($fields), '?')) . ")";
    $stmt = mysqli_prepare($conn, $query);
    
    // Dynamically bind parameters
    $bind_params = array_merge([$stmt, $types], $values);
    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = 'Service added successfully';
    } else {
        $_SESSION['error'] = 'Failed to add service: ' . mysqli_error($conn);
    }
    header('Location: services.php');
    exit();
}

// Handle edit service via AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_service'])) {
    header('Content-Type: application/json');
    
    $id = (int)$_POST['id'];
    $category_id = (int)$_POST['category_id'];
    $service_name = sanitize($_POST['service_name']);
    $description = sanitize($_POST['description']);
    $price = (float)$_POST['price'];
    $discount_price = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
    $duration = sanitize($_POST['duration']) ?: '60';
    $is_active = isset($_POST['is_active']) ? 1 : 1;
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // Get current image
    $query = "SELECT image FROM services WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $current = mysqli_fetch_assoc($result);
    $image = $current['image'];
    
    // Handle image upload
    if (isset($_FILES['service_image']) && $_FILES['service_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['service_image']['type'], $allowed_types) && $_FILES['service_image']['size'] <= $max_size) {
            $upload_dir = '../assets/images/services/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $extension = pathinfo($_FILES['service_image']['name'], PATHINFO_EXTENSION);
            $filename = 'service_' . time() . '_' . uniqid() . '.' . $extension;
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['service_image']['tmp_name'], $target_path)) {
                // Delete old image
                if ($current['image'] && file_exists($upload_dir . $current['image'])) {
                    unlink($upload_dir . $current['image']);
                }
                $image = $filename;
            }
        }
    }
    
    // Check which columns exist
    $columns_check = mysqli_query($conn, "SHOW COLUMNS FROM services");
    $existing_columns = [];
    while ($column = mysqli_fetch_assoc($columns_check)) {
        $existing_columns[] = $column['Field'];
    }
    
    // Build SET clause dynamically
    $set_parts = [];
    $types = "";
    $values = [];
    
    if (in_array('category_id', $existing_columns)) {
        $set_parts[] = "category_id=?";
        $types .= "i";
        $values[] = $category_id;
    }
    
    if (in_array('service_name', $existing_columns)) {
        $set_parts[] = "service_name=?";
        $types .= "s";
        $values[] = $service_name;
    }
    
    if (in_array('description', $existing_columns)) {
        $set_parts[] = "description=?";
        $types .= "s";
        $values[] = $description;
    }
    
    if (in_array('price', $existing_columns)) {
        $set_parts[] = "price=?";
        $types .= "d";
        $values[] = $price;
    }
    
    if (in_array('discount_price', $existing_columns)) {
        $set_parts[] = "discount_price=?";
        $types .= "d";
        $values[] = $discount_price;
    }
    
    if (in_array('duration', $existing_columns)) {
        $set_parts[] = "duration=?";
        $types .= "s";
        $values[] = $duration;
    }
    
    if (in_array('image', $existing_columns)) {
        $set_parts[] = "image=?";
        $types .= "s";
        $values[] = $image;
    }
    
    if (in_array('is_active', $existing_columns)) {
        $set_parts[] = "is_active=?";
        $types .= "i";
        $values[] = $is_active;
    }
    
    if (in_array('featured', $existing_columns)) {
        $set_parts[] = "featured=?";
        $types .= "i";
        $values[] = $featured;
    }
    
    $values[] = $id;
    $types .= "i";
    
    $query = "UPDATE services SET " . implode(', ', $set_parts) . " WHERE id=?";
    $stmt = mysqli_prepare($conn, $query);
    
    // Dynamically bind parameters
    $bind_params = array_merge([$stmt, $types], $values);
    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true, 'message' => 'Service updated successfully', 'image' => $image]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update service: ' . mysqli_error($conn)]);
    }
    exit();
}

// Handle delete service
if (isset($_GET['delete'])) {
    $service_id = (int)$_GET['delete'];
    
    // Get image to delete
    $query = "SELECT image FROM services WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $service_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $service = mysqli_fetch_assoc($result);
    
    // Check if service has bookings
    $check_query = "SELECT id FROM bookings WHERE service_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "i", $service_id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['error'] = 'Cannot delete service with existing bookings';
    } else {
        // Delete image file
        if ($service['image'] && file_exists('../assets/images/services/' . $service['image'])) {
            unlink('../assets/images/services/' . $service['image']);
        }
        
        $delete_query = "DELETE FROM services WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        mysqli_stmt_bind_param($stmt, "i", $service_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Service deleted successfully';
        } else {
            $_SESSION['error'] = 'Failed to delete service';
        }
    }
    header('Location: services.php');
    exit();
}

// Fetch services with details - with error handling for missing columns
$services_query = "SELECT s.*, c.category_name,
                  COUNT(DISTINCT p.id) as provider_count,
                  COUNT(DISTINCT b.id) as booking_count
                  FROM services s 
                  JOIN categories c ON s.category_id = c.id
                  LEFT JOIN providers p ON s.id = p.service_id
                  LEFT JOIN bookings b ON s.id = b.service_id
                  GROUP BY s.id
                  ORDER BY s.id DESC";
$services_result = mysqli_query($conn, $services_query);

// Check which columns exist in services table
$columns_check = mysqli_query($conn, "SHOW COLUMNS FROM services");
$existing_columns = [];
while ($column = mysqli_fetch_assoc($columns_check)) {
    $existing_columns[] = $column['Field'];
}

// Fetch categories for dropdown
$categories_query = "SELECT * FROM categories ORDER BY category_name";
$categories_result = mysqli_query($conn, $categories_query);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services - Admin Panel</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
        }
        
        /* Admin Sidebar */
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: #fff;
            position: fixed;
            height: 100vh;
            padding: 30px 20px;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        
        .admin-sidebar h2 {
            font-size: 24px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        
        .admin-sidebar h2 i {
            margin-right: 10px;
            color: #f1c40f;
        }
        
        .admin-nav {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .admin-nav a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: #ecf0f1;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 15px;
        }
        
        .admin-nav a i {
            width: 25px;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .admin-nav a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        
        .admin-nav a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #f1c40f;
        }
        
        /* Admin Main Content */
        .admin-main {
            margin-left: 280px;
            padding: 30px;
        }
        
        /* Header */
        .admin-header {
            background: #fff;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-header h1 {
            font-size: 28px;
            color: #2c3e50;
        }
        
        .admin-header h1 i {
            color: #3498db;
            margin-right: 10px;
        }
        
        .admin-header .date {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert i {
            margin-right: 10px;
        }
        
        .close-alert {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
            opacity: 0.5;
        }
        
        .close-alert:hover {
            opacity: 1;
        }
        
        /* Services Grid */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .service-card {
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .service-header {
            padding: 20px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: #fff;
            position: relative;
        }
        
        .service-image-small {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            background: rgba(255,255,255,0.2);
            position: absolute;
            right: 20px;
            top: 20px;
            overflow: hidden;
        }
        
        .service-image-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .service-image-small i {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .service-header h3 {
            font-size: 18px;
            margin-bottom: 5px;
            padding-right: 70px;
        }
        
        .service-header .category {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .service-body {
            padding: 20px;
        }
        
        .service-description {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .service-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            padding: 10px 0;
            border-top: 1px solid #e0e0e0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .stat {
            flex: 1;
            text-align: center;
        }
        
        .stat-value {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            display: block;
        }
        
        .stat-label {
            font-size: 11px;
            color: #7f8c8d;
        }
        
        .price-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .regular-price {
            font-size: 24px;
            font-weight: 700;
            color: #27ae60;
        }
        
        .discount-price {
            font-size: 16px;
            color: #e74c3c;
            text-decoration: line-through;
        }
        
        .duration {
            background: #f0f0f0;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .featured-badge {
            background: #f39c12;
            color: #fff;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 5px;
        }
        
        .service-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #3498db;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #27ae60;
            color: #fff;
        }
        
        .btn-success:hover {
            background: #219a52;
        }
        
        .btn-warning {
            background: #f39c12;
            color: #fff;
        }
        
        .btn-warning:hover {
            background: #e67e22;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: #fff;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 12px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            backdrop-filter: blur(5px);
            overflow-y: auto;
        }
        
        .modal-content {
            background: #fff;
            max-width: 700px;
            margin: 30px auto;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-header {
            padding: 20px 30px;
            background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .close-modal {
            background: none;
            border: none;
            color: #fff;
            font-size: 30px;
            cursor: pointer;
            opacity: 0.8;
            transition: opacity 0.3s;
        }
        
        .close-modal:hover {
            opacity: 1;
        }
        
        .modal-body {
            padding: 30px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        /* Image Preview */
        .image-preview {
            margin-top: 15px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 2px dashed #e0e0e0;
            text-align: center;
        }
        
        .image-preview img {
            max-width: 150px;
            max-height: 150px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .image-preview i {
            font-size: 48px;
            color: #bdc3c7;
        }
        
        .toggle-switch {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #27ae60;
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        .price-input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .price-input-group .currency {
            position: absolute;
            left: 15px;
            color: #7f8c8d;
            font-weight: 600;
        }
        
        .price-input-group input {
            padding-left: 35px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
        }
        
        .loading {
            text-align: center;
            padding: 50px;
        }
        
        .loading i {
            font-size: 40px;
            color: #3498db;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #fff;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        }
        
        .toast-success {
            border-left: 4px solid #27ae60;
        }
        
        .toast-error {
            border-left: 4px solid #e74c3c;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                margin: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Toast Container -->
    <div id="toastContainer" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>
    
    <!-- Admin Sidebar -->
    <div class="admin-sidebar">
        <h2>
            <i class="fas fa-cogs"></i>
            Admin Panel
        </h2>
        
        <div class="admin-nav">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="users.php">
                <i class="fas fa-users"></i>
                Users
            </a>
            <a href="services.php" class="active">
                <i class="fas fa-cogs"></i>
                Services
            </a>
            <a href="providers.php">
                <i class="fas fa-user-tie"></i>
                Providers
            </a>
            <a href="bookings.php">
                <i class="fas fa-calendar-check"></i>
                Bookings
            </a>
            <a href="categories.php">
                <i class="fas fa-tags"></i>
                Categories
            </a>
            <a href="reports.php">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>
            <a href="settings.php">
                <i class="fas fa-cog"></i>
                Settings
            </a>
            <a href="logout.php" style="margin-top: 50px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </div>
    
    <!-- Admin Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <div class="admin-header">
            <div>
                <h1>
                    <i class="fas fa-cogs"></i>
                    Manage Services
                </h1>
                <p class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
            <div>
                <button onclick="openAddModal()" class="btn btn-success">
                    <i class="fas fa-plus"></i>
                    Add New Service
                </button>
            </div>
        </div>
        
        <!-- Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success" id="sessionAlert">
            <div>
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
            <button class="close-alert" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error" id="sessionAlert">
            <div>
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
            <button class="close-alert" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endif; ?>
        
        <!-- Services Grid -->
        <div class="services-grid" id="servicesGrid">
            <?php if (mysqli_num_rows($services_result) > 0): ?>
                <?php mysqli_data_seek($services_result, 0); ?>
                <?php while ($service = mysqli_fetch_assoc($services_result)): ?>
                <div class="service-card" id="service-<?php echo $service['id']; ?>">
                    <div class="service-header">
                        <?php if (!empty($service['image'])): ?>
                        <div class="service-image-small">
                            <img src="../assets/images/services/<?php echo $service['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($service['service_name']); ?>"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <i class="fas fa-cog" style="display: none;"></i>
                        </div>
                        <?php else: ?>
                        <div class="service-image-small">
                            <i class="fas fa-cog"></i>
                        </div>
                        <?php endif; ?>
                        
                        <h3>
                            <?php echo htmlspecialchars($service['service_name']); ?>
                            <?php if (in_array('featured', $existing_columns) && !empty($service['featured'])): ?>
                            <span class="featured-badge"><i class="fas fa-star"></i> Featured</span>
                            <?php endif; ?>
                        </h3>
                        <div class="category">
                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($service['category_name']); ?>
                            <?php if (in_array('is_active', $existing_columns)): ?>
                            <span class="status-badge <?php echo !empty($service['is_active']) ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo !empty($service['is_active']) ? 'Active' : 'Inactive'; ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="service-body">
                        <div class="service-description">
                            <?php echo substr(htmlspecialchars($service['description']), 0, 100); ?>...
                        </div>
                        
                        <div class="service-stats">
                            <div class="stat">
                                <span class="stat-value"><?php echo $service['provider_count']; ?></span>
                                <span class="stat-label">Providers</span>
                            </div>
                            <div class="stat">
                                <span class="stat-value"><?php echo $service['booking_count']; ?></span>
                                <span class="stat-label">Bookings</span>
                            </div>
                            <div class="stat">
                                <span class="stat-value"><?php echo $service['duration'] ?: '60'; ?></span>
                                <span class="stat-label">Min</span>
                            </div>
                        </div>
                        
                        <div class="price-container">
                            <span class="regular-price">₹<?php echo number_format($service['price'], 2); ?></span>
                            <?php if (in_array('discount_price', $existing_columns) && !empty($service['discount_price'])): ?>
                            <span class="discount-price">₹<?php echo number_format($service['discount_price'], 2); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="service-actions">
                            <button onclick='openEditModal(<?php echo json_encode($service); ?>)' 
                                    class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i>
                                Edit
                            </button>
                            <a href="?delete=<?php echo $service['id']; ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirmDelete(event, <?php echo $service['id']; ?>)">
                                <i class="fas fa-trash"></i>
                                Delete
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px; background: #fff; border-radius: 10px;">
                    <i class="fas fa-cogs" style="font-size: 50px; color: #ddd; margin-bottom: 20px;"></i>
                    <h3 style="color: #7f8c8d;">No Services Found</h3>
                    <p style="color: #95a5a6; margin-bottom: 20px;">Get started by adding your first service</p>
                    <button onclick="openAddModal()" class="btn btn-success">
                        <i class="fas fa-plus"></i>
                        Add New Service
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add Service Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-plus-circle"></i>
                    Add New Service
                </h2>
                <button class="close-modal" onclick="closeAddModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="" enctype="multipart/form-data" id="addServiceForm">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Category *</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>">
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Service Name *</label>
                        <input type="text" name="service_name" class="form-control" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-rupee-sign"></i> Regular Price *</label>
                            <div class="price-input-group">
                                <span class="currency">₹</span>
                                <input type="number" name="price" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        
                        <?php if (in_array('discount_price', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Discount Price</label>
                            <div class="price-input-group">
                                <span class="currency">₹</span>
                                <input type="number" name="discount_price" class="form-control" step="0.01" min="0">
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('duration', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Duration (minutes)</label>
                            <input type="text" name="duration" class="form-control" value="60">
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Description *</label>
                        <textarea name="description" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Service Image</label>
                        <input type="file" name="service_image" class="form-control" accept="image/*" id="addImage">
                        <div class="image-preview" id="addImagePreview">
                            <i class="fas fa-image"></i>
                            <p>No image selected</p>
                        </div>
                    </div>
                    
                    <?php if (in_array('is_active', $existing_columns) || in_array('featured', $existing_columns)): ?>
                    <div class="form-row">
                        <?php if (in_array('is_active', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="is_active" checked>
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Active</span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('featured', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-star"></i> Featured</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="featured">
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Show on homepage</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                        <button type="button" onclick="closeAddModal()" class="btn" style="background: #95a5a6; color: #fff;">
                            Cancel
                        </button>
                        <button type="submit" name="add_service" class="btn btn-success">
                            <i class="fas fa-save"></i>
                            Add Service
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Service Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">
                <h2>
                    <i class="fas fa-edit"></i>
                    Edit Service
                </h2>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form id="editServiceForm" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Category *</label>
                        <select name="category_id" id="edit_category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>">
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Service Name *</label>
                        <input type="text" name="service_name" id="edit_service_name" class="form-control" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-rupee-sign"></i> Regular Price *</label>
                            <div class="price-input-group">
                                <span class="currency">₹</span>
                                <input type="number" name="price" id="edit_price" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        
                        <?php if (in_array('discount_price', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Discount Price</label>
                            <div class="price-input-group">
                                <span class="currency">₹</span>
                                <input type="number" name="discount_price" id="edit_discount_price" class="form-control" step="0.01" min="0">
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('duration', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Duration (minutes)</label>
                            <input type="text" name="duration" id="edit_duration" class="form-control" value="60">
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Description *</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Service Image</label>
                        <input type="file" name="service_image" class="form-control" accept="image/*" id="editImage">
                        <div class="image-preview" id="editImagePreview">
                            <img id="editImagePreviewImg" src="" alt="Preview" style="max-width: 150px; display: none;">
                            <i class="fas fa-image" id="editImagePreviewIcon"></i>
                            <p id="editImagePreviewText">No image selected</p>
                        </div>
                    </div>
                    
                    <?php if (in_array('is_active', $existing_columns) || in_array('featured', $existing_columns)): ?>
                    <div class="form-row">
                        <?php if (in_array('is_active', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="is_active" id="edit_is_active">
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Active</span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('featured', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-star"></i> Featured</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="featured" id="edit_featured">
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Show on homepage</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                        <button type="button" onclick="closeEditModal()" class="btn" style="background: #95a5a6; color: #fff;">
                            Cancel
                        </button>
                        <button type="button" onclick="updateService()" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Service
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Store existing columns for JavaScript
        const existingColumns = <?php echo json_encode($existing_columns); ?>;
        
        // Image preview for add modal
        document.getElementById('addImage')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('addImagePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview" style="max-width: 150px;">`;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '<i class="fas fa-image"></i><p>No image selected</p>';
            }
        });
        
        // Image preview for edit modal
        document.getElementById('editImage')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            const previewImg = document.getElementById('editImagePreviewImg');
            const previewIcon = document.getElementById('editImagePreviewIcon');
            const previewText = document.getElementById('editImagePreviewText');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                    previewIcon.style.display = 'none';
                    previewText.textContent = file.name;
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Open Add Modal
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Open Edit Modal
        function openEditModal(service) {
            document.getElementById('edit_id').value = service.id;
            document.getElementById('edit_category_id').value = service.category_id;
            document.getElementById('edit_service_name').value = service.service_name;
            document.getElementById('edit_price').value = service.price;
            
            if (existingColumns.includes('discount_price')) {
                document.getElementById('edit_discount_price').value = service.discount_price || '';
            }
            
            if (existingColumns.includes('duration')) {
                document.getElementById('edit_duration').value = service.duration || '60';
            }
            
            document.getElementById('edit_description').value = service.description;
            
            if (existingColumns.includes('is_active')) {
                document.getElementById('edit_is_active').checked = service.is_active == 1;
            }
            
            if (existingColumns.includes('featured')) {
                document.getElementById('edit_featured').checked = service.featured == 1;
            }
            
            // Set image preview
            const previewImg = document.getElementById('editImagePreviewImg');
            const previewIcon = document.getElementById('editImagePreviewIcon');
            const previewText = document.getElementById('editImagePreviewText');
            
            if (service.image) {
                previewImg.src = '../assets/images/services/' + service.image;
                previewImg.style.display = 'block';
                previewIcon.style.display = 'none';
                previewText.textContent = service.image;
            } else {
                previewImg.style.display = 'none';
                previewIcon.style.display = 'block';
                previewText.textContent = 'No image uploaded';
            }
            
            document.getElementById('editModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Update service via AJAX
        function updateService() {
            const formData = new FormData(document.getElementById('editServiceForm'));
            formData.append('edit_service', '1');
            
            // Show loading
            const submitBtn = document.querySelector('#editModal .btn-primary');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            submitBtn.disabled = true;
            
            fetch('services.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Service updated successfully', 'success');
                    closeEditModal();
                    
                    // Reload page to show changes
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast(data.message || 'Failed to update service', 'error');
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                showToast('Network error. Please try again.', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        }
        
        // Confirm delete
        function confirmDelete(event, serviceId) {
            event.preventDefault();
            
            if (confirm('Are you sure you want to delete this service? This action cannot be undone.')) {
                window.location.href = `?delete=${serviceId}`;
            }
            
            return false;
        }
        
        // Toast notification
        function showToast(message, type = 'success') {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            toastContainer.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            
            if (event.target == addModal) {
                closeAddModal();
            }
            if (event.target == editModal) {
                closeEditModal();
            }
        }
        
        // Auto-hide session alerts
        setTimeout(() => {
            const alert = document.getElementById('sessionAlert');
            if (alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }
        }, 5000);
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddModal();
                closeEditModal();
            }
        });
    </script>
</body>
</html>