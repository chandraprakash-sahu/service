<?php
session_start();

// Check admin login
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

require_once '../includes/config.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_name = sanitize($_POST['category_name']);
    $category_icon = sanitize($_POST['category_icon']);
    $category_description = sanitize($_POST['category_description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validate inputs
    $errors = [];
    
    if (empty($category_name)) {
        $errors[] = 'Category name is required';
    }
    
    if (empty($category_icon)) {
        $errors[] = 'Category icon is required';
    }
    
    // Check if category already exists
    $check_query = "SELECT id FROM categories WHERE category_name = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "s", $category_name);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errors[] = 'Category with this name already exists';
    }
    
    // If no errors, insert category
    if (empty($errors)) {
        $insert_query = "INSERT INTO categories (category_name, category_icon, description, is_active, created_at) 
                        VALUES (?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, "sssi", $category_name, $category_icon, $category_description, $is_active);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Category added successfully';
            header('Location: categories.php');
            exit();
        } else {
            $errors[] = 'Failed to add category: ' . mysqli_error($conn);
        }
    }
}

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
    'fa fa-home' => 'Home Services',
    'fa fa-shower' => 'Bathroom',
    'fa fa-fire' => 'Water Heater',
    'fa fa-fan' => 'Fan Repair',
    'fa fa-plug' => 'Electrical',
    'fa fa-couch' => 'Furniture',
    'fa fa-wind' => 'Ventilation',
    'fa fa-mobile-alt' => 'Electronics',
    'fa fa-tools' => 'Tools',
    'fa fa-water' => 'Plumbing',
    'fa fa-trash' => 'Waste Management',
    'fa fa-tree' => 'Gardening',
    'fa fa-lock' => 'Security',
    'fa fa-video' => 'CCTV Installation',
    'fa fa-tshirt' => 'Laundry',
    'fa fa-dog' => 'Pet Care',
    'fa fa-apple-alt' => 'Health & Wellness',
    'fa fa-chalkboard-teacher' => 'Tutoring',
    'fa fa-truck' => 'Moving & Shifting',
    'fa fa-camera' => 'Photography',
    'fa fa-music' => 'Events',
    'fa fa-utensils' => 'Catering'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Category - Admin Panel</title>
    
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
        
        /* Form Container */
        .form-container {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-header {
            padding: 25px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }
        
        .form-header h2 {
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-header p {
            opacity: 0.9;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .form-body {
            padding: 30px;
        }
        
        /* Form Groups */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .form-group label i {
            color: #3498db;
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
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        .form-control.error {
            border-color: #e74c3c;
        }
        
        .error-message {
            color: #e74c3c;
            font-size: 12px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .error-message i {
            font-size: 14px;
        }
        
        /* Icon Preview */
        .icon-preview {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 20px;
            margin-top: 10px;
            border: 2px dashed #e0e0e0;
        }
        
        .icon-preview i {
            font-size: 48px;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(102,126,234,0.3);
        }
        
        .icon-preview-info {
            flex: 1;
        }
        
        .icon-preview-info h4 {
            font-size: 16px;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .icon-preview-info p {
            color: #7f8c8d;
            font-size: 13px;
        }
        
        /* Icon Grid */
        .icon-grid-section {
            margin-top: 20px;
            border-top: 1px solid #e0e0e0;
            padding-top: 20px;
        }
        
        .icon-grid-section h4 {
            font-size: 16px;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .icon-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
            max-height: 300px;
            overflow-y: auto;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .icon-item {
            text-align: center;
            padding: 12px 8px;
            background: #fff;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .icon-item:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.2);
        }
        
        .icon-item.selected {
            border-color: #27ae60;
            background: #d4edda;
        }
        
        .icon-item i {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 5px;
            display: block;
        }
        
        .icon-item span {
            font-size: 11px;
            color: #7f8c8d;
            display: block;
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
        
        .toggle-label {
            font-size: 14px;
            color: #2c3e50;
        }
        
        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: #fff;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);
            color: #fff;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39,174,96,0.4);
        }
        
        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert i {
            font-size: 18px;
        }
        
        /* Search Box */
        .icon-search {
            margin-bottom: 15px;
        }
        
        .icon-search input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .icon-search input:focus {
            outline: none;
            border-color: #667eea;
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
            
            .icon-preview {
                flex-direction: column;
                text-align: center;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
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
                    <i class="fas fa-plus-circle"></i>
                    Add New Category
                </h1>
                <p class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
            <div>
                <a href="categories.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to Categories
                </a>
            </div>
        </div>
        
        <!-- Error Display -->
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <div>
                <strong>Please fix the following errors:</strong>
                <ul style="margin-top: 5px; margin-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Form Container -->
        <div class="form-container">
            <div class="form-header">
                <h2>
                    <i class="fas fa-tag"></i>
                    Category Information
                </h2>
                <p>Fill in the details below to create a new service category</p>
            </div>
            
            <div class="form-body">
                <form method="POST" action="" id="categoryForm">
                    <!-- Category Name -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-heading"></i>
                            Category Name *
                        </label>
                        <input type="text" 
                               name="category_name" 
                               id="categoryName"
                               class="form-control" 
                               placeholder="e.g., Plumbing, Electrical, Cleaning"
                               value="<?php echo isset($_POST['category_name']) ? htmlspecialchars($_POST['category_name']) : ''; ?>"
                               required>
                        <div class="error-message" id="nameError" style="display: none;">
                            <i class="fas fa-exclamation-circle"></i>
                            Category name is required
                        </div>
                    </div>
                    
                    <!-- Category Icon -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-icons"></i>
                            Category Icon *
                        </label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" 
                                   name="category_icon" 
                                   id="categoryIcon"
                                   class="form-control" 
                                   placeholder="e.g., fa fa-wrench"
                                   value="<?php echo isset($_POST['category_icon']) ? htmlspecialchars($_POST['category_icon']) : 'fa fa-tag'; ?>"
                                   required>
                            <button type="button" class="btn btn-primary" onclick="openIconPicker()">
                                <i class="fas fa-icons"></i>
                                Choose Icon
                            </button>
                        </div>
                    </div>
                    
                    <!-- Icon Preview -->
                    <div class="icon-preview" id="iconPreview">
                        <i class="<?php echo isset($_POST['category_icon']) ? htmlspecialchars($_POST['category_icon']) : 'fa fa-tag'; ?>"></i>
                        <div class="icon-preview-info">
                            <h4>Icon Preview</h4>
                            <p>This is how the icon will appear on the website</p>
                        </div>
                    </div>
                    
                    <!-- Icon Grid (Hidden by default) -->
                    <div class="icon-grid-section" id="iconGridSection" style="display: none;">
                        <h4>Popular Icons</h4>
                        
                        <!-- Icon Search -->
                        <div class="icon-search">
                            <input type="text" id="iconSearch" placeholder="Search icons..." onkeyup="filterIcons()">
                        </div>
                        
                        <!-- Icon Grid -->
                        <div class="icon-grid" id="iconGrid">
                            <?php foreach ($popular_icons as $icon => $label): ?>
                            <div class="icon-item" onclick="selectIcon('<?php echo $icon; ?>')" data-icon="<?php echo $icon; ?>" data-label="<?php echo $label; ?>">
                                <i class="<?php echo $icon; ?>"></i>
                                <span><?php echo $label; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-align-left"></i>
                            Description (Optional)
                        </label>
                        <textarea name="category_description" 
                                  class="form-control" 
                                  rows="4"
                                  placeholder="Enter a brief description of this category"><?php echo isset($_POST['category_description']) ? htmlspecialchars($_POST['category_description']) : ''; ?></textarea>
                    </div>
                    
                    <!-- Active Status -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-toggle-on"></i>
                            Status
                        </label>
                        <div class="toggle-switch">
                            <label class="switch">
                                <input type="checkbox" name="is_active" checked>
                                <span class="slider"></span>
                            </label>
                            <span class="toggle-label">Active (Category will be visible on the website)</span>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <a href="categories.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-success" id="submitBtn">
                            <i class="fas fa-save"></i>
                            Create Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Icon picker functionality
        function openIconPicker() {
            const iconGrid = document.getElementById('iconGridSection');
            if (iconGrid.style.display === 'none') {
                iconGrid.style.display = 'block';
            } else {
                iconGrid.style.display = 'none';
            }
        }
        
        function selectIcon(iconClass) {
            document.getElementById('categoryIcon').value = iconClass;
            document.getElementById('iconPreview').innerHTML = `
                <i class="${iconClass}"></i>
                <div class="icon-preview-info">
                    <h4>Icon Preview</h4>
                    <p>This is how the icon will appear on the website</p>
                </div>
            `;
            
            // Highlight selected icon
            const icons = document.querySelectorAll('.icon-item');
            icons.forEach(icon => {
                icon.classList.remove('selected');
                if (icon.getAttribute('data-icon') === iconClass) {
                    icon.classList.add('selected');
                }
            });
        }
        
        // Filter icons
        function filterIcons() {
            const searchText = document.getElementById('iconSearch').value.toLowerCase();
            const icons = document.querySelectorAll('.icon-item');
            
            icons.forEach(icon => {
                const label = icon.getAttribute('data-label').toLowerCase();
                if (label.includes(searchText)) {
                    icon.style.display = 'block';
                } else {
                    icon.style.display = 'none';
                }
            });
        }
        
        // Real-time icon preview update
        document.getElementById('categoryIcon').addEventListener('input', function() {
            const iconClass = this.value;
            document.getElementById('iconPreview').innerHTML = `
                <i class="${iconClass}"></i>
                <div class="icon-preview-info">
                    <h4>Icon Preview</h4>
                    <p>This is how the icon will appear on the website</p>
                </div>
            `;
        });
        
        // Form validation
        document.getElementById('categoryForm').addEventListener('submit', function(e) {
            const categoryName = document.getElementById('categoryName').value.trim();
            const categoryIcon = document.getElementById('categoryIcon').value.trim();
            const nameError = document.getElementById('nameError');
            
            if (!categoryName) {
                e.preventDefault();
                document.getElementById('categoryName').classList.add('error');
                nameError.style.display = 'flex';
            } else {
                document.getElementById('categoryName').classList.remove('error');
                nameError.style.display = 'none';
            }
            
            if (!categoryIcon) {
                e.preventDefault();
                alert('Please select an icon for the category');
            }
        });
        
        // Remove error styling on input
        document.getElementById('categoryName').addEventListener('input', function() {
            this.classList.remove('error');
            document.getElementById('nameError').style.display = 'none';
        });
        
        // Character counter for description
        const description = document.querySelector('textarea[name="category_description"]');
        if (description) {
            description.addEventListener('input', function() {
                const maxLength = 500;
                const currentLength = this.value.length;
                
                if (currentLength > maxLength) {
                    this.value = this.value.substring(0, maxLength);
                }
            });
        }
        
        // Preview before submit
        function previewCategory() {
            const name = document.getElementById('categoryName').value;
            const icon = document.getElementById('categoryIcon').value;
            const description = document.querySelector('textarea[name="category_description"]').value;
            
            if (name && icon) {
                if (confirm(`Preview:\n\nCategory: ${name}\nIcon: ${icon}\nDescription: ${description.substring(0, 50)}...\n\nClick OK to submit, Cancel to edit`)) {
                    document.getElementById('categoryForm').submit();
                }
            }
        }
        
        // Auto-save draft (optional)
        let autoSaveTimer;
        document.getElementById('categoryForm').addEventListener('input', function() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(function() {
                const formData = {
                    name: document.getElementById('categoryName').value,
                    icon: document.getElementById('categoryIcon').value,
                    description: document.querySelector('textarea[name="category_description"]').value
                };
                
                // Save to localStorage
                localStorage.setItem('categoryDraft', JSON.stringify(formData));
                console.log('Draft saved');
            }, 2000);
        });
        
        // Load draft on page load
        window.addEventListener('load', function() {
            const draft = localStorage.getItem('categoryDraft');
            if (draft) {
                const formData = JSON.parse(draft);
                if (formData.name || formData.icon || formData.description) {
                    if (confirm('You have an unsaved draft. Would you like to restore it?')) {
                        document.getElementById('categoryName').value = formData.name || '';
                        document.getElementById('categoryIcon').value = formData.icon || 'fa fa-tag';
                        document.querySelector('textarea[name="category_description"]').value = formData.description || '';
                        
                        // Update icon preview
                        document.getElementById('iconPreview').innerHTML = `
                            <i class="${formData.icon || 'fa fa-tag'}"></i>
                            <div class="icon-preview-info">
                                <h4>Icon Preview</h4>
                                <p>This is how the icon will appear on the website</p>
                            </div>
                        `;
                    }
                }
            }
        });
        
        // Clear draft on successful submission
        document.getElementById('categoryForm').addEventListener('submit', function() {
            localStorage.removeItem('categoryDraft');
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+S to submit
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                document.getElementById('categoryForm').submit();
            }
            
            // Ctrl+Shift+P to open icon picker
            if (e.ctrlKey && e.shiftKey && e.key === 'P') {
                e.preventDefault();
                openIconPicker();
            }
        });
        
        // Tooltips
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', function(e) {
                const tooltip = document.createElement('div');
                tooltip.className = 'tooltip';
                tooltip.textContent = this.getAttribute('data-tooltip');
                document.body.appendChild(tooltip);
                
                const rect = this.getBoundingClientRect();
                tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
                tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                
                this.addEventListener('mouseleave', function() {
                    tooltip.remove();
                });
            });
        });
    </script>
</body>
</html>