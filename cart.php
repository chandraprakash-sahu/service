<?php
$page_title = 'My Cart - Service Booking';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Initialize cart session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle add to cart via AJAX (already in header.js)
// Handle remove from cart
if (isset($_GET['remove'])) {
    $remove_id = (int)$_GET['remove'];
    if (isset($_SESSION['cart'][$remove_id])) {
        unset($_SESSION['cart'][$remove_id]);
        $_SESSION['success'] = 'Item removed from cart';
    }
    header('Location: cart.php');
    exit();
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $id => $quantity) {
        $id = (int)$id;
        $quantity = (int)$quantity;
        if (isset($_SESSION['cart'][$id])) {
            if ($quantity > 0) {
                $_SESSION['cart'][$id]['quantity'] = $quantity;
            } else {
                unset($_SESSION['cart'][$id]);
            }
        }
    }
    $_SESSION['success'] = 'Cart updated successfully';
    header('Location: cart.php');
    exit();
}

// Handle clear cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    $_SESSION['success'] = 'Cart cleared successfully';
    header('Location: cart.php');
    exit();
}

// Handle apply coupon
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply_coupon'])) {
    $coupon_code = sanitize($_POST['coupon_code']);
    
    // Check if coupons table exists
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'coupons'");
    if (mysqli_num_rows($table_check) > 0) {
        $coupon_query = "SELECT * FROM coupons WHERE code = ? AND status = 'active' 
                         AND start_date <= NOW() AND end_date >= NOW()";
        $stmt = mysqli_prepare($conn, $coupon_query);
        mysqli_stmt_bind_param($stmt, "s", $coupon_code);
        mysqli_stmt_execute($stmt);
        $coupon_result = mysqli_stmt_get_result($stmt);
        
        if ($coupon = mysqli_fetch_assoc($coupon_result)) {
            $_SESSION['coupon'] = [
                'code' => $coupon['code'],
                'discount_type' => $coupon['discount_type'],
                'discount_value' => $coupon['discount_value']
            ];
            $_SESSION['success'] = 'Coupon applied successfully!';
        } else {
            $_SESSION['error'] = 'Invalid or expired coupon code';
        }
    } else {
        $_SESSION['error'] = 'Coupon system is currently unavailable';
    }
    header('Location: cart.php');
    exit();
}

// Handle remove coupon
if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['coupon']);
    $_SESSION['success'] = 'Coupon removed';
    header('Location: cart.php');
    exit();
}

// Get cart items details from database
$cart_items = [];
$subtotal = 0;
$total_items = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $ids_str = implode(',', $ids);
    
    // Only query if we have IDs
    if (!empty($ids_str)) {
        $query = "SELECT s.*, c.category_name, c.category_icon,
                         (SELECT COUNT(DISTINCT p.id) FROM providers p WHERE p.service_id = s.id) as available_providers
                  FROM services s
                  JOIN categories c ON s.category_id = c.id
                  WHERE s.id IN ($ids_str)
                  GROUP BY s.id";
        
        $result = mysqli_query($conn, $query);
        
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $id = $row['id'];
                $quantity = isset($_SESSION['cart'][$id]['quantity']) ? (int)$_SESSION['cart'][$id]['quantity'] : 1;
                $row['quantity'] = $quantity;
                $row['total'] = $row['price'] * $quantity;
                $cart_items[] = $row;
                
                $subtotal += $row['total'];
                $total_items += $quantity;
            }
        }
    }
}

// Calculate discounts and totals
$discount = 0;
$discount_percentage = 0;
$gst_rate = 18; // 18% GST
$coupon_applied = isset($_SESSION['coupon']);

if ($coupon_applied) {
    $coupon = $_SESSION['coupon'];
    if ($coupon['discount_type'] == 'percentage') {
        $discount = ($subtotal * $coupon['discount_value'] / 100);
        $discount_percentage = $coupon['discount_value'];
    } else {
        $discount = $coupon['discount_value'];
    }
}

$taxable_amount = max(0, $subtotal - $discount);
$gst = $taxable_amount * $gst_rate / 100;
$total = $taxable_amount + $gst;

// Get related services for recommendations (only if cart has items)
$recommended_services = [];
if (!empty($_SESSION['cart']) && !empty($ids_str)) {
    $recommended_query = "SELECT s.*, c.category_name, c.category_icon,
                                 (SELECT COUNT(DISTINCT p.id) FROM providers p WHERE p.service_id = s.id) as provider_count
                          FROM services s
                          JOIN categories c ON s.category_id = c.id
                          WHERE s.id NOT IN ($ids_str)
                          GROUP BY s.id
                          ORDER BY RAND()
                          LIMIT 4";
    $recommended_result = mysqli_query($conn, $recommended_query);
    if ($recommended_result) {
        $recommended_services = mysqli_fetch_all($recommended_result, MYSQLI_ASSOC);
    }
} else {
    // If cart is empty, show random popular services
    $popular_query = "SELECT s.*, c.category_name, c.category_icon,
                             (SELECT COUNT(DISTINCT p.id) FROM providers p WHERE p.service_id = s.id) as provider_count
                      FROM services s
                      JOIN categories c ON s.category_id = c.id
                      GROUP BY s.id
                      ORDER BY RAND()
                      LIMIT 4";
    $popular_result = mysqli_query($conn, $popular_query);
    if ($popular_result) {
        $recommended_services = mysqli_fetch_all($popular_result, MYSQLI_ASSOC);
    }
}
?>

<style>
    /* ===== CART PAGE STYLES ===== */
    .cart-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 60px 0;
        color: #fff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .cart-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: rgba(255,255,255,0.1);
        transform: rotate(45deg);
        animation: shine 15s infinite linear;
    }

    @keyframes shine {
        from { transform: rotate(45deg) translateX(-100%); }
        to { transform: rotate(45deg) translateX(100%); }
    }

    .cart-hero h1 {
        font-size: 48px;
        font-weight: 800;
        margin-bottom: 15px;
        position: relative;
        z-index: 1;
    }

    .cart-hero p {
        font-size: 18px;
        max-width: 600px;
        margin: 0 auto;
        opacity: 0.95;
        position: relative;
        z-index: 1;
    }

    /* ===== ALERTS ===== */
    .alert {
        padding: 15px 20px;
        border-radius: 10px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 10px;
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
        font-size: 20px;
    }

    /* ===== CART SECTION ===== */
    .cart-section {
        padding: 60px 0;
        background: #f8fafc;
        min-height: 500px;
    }

    .cart-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 30px;
    }

    /* Cart Items */
    .cart-items-container {
        background: #fff;
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }

    .cart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f0f0f0;
    }

    .cart-header h2 {
        font-size: 24px;
        font-weight: 700;
        color: #1e1e2c;
    }

    .cart-header h2 i {
        color: #667eea;
        margin-right: 10px;
    }

    .cart-actions {
        display: flex;
        gap: 15px;
    }

    .btn-clear {
        padding: 8px 20px;
        background: #f8f9fa;
        color: #dc3545;
        border: 1px solid #dc3545;
        border-radius: 50px;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.3s;
    }

    .btn-clear:hover {
        background: #dc3545;
        color: #fff;
    }

    /* Cart Item */
    .cart-item {
        display: grid;
        grid-template-columns: auto 1fr auto auto auto;
        gap: 20px;
        align-items: center;
        padding: 20px;
        background: #f8fafc;
        border-radius: 15px;
        margin-bottom: 15px;
        transition: all 0.3s;
    }

    .cart-item:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .item-image {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .item-image i {
        font-size: 40px;
        color: rgba(255,255,255,0.3);
    }

    .item-details h3 {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 5px;
        color: #1e1e2c;
    }

    .item-category {
        color: #667eea;
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 5px;
    }

    .item-meta {
        color: #718096;
        font-size: 12px;
    }

    .item-meta i {
        color: #667eea;
        margin-right: 3px;
    }

    .item-price {
        font-size: 18px;
        font-weight: 600;
        color: #1e1e2c;
        min-width: 100px;
    }

    .item-price small {
        font-size: 12px;
        color: #718096;
        font-weight: normal;
    }

    .item-quantity {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .quantity-btn {
        width: 32px;
        height: 32px;
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 14px;
        color: #1e1e2c;
    }

    .quantity-btn:hover {
        background: #667eea;
        color: #fff;
        border-color: #667eea;
    }

    .quantity-input {
        width: 45px;
        height: 32px;
        text-align: center;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
    }

    .item-total {
        font-size: 20px;
        font-weight: 700;
        color: #27ae60;
        min-width: 100px;
        text-align: right;
    }

    .item-remove {
        color: #dc3545;
        cursor: pointer;
        font-size: 18px;
        transition: all 0.3s;
        padding: 5px;
        text-decoration: none;
    }

    .item-remove:hover {
        transform: scale(1.2);
    }

    /* Cart Summary */
    .cart-summary {
        background: #fff;
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        position: sticky;
        top: 100px;
    }

    .summary-header {
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f0f0f0;
    }

    .summary-header h3 {
        font-size: 22px;
        font-weight: 700;
        color: #1e1e2c;
    }

    .summary-header h3 i {
        color: #667eea;
        margin-right: 10px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 15px;
        padding: 5px 0;
        color: #718096;
    }

    .summary-row.total {
        font-size: 18px;
        font-weight: 600;
        color: #1e1e2c;
        border-top: 2px solid #f0f0f0;
        margin-top: 15px;
        padding-top: 15px;
    }

    .summary-row.grand-total {
        font-size: 22px;
        font-weight: 700;
        color: #27ae60;
        border-top: 2px solid #f0f0f0;
        margin-top: 15px;
        padding-top: 15px;
    }

    .summary-value {
        font-weight: 600;
    }

    .discount-value {
        color: #27ae60;
    }

    /* Coupon Section */
    .coupon-section {
        margin: 25px 0;
        padding: 20px 0;
        border-top: 1px dashed #e9ecef;
        border-bottom: 1px dashed #e9ecef;
    }

    .coupon-form {
        display: flex;
        gap: 10px;
    }

    .coupon-input {
        flex: 1;
        padding: 12px 15px;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .coupon-input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
    }

    .btn-apply {
        padding: 12px 25px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        white-space: nowrap;
    }

    .btn-apply:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102,126,234,0.3);
    }

    .applied-coupon {
        background: #d4edda;
        padding: 12px 15px;
        border-radius: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .applied-coupon span {
        color: #155724;
        font-weight: 500;
    }

    .applied-coupon i {
        cursor: pointer;
        color: #dc3545;
    }

    /* Checkout Button */
    .btn-checkout {
        width: 100%;
        padding: 15px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        margin-top: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        text-decoration: none;
    }

    .btn-checkout:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(102,126,234,0.4);
    }

    .btn-checkout:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Empty Cart */
    .empty-cart {
        text-align: center;
        padding: 80px 20px;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }

    .empty-cart i {
        font-size: 100px;
        color: #e9ecef;
        margin-bottom: 20px;
    }

    .empty-cart h3 {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 10px;
        color: #1e1e2c;
    }

    .empty-cart p {
        color: #718096;
        margin-bottom: 30px;
        font-size: 16px;
    }

    .btn-shop {
        display: inline-block;
        padding: 12px 35px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        text-decoration: none;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .btn-shop:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(102,126,234,0.4);
    }

    /* Recommended Services */
    .recommended-section {
        margin-top: 50px;
    }

    .recommended-section h3 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 25px;
        color: #1e1e2c;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .recommended-section h3 i {
        color: #667eea;
    }

    .recommended-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
    }

    .recommended-card {
        background: #fff;
        border-radius: 15px;
        padding: 25px 20px;
        text-align: center;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .recommended-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(102,126,234,0.15);
    }

    .recommended-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, #667eea20, #764ba220);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
    }

    .recommended-icon i {
        font-size: 35px;
        color: #667eea;
    }

    .recommended-card h4 {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 10px;
        color: #1e1e2c;
    }

    .recommended-price {
        font-size: 20px;
        font-weight: 700;
        color: #27ae60;
        margin-bottom: 15px;
    }

    .btn-add {
        padding: 10px 20px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border: none;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        width: 100%;
    }

    .btn-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102,126,234,0.3);
    }

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1024px) {
        .cart-grid {
            grid-template-columns: 1fr;
        }
        
        .recommended-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .cart-hero h1 {
            font-size: 36px;
        }
        
        .cart-item {
            grid-template-columns: 1fr;
            gap: 15px;
            text-align: center;
        }
        
        .item-image {
            margin: 0 auto;
        }
        
        .item-quantity {
            justify-content: center;
        }
        
        .item-total {
            text-align: center;
        }
        
        .coupon-form {
            flex-direction: column;
        }
        
        .recommended-grid {
            grid-template-columns: 1fr;
        }
        
        .cart-header {
            flex-direction: column;
            gap: 15px;
            text-align: center;
        }
    }

    @media (max-width: 480px) {
        .cart-hero h1 {
            font-size: 28px;
        }
        
        .cart-actions {
            width: 100%;
            justify-content: center;
        }
        
        .btn-clear {
            width: 100%;
            text-align: center;
        }
    }
</style>

<!-- Cart Hero Section -->
<section class="cart-hero">
    <div class="container">
        <h1 data-aos="fade-up">Your Shopping Cart</h1>
        <p data-aos="fade-up" data-aos-delay="100">
            <?php echo $total_items; ?> item<?php echo $total_items != 1 ? 's' : ''; ?> in your cart
        </p>
    </div>
</section>

<!-- Cart Section -->
<section class="cart-section">
    <div class="container">
        <!-- Alert Messages -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success" id="sessionAlert">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error" id="sessionAlert">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($cart_items)): ?>
        <div class="cart-grid">
            <!-- Cart Items -->
            <div class="cart-items-container" data-aos="fade-right">
                <div class="cart-header">
                    <h2>
                        <i class="fas fa-shopping-cart"></i>
                        Cart Items (<?php echo $total_items; ?>)
                    </h2>
                    <div class="cart-actions">
                        <a href="?clear=1" class="btn-clear" onclick="return confirm('Are you sure you want to clear your cart?')">
                            <i class="fas fa-trash"></i> Clear Cart
                        </a>
                    </div>
                </div>
                
                <form method="POST" action="" id="cartForm">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="item-image">
                            <i class="<?php echo getServiceIcon($item['category_name']); ?>"></i>
                        </div>
                        
                        <div class="item-details">
                            <h3><?php echo htmlspecialchars($item['service_name']); ?></h3>
                            <div class="item-category">
                                <i class="<?php echo $item['category_icon']; ?>"></i>
                                <?php echo $item['category_name']; ?>
                            </div>
                            <div class="item-meta">
                                <i class="fas fa-user-tie"></i> <?php echo $item['available_providers']; ?> available
                            </div>
                        </div>
                        
                        <div class="item-price">
                            ₹<?php echo number_format($item['price'], 0); ?>
                            <small>each</small>
                        </div>
                        
                        <div class="item-quantity">
                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                   class="quantity-input" value="<?php echo $item['quantity']; ?>" 
                                   min="0" max="10" readonly>
                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        
                        <div class="item-total">
                            ₹<?php echo number_format($item['total'], 0); ?>
                        </div>
                        
                        <a href="?remove=<?php echo $item['id']; ?>" class="item-remove" onclick="return confirm('Remove this item from cart?')">
                            <i class="fas fa-times"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                    
                    <input type="hidden" name="update_cart" value="1">
                </form>
            </div>
            
            <!-- Cart Summary -->
            <div class="cart-summary" data-aos="fade-left">
                <div class="summary-header">
                    <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                </div>
                
                <div class="summary-row">
                    <span>Subtotal (<?php echo $total_items; ?> items)</span>
                    <span class="summary-value">₹<?php echo number_format($subtotal, 0); ?></span>
                </div>
                
                <?php if ($coupon_applied): ?>
                <div class="summary-row">
                    <span>Discount (<?php echo $discount_percentage ? $discount_percentage.'%' : 'Fixed'; ?>)</span>
                    <span class="summary-value discount-value">-₹<?php echo number_format($discount, 0); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="summary-row">
                    <span>Taxable Amount</span>
                    <span class="summary-value">₹<?php echo number_format($taxable_amount, 0); ?></span>
                </div>
                
                <div class="summary-row">
                    <span>GST (<?php echo $gst_rate; ?>%)</span>
                    <span class="summary-value">₹<?php echo number_format($gst, 0); ?></span>
                </div>
                
                <div class="summary-row grand-total">
                    <span>Total Amount</span>
                    <span class="summary-value">₹<?php echo number_format($total, 0); ?></span>
                </div>
                
                <!-- Coupon Section -->
                <div class="coupon-section">
                    <?php if ($coupon_applied): ?>
                    <div class="applied-coupon">
                        <span>
                            <i class="fas fa-tag"></i> 
                            <?php echo $_SESSION['coupon']['code']; ?> applied
                        </span>
                        <a href="?remove_coupon=1"><i class="fas fa-times"></i></a>
                    </div>
                    <?php else: ?>
                    <form method="POST" action="" class="coupon-form">
                        <input type="text" name="coupon_code" class="coupon-input" 
                               placeholder="Enter coupon code" required>
                        <button type="submit" name="apply_coupon" class="btn-apply">
                            Apply
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                
                <!-- Checkout Button -->
                <?php if (isLoggedIn()): ?>
                <a href="checkout.php" class="btn-checkout">
                    <i class="fas fa-lock"></i> Proceed to Checkout
                </a>
                <?php else: ?>
                <a href="login.php?redirect=cart.php" class="btn-checkout">
                    <i class="fas fa-sign-in-alt"></i> Login to Checkout
                </a>
                <?php endif; ?>
                
                <p style="text-align: center; margin-top: 15px; font-size: 12px; color: #718096;">
                    <i class="fas fa-shield-alt"></i> Secure checkout • 100% safe & secure
                </p>
            </div>
        </div>
        
        <!-- Recommended Services -->
        <?php if (!empty($recommended_services)): ?>
        <div class="recommended-section" data-aos="fade-up">
            <h3><i class="fas fa-thumbs-up"></i> You might also like</h3>
            <div class="recommended-grid">
                <?php foreach ($recommended_services as $service): ?>
                <div class="recommended-card">
                    <div class="recommended-icon">
                        <i class="<?php echo getServiceIcon($service['category_name']); ?>"></i>
                    </div>
                    <h4><?php echo htmlspecialchars($service['service_name']); ?></h4>
                    <div class="recommended-price">
                        ₹<?php echo number_format($service['price'], 0); ?>
                    </div>
                    <button onclick="addToCart(<?php echo $service['id']; ?>, '<?php echo addslashes($service['service_name']); ?>', <?php echo $service['price']; ?>)" 
                            class="btn-add">
                        <i class="fas fa-plus"></i> Add to Cart
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- Empty Cart -->
        <div class="empty-cart" data-aos="fade-up">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your cart is empty</h3>
            <p>Looks like you haven't added any services to your cart yet.</p>
            <a href="services.php" class="btn-shop">
                <i class="fas fa-arrow-left"></i> Browse Services
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
    // Update quantity function
    function updateQuantity(itemId, change) {
        const input = document.querySelector(`input[name="quantity[${itemId}]"]`);
        if (!input) return;
        
        let newValue = parseInt(input.value) + change;
        
        if (newValue >= 0 && newValue <= 10) {
            input.value = newValue;
            
            // Auto-submit form after quantity change
            if (newValue === 0) {
                if (confirm('Remove this item from cart?')) {
                    document.getElementById('cartForm').submit();
                } else {
                    input.value = parseInt(input.value) - change;
                }
            } else {
                document.getElementById('cartForm').submit();
            }
        }
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alert = document.getElementById('sessionAlert');
        if (alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }
    }, 5000);

    // Add to cart function
    function addToCart(serviceId, serviceName, price) {
        // Show loading (if function exists)
        if (typeof showLoading === 'function') showLoading();
        
        fetch('ajax/add-to-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                service_id: serviceId,
                name: serviceName,
                price: price,
                quantity: 1
            })
        })
        .then(response => response.json())
        .then(data => {
            if (typeof hideLoading === 'function') hideLoading();
            
            if (data.success) {
                if (typeof updateCartCount === 'function') {
                    updateCartCount(data.cart_count);
                }
                if (typeof showToast === 'function') {
                    showToast(serviceName + ' added to cart!', 'success');
                } else {
                    alert(serviceName + ' added to cart!');
                }
                
                // Reload page to show updated cart
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Failed to add to cart', 'error');
                } else {
                    alert(data.message || 'Failed to add to cart');
                }
            }
        })
        .catch(error => {
            if (typeof hideLoading === 'function') hideLoading();
            if (typeof showToast === 'function') {
                showToast('Network error. Please try again.', 'error');
            } else {
                alert('Network error. Please try again.');
            }
            console.error('Error:', error);
        });
    }

    // Prevent form submission on enter key in quantity inputs
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });
    });
</script>

<?php
// Create coupons table if it doesn't exist
$create_coupons = "CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_order_amount DECIMAL(10,2) DEFAULT 0,
    max_discount_amount DECIMAL(10,2) NULL,
    usage_limit INT DEFAULT 1,
    used_count INT DEFAULT 0,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_status_dates (status, start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

mysqli_query($conn, $create_coupons);

// Insert sample coupons if none exist
$check_coupons = mysqli_query($conn, "SELECT COUNT(*) as count FROM coupons");
if ($check_coupons) {
    $coupon_count = mysqli_fetch_assoc($check_coupons)['count'];
    
    if ($coupon_count == 0) {
        $insert_coupons = "INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount_amount, start_date, end_date) VALUES
                          ('WELCOME10', 'percentage', 10, 500, 200, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY)),
                          ('SAVE20', 'percentage', 20, 1000, 500, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY)),
                          ('FIRST50', 'fixed', 50, 300, NULL, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY)),
                          ('SPECIAL100', 'fixed', 100, 1000, NULL, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY))";
        mysqli_query($conn, $insert_coupons);
    }
}

require_once 'includes/footer.php'; 
?>