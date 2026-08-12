<?php
$page_title = 'Our Services - Professional Home Services';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Get category filter
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search_term = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'popular';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 10000;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Fetch all categories for filter
$categories_query = "SELECT c.*, COUNT(s.id) as service_count 
                     FROM categories c 
                     LEFT JOIN services s ON c.id = s.category_id 
                     GROUP BY c.id 
                     ORDER BY c.category_name";
$categories_result = mysqli_query($conn, $categories_query);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Build services query with filters
$query = "SELECT s.*, c.category_name, c.category_icon,
                 COUNT(DISTINCT p.id) as provider_count,
                 COALESCE(AVG(r.rating), 0) as avg_rating,
                 COUNT(DISTINCT r.id) as review_count
          FROM services s
          JOIN categories c ON s.category_id = c.id
          LEFT JOIN providers p ON s.id = p.service_id
          LEFT JOIN reviews r ON s.id = r.service_id
          WHERE 1=1";

$count_query = "SELECT COUNT(DISTINCT s.id) as total 
                FROM services s 
                JOIN categories c ON s.category_id = c.id 
                WHERE 1=1";

$params = [];
$types = "";

if ($category_id > 0) {
    $query .= " AND s.category_id = ?";
    $count_query .= " AND s.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

if (!empty($search_term)) {
    $query .= " AND (s.service_name LIKE ? OR s.description LIKE ? OR c.category_name LIKE ?)";
    $count_query .= " AND (s.service_name LIKE ? OR s.description LIKE ? OR c.category_name LIKE ?)";
    $search_param = "%$search_term%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($min_price > 0) {
    $query .= " AND s.price >= ?";
    $count_query .= " AND s.price >= ?";
    $params[] = $min_price;
    $types .= "d";
}

if ($max_price < 10000) {
    $query .= " AND s.price <= ?";
    $count_query .= " AND s.price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

$query .= " GROUP BY s.id";

// Apply sorting
switch ($sort_by) {
    case 'price_low':
        $query .= " ORDER BY s.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY s.price DESC";
        break;
    case 'rating':
        $query .= " ORDER BY avg_rating DESC, review_count DESC";
        break;
    case 'newest':
        $query .= " ORDER BY s.id DESC";
        break;
    default: // popular
        $query .= " ORDER BY provider_count DESC, review_count DESC";
        break;
}

// Add pagination
$query .= " LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

// Get total count for pagination
if (!empty($params) && count($params) > 2) {
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($types, 0, -2);
    
    $stmt = mysqli_prepare($conn, $count_query);
    if (!empty($count_params)) {
        mysqli_stmt_bind_param($stmt, $count_types, ...$count_params);
    }
    mysqli_stmt_execute($stmt);
    $count_result = mysqli_stmt_get_result($stmt);
    $total_row = mysqli_fetch_assoc($count_result);
    $total_services = $total_row['total'];
} else {
    $total_result = mysqli_query($conn, $count_query);
    $total_row = mysqli_fetch_assoc($total_result);
    $total_services = $total_row['total'];
}

// Execute main query
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $query);
}

$services = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Calculate total pages
$total_pages = ceil($total_services / $per_page);

// Get price range for filter
$price_range_query = "SELECT MIN(price) as min_price, MAX(price) as max_price FROM services";
$price_range_result = mysqli_query($conn, $price_range_query);
$price_range = mysqli_fetch_assoc($price_range_result);
?>

<style>
    /* ===== PAGE HEADER ===== */
    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 60px 0;
        color: #fff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: rgba(255,255,255,0.1);
        transform: rotate(45deg);
        animation: shine 10s infinite linear;
    }

    @keyframes shine {
        from { transform: rotate(45deg) translateX(-100%); }
        to { transform: rotate(45deg) translateX(100%); }
    }

    .page-header h1 {
        font-size: 48px;
        font-weight: 800;
        margin-bottom: 15px;
        position: relative;
        z-index: 1;
    }

    .page-header p {
        font-size: 18px;
        max-width: 600px;
        margin: 0 auto;
        opacity: 0.95;
        position: relative;
        z-index: 1;
    }

    /* ===== FILTER SECTION ===== */
    .filter-section {
        background: #fff;
        padding: 20px 0;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        position: sticky;
        top: 70px;
        z-index: 99;
    }

    .filter-container {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: center;
        justify-content: space-between;
    }

    .filter-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .filter-tab {
        padding: 6px 15px;
        background: #f8f9fa;
        border-radius: 50px;
        color: #1e1e2c;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s;
        border: 1px solid #e9ecef;
        white-space: nowrap;
    }

    .filter-tab:hover,
    .filter-tab.active {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border-color: transparent;
    }

    .filter-tab i {
        margin-right: 5px;
        font-size: 12px;
    }

    .sort-select {
        padding: 6px 15px;
        border: 2px solid #e9ecef;
        border-radius: 50px;
        font-size: 13px;
        outline: none;
        cursor: pointer;
        background: #fff;
        min-width: 160px;
    }

    .mobile-filter-btn {
        display: none;
        padding: 8px 20px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border: none;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        align-items: center;
        gap: 5px;
    }

    /* ===== SERVICES GRID - FIXED 2-COLUMN ON MOBILE ===== */
    .services-section {
        padding: 40px 0 60px;
    }

    .services-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }

    /* Desktop */
    @media (min-width: 1200px) {
        .services-grid {
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }
    }

    /* Tablet */
    @media (max-width: 991px) {
        .services-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
    }

    /* Mobile - FIXED: 2 columns exactly */
    @media (max-width: 767px) {
        .services-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 12px;
        }
    }

    /* Small Mobile */
    @media (max-width: 480px) {
        .services-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 10px;
        }
    }

    /* Service Card - FIXED height issues */
    .service-card {
        background: #fff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
        display: flex;
        flex-direction: column;
        height: 100%;
        max-height: 380px;
    }

    .service-image {
        height: 140px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }

    .service-image i {
        font-size: 50px;
        color: rgba(255,255,255,0.3);
        transition: all 0.3s;
    }

    .service-category {
        position: absolute;
        top: 10px;
        left: 10px;
        background: rgba(255,255,255,0.2);
        backdrop-filter: blur(5px);
        color: #fff;
        padding: 4px 10px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 600;
        z-index: 1;
    }

    .service-rating {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(0,0,0,0.5);
        backdrop-filter: blur(5px);
        color: #fff;
        padding: 4px 10px;
        border-radius: 30px;
        font-size: 11px;
        z-index: 1;
    }

    .service-rating i {
        font-size: 10px;
        color: #ffd700;
        margin-right: 3px;
    }

    .service-content {
        padding: 15px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .service-content h3 {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 5px;
        color: #1e1e2c;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .service-content p {
        color: #6c757d;
        font-size: 12px;
        margin-bottom: 8px;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 32px;
    }

    .service-meta {
        display: flex;
        gap: 10px;
        margin-bottom: 8px;
        color: #6c757d;
        font-size: 11px;
        flex-wrap: wrap;
    }

    .service-meta i {
        color: #667eea;
        margin-right: 3px;
        font-size: 10px;
    }

    .service-price {
        font-size: 18px;
        font-weight: 700;
        color: #27ae60;
        margin-bottom: 10px;
    }

    .service-price small {
        font-size: 11px;
        color: #6c757d;
        font-weight: normal;
    }

    .service-actions {
        display: flex;
        gap: 8px;
        margin-top: auto;
    }

    .btn-book {
        flex: 1;
        padding: 8px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        text-decoration: none;
        border-radius: 30px;
        text-align: center;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
    }

    .btn-details {
        padding: 8px 12px;
        background: #f8f9fa;
        color: #1e1e2c;
        text-decoration: none;
        border-radius: 30px;
        transition: all 0.3s;
        border: 1px solid #e9ecef;
        font-size: 12px;
    }

    /* Mobile card adjustments */
    @media (max-width: 767px) {
        .service-card {
            max-height: 350px;
        }
        
        .service-image {
            height: 120px;
        }
        
        .service-image i {
            font-size: 40px;
        }
        
        .service-content {
            padding: 12px;
        }
        
        .service-content h3 {
            font-size: 14px;
        }
        
        .service-content p {
            font-size: 11px;
            -webkit-line-clamp: 2;
            min-height: 28px;
        }
        
        .service-meta {
            font-size: 10px;
            gap: 8px;
        }
        
        .service-price {
            font-size: 16px;
            margin-bottom: 8px;
        }
        
        .btn-book, .btn-details {
            padding: 6px;
            font-size: 11px;
        }
    }

    @media (max-width: 480px) {
        .service-card {
            max-height: 330px;
        }
        
        .service-image {
            height: 100px;
        }
        
        .service-image i {
            font-size: 30px;
        }
        
        .service-category, .service-rating {
            font-size: 9px;
            padding: 3px 8px;
        }
        
        .service-content {
            padding: 10px;
        }
        
        .service-content h3 {
            font-size: 13px;
        }
        
        .service-content p {
            font-size: 10px;
            min-height: 26px;
        }
        
        .service-meta {
            font-size: 9px;
        }
        
        .service-price {
            font-size: 14px;
        }
        
        .service-actions {
            gap: 5px;
        }
        
        .btn-book, .btn-details {
            padding: 5px;
            font-size: 10px;
        }
    }

    /* ===== MOBILE FILTER MODAL ===== */
    .mobile-filter-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 9999;
        backdrop-filter: blur(5px);
    }

    .mobile-filter-modal.active {
        display: block;
    }

    .mobile-filter-content {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        background: #fff;
        border-radius: 30px 30px 0 0;
        padding: 25px 20px;
        animation: slideUp 0.3s ease;
        max-height: 80vh;
        overflow-y: auto;
    }

    @keyframes slideUp {
        from { transform: translateY(100%); }
        to { transform: translateY(0); }
    }

    /* ===== PAGINATION ===== */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 8px;
        margin-top: 40px;
        flex-wrap: wrap;
    }

    .page-link {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 40px;
        height: 40px;
        padding: 0 10px;
        background: #fff;
        border-radius: 10px;
        color: #1e1e2c;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s;
        border: 1px solid #e9ecef;
        font-size: 14px;
    }

    .page-link:hover,
    .page-link.active {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border-color: transparent;
    }

    /* ===== NO RESULTS ===== */
    .no-results {
        text-align: center;
        padding: 60px 20px;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }

    .no-results i {
        font-size: 60px;
        color: #e9ecef;
        margin-bottom: 15px;
    }

    .no-results h3 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .no-results p {
        color: #6c757d;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .no-results .btn {
        display: inline-block;
        padding: 10px 30px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        text-decoration: none;
        border-radius: 50px;
        font-weight: 600;
        font-size: 14px;
    }

    /* ===== RESPONSIVE FILTER BAR ===== */
    @media (max-width: 767px) {
        .filter-tabs {
            display: none;
        }
        
        .mobile-filter-btn {
            display: flex;
        }
        
        .filter-container {
            justify-content: flex-end;
        }
        
        .sort-select {
            min-width: 140px;
            font-size: 12px;
        }
    }

    @media (max-width: 480px) {
        .filter-container {
            gap: 10px;
        }
        
        .sort-select {
            min-width: 120px;
            padding: 6px 10px;
        }
        
        .mobile-filter-btn {
            padding: 6px 15px;
            font-size: 12px;
        }
    }

    /* ===== BREADCRUMB ===== */
    .breadcrumb {
        background: transparent;
        padding: 15px 0;
        margin: 0;
        font-size: 14px;
    }

    .breadcrumb a {
        color: #667eea;
        text-decoration: none;
    }

    /* ===== ACTIVE FILTERS ===== */
    .active-filters {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 15px;
    }

    .filter-tag {
        padding: 4px 12px;
        background: #f8f9fa;
        border-radius: 50px;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid #e9ecef;
    }

    .filter-tag i {
        cursor: pointer;
        font-size: 11px;
    }

    .clear-all {
        color: #667eea;
        text-decoration: none;
        font-size: 12px;
        font-weight: 500;
    }
</style>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1 data-aos="fade-up">Our Services</h1>
        <p data-aos="fade-up" data-aos-delay="100">
            Choose from <?php echo $total_services; ?>+ professional home services
        </p>
    </div>
</section>

<!-- Breadcrumb -->
<div class="container">
    <nav aria-label="breadcrumb" class="breadcrumb" data-aos="fade-up">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item active">Services</li>
        </ol>
    </nav>
</div>

<!-- Filter Section -->
<section class="filter-section" id="filterSection">
    <div class="container">
        <div class="filter-container">
            <div class="filter-tabs">
                <a href="services.php" class="filter-tab <?php echo $category_id == 0 ? 'active' : ''; ?>">
                    <i class="fas fa-th-large"></i> All
                </a>
                <?php foreach (array_slice($categories, 0, 4) as $cat): ?>
                <a href="?category=<?php echo $cat['id']; ?>" class="filter-tab <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                    <i class="<?php echo $cat['category_icon']; ?>"></i> <?php echo $cat['category_name']; ?>
                </a>
                <?php endforeach; ?>
            </div>
            
            <div class="d-flex gap-2">
                <select class="sort-select" onchange="changeSort(this.value)">
                    <option value="popular" <?php echo $sort_by == 'popular' ? 'selected' : ''; ?>>Popular</option>
                    <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>Top Rated</option>
                    <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low</option>
                    <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High</option>
                    <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest</option>
                </select>
                
                <button class="mobile-filter-btn" onclick="openMobileFilter()">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </div>
        
        <!-- Active Filters -->
        <?php if ($category_id > 0 || !empty($search_term) || $min_price > 0 || $max_price < 10000): ?>
        <div class="active-filters">
            <?php if ($category_id > 0): 
                $cat_name = '';
                foreach ($categories as $cat) {
                    if ($cat['id'] == $category_id) {
                        $cat_name = $cat['category_name'];
                        break;
                    }
                }
            ?>
            <span class="filter-tag">
                <i class="fas fa-tag"></i> <?php echo $cat_name; ?>
                <a href="?<?php echo http_build_query(array_filter([
                    'search' => $search_term,
                    'sort' => $sort_by,
                    'min_price' => $min_price,
                    'max_price' => $max_price
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if (!empty($search_term)): ?>
            <span class="filter-tag">
                <i class="fas fa-search"></i> "<?php echo htmlspecialchars(substr($search_term, 0, 15)) . (strlen($search_term) > 15 ? '...' : ''); ?>"
                <a href="?<?php echo http_build_query(array_filter([
                    'category' => $category_id,
                    'sort' => $sort_by,
                    'min_price' => $min_price,
                    'max_price' => $max_price
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if ($min_price > 0 || $max_price < 10000): ?>
            <span class="filter-tag">
                <i class="fas fa-rupee-sign"></i> ₹<?php echo number_format($min_price); ?>-₹<?php echo number_format($max_price); ?>
                <a href="?<?php echo http_build_query(array_filter([
                    'category' => $category_id,
                    'search' => $search_term,
                    'sort' => $sort_by
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <a href="services.php" class="clear-all">Clear All</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Main Content -->
<section class="services-section">
    <div class="container">
        <?php if (count($services) > 0): ?>
        <div class="services-grid">
            <?php foreach ($services as $index => $service): ?>
            <div class="service-card" data-aos="fade-up" data-aos-delay="<?php echo ($index % 8) * 50; ?>">
                <div class="service-image">
                    <i class="<?php echo getServiceIcon($service['category_name']); ?>"></i>
                    <span class="service-category"><?php echo htmlspecialchars($service['category_name']); ?></span>
                    <span class="service-rating">
                        <i class="fas fa-star"></i> 
                        <?php echo number_format($service['avg_rating'], 1); ?>
                    </span>
                </div>
                
                <div class="service-content">
                    <h3><?php echo htmlspecialchars($service['service_name']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($service['description'], 0, 60)) . '...'; ?></p>
                    
                    <div class="service-meta">
                        <span><i class="fas fa-user-tie"></i> <?php echo $service['provider_count']; ?> pros</span>
                        <span><i class="fas fa-clock"></i> 60 min</span>
                    </div>
                    
                    <div class="service-price">
                        ₹<?php echo number_format($service['price'], 0); ?>
                        <small>+ GST</small>
                    </div>
                    
                    <div class="service-actions">
                        <?php if (isLoggedIn()): ?>
                        <button onclick="addToCart(<?php echo $service['id']; ?>, '<?php echo addslashes($service['service_name']); ?>', <?php echo $service['price']; ?>)" 
                                class="btn-book">
                            Book
                        </button>
                        <?php else: ?>
                        <a href="login.php" class="btn-book">
                            Login
                        </a>
                        <?php endif; ?>
                        <a href="service-details.php?id=<?php echo $service['id']; ?>" class="btn-details">
                            <i class="fas fa-info-circle"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <ul class="pagination">
            <?php if ($page > 1): ?>
            <li><a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>"><i class="fas fa-chevron-left"></i></a></li>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
            <li><a class="page-link <?php echo $i == $page ? 'active' : ''; ?>" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a></li>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <li><a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>"><i class="fas fa-chevron-right"></i></a></li>
            <?php endif; ?>
        </ul>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- No Results -->
        <div class="no-results" data-aos="fade-up">
            <i class="fas fa-search"></i>
            <h3>No Services Found</h3>
            <p>We couldn't find any services matching your criteria.</p>
            <a href="services.php" class="btn">View All Services</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Mobile Filter Modal -->
<div class="mobile-filter-modal" id="mobileFilterModal">
    <div class="mobile-filter-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 style="font-size: 20px; font-weight: 700;">Filter Services</h3>
            <button class="btn btn-light" onclick="closeMobileFilter()" style="width: 40px; height: 40px; border-radius: 50%;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="mb-4">
            <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 15px;">Categories</h4>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <a href="services.php" class="filter-tab <?php echo $category_id == 0 ? 'active' : ''; ?>" style="margin: 0; padding: 8px 15px;">
                    <i class="fas fa-th-large"></i> All
                </a>
                <?php foreach ($categories as $cat): ?>
                <a href="?category=<?php echo $cat['id']; ?>" class="filter-tab <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>" style="margin: 0; padding: 8px 15px;">
                    <i class="<?php echo $cat['category_icon']; ?>"></i> <?php echo $cat['category_name']; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="mb-4">
            <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 15px;">Price Range (₹)</h4>
            <form id="mobilePriceFilter" method="GET">
                <?php if ($category_id > 0): ?>
                <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                <?php endif; ?>
                <?php if (!empty($search_term)): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                <?php endif; ?>
                <?php if ($sort_by != 'popular'): ?>
                <input type="hidden" name="sort" value="<?php echo $sort_by; ?>">
                <?php endif; ?>
                
                <div class="d-flex gap-2 mb-3">
                    <input type="number" name="min_price" class="form-control" 
                           placeholder="Min" value="<?php echo $min_price ?: ''; ?>" min="0" style="flex:1;">
                    <input type="number" name="max_price" class="form-control" 
                           placeholder="Max" value="<?php echo $max_price < 10000 ? $max_price : ''; ?>" min="0" style="flex:1;">
                </div>
                
                <button type="submit" class="btn btn-primary w-100" style="padding: 12px;">
                    Apply Filters
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Change sort option
    function changeSort(value) {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', value);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    // Mobile filter modal
    function openMobileFilter() {
        document.getElementById('mobileFilterModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileFilter() {
        document.getElementById('mobileFilterModal').classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    // Close modal on outside click
    document.getElementById('mobileFilterModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeMobileFilter();
        }
    });

    // Price range validation
    document.getElementById('mobilePriceFilter')?.addEventListener('submit', function(e) {
        const min = parseFloat(this.min_price.value) || 0;
        const max = parseFloat(this.max_price.value) || 10000;
        
        if (min > max && max > 0) {
            e.preventDefault();
            alert('Minimum price cannot be greater than maximum price');
        }
    });

    // Sticky filter on scroll
    window.addEventListener('scroll', function() {
        const filterSection = document.getElementById('filterSection');
        if (window.scrollY > 100) {
            filterSection.classList.add('scrolled');
        } else {
            filterSection.classList.remove('scrolled');
        }
    });

    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
        // Close mobile filter on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeMobileFilter();
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>