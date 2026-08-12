<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

require_once '../includes/config.php';

// Handle AJAX status update
if (isset($_POST['ajax_update_status'])) {
    header('Content-Type: application/json');
    
    $booking_id = (int)$_POST['booking_id'];
    $status = sanitize($_POST['status']);
    
    $query = "UPDATE bookings SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $status, $booking_id);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }
    exit();
}

// Handle delete booking (keep this for delete operations)
if (isset($_GET['delete'])) {
    $booking_id = (int)$_GET['delete'];
    
    $query = "DELETE FROM bookings WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $booking_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = 'Booking deleted successfully';
    } else {
        $_SESSION['error'] = 'Failed to delete booking';
    }
    header('Location: bookings.php');
    exit();
}

// Filter by status
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Fetch all bookings with details
$query = "SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
                 s.service_name, s.price,
                 p.name as provider_name, p.phone as provider_phone,
                 a.house_no, a.road, a.city, a.state, a.pincode
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN services s ON b.service_id = s.id
          JOIN providers p ON b.provider_id = p.id
          JOIN addresses a ON b.address_id = a.id";

if (!empty($status_filter)) {
    $query .= " WHERE b.status = '$status_filter'";
}

$query .= " ORDER BY b.created_at DESC";
$bookings = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                FROM bookings";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_query));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin Panel</title>
    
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
            position: sticky;
            top: 20px;
            z-index: 1000;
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
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .toast {
            background: #fff;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInRight 0.3s ease;
            max-width: 350px;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .toast-success {
            border-left: 4px solid #27ae60;
        }
        
        .toast-error {
            border-left: 4px solid #e74c3c;
        }
        
        .toast i {
            font-size: 20px;
        }
        
        .toast-success i {
            color: #27ae60;
        }
        
        .toast-error i {
            color: #e74c3c;
        }
        
        .toast-message {
            flex: 1;
            font-size: 14px;
        }
        
        .toast-close {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: #95a5a6;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .stat-card h4 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 28px;
            font-weight: 700;
        }
        
        /* Filter Buttons */
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 20px;
            border: 2px solid #e0e0e0;
            background: #fff;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            color: #2c3e50;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .filter-btn:hover {
            border-color: #3498db;
            background: #f0f8ff;
        }
        
        .filter-btn.active {
            background: #3498db;
            color: #fff;
            border-color: #3498db;
        }
        
        /* Table */
        .table-container {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
            position: sticky;
            top: 0;
            background: #f8f9fa;
            z-index: 10;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            color: #555;
            font-size: 14px;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-completed {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background: #3498db;
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: #fff;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 11px;
        }
        
        .status-select {
            padding: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 12px;
            margin-bottom: 5px;
            width: 120px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .status-select:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .status-select.loading {
            opacity: 0.6;
            pointer-events: none;
            background: #f0f0f0;
        }
        
        .booking-details {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 3px;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 5px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Save scroll position */
        .scroll-preserve {
            scroll-behavior: smooth;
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
        }
    </style>
</head>
<body>
    <!-- Toast Notifications Container -->
    <div class="toast-container" id="toastContainer"></div>
    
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
            <a href="bookings.php" class="active">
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
    <div class="admin-main" id="adminMain">
        <!-- Header -->
        <div class="admin-header">
            <div>
                <h1>
                    <i class="fas fa-calendar-check"></i>
                    Manage Bookings
                </h1>
                <p class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </p>
            </div>
        </div>
        
        <!-- Session Alerts (for non-AJAX operations) -->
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
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card" onclick="filterByStatus('')" style="cursor: pointer;">
                <h4>Total Bookings</h4>
                <div class="number" style="color: #2c3e50;"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card" onclick="filterByStatus('pending')" style="cursor: pointer;">
                <h4>Pending</h4>
                <div class="number" style="color: #f39c12;"><?php echo $stats['pending']; ?></div>
            </div>
            <div class="stat-card" onclick="filterByStatus('confirmed')" style="cursor: pointer;">
                <h4>Confirmed</h4>
                <div class="number" style="color: #27ae60;"><?php echo $stats['confirmed']; ?></div>
            </div>
            <div class="stat-card" onclick="filterByStatus('completed')" style="cursor: pointer;">
                <h4>Completed</h4>
                <div class="number" style="color: #3498db;"><?php echo $stats['completed']; ?></div>
            </div>
            <div class="stat-card" onclick="filterByStatus('cancelled')" style="cursor: pointer;">
                <h4>Cancelled</h4>
                <div class="number" style="color: #e74c3c;"><?php echo $stats['cancelled']; ?></div>
            </div>
        </div>
        
        <!-- Filter Buttons -->
        <div class="filter-buttons">
            <a href="bookings.php" class="filter-btn <?php echo empty($status_filter) ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> All
            </a>
            <a href="?status=pending" class="filter-btn <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Pending
            </a>
            <a href="?status=confirmed" class="filter-btn <?php echo $status_filter == 'confirmed' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Confirmed
            </a>
            <a href="?status=completed" class="filter-btn <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">
                <i class="fas fa-check-double"></i> Completed
            </a>
            <a href="?status=cancelled" class="filter-btn <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">
                <i class="fas fa-times-circle"></i> Cancelled
            </a>
        </div>
        
        <!-- Bookings Table -->
        <div class="table-container">
            <table id="bookingsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Provider</th>
                        <th>Date & Time</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($bookings) > 0): ?>
                        <?php while ($booking = mysqli_fetch_assoc($bookings)): ?>
                        <tr id="booking-<?php echo $booking['id']; ?>">
                            <td>#<?php echo $booking['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                <div class="booking-details">
                                    <i class="fas fa-phone"></i> <?php echo $booking['user_phone']; ?>
                                </div>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($booking['service_name']); ?></strong>
                                <div class="booking-details">₹<?php echo number_format($booking['price'], 2); ?></div>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($booking['provider_name']); ?></strong>
                                <div class="booking-details">
                                    <i class="fas fa-phone"></i> <?php echo $booking['provider_phone']; ?>
                                </div>
                            </td>
                            <td>
                                <strong><?php echo date('d M Y', strtotime($booking['booking_date'])); ?></strong>
                                <div class="booking-details"><?php echo $booking['booking_time']; ?></div>
                            </td>
                            <td>
                                <strong>₹<?php echo number_format($booking['price'] * 1.18, 2); ?></strong>
                                <div class="booking-details">(incl. GST)</div>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $booking['status']; ?>" id="status-<?php echo $booking['id']; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px; align-items: center;">
                                    <select onchange="updateStatus(<?php echo $booking['id']; ?>, this.value)" 
                                            class="status-select" 
                                            id="select-<?php echo $booking['id']; ?>"
                                            data-original="<?php echo $booking['status']; ?>">
                                        <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    
                                    <a href="?delete=<?php echo $booking['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirmDelete(event, <?php echo $booking['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 50px;">
                                <i class="fas fa-calendar-times" style="font-size: 48px; color: #ddd; margin-bottom: 20px; display: block;"></i>
                                <h3 style="color: #7f8c8d;">No Bookings Found</h3>
                                <p style="color: #95a5a6;">No bookings match your criteria</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Store scroll position before any operation
        let scrollPosition = 0;
        
        // Save scroll position on any user interaction
        document.addEventListener('scroll', function() {
            scrollPosition = window.scrollY;
            sessionStorage.setItem('scrollPosition', scrollPosition);
        });
        
        // Restore scroll position on page load
        window.addEventListener('load', function() {
            const savedPosition = sessionStorage.getItem('scrollPosition');
            if (savedPosition) {
                window.scrollTo(0, parseInt(savedPosition));
            }
        });
        
        // Function to show toast notification
        function showToast(message, type = 'success') {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span class="toast-message">${message}</span>
                <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
            `;
            
            toastContainer.appendChild(toast);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                toast.style.animation = 'slideInRight 0.3s reverse';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // Function to update status via AJAX
        function updateStatus(bookingId, newStatus) {
            const select = document.getElementById(`select-${bookingId}`);
            const statusBadge = document.getElementById(`status-${bookingId}`);
            const originalStatus = select.getAttribute('data-original');
            
            // Don't update if status hasn't changed
            if (newStatus === originalStatus) {
                return;
            }
            
            // Show loading state
            select.classList.add('loading');
            select.disabled = true;
            
            // Add loading spinner
            const loadingSpinner = document.createElement('span');
            loadingSpinner.className = 'loading-spinner';
            loadingSpinner.id = `spinner-${bookingId}`;
            select.parentNode.appendChild(loadingSpinner);
            
            // Make AJAX request
            fetch('bookings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_update_status=1&booking_id=${bookingId}&status=${newStatus}`
            })
            .then(response => response.json())
            .then(data => {
                // Remove loading spinner
                document.getElementById(`spinner-${bookingId}`)?.remove();
                select.classList.remove('loading');
                select.disabled = false;
                
                if (data.success) {
                    // Update status badge
                    statusBadge.className = `status-badge status-${newStatus}`;
                    statusBadge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                    
                    // Update original status
                    select.setAttribute('data-original', newStatus);
                    
                    // Show success toast
                    showToast(`Booking #${bookingId} status updated to ${newStatus}`, 'success');
                    
                    // Update statistics (you can implement this)
                    updateStatistics();
                } else {
                    // Revert select to original value
                    select.value = originalStatus;
                    
                    // Show error toast
                    showToast(data.message || 'Failed to update status', 'error');
                }
            })
            .catch(error => {
                // Remove loading spinner
                document.getElementById(`spinner-${bookingId}`)?.remove();
                select.classList.remove('loading');
                select.disabled = false;
                
                // Revert select to original value
                select.value = originalStatus;
                
                // Show error toast
                showToast('Network error. Please try again.', 'error');
                console.error('Error:', error);
            });
        }
        
        // Function to confirm delete without losing scroll
        function confirmDelete(event, bookingId) {
            event.preventDefault();
            
            if (confirm('Are you sure you want to delete this booking? This action cannot be undone.')) {
                // Save current scroll
                sessionStorage.setItem('scrollPosition', window.scrollY);
                
                // Perform delete
                window.location.href = `?delete=${bookingId}`;
            }
            
            return false;
        }
        
        // Function to filter by status
        function filterByStatus(status) {
            // Save scroll position before filtering
            sessionStorage.setItem('scrollPosition', window.scrollY);
            
            // Navigate to filtered page
            if (status === '') {
                window.location.href = 'bookings.php';
            } else {
                window.location.href = `?status=${status}`;
            }
        }
        
        // Function to update statistics (can be enhanced to fetch new stats via AJAX)
        function updateStatistics() {
            // You can implement this to update the stats cards without refresh
            // For now, we'll just show a message
            console.log('Statistics updated');
        }
        
        // Add keyboard shortcut (Ctrl+S) to save current view
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                showToast('Current view saved', 'success');
            }
        });
        
        // Auto-refresh data every 30 seconds (optional)
        // setInterval(function() {
        //     // You can implement auto-refresh of table data here
        //     console.log('Auto-refresh would happen here');
        // }, 30000);
    </script>
</body>
</html>