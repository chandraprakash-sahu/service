<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

require_once '../includes/config.php';

// Handle add provider
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_provider'])) {
    $name = sanitize($_POST['name']);
    $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
    $phone = sanitize($_POST['phone']);
    $service_id = (int)$_POST['service_id'];
    $experience = isset($_POST['experience']) ? sanitize($_POST['experience']) : '';
    $rating = isset($_POST['rating']) ? (float)$_POST['rating'] : 0;
    $bio = isset($_POST['bio']) ? sanitize($_POST['bio']) : '';
    $is_available = isset($_POST['is_available']) ? 1 : 1;
    $verified = isset($_POST['verified']) ? 1 : 0;
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['provider_image']) && $_FILES['provider_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['provider_image']['type'], $allowed_types) && $_FILES['provider_image']['size'] <= $max_size) {
            $upload_dir = '../assets/images/providers/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $extension = pathinfo($_FILES['provider_image']['name'], PATHINFO_EXTENSION);
            $filename = 'provider_' . time() . '_' . uniqid() . '.' . $extension;
            $target_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['provider_image']['tmp_name'], $target_path)) {
                $image = $filename;
            }
        }
    }
    
    // Check which columns exist
    $columns_check = mysqli_query($conn, "SHOW COLUMNS FROM providers");
    $existing_columns = [];
    while ($column = mysqli_fetch_assoc($columns_check)) {
        $existing_columns[] = $column['Field'];
    }
    
    // Build query dynamically based on existing columns
    $fields = ['name', 'phone', 'service_id'];
    $values = [$name, $phone, $service_id];
    $types = "ssi";
    
    if (in_array('email', $existing_columns)) {
        $fields[] = 'email';
        $values[] = $email;
        $types .= "s";
    }
    
    if (in_array('experience', $existing_columns)) {
        $fields[] = 'experience';
        $values[] = $experience;
        $types .= "s";
    }
    
    if (in_array('rating', $existing_columns)) {
        $fields[] = 'rating';
        $values[] = $rating;
        $types .= "d";
    }
    
    if (in_array('bio', $existing_columns)) {
        $fields[] = 'bio';
        $values[] = $bio;
        $types .= "s";
    }
    
    if (in_array('image', $existing_columns)) {
        $fields[] = 'image';
        $values[] = $image;
        $types .= "s";
    }
    
    if (in_array('is_available', $existing_columns)) {
        $fields[] = 'is_available';
        $values[] = $is_available;
        $types .= "i";
    }
    
    if (in_array('verified', $existing_columns)) {
        $fields[] = 'verified';
        $values[] = $verified;
        $types .= "i";
    }
    
    $query = "INSERT INTO providers (" . implode(', ', $fields) . ") VALUES (" . implode(', ', array_fill(0, count($fields), '?')) . ")";
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        $_SESSION['error'] = 'Failed to prepare statement: ' . mysqli_error($conn);
        header('Location: providers.php');
        exit();
    }
    
    // Dynamically bind parameters
    $bind_params = array_merge([$stmt, $types], $values);
    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = 'Provider added successfully';
    } else {
        $_SESSION['error'] = 'Failed to add provider: ' . mysqli_error($conn);
    }
    header('Location: providers.php');
    exit();
}

// Handle edit provider via AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_provider'])) {
    header('Content-Type: application/json');
    
    try {
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['name']);
        $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
        $phone = sanitize($_POST['phone']);
        $service_id = (int)$_POST['service_id'];
        $experience = isset($_POST['experience']) ? sanitize($_POST['experience']) : '';
        $rating = isset($_POST['rating']) ? (float)$_POST['rating'] : 0;
        $bio = isset($_POST['bio']) ? sanitize($_POST['bio']) : '';
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $verified = isset($_POST['verified']) ? 1 : 0;
        
        // Get current image
        $query = "SELECT image FROM providers WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $current = mysqli_fetch_assoc($result);
        $image = $current['image'];
        
        // Handle image upload
        if (isset($_FILES['provider_image']) && $_FILES['provider_image']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (in_array($_FILES['provider_image']['type'], $allowed_types) && $_FILES['provider_image']['size'] <= $max_size) {
                $upload_dir = '../assets/images/providers/';
                
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $extension = pathinfo($_FILES['provider_image']['name'], PATHINFO_EXTENSION);
                $filename = 'provider_' . time() . '_' . uniqid() . '.' . $extension;
                $target_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['provider_image']['tmp_name'], $target_path)) {
                    // Delete old image
                    if ($current['image'] && file_exists($upload_dir . $current['image'])) {
                        unlink($upload_dir . $current['image']);
                    }
                    $image = $filename;
                }
            }
        }
        
        // Check which columns exist
        $columns_check = mysqli_query($conn, "SHOW COLUMNS FROM providers");
        $existing_columns = [];
        while ($column = mysqli_fetch_assoc($columns_check)) {
            $existing_columns[] = $column['Field'];
        }
        
        // Build SET clause dynamically
        $set_parts = [];
        $types = "";
        $values = [];
        
        if (in_array('name', $existing_columns)) {
            $set_parts[] = "name=?";
            $types .= "s";
            $values[] = $name;
        }
        
        if (in_array('email', $existing_columns)) {
            $set_parts[] = "email=?";
            $types .= "s";
            $values[] = $email;
        }
        
        if (in_array('phone', $existing_columns)) {
            $set_parts[] = "phone=?";
            $types .= "s";
            $values[] = $phone;
        }
        
        if (in_array('service_id', $existing_columns)) {
            $set_parts[] = "service_id=?";
            $types .= "i";
            $values[] = $service_id;
        }
        
        if (in_array('experience', $existing_columns)) {
            $set_parts[] = "experience=?";
            $types .= "s";
            $values[] = $experience;
        }
        
        if (in_array('rating', $existing_columns)) {
            $set_parts[] = "rating=?";
            $types .= "d";
            $values[] = $rating;
        }
        
        if (in_array('bio', $existing_columns)) {
            $set_parts[] = "bio=?";
            $types .= "s";
            $values[] = $bio;
        }
        
        if (in_array('image', $existing_columns)) {
            $set_parts[] = "image=?";
            $types .= "s";
            $values[] = $image;
        }
        
        if (in_array('is_available', $existing_columns)) {
            $set_parts[] = "is_available=?";
            $types .= "i";
            $values[] = $is_available;
        }
        
        if (in_array('verified', $existing_columns)) {
            $set_parts[] = "verified=?";
            $types .= "i";
            $values[] = $verified;
        }
        
        $values[] = $id;
        $types .= "i";
        
        $query = "UPDATE providers SET " . implode(', ', $set_parts) . " WHERE id=?";
        $stmt = mysqli_prepare($conn, $query);
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Failed to prepare statement: ' . mysqli_error($conn)]);
            exit();
        }
        
        // Dynamically bind parameters
        $bind_params = array_merge([$stmt, $types], $values);
        call_user_func_array('mysqli_stmt_bind_param', $bind_params);
        
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Provider updated successfully', 'image' => $image]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update provider: ' . mysqli_stmt_error($stmt)]);
        }
        exit();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        exit();
    }
}

// Handle delete provider
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get image to delete
    $query = "SELECT image FROM providers WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $provider = mysqli_fetch_assoc($result);
    
    // Check if provider has bookings
    $check_query = "SELECT id FROM bookings WHERE provider_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['error'] = 'Cannot delete provider with existing bookings';
    } else {
        // Delete image file
        if ($provider['image'] && file_exists('../assets/images/providers/' . $provider['image'])) {
            unlink('../assets/images/providers/' . $provider['image']);
        }
        
        $delete_query = "DELETE FROM providers WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        mysqli_stmt_bind_param($stmt, "i", $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Provider deleted successfully';
        } else {
            $_SESSION['error'] = 'Failed to delete provider';
        }
    }
    header('Location: providers.php');
    exit();
}

// Fetch all providers with details
$providers_query = "SELECT p.*, s.service_name, c.category_name,
                    COUNT(DISTINCT b.id) as total_bookings,
                    COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.id END) as completed_bookings
                    FROM providers p 
                    JOIN services s ON p.service_id = s.id 
                    JOIN categories c ON s.category_id = c.id
                    LEFT JOIN bookings b ON p.id = b.provider_id
                    GROUP BY p.id
                    ORDER BY p.id DESC";
$providers_result = mysqli_query($conn, $providers_query);

// Fetch services for dropdown
$services_query = "SELECT s.*, c.category_name 
                   FROM services s 
                   JOIN categories c ON s.category_id = c.id 
                   ORDER BY c.category_name, s.service_name";
$services_result = mysqli_query($conn, $services_query);
$services = mysqli_fetch_all($services_result, MYSQLI_ASSOC);

// Check which columns exist in providers table
$columns_check = mysqli_query($conn, "SHOW COLUMNS FROM providers");
$existing_columns = [];
while ($column = mysqli_fetch_assoc($columns_check)) {
    $existing_columns[] = $column['Field'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Providers - Admin Panel</title>
    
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
        
        /* Providers Grid */
        .providers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .provider-card {
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .provider-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .provider-header {
            padding: 20px;
            background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
            color: #fff;
            position: relative;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .provider-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            overflow: hidden;
            border: 3px solid rgba(255,255,255,0.3);
        }
        
        .provider-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .provider-avatar i {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }
        
        .provider-info {
            flex: 1;
        }
        
        .provider-info h3 {
            font-size: 18px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .provider-info .service {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 5px;
        }
        
        .badge-verified {
            background: #27ae60;
            color: #fff;
        }
        
        .badge-available {
            background: #3498db;
            color: #fff;
        }
        
        .badge-unavailable {
            background: #e74c3c;
            color: #fff;
        }
        
        .provider-body {
            padding: 20px;
        }
        
        .provider-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .detail-label {
            font-size: 11px;
            color: #7f8c8d;
            display: block;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .rating-stars {
            color: #f1c40f;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .rating-stars span {
            color: #7f8c8d;
            margin-left: 5px;
            font-size: 13px;
        }
        
        .provider-bio {
            color: #7f8c8d;
            font-size: 13px;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            font-style: italic;
        }
        
        .provider-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            border-top: 1px solid #e0e0e0;
            padding-top: 15px;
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
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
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
        
        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .form-group label i {
            color: #9b59b6;
            margin-right: 5px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #9b59b6;
            box-shadow: 0 0 0 3px rgba(155,89,182,0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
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
        
        /* Toggle Switch */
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
        
        /* Toast */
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
            
            .provider-header {
                flex-direction: column;
                text-align: center;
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
            <a href="services.php">
                <i class="fas fa-cogs"></i>
                Services
            </a>
            <a href="providers.php" class="active">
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
                    <i class="fas fa-user-tie"></i>
                    Manage Providers
                </h1>
                <p class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
            <div>
                <button onclick="openAddModal()" class="btn btn-success">
                    <i class="fas fa-plus"></i>
                    Add New Provider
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
        
        <!-- Providers Grid -->
        <div class="providers-grid" id="providersGrid">
            <?php if (mysqli_num_rows($providers_result) > 0): ?>
                <?php mysqli_data_seek($providers_result, 0); ?>
                <?php while ($provider = mysqli_fetch_assoc($providers_result)): ?>
                <div class="provider-card" id="provider-<?php echo $provider['id']; ?>">
                    <div class="provider-header">
                        <div class="provider-avatar">
                            <?php if (!empty($provider['image'])): ?>
                            <img src="../assets/images/providers/<?php echo $provider['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($provider['name']); ?>"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <i class="fas fa-user" style="display: none;"></i>
                            <?php else: ?>
                            <i class="fas fa-user"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="provider-info">
                            <h3>
                                <?php echo htmlspecialchars($provider['name']); ?>
                                <?php if (in_array('verified', $existing_columns) && !empty($provider['verified'])): ?>
                                <span class="badge badge-verified"><i class="fas fa-check-circle"></i> Verified</span>
                                <?php endif; ?>
                            </h3>
                            <div class="service">
                                <i class="fas fa-tag"></i> <?php echo htmlspecialchars($provider['service_name']); ?>
                            </div>
                            <div class="service">
                                <i class="fas fa-folder"></i> <?php echo htmlspecialchars($provider['category_name']); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="provider-body">
                        <div class="provider-details">
                            <div class="detail-item">
                                <span class="detail-label">Phone</span>
                                <span class="detail-value"><?php echo $provider['phone']; ?></span>
                            </div>
                            <?php if (in_array('email', $existing_columns) && !empty($provider['email'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Email</span>
                                <span class="detail-value"><?php echo $provider['email']; ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="detail-item">
                                <span class="detail-label">Experience</span>
                                <span class="detail-value"><?php echo $provider['experience'] ?: 'N/A'; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Bookings</span>
                                <span class="detail-value"><?php echo $provider['total_bookings']; ?></span>
                            </div>
                        </div>
                        
                        <?php if (in_array('rating', $existing_columns)): ?>
                        <div class="rating-stars">
                            <?php 
                            $rating = $provider['rating'];
                            for($i = 1; $i <= 5; $i++) {
                                if($i <= $rating) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif($i - 0.5 <= $rating) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                            <span>(<?php echo number_format($rating, 1); ?>)</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('bio', $existing_columns) && !empty($provider['bio'])): ?>
                        <div class="provider-bio">
                            <i class="fas fa-quote-left"></i>
                            <?php echo substr(htmlspecialchars($provider['bio']), 0, 100); ?>...
                        </div>
                        <?php endif; ?>
                        
                        <div class="provider-actions">
                            <?php if (in_array('is_available', $existing_columns)): ?>
                            <span class="badge <?php echo $provider['is_available'] ? 'badge-available' : 'badge-unavailable'; ?>" style="margin-right: auto;">
                                <?php echo $provider['is_available'] ? 'Available' : 'Unavailable'; ?>
                            </span>
                            <?php endif; ?>
                            
                            <button onclick='openEditModal(<?php echo json_encode($provider); ?>)' 
                                    class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i>
                                Edit
                            </button>
                            <a href="?delete=<?php echo $provider['id']; ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirmDelete(event, <?php echo $provider['id']; ?>)">
                                <i class="fas fa-trash"></i>
                                Delete
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px; background: #fff; border-radius: 10px;">
                    <i class="fas fa-user-tie" style="font-size: 50px; color: #ddd; margin-bottom: 20px;"></i>
                    <h3 style="color: #7f8c8d;">No Providers Found</h3>
                    <p style="color: #95a5a6; margin-bottom: 20px;">Get started by adding your first provider</p>
                    <button onclick="openAddModal()" class="btn btn-success">
                        <i class="fas fa-plus"></i>
                        Add New Provider
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add Provider Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);">
                <h2>
                    <i class="fas fa-plus-circle"></i>
                    Add New Provider
                </h2>
                <button class="close-modal" onclick="closeAddModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="" enctype="multipart/form-data" id="addProviderForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Full Name *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" pattern="[0-9]{10}" required>
                        </div>
                    </div>
                    
                    <?php if (in_array('email', $existing_columns)): ?>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Service *</label>
                        <select name="service_id" class="form-control" required>
                            <option value="">Select Service</option>
                            <?php foreach ($services as $service): ?>
                            <option value="<?php echo $service['id']; ?>">
                                <?php echo htmlspecialchars($service['category_name'] . ' - ' . $service['service_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <?php if (in_array('experience', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-briefcase"></i> Experience</label>
                            <input type="text" name="experience" class="form-control" placeholder="e.g., 5 years">
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('rating', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-star"></i> Rating (0-5)</label>
                            <input type="number" name="rating" class="form-control" step="0.1" min="0" max="5" value="0">
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (in_array('bio', $existing_columns)): ?>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Bio / Description</label>
                        <textarea name="bio" class="form-control" rows="3" placeholder="Brief description about the provider..."></textarea>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Profile Image</label>
                        <input type="file" name="provider_image" class="form-control" accept="image/*" id="addImage">
                        <div class="image-preview" id="addImagePreview">
                            <i class="fas fa-image"></i>
                            <p>No image selected</p>
                        </div>
                    </div>
                    
                    <?php if (in_array('is_available', $existing_columns) || in_array('verified', $existing_columns)): ?>
                    <div class="form-row">
                        <?php if (in_array('is_available', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Availability</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="is_available" checked>
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Available for work</span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('verified', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-check-circle"></i> Verification</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="verified">
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Verified provider</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                        <button type="button" onclick="closeAddModal()" class="btn" style="background: #95a5a6; color: #fff;">
                            Cancel
                        </button>
                        <button type="submit" name="add_provider" class="btn btn-success">
                            <i class="fas fa-save"></i>
                            Add Provider
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Provider Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">
                <h2>
                    <i class="fas fa-edit"></i>
                    Edit Provider
                </h2>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form id="editProviderForm" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Full Name *</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number *</label>
                            <input type="tel" name="phone" id="edit_phone" class="form-control" pattern="[0-9]{10}" required>
                        </div>
                    </div>
                    
                    <?php if (in_array('email', $existing_columns)): ?>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Service *</label>
                        <select name="service_id" id="edit_service_id" class="form-control" required>
                            <option value="">Select Service</option>
                            <?php foreach ($services as $service): ?>
                            <option value="<?php echo $service['id']; ?>">
                                <?php echo htmlspecialchars($service['category_name'] . ' - ' . $service['service_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <?php if (in_array('experience', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-briefcase"></i> Experience</label>
                            <input type="text" name="experience" id="edit_experience" class="form-control">
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('rating', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-star"></i> Rating (0-5)</label>
                            <input type="number" name="rating" id="edit_rating" class="form-control" step="0.1" min="0" max="5">
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (in_array('bio', $existing_columns)): ?>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Bio / Description</label>
                        <textarea name="bio" id="edit_bio" class="form-control" rows="3"></textarea>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Profile Image</label>
                        <input type="file" name="provider_image" class="form-control" accept="image/*" id="editImage">
                        <div class="image-preview" id="editImagePreview">
                            <img id="editImagePreviewImg" src="" alt="Preview" style="max-width: 150px; display: none;">
                            <i class="fas fa-image" id="editImagePreviewIcon"></i>
                            <p id="editImagePreviewText">No image selected</p>
                        </div>
                    </div>
                    
                    <?php if (in_array('is_available', $existing_columns) || in_array('verified', $existing_columns)): ?>
                    <div class="form-row">
                        <?php if (in_array('is_available', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Availability</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="is_available" id="edit_is_available">
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Available for work</span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('verified', $existing_columns)): ?>
                        <div class="form-group">
                            <label><i class="fas fa-check-circle"></i> Verification</label>
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="verified" id="edit_verified">
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Verified provider</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                        <button type="button" onclick="closeEditModal()" class="btn" style="background: #95a5a6; color: #fff;">
                            Cancel
                        </button>
                        <button type="button" onclick="updateProvider()" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Provider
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
        function openEditModal(provider) {
            console.log('Opening edit modal for provider:', provider);
            
            document.getElementById('edit_id').value = provider.id;
            document.getElementById('edit_name').value = provider.name;
            document.getElementById('edit_phone').value = provider.phone;
            document.getElementById('edit_service_id').value = provider.service_id;
            
            if (existingColumns.includes('email')) {
                document.getElementById('edit_email').value = provider.email || '';
            }
            
            if (existingColumns.includes('experience')) {
                document.getElementById('edit_experience').value = provider.experience || '';
            }
            
            if (existingColumns.includes('rating')) {
                document.getElementById('edit_rating').value = provider.rating || 0;
            }
            
            if (existingColumns.includes('bio')) {
                document.getElementById('edit_bio').value = provider.bio || '';
            }
            
            if (existingColumns.includes('is_available')) {
                document.getElementById('edit_is_available').checked = provider.is_available == 1;
            }
            
            if (existingColumns.includes('verified')) {
                document.getElementById('edit_verified').checked = provider.verified == 1;
            }
            
            // Set image preview
            const previewImg = document.getElementById('editImagePreviewImg');
            const previewIcon = document.getElementById('editImagePreviewIcon');
            const previewText = document.getElementById('editImagePreviewText');
            
            if (provider.image) {
                previewImg.src = '../assets/images/providers/' + provider.image;
                previewImg.style.display = 'block';
                previewIcon.style.display = 'none';
                previewText.textContent = provider.image;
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
        
        // Update provider via AJAX
        function updateProvider() {
            const formData = new FormData(document.getElementById('editProviderForm'));
            formData.append('edit_provider', '1');
            
            // Show loading
            const submitBtn = document.querySelector('#editModal .btn-primary');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            submitBtn.disabled = true;
            
            // Log form data for debugging
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            
            fetch('providers.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Response:', data);
                
                if (data.success) {
                    showToast('Provider updated successfully', 'success');
                    closeEditModal();
                    
                    // Reload page to show changes
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast(data.message || 'Failed to update provider', 'error');
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Network error. Please check console for details.', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        }
        
        // Confirm delete
        function confirmDelete(event, providerId) {
            event.preventDefault();
            
            if (confirm('Are you sure you want to delete this provider? This action cannot be undone.')) {
                window.location.href = `?delete=${providerId}`;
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