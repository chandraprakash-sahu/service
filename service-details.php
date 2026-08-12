<?php
$page_title = 'Service Details';
require_once 'includes/config.php';
require_once 'includes/header.php';

$service_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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

// Fetch providers for this service
$provider_query = "SELECT * FROM providers WHERE service_id = ? ORDER BY rating DESC";
$stmt = mysqli_prepare($conn, $provider_query);
mysqli_stmt_bind_param($stmt, "i", $service_id);
mysqli_stmt_execute($stmt);
$provider_result = mysqli_stmt_get_result($stmt);
$providers = mysqli_fetch_all($provider_result, MYSQLI_ASSOC);

// Fetch reviews
$review_query = "SELECT r.*, u.name as user_name 
                 FROM reviews r 
                 JOIN users u ON r.user_id = u.id 
                 WHERE r.service_id = ? 
                 ORDER BY r.created_at DESC";
$stmt = mysqli_prepare($conn, $review_query);
mysqli_stmt_bind_param($stmt, "i", $service_id);
mysqli_stmt_execute($stmt);
$review_result = mysqli_stmt_get_result($stmt);
$reviews = mysqli_fetch_all($review_result, MYSQLI_ASSOC);
?>

<section class="categories" style="padding: 50px 0;">
    <div class="container">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px;">
            <!-- Service Image -->
            <div>
                <div style="height: 400px; background: #f8f9fa; border-radius: 10px; background-image: url('assets/images/<?php echo $service['image']; ?>'); background-size: cover; background-position: center;"></div>
            </div>
            
            <!-- Service Details -->
            <div>
                <span style="color: #3498db; font-size: 16px;"><?php echo $service['category_name']; ?></span>
                <h1 style="font-size: 36px; margin: 10px 0;"><?php echo htmlspecialchars($service['service_name']); ?></h1>
                <p style="font-size: 18px; color: #7f8c8d; margin-bottom: 20px;"><?php echo htmlspecialchars($service['description']); ?></p>
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px;">
                    <p style="font-size: 32px; font-weight: 700; color: #27ae60;">₹<?php echo number_format($service['price'], 2); ?></p>
                    <p style="color: #7f8c8d;">Inclusive of all taxes</p>
                </div>
                
                <?php if (isLoggedIn()): ?>
                <a href="book-service.php?service=<?php echo $service['id']; ?>" class="btn" style="font-size: 18px; padding: 15px 30px;">Book Now</a>
                <?php else: ?>
                <p style="margin-bottom: 20px;">Please <a href="login.php">login</a> to book this service</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Service Providers -->
        <div style="margin-top: 50px;">
            <h2 class="section-title">Our Professionals</h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                <?php foreach ($providers as $provider): ?>
                <div style="background: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <h3><?php echo htmlspecialchars($provider['name']); ?></h3>
                    <p><i class="fas fa-phone"></i> <?php echo $provider['phone']; ?></p>
                    <p><i class="fas fa-clock"></i> Experience: <?php echo $provider['experience']; ?></p>
                    <p>
                        <i class="fas fa-star" style="color: #f1c40f;"></i> 
                        <?php echo number_format($provider['rating'], 1); ?> / 5
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Reviews -->
        <div style="margin-top: 50px;">
            <h2 class="section-title">Customer Reviews</h2>
            
            <?php if (count($reviews) > 0): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
                <?php foreach ($reviews as $review): ?>
                <div style="background: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <div style="display: flex; align-items: center; margin-bottom: 10px;">
                        <strong style="margin-right: 10px;"><?php echo htmlspecialchars($review['user_name']); ?></strong>
                        <div>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $review['rating']): ?>
                                    <i class="fas fa-star" style="color: #f1c40f;"></i>
                                <?php else: ?>
                                    <i class="far fa-star" style="color: #f1c40f;"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <p><?php echo htmlspecialchars($review['comment']); ?></p>
                    <p style="color: #7f8c8d; font-size: 12px; margin-top: 10px;">
                        <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p style="text-align: center; color: #7f8c8d;">No reviews yet. Be the first to review!</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>