<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

require_once '../includes/config.php';

// Handle add category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $category_name = sanitize($_POST['category_name']);
    $category_icon = sanitize($_POST['category_icon']);
    
    $query = "INSERT INTO categories (category_name, category_icon) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ss", $category_name, $category_icon);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = 'Category added successfully';
    } else {
        $_SESSION['error'] = 'Failed to add category: ' . mysqli_error($conn);
    }
    header('Location: categories.php');
    exit();
}

// Handle edit category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_category'])) {
    $id = (int)$_POST['id'];
    $category_name = sanitize($_POST['category_name']);
    $category_icon = sanitize($_POST['category_icon']);
    
    $query = "UPDATE categories SET category_name=?, category_icon=? WHERE id=?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssi", $category_name, $category_icon, $id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = 'Category updated successfully';
    } else {
        $_SESSION['error'] = 'Failed to update category: ' . mysqli_error($conn);
    }
    header('Location: categories.php');
    exit();
}

// Handle delete category
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Check if category has services
    $check_query = "SELECT COUNT(*) as count FROM services WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    $check = mysqli_fetch_assoc($check_result);
    
    if ($check['count'] > 0) {
        $_SESSION['error'] = 'Cannot delete category with existing services. Please delete or move the services first.';
    } else {
        $query = "DELETE FROM categories WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Category deleted successfully';
        } else {
            $_SESSION['error'] = 'Failed to delete category: ' . mysqli_error($conn);
        }
    }
    header('Location: categories.php');
    exit();
}

// Fetch all categories with service counts
$categories_query = "SELECT c.*, 
                            COUNT(s.id) as service_count,
                            COALESCE(SUM(b.id), 0) as booking_count
                     FROM categories c
                     LEFT JOIN services s ON c.id = s.category_id
                     LEFT JOIN bookings b ON s.id = b.service_id
                     GROUP BY c.id
                     ORDER BY c.id DESC";
$categories_result = mysqli_query($conn, $categories_query);
if (!$categories_result) {
    die("Error fetching categories: " . mysqli_error($conn));
}
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Popular icons list for quick selection
$popular_icons = [
    'fa fa-wrench' => 'Plumbing',
    'fa fa-bolt' => 'Electrical',
    'fa fa-car' => 'Mechanic',
    'fa fa-broom' => 'Cleaning',
    'fa fa-cut' => 'Salon',
    'fa fa-snowflake' => 'AC Repair',
    'fa fa-paint-brush' => 'Painting',
    'fa fa-hammer' => 'Carpentry',
    'fa fa-home' => 'Home',
    'fa fa-shower' => 'Bathroom',
    'fa fa-fire' => 'Heater',
    'fa fa-fan' => 'Fan',
    'fa fa-plug' => 'Electrical',
    'fa fa-couch' => 'Furniture',
    'fa fa-wind' => 'Ventilation',
    'fa fa-mobile-alt' => 'Electronics',
    'fa fa-tools' => 'Tools',
    'fa fa-water' => 'Water',
    'fa fa-trash' => 'Waste',
    'fa fa-tree' => 'Gardening'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Admin Panel</title>
    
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
        
        /* Add Category Card */
        .add-card {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .add-card h3 {
            font-size: 20px;
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .add-card h3 i {
            color: #27ae60;
            margin-right: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
            font-size: 14px;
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
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
        }
        
        .icon-preview {
            margin-top: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .icon-preview i {
            font-size: 32px;
            color: #3498db;
            width: 50px;
            height: 50px;
            background: #fff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .icon-preview span {
            color: #7f8c8d;
            font-size: 13px;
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
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52,152,219,0.3);
        }
        
        .btn-success {
            background: #27ae60;
            color: #fff;
        }
        
        .btn-success:hover {
            background: #219a52;
            transform: translateY(-2px);
        }
        
        .btn-warning {
            background: #f39c12;
            color: #fff;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: #fff;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 12px;
        }
        
        /* Categories Grid */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .category-card {
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border: 1px solid #e0e0e0;
        }
        
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
            border-color: #3498db;
        }
        
        .category-header {
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .category-header i {
            font-size: 40px;
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .category-header h3 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        
        .category-header p {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .category-body {
            padding: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            display: block;
        }
        
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .category-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            border-top: 1px solid #e0e0e0;
            padding-top: 20px;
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
        }
        
        .modal-content {
            background: #fff;
            max-width: 600px;
            margin: 50px auto;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        
        /* Icon Grid */
        .icon-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .icon-item {
            text-align: center;
            padding: 15px 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .icon-item:hover {
            border-color: #3498db;
            background: #f0f8ff;
            transform: translateY(-2px);
        }
        
        .icon-item.selected {
            border-color: #27ae60;
            background: #d4edda;
        }
        
        .icon-item i {
            font-size: 30px;
            color: #2c3e50;
            margin-bottom: 8px;
            display: block;
        }
        
        .icon-item span {
            font-size: 11px;
            color: #7f8c8d;
        }
        
        /* Loading Spinner */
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .categories-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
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
            <a href="providers.php">
                <i class="fas fa-user-tie"></i>
                Providers
            </a>
            <a href="bookings.php">
                <i class="fas fa-calendar-check"></i>
                Bookings
            </a>
            <a href="categories.php" class="active">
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
                    <i class="fas fa-tags"></i>
                    Manage Categories
                </h1>
                <p class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
            <div>
                <button onclick="openAddModal()" class="btn btn-success">
                    <i class="fas fa-plus"></i>
                    Add New Category
                </button>
            </div>
        </div>
        
        <!-- Alert Messages -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success" id="successAlert">
            <div>
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
            <button class="close-alert" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error" id="errorAlert">
            <div>
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
            <button class="close-alert" onclick="this.parentElement.remove()">&times;</button>
        </div>
        <?php endif; ?>
        
        <!-- Categories Grid -->
        <div class="categories-grid">
            <?php if (count($categories) > 0): ?>
                <?php foreach ($categories as $category): ?>
                <div class="category-card">
                    <div class="category-header">
                        <i class="<?php echo htmlspecialchars($category['category_icon'] ?: 'fa fa-tag'); ?>"></i>
                        <div>
                            <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            <p>Created: <?php echo date('d M Y', strtotime($category['created_at'])); ?></p>
                        </div>
                    </div>
                    
                    <div class="category-body">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <span class="stat-value"><?php echo $category['service_count']; ?></span>
                                <span class="stat-label">Services</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-value"><?php echo $category['booking_count']; ?></span>
                                <span class="stat-label">Bookings</span>
                            </div>
                        </div>
                        
                        <div class="category-actions">
                            <button onclick='openEditModal(<?php echo json_encode($category); ?>)' 
                                    class="btn btn-primary btn-sm">
                                <i class="fas fa-edit"></i>
                                Edit
                            </button>
                            <a href="?delete=<?php echo $category['id']; ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Are you sure you want to delete this category? This cannot be undone.')">
                                <i class="fas fa-trash"></i>
                                Delete
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px; background: #fff; border-radius: 10px;">
                    <i class="fas fa-tags" style="font-size: 50px; color: #ddd; margin-bottom: 20px;"></i>
                    <h3 style="color: #7f8c8d;">No Categories Found</h3>
                    <p style="color: #95a5a6; margin-bottom: 20px;">Get started by adding your first category</p>
                    <button onclick="openAddModal()" class="btn btn-success">
                        <i class="fas fa-plus"></i>
                        Add New Category
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add Category Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-plus-circle"></i>
                    Add New Category
                </h2>
                <button class="close-modal" onclick="closeAddModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="" id="addCategoryForm" onsubmit="return validateForm('add')">
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" name="category_name" id="add_name" class="form-control" 
                               placeholder="e.g., Plumbing, Electrical, Cleaning" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Font Awesome Icon *</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" name="category_icon" id="add_icon" class="form-control" 
                                   placeholder="e.g., fa fa-wrench" value="fa fa-tag" required>
                            <button type="button" onclick="showIconPicker('add')" class="btn btn-primary">
                                <i class="fas fa-icons"></i>
                                Choose
                            </button>
                        </div>
                    </div>
                    
                    <div class="icon-preview" id="add_icon_preview">
                        <i class="fa fa-tag"></i>
                        <span>Icon preview will appear here</span>
                    </div>
                    
                    <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" onclick="closeAddModal()" class="btn" style="background: #95a5a6; color: #fff;">
                            Cancel
                        </button>
                        <button type="submit" name="add_category" class="btn btn-success">
                            <i class="fas fa-save"></i>
                            Save Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-edit"></i>
                    Edit Category
                </h2>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="" id="editCategoryForm" onsubmit="return validateForm('edit')">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" name="category_name" id="edit_name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Font Awesome Icon *</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" name="category_icon" id="edit_icon" class="form-control" required>
                            <button type="button" onclick="showIconPicker('edit')" class="btn btn-primary">
                                <i class="fas fa-icons"></i>
                                Choose
                            </button>
                        </div>
                    </div>
                    
                    <div class="icon-preview" id="edit_icon_preview">
                        <i class="fa fa-tag"></i>
                        <span>Icon preview will appear here</span>
                    </div>
                    
                    <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" onclick="closeEditModal()" class="btn" style="background: #95a5a6; color: #fff;">
                            Cancel
                        </button>
                        <button type="submit" name="edit_category" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Icon Picker Modal -->
    <div id="iconPickerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-icons"></i>
                    Choose an Icon
                </h2>
                <button class="close-modal" onclick="closeIconPicker()">&times;</button>
            </div>
            
            <div class="modal-body">
                <input type="text" id="iconSearch" class="form-control" placeholder="Search icons..." style="margin-bottom: 20px;">
                
                <div class="icon-grid" id="iconGrid">
                    <?php foreach ($popular_icons as $icon => $label): ?>
                    <div class="icon-item" onclick="selectIcon('<?php echo $icon; ?>')" data-icon="<?php echo $icon; ?>" data-label="<?php echo $label; ?>">
                        <i class="<?php echo $icon; ?>"></i>
                        <span><?php echo $label; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let currentPickerMode = 'add';
        
        // Open Add Modal
        function openAddModal() {
            document.getElementById('add_name').value = '';
            document.getElementById('add_icon').value = 'fa fa-tag';
            updatePreview('add', 'fa fa-tag');
            document.getElementById('addModal').style.display = 'block';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }
        
        // Open Edit Modal
        function openEditModal(category) {
            document.getElementById('edit_id').value = category.id;
            document.getElementById('edit_name').value = category.category_name;
            document.getElementById('edit_icon').value = category.category_icon || 'fa fa-tag';
            updatePreview('edit', category.category_icon || 'fa fa-tag');
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Update preview
        function updatePreview(mode, iconClass) {
            const previewDiv = document.getElementById(mode + '_icon_preview');
            previewDiv.innerHTML = `<i class="${iconClass}"></i><span>Icon preview</span>`;
        }
        
        // Icon Picker
        function showIconPicker(mode) {
            currentPickerMode = mode;
            document.getElementById('iconPickerModal').style.display = 'block';
        }
        
        function closeIconPicker() {
            document.getElementById('iconPickerModal').style.display = 'none';
        }
        
        function selectIcon(iconClass) {
            if (currentPickerMode === 'add') {
                document.getElementById('add_icon').value = iconClass;
                updatePreview('add', iconClass);
            } else {
                document.getElementById('edit_icon').value = iconClass;
                updatePreview('edit', iconClass);
            }
            closeIconPicker();
        }
        
        // Filter icons
        document.getElementById('iconSearch').addEventListener('keyup', function() {
            const searchText = this.value.toLowerCase();
            const icons = document.querySelectorAll('#iconGrid .icon-item');
            
            icons.forEach(icon => {
                const label = icon.getAttribute('data-label').toLowerCase();
                if (label.includes(searchText)) {
                    icon.style.display = 'block';
                } else {
                    icon.style.display = 'none';
                }
            });
        });
        
        // Update preview on input change
        document.getElementById('add_icon').addEventListener('input', function() {
            updatePreview('add', this.value);
        });
        
        document.getElementById('edit_icon').addEventListener('input', function() {
            updatePreview('edit', this.value);
        });
        
        // Form validation
        function validateForm(mode) {
            const name = document.getElementById(mode + '_name').value.trim();
            const icon = document.getElementById(mode + '_icon').value.trim();
            
            if (!name) {
                alert('Please enter a category name');
                return false;
            }
            
            if (!icon) {
                alert('Please select an icon');
                return false;
            }
            
            return true;
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('addModal')) {
                closeAddModal();
            }
            if (event.target == document.getElementById('editModal')) {
                closeEditModal();
            }
            if (event.target == document.getElementById('iconPickerModal')) {
                closeIconPicker();
            }
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>