<?php
require_once 'includes/config.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

$query = "SELECT * FROM services LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

while ($service = mysqli_fetch_assoc($result)) {
?>
<div class="service-card">
    <div class="service-content">
        <h3><?php echo $service['service_name']; ?></h3>
        <p><?php echo $service['description']; ?></p>
        <div class="service-price">₹<?php echo $service['price']; ?></div>
    </div>
</div>
<?php
}
?>