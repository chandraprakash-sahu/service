<?php
$page_title = 'Book Service';
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to book a service';
    redirect('login.php');
}

$service_id = isset($_GET['service']) ? (int)$_GET['service'] : 0;
$preselected_provider_id = isset($_GET['provider']) ? (int)$_GET['provider'] : 0;

// Support links that come from the Professionals page, which pass a provider
// id instead of a service id (e.g. providers.php?...&provider=4). In that case
// look up which service that provider offers so the page still loads correctly.
if (!$service_id && $preselected_provider_id) {
    $lookup_stmt = mysqli_prepare($conn, "SELECT service_id FROM providers WHERE id = ?");
    mysqli_stmt_bind_param($lookup_stmt, "i", $preselected_provider_id);
    mysqli_stmt_execute($lookup_stmt);
    $lookup_row = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup_stmt));
    if ($lookup_row) {
        $service_id = (int)$lookup_row['service_id'];
    }
}

if (!$service_id) {
    redirect('services.php');
}

// Fetch service details
$query = "SELECT s.*, c.category_name 
          FROM services s 
          JOIN categories c ON s.category_id = c.id 
          WHERE s.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $service_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$service = mysqli_fetch_assoc($result);

if (!$service) {
    redirect('services.php');
}

// Fetch user addresses
$address_query = "SELECT * FROM addresses WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $address_query);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$address_result = mysqli_stmt_get_result($stmt);
$addresses = mysqli_fetch_all($address_result, MYSQLI_ASSOC);

// Fetch providers for this service
$provider_query = "SELECT * FROM providers WHERE service_id = ? ORDER BY rating DESC";
$stmt = mysqli_prepare($conn, $provider_query);
mysqli_stmt_bind_param($stmt, "i", $service_id);
mysqli_stmt_execute($stmt);
$provider_result = mysqli_stmt_get_result($stmt);
$providers = mysqli_fetch_all($provider_result, MYSQLI_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $provider_id = (int)$_POST['provider_id'];
    $address_id = (int)$_POST['address_id'];
    $booking_date = sanitize($_POST['booking_date']);
    $booking_time = sanitize($_POST['booking_time']);
    
    // Validate inputs
    $errors = [];
    
    if ($provider_id <= 0) {
        $errors[] = 'Please select a provider';
    }
    
    if ($address_id <= 0) {
        $errors[] = 'Please select an address';
    }
    
    if (empty($booking_date)) {
        $errors[] = 'Please select a date';
    }
    
    if (empty($booking_time)) {
        $errors[] = 'Please select a time';
    }
    
    if (empty($errors)) {
        $insert_query = "INSERT INTO bookings (user_id, service_id, provider_id, address_id, booking_date, booking_time, status) 
                        VALUES (?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, "iiiiss", $_SESSION['user_id'], $service_id, $provider_id, $address_id, $booking_date, $booking_time);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Booking confirmed successfully!';
            redirect('dashboard.php');
        } else {
            $_SESSION['error'] = 'Failed to book service. Please try again.';
        }
    } else {
        $_SESSION['error'] = implode('<br>', $errors);
    }
}

require_once 'includes/header.php';
?>

<section class="categories" style="padding: 50px 0;">
    <div class="container">
        <h1 class="section-title">Book Service</h1>
        
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
            <!-- Booking Form -->
            <div>
                <div style="background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h2 style="margin-bottom: 20px;">Service Details</h2>
                    
                    <div style="margin-bottom: 30px;">
                        <h3><?php echo htmlspecialchars($service['service_name']); ?></h3>
                        <p style="color: #7f8c8d;"><?php echo htmlspecialchars($service['description']); ?></p>
                        <p style="font-size: 24px; font-weight: 700; color: #27ae60;">₹<?php echo number_format($service['price'], 2); ?></p>
                    </div>
                    
                    <form method="POST" action="" data-validate>
                        <?php displayFlashMessage(); ?>
                        
                        <!-- Select Provider -->
                        <div class="form-group">
                            <label>Select Professional</label>
                            <select name="provider_id" class="form-control" required>
                                <option value="">Choose a professional</option>
                                <?php foreach ($providers as $provider): ?>
                                <option value="<?php echo $provider['id']; ?>" <?php echo ($preselected_provider_id == $provider['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($provider['name']); ?> - 
                                    Experience: <?php echo $provider['experience']; ?> - 
                                    Rating: <?php echo $provider['rating']; ?>/5
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Select Address -->
                        <div class="form-group">
                            <label>Select Address</label>
                            <select name="address_id" class="form-control" required>
                                <option value="">Choose an address</option>
                                <?php foreach ($addresses as $address): ?>
                                <option value="<?php echo $address['id']; ?>">
                                    <?php echo $address['house_no'] . ', ' . $address['road'] . ', ' . $address['city'] . ' - ' . $address['pincode']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Add New Address Link -->
                        <p style="margin-bottom: 20px;">
                            <a href="dashboard.php?tab=addresses" style="color: #3498db;">+ Add New Address</a>
                        </p>
                        
                        <!-- Booking Date -->
                        <div class="form-group">
                            <label>Select Date</label>
                            <input type="date" name="booking_date" class="form-control" required>
                        </div>
                        
                        <!-- Booking Time -->
                        <div class="form-group">
                            <label>Select Time</label>
                            <select name="booking_time" class="form-control" required>
                                <option value="">Choose time slot</option>
                                <option value="09:00 AM">09:00 AM</option>
                                <option value="10:00 AM">10:00 AM</option>
                                <option value="11:00 AM">11:00 AM</option>
                                <option value="12:00 PM">12:00 PM</option>
                                <option value="02:00 PM">02:00 PM</option>
                                <option value="03:00 PM">03:00 PM</option>
                                <option value="04:00 PM">04:00 PM</option>
                                <option value="05:00 PM">05:00 PM</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-block" style="padding: 15px;">Confirm Booking</button>
                    </form>
                </div>
            </div>
            
            <!-- Booking Summary -->
            <div>
                <div style="background: #f8f9fa; padding: 30px; border-radius: 10px; position: sticky; top: 100px;">
                    <h3 style="margin-bottom: 20px;">Booking Summary</h3>
                    
                    <div style="margin-bottom: 15px;">
                        <p><strong>Service:</strong> <?php echo $service['service_name']; ?></p>
                        <p><strong>Category:</strong> <?php echo $service['category_name']; ?></p>
                    </div>
                    
                    <div style="border-top: 1px solid #ddd; padding-top: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>Service Price:</span>
                            <span>₹<?php echo number_format($service['price'], 2); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>GST (18%):</span>
                            <span>₹<?php echo number_format($service['price'] * 0.18, 2); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 20px; font-weight: 700; border-top: 1px solid #ddd; padding-top: 10px;">
                            <span>Total:</span>
                            <span>₹<?php echo number_format($service['price'] * 1.18, 2); ?></span>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px; padding: 15px; background: #fff; border-radius: 5px;">
                        <p style="color: #7f8c8d; font-size: 14px;">
                            <i class="fas fa-info-circle" style="color: #3498db;"></i> 
                            You can cancel booking up to 2 hours before scheduled time
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>