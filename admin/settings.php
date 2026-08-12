<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

require_once '../includes/config.php';

// Now the getSetting() function should be available
// But let's add a check in case it's not defined
if (!function_exists('getSetting')) {
    die('Error: Settings functions not loaded. Please check includes/config.php');
}

// Handle general settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_general'])) {
    $site_name = sanitize($_POST['site_name']);
    $admin_email = sanitize($_POST['admin_email']);
    $whatsapp = sanitize($_POST['whatsapp']);
    
    $settings = [
        'site_name' => $site_name,
        'admin_email' => $admin_email,
        'whatsapp_number' => $whatsapp
    ];
    
    if (updateSettings($settings)) {
        $_SESSION['success'] = 'General settings updated successfully';
    } else {
        $_SESSION['error'] = 'Failed to update settings';
    }
    header('Location: settings.php');
    exit();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    // In a real application, verify current password from database
    // This is just a placeholder - you should implement proper admin password management
    // For now, we'll use a hardcoded check (in production, use database)
    $admin_password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // 'password' hash
    
    if (!password_verify($current, $admin_password_hash)) {
        $_SESSION['error'] = 'Current password is incorrect';
    } elseif ($new !== $confirm) {
        $_SESSION['error'] = 'New passwords do not match';
    } elseif (strlen($new) < 6) {
        $_SESSION['error'] = 'Password must be at least 6 characters long';
    } else {
        // Here you would update the admin password in database
        // For now, we'll just show success message
        $_SESSION['success'] = 'Password changed successfully (demo mode)';
    }
    header('Location: settings.php');
    exit();
}

// Handle payment settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_payment'])) {
    $currency = sanitize($_POST['currency']);
    $gst_rate = (float)$_POST['gst_rate'];
    $payment_cash = isset($_POST['payment_cash']) ? '1' : '0';
    $payment_card = isset($_POST['payment_card']) ? '1' : '0';
    $payment_upi = isset($_POST['payment_upi']) ? '1' : '0';
    $payment_netbanking = isset($_POST['payment_netbanking']) ? '1' : '0';
    
    $settings = [
        'currency' => $currency,
        'gst_rate' => $gst_rate,
        'payment_cash' => $payment_cash,
        'payment_card' => $payment_card,
        'payment_upi' => $payment_upi,
        'payment_netbanking' => $payment_netbanking
    ];
    
    if (updateSettings($settings)) {
        $_SESSION['success'] = 'Payment settings updated successfully';
    } else {
        $_SESSION['error'] = 'Failed to update payment settings';
    }
    header('Location: settings.php');
    exit();
}

// Handle email settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_email'])) {
    $smtp_host = sanitize($_POST['smtp_host']);
    $smtp_port = (int)$_POST['smtp_port'];
    $smtp_username = sanitize($_POST['smtp_username']);
    $smtp_password = sanitize($_POST['smtp_password']);
    $email_new_booking = isset($_POST['email_new_booking']) ? '1' : '0';
    $email_registration = isset($_POST['email_registration']) ? '1' : '0';
    $email_payment = isset($_POST['email_payment']) ? '1' : '0';
    
    $settings = [
        'smtp_host' => $smtp_host,
        'smtp_port' => $smtp_port,
        'smtp_username' => $smtp_username,
        'email_new_booking' => $email_new_booking,
        'email_registration' => $email_registration,
        'email_payment' => $email_payment
    ];
    
    // Only update password if provided
    if (!empty($smtp_password)) {
        $settings['smtp_password'] = $smtp_password;
    }
    
    if (updateSettings($settings)) {
        $_SESSION['success'] = 'Email settings updated successfully';
    } else {
        $_SESSION['error'] = 'Failed to update email settings';
    }
    header('Location: settings.php');
    exit();
}

// Get current settings
$site_name = getSetting('site_name', 'ServiceBooking');
$admin_email = getSetting('admin_email', 'admin@servicebooking.com');
$whatsapp = getSetting('whatsapp_number', '919876543210');
$currency = getSetting('currency', 'INR');
$gst_rate = getSetting('gst_rate', '18');
$payment_cash = getSetting('payment_cash', '1');
$payment_card = getSetting('payment_card', '1');
$payment_upi = getSetting('payment_upi', '1');
$payment_netbanking = getSetting('payment_netbanking', '0');
$smtp_host = getSetting('smtp_host', 'smtp.gmail.com');
$smtp_port = getSetting('smtp_port', '587');
$smtp_username = getSetting('smtp_username', 'noreply@servicebooking.com');
$email_new_booking = getSetting('email_new_booking', '1');
$email_registration = getSetting('email_registration', '1');
$email_payment = getSetting('email_payment', '1');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Panel</title>
    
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
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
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
            transition: opacity 0.3s;
        }
        
        .close-alert:hover {
            opacity: 1;
        }
        
        /* Settings Grid */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 30px;
        }
        
        .settings-card {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .settings-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .card-header {
            padding: 20px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }
        
        .card-header h3 {
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-header h3 i {
            font-size: 22px;
        }
        
        .card-body {
            padding: 30px;
        }
        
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .checkbox-group {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            padding: 10px 0;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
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
        
        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);
            color: #fff;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39,174,96,0.4);
        }
        
        .btn-block {
            width: 100%;
            justify-content: center;
        }
        
        .info-text {
            background: #f0f8ff;
            padding: 15px;
            border-radius: 8px;
            color: #2c3e50;
            font-size: 13px;
            margin-top: 10px;
            border-left: 4px solid #3498db;
        }
        
        .info-text i {
            color: #3498db;
            margin-right: 8px;
        }
        
        hr {
            margin: 25px 0;
            border: none;
            border-top: 2px solid #f0f0f0;
        }
        
        .current-value {
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 13px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .current-value span {
            color: #2c3e50;
            font-weight: 600;
            margin-left: 5px;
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
            
            .settings-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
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
            <a href="categories.php">
                <i class="fas fa-tags"></i>
                Categories
            </a>
            <a href="reports.php">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>
            <a href="settings.php" class="active">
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
                    <i class="fas fa-cog"></i>
                    Settings
                </h1>
                <p class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
        </div>
        
        <!-- Alerts -->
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
        
        <!-- Settings Grid -->
        <div class="settings-grid">
            <!-- General Settings -->
            <div class="settings-card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-globe"></i>
                        General Settings
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="generalForm">
                        <div class="form-group">
                            <label>Site Name</label>
                            <input type="text" name="site_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($site_name); ?>" required>
                            <div class="current-value">
                                <i class="fas fa-info-circle"></i>
                                Current: <span><?php echo htmlspecialchars($site_name); ?></span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Admin Email</label>
                            <input type="email" name="admin_email" class="form-control" 
                                   value="<?php echo htmlspecialchars($admin_email); ?>" required>
                            <div class="current-value">
                                <i class="fas fa-info-circle"></i>
                                Current: <span><?php echo htmlspecialchars($admin_email); ?></span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>WhatsApp Number</label>
                            <input type="text" name="whatsapp" class="form-control" 
                                   value="<?php echo htmlspecialchars($whatsapp); ?>" required>
                            <div class="info-text">
                                <i class="fas fa-info-circle"></i>
                                Include country code without + sign (e.g., 919876543210)
                            </div>
                            <div class="current-value">
                                <i class="fas fa-info-circle"></i>
                                Current: <span><?php echo htmlspecialchars($whatsapp); ?></span>
                            </div>
                        </div>
                        
                        <button type="submit" name="update_general" class="btn btn-primary btn-block">
                            <i class="fas fa-save"></i>
                            Save General Settings
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Payment Settings -->
            <div class="settings-card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-credit-card"></i>
                        Payment Settings
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="paymentForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Currency</label>
                                <select name="currency" class="form-control">
                                    <option value="INR" <?php echo $currency == 'INR' ? 'selected' : ''; ?>>Indian Rupee (₹)</option>
                                    <option value="USD" <?php echo $currency == 'USD' ? 'selected' : ''; ?>>US Dollar ($)</option>
                                    <option value="EUR" <?php echo $currency == 'EUR' ? 'selected' : ''; ?>>Euro (€)</option>
                                    <option value="GBP" <?php echo $currency == 'GBP' ? 'selected' : ''; ?>>British Pound (£)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>GST Rate (%)</label>
                                <input type="number" name="gst_rate" class="form-control" 
                                       value="<?php echo $gst_rate; ?>" step="0.1" min="0" max="100">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Payment Methods</label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="payment_cash" value="1" 
                                           <?php echo $payment_cash == '1' ? 'checked' : ''; ?>> Cash
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="payment_card" value="1" 
                                           <?php echo $payment_card == '1' ? 'checked' : ''; ?>> Card
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="payment_upi" value="1" 
                                           <?php echo $payment_upi == '1' ? 'checked' : ''; ?>> UPI
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="payment_netbanking" value="1" 
                                           <?php echo $payment_netbanking == '1' ? 'checked' : ''; ?>> Net Banking
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" name="update_payment" class="btn btn-success btn-block">
                            <i class="fas fa-save"></i>
                            Save Payment Settings
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Email Settings -->
            <div class="settings-card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-envelope"></i>
                        Email Settings
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="emailForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label>SMTP Host</label>
                                <input type="text" name="smtp_host" class="form-control" 
                                       value="<?php echo htmlspecialchars($smtp_host); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>SMTP Port</label>
                                <input type="number" name="smtp_port" class="form-control" 
                                       value="<?php echo $smtp_port; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Username</label>
                            <input type="email" name="smtp_username" class="form-control" 
                                   value="<?php echo htmlspecialchars($smtp_username); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Password</label>
                            <input type="password" name="smtp_password" class="form-control" 
                                   placeholder="Leave blank to keep current password">
                            <div class="info-text">
                                <i class="fas fa-info-circle"></i>
                                Enter new password only if you want to change it
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Notifications</label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="email_new_booking" value="1" 
                                           <?php echo $email_new_booking == '1' ? 'checked' : ''; ?>> New Bookings
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="email_registration" value="1" 
                                           <?php echo $email_registration == '1' ? 'checked' : ''; ?>> User Registration
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="email_payment" value="1" 
                                           <?php echo $email_payment == '1' ? 'checked' : ''; ?>> Payment Receipts
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" name="update_email" class="btn btn-primary btn-block">
                            <i class="fas fa-save"></i>
                            Save Email Settings
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Security Settings -->
            <div class="settings-card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-shield-alt"></i>
                        Security Settings
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="passwordForm">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i>
                            Password must be at least 6 characters long
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-success btn-block" style="margin-top: 15px;">
                            <i class="fas fa-key"></i>
                            Change Password
                        </button>
                    </form>
                    
                    <hr>
                    
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <h4 style="margin-bottom: 5px;">Two-Factor Authentication</h4>
                            <p style="color: #7f8c8d; font-size: 13px;">Add extra security to your account</p>
                        </div>
                        <button class="btn btn-primary" onclick="alert('2FA feature coming soon!')">
                            <i class="fas fa-mobile-alt"></i>
                            Enable 2FA
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            let alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });
        }, 5000);
        
        // Form validation for password change
        document.getElementById('passwordForm')?.addEventListener('submit', function(e) {
            let newPass = document.querySelector('input[name="new_password"]').value;
            let confirmPass = document.querySelector('input[name="confirm_password"]').value;
            
            if (newPass !== confirmPass) {
                e.preventDefault();
                alert('New passwords do not match!');
            }
            
            if (newPass.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
            }
        });
        
        // Confirm before leaving with unsaved changes
        let forms = document.querySelectorAll('form');
        forms.forEach(function(form) {
            let formChanged = false;
            
            form.addEventListener('change', function() {
                formChanged = true;
            });
            
            form.addEventListener('submit', function() {
                formChanged = false;
            });
            
            window.addEventListener('beforeunload', function(e) {
                if (formChanged) {
                    e.preventDefault();
                    e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
                }
            });
        });
    </script>
</body>
</html>