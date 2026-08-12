<?php
$page_title = 'My Dashboard';
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to access dashboard';
    redirect('login.php');
}

$user = getUserById($_SESSION['user_id']);

// Fetch user bookings
$bookings_query = "SELECT b.*, s.service_name, s.price, p.name as provider_name, 
                   a.house_no, a.road, a.city, a.pincode
                   FROM bookings b
                   JOIN services s ON b.service_id = s.id
                   JOIN providers p ON b.provider_id = p.id
                   JOIN addresses a ON b.address_id = a.id
                   WHERE b.user_id = ?
                   ORDER BY b.created_at DESC";
$stmt = mysqli_prepare($conn, $bookings_query);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$bookings_result = mysqli_stmt_get_result($stmt);
$bookings = mysqli_fetch_all($bookings_result, MYSQLI_ASSOC);

// Fetch user addresses
$addresses_query = "SELECT * FROM addresses WHERE user_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $addresses_query);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$addresses_result = mysqli_stmt_get_result($stmt);
$addresses = mysqli_fetch_all($addresses_result, MYSQLI_ASSOC);

// Handle add address
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_address'])) {
    $house_no = sanitize($_POST['house_no']);
    $road = sanitize($_POST['road']);
    $city = sanitize($_POST['city']);
    $state = sanitize($_POST['state']);
    $pincode = sanitize($_POST['pincode']);
    
    $insert_query = "INSERT INTO addresses (user_id, house_no, road, city, state, pincode) 
                     VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, "isssss", $_SESSION['user_id'], $house_no, $road, $city, $state, $pincode);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = 'Address added successfully!';
        redirect('dashboard.php');
    }
}

// Handle delete address
if (isset($_GET['delete_address'])) {
    $address_id = (int)$_GET['delete_address'];
    
    $delete_query = "DELETE FROM addresses WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($stmt, "ii", $address_id, $_SESSION['user_id']);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = 'Address deleted successfully!';
    }
    redirect('dashboard.php');
}

// Handle update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    
    $update_query = "UPDATE users SET name = ?, phone = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, "ssi", $name, $phone, $_SESSION['user_id']);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['user_name'] = $name;
        $_SESSION['success'] = 'Profile updated successfully!';
    }
    redirect('dashboard.php');
}

require_once 'includes/header.php';
?>

<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h1>
            <p>Manage your bookings and profile</p>
        </div>
        
        <?php displayFlashMessage(); ?>
        
        <?php $active_tab = isset($_GET['tab']) && in_array($_GET['tab'], ['bookings', 'addresses', 'profile']) ? $_GET['tab'] : 'bookings'; ?>
        <!-- Dashboard Tabs -->
        <div class="dashboard-tabs">
            <button class="tab-btn <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>" data-tab="bookings">My Bookings</button>
            <button class="tab-btn <?php echo $active_tab == 'addresses' ? 'active' : ''; ?>" data-tab="addresses">My Addresses</button>
            <button class="tab-btn <?php echo $active_tab == 'profile' ? 'active' : ''; ?>" data-tab="profile">Profile Settings</button>
        </div>
        
        <!-- Bookings Tab -->
        <div id="bookings" class="tab-content <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>">
            <h2 style="margin-bottom: 20px;">My Bookings</h2>
            
            <?php if (count($bookings) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Service</th>
                            <th>Provider</th>
                            <th>Date & Time</th>
                            <th>Address</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>#<?php echo $booking['id']; ?></td>
                            <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['provider_name']); ?></td>
                            <td>
                                <?php echo date('d M Y', strtotime($booking['booking_date'])); ?><br>
                                <small><?php echo $booking['booking_time']; ?></small>
                            </td>
                            <td>
                                <?php echo $booking['house_no'] . ', ' . $booking['road'] . '<br>' . $booking['city'] . ' - ' . $booking['pincode']; ?>
                            </td>
                            <td>₹<?php echo number_format($booking['price'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $booking['status']; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($booking['status'] == 'pending'): ?>
                                <a href="cancel-booking.php?id=<?php echo $booking['id']; ?>" 
                                   class="btn" style="background: #dc3545; padding: 5px 10px; font-size: 12px;"
                                   onclick="return confirm('Are you sure you want to cancel this booking?')">
                                    Cancel
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p style="text-align: center; color: #7f8c8d;">No bookings found. <a href="services.php">Book a service</a></p>
            <?php endif; ?>
        </div>
        
        <!-- Addresses Tab -->
        <div id="addresses" class="tab-content <?php echo $active_tab == 'addresses' ? 'active' : ''; ?>">
            <h2 style="margin-bottom: 20px;">My Addresses</h2>
            
            <!-- Add Address Form -->
            <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 30px;">
                <h3 style="margin-bottom: 15px;">Add New Address</h3>
                <form method="POST" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <input type="text" name="house_no" class="form-control" placeholder="House No/Flat No" required>
                        </div>
                        <div class="form-group">
                            <input type="text" name="road" class="form-control" placeholder="Road/Area" required>
                        </div>
                        <div class="form-group">
                            <input type="text" name="city" class="form-control" placeholder="City" required>
                        </div>
                        <div class="form-group">
                            <input type="text" name="state" class="form-control" placeholder="State" required>
                        </div>
                        <div class="form-group">
                            <input type="text" name="pincode" class="form-control" placeholder="Pincode" required>
                        </div>
                    </div>
                    <button type="submit" name="add_address" class="btn">Add Address</button>
                </form>
            </div>
            
            <!-- Address List -->
            <?php if (count($addresses) > 0): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                <?php foreach ($addresses as $address): ?>
                <div class="address-card">
                    <p><strong><?php echo $address['house_no']; ?></strong></p>
                    <p><?php echo $address['road']; ?></p>
                    <p><?php echo $address['city'] . ', ' . $address['state']; ?></p>
                    <p>Pincode: <?php echo $address['pincode']; ?></p>
                    
                    <div class="address-actions">
                        <a href="?delete_address=<?php echo $address['id']; ?>" 
                           class="delete-btn"
                           style="color: #dc3545;"
                           onclick="return confirm('Are you sure you want to delete this address?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p style="text-align: center; color: #7f8c8d;">No addresses added yet.</p>
            <?php endif; ?>
        </div>
        
        <!-- Profile Tab -->
        <div id="profile" class="tab-content <?php echo $active_tab == 'profile' ? 'active' : ''; ?>">
            <h2 style="margin-bottom: 20px;">Profile Settings</h2>
            
            <div style="max-width: 500px;">
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly disabled>
                        <small style="color: #7f8c8d;">Email cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required pattern="[0-9]{10}">
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn">Update Profile</button>
                </form>
                
                <hr style="margin: 30px 0;">
                
                <h3 style="margin-bottom: 15px;">Change Password</h3>
                <form method="POST" action="change-password.php">
                    <input type="hidden" name="return_to" value="dashboard.php">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>