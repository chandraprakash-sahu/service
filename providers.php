<?php
$page_title = 'Our Professionals - Expert Service Providers';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Get filter parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$service_id = isset($_GET['service']) ? (int)$_GET['service'] : 0;
$search_term = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'rating';
$min_rating = isset($_GET['min_rating']) ? (float)$_GET['min_rating'] : 0;
$availability = isset($_GET['available']) ? (int)$_GET['available'] : 0;
$verified = isset($_GET['verified']) ? (int)$_GET['verified'] : 0;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Check which columns exist in providers table
$columns_check = mysqli_query($conn, "SHOW COLUMNS FROM providers");
$existing_columns = [];
if ($columns_check) {
    while ($column = mysqli_fetch_assoc($columns_check)) {
        $existing_columns[] = $column['Field'];
    }
}

// Fetch all categories with provider counts
$categories_query = "SELECT c.*, 
                     (SELECT COUNT(DISTINCT p.id) 
                      FROM providers p 
                      JOIN services s ON p.service_id = s.id 
                      WHERE s.category_id = c.id) as provider_count 
                     FROM categories c 
                     ORDER BY c.category_name";
$categories_result = mysqli_query($conn, $categories_query);
$categories = [];
if ($categories_result) {
    $categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
}

// Fetch services for filter (if category selected)
$services_list = [];
if ($category_id > 0) {
    $services_query = "SELECT s.*, c.category_name,
                       (SELECT COUNT(DISTINCT p.id) 
                        FROM providers p 
                        WHERE p.service_id = s.id) as provider_count
                       FROM services s
                       JOIN categories c ON s.category_id = c.id
                       WHERE s.category_id = ?
                       GROUP BY s.id 
                       ORDER BY s.service_name";
    $stmt = mysqli_prepare($conn, $services_query);
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $services_result = mysqli_stmt_get_result($stmt);
    $services_list = mysqli_fetch_all($services_result, MYSQLI_ASSOC);
}

// Build providers query with filters
$query = "SELECT p.*, 
                 s.service_name, 
                 s.id as service_id,
                 c.category_name,
                 c.category_icon,
                 (SELECT COUNT(DISTINCT b.id) FROM bookings b WHERE b.provider_id = p.id) as total_bookings,
                 (SELECT COUNT(DISTINCT b.id) FROM bookings b WHERE b.provider_id = p.id AND b.status = 'completed') as completed_bookings
          FROM providers p
          JOIN services s ON p.service_id = s.id
          JOIN categories c ON s.category_id = c.id";

$count_query = "SELECT COUNT(DISTINCT p.id) as total 
                FROM providers p
                JOIN services s ON p.service_id = s.id
                JOIN categories c ON s.category_id = c.id";

$where_conditions = [];
$params = [];
$types = "";

// Apply filters
if ($category_id > 0) {
    $where_conditions[] = "c.id = ?";
    $params[] = $category_id;
    $types .= "i";
}

if ($service_id > 0) {
    $where_conditions[] = "p.service_id = ?";
    $params[] = $service_id;
    $types .= "i";
}

if (!empty($search_term)) {
    $where_conditions[] = "(p.name LIKE ? OR s.service_name LIKE ? OR c.category_name LIKE ?)";
    $search_param = "%$search_term%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($min_rating > 0) {
    $where_conditions[] = "p.rating >= ?";
    $params[] = $min_rating;
    $types .= "d";
}

if ($availability == 1 && in_array('is_available', $existing_columns)) {
    $where_conditions[] = "p.is_available = 1";
}

if ($verified == 1 && in_array('verified', $existing_columns)) {
    $where_conditions[] = "p.verified = 1";
}

// Add where conditions to queries
if (!empty($where_conditions)) {
    $where_clause = " WHERE " . implode(" AND ", $where_conditions);
    $query .= $where_clause;
    $count_query .= $where_clause;
}

// Apply sorting
switch ($sort_by) {
    case 'experience':
        if (in_array('experience', $existing_columns)) {
            $query .= " ORDER BY p.experience DESC";
        } else {
            $query .= " ORDER BY p.rating DESC";
        }
        break;
    case 'bookings':
        $query .= " ORDER BY completed_bookings DESC, total_bookings DESC";
        break;
    case 'name':
        $query .= " ORDER BY p.name ASC";
        break;
    default: // rating
        $query .= " ORDER BY p.rating DESC, completed_bookings DESC";
        break;
}

// Add pagination
$query .= " LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

// Get total count for pagination
$total_providers = 0;
if (!empty($where_conditions)) {
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($types, 0, -2);
    
    if (!empty($count_params)) {
        $stmt = mysqli_prepare($conn, $count_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $count_types, ...$count_params);
            mysqli_stmt_execute($stmt);
            $count_result = mysqli_stmt_get_result($stmt);
            $total_row = mysqli_fetch_assoc($count_result);
            $total_providers = $total_row['total'];
            mysqli_stmt_close($stmt);
        }
    }
} else {
    $total_result = mysqli_query($conn, $count_query);
    if ($total_result) {
        $total_row = mysqli_fetch_assoc($total_result);
        $total_providers = $total_row['total'];
    }
}

// Execute main query
$providers = [];
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $providers = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
    }
} else {
    $result = mysqli_query($conn, $query);
    if ($result) {
        $providers = mysqli_fetch_all($result, MYSQLI_ASSOC);
    }
}

// Calculate total pages
$total_pages = $total_providers > 0 ? ceil($total_providers / $per_page) : 1;

// Get min and max rating for filter
$rating_range = [1, 2, 3, 4, 5];
?>

<style>
    /* ===== PAGE HEADER ===== */
    .page-header {
        background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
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
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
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
        min-width: 140px;
    }

    .mobile-filter-btn {
        display: none;
        padding: 8px 20px;
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
        color: #fff;
        border: none;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        align-items: center;
        gap: 5px;
    }

    /* ===== PROVIDERS GRID - RESPONSIVE ===== */
    .providers-section {
        padding: 40px 0 60px;
    }

    .providers-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 25px;
    }

    /* Desktop */
    @media (min-width: 1200px) {
        .providers-grid {
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }
    }

    /* Tablet */
    @media (max-width: 991px) {
        .providers-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
    }

    /* Mobile */
    @media (max-width: 767px) {
        .providers-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 12px;
        }
    }

    /* Small Mobile */
    @media (max-width: 480px) {
        .providers-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 10px;
        }
    }

    /* Provider Card */
    .provider-card {
        background: #fff;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
        display: flex;
        flex-direction: column;
        height: 100%;
        position: relative;
    }

    .provider-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(155,89,182,0.15);
    }

    .provider-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        z-index: 2;
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .badge-verified {
        background: #27ae60;
        color: #fff;
        padding: 4px 10px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .badge-available {
        background: #3498db;
        color: #fff;
        padding: 4px 10px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .provider-image {
        height: 200px;
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .provider-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s;
    }

    .provider-card:hover .provider-image img {
        transform: scale(1.1);
    }

    .provider-image i {
        font-size: 80px;
        color: rgba(255,255,255,0.3);
    }

    .provider-initials {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 60px;
        font-weight: 700;
        color: rgba(255,255,255,0.8);
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
    }

    .provider-content {
        padding: 20px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .provider-content h3 {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 5px;
        color: #1e1e2c;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .provider-service {
        color: #9b59b6;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 10px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .provider-rating {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }

    .stars {
        color: #ffd700;
        font-size: 14px;
    }

    .stars i {
        margin-right: 2px;
    }

    .rating-value {
        font-weight: 600;
        color: #1e1e2c;
        font-size: 14px;
    }

    .rating-count {
        color: #6c757d;
        font-size: 12px;
    }

    .provider-meta {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
        color: #6c757d;
        font-size: 13px;
        flex-wrap: wrap;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .meta-item i {
        color: #9b59b6;
        font-size: 14px;
    }

    .provider-actions {
        display: flex;
        gap: 10px;
        margin-top: auto;
    }

    .btn-view {
        flex: 1;
        padding: 10px;
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
        color: #fff;
        text-decoration: none;
        border-radius: 50px;
        text-align: center;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
    }

    .btn-view:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(155,89,182,0.3);
    }

    .btn-contact {
        padding: 10px 15px;
        background: #f8f9fa;
        color: #1e1e2c;
        text-decoration: none;
        border-radius: 50px;
        transition: all 0.3s;
        border: 1px solid #e9ecef;
        font-size: 14px;
    }

    .btn-contact:hover {
        background: #e9ecef;
    }

    /* Mobile card adjustments */
    @media (max-width: 767px) {
        .provider-image {
            height: 150px;
        }
        
        .provider-initials {
            font-size: 40px;
        }
        
        .provider-content {
            padding: 15px;
        }
        
        .provider-content h3 {
            font-size: 16px;
        }
        
        .provider-service {
            font-size: 12px;
        }
        
        .stars {
            font-size: 12px;
        }
        
        .rating-value {
            font-size: 12px;
        }
        
        .provider-meta {
            font-size: 11px;
            gap: 10px;
        }
        
        .btn-view, .btn-contact {
            padding: 8px;
            font-size: 12px;
        }
    }

    @media (max-width: 480px) {
        .provider-image {
            height: 120px;
        }
        
        .provider-initials {
            font-size: 30px;
        }
        
        .provider-content {
            padding: 12px;
        }
        
        .provider-content h3 {
            font-size: 14px;
        }
        
        .provider-service {
            font-size: 11px;
        }
        
        .provider-rating {
            margin-bottom: 8px;
        }
        
        .stars {
            font-size: 10px;
        }
        
        .provider-meta {
            font-size: 10px;
            gap: 8px;
            margin-bottom: 10px;
        }
        
        .provider-actions {
            flex-direction: column;
            gap: 5px;
        }
    }

    /* ===== FILTER SIDEBAR ===== */
    .filter-sidebar {
        background: #fff;
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        position: sticky;
        top: 140px;
    }

    .filter-sidebar h3 {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f0f0f0;
    }

    .filter-group {
        margin-bottom: 25px;
    }

    .filter-group h4 {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 15px;
        color: #1e1e2c;
    }

    .filter-option {
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .filter-option input[type="radio"],
    .filter-option input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
    }

    .filter-option label {
        font-size: 14px;
        color: #1e1e2c;
        cursor: pointer;
        flex: 1;
        display: flex;
        justify-content: space-between;
    }

    .filter-option .count {
        color: #6c757d;
        font-size: 12px;
    }

    .rating-filter {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .rating-option {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        padding: 5px 10px;
        border-radius: 8px;
        transition: all 0.3s;
        text-decoration: none;
        color: inherit;
    }

    .rating-option:hover {
        background: #f8f9fa;
    }

    .rating-option.active {
        background: rgba(155,89,182,0.1);
        border: 1px solid #9b59b6;
    }

    .rating-stars {
        color: #ffd700;
        font-size: 14px;
    }

    .apply-filters-btn {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .apply-filters-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(155,89,182,0.3);
    }

    .clear-filters {
        display: block;
        text-align: center;
        margin-top: 15px;
        color: #9b59b6;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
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
        max-height: 85vh;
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
        margin-top: 50px;
        flex-wrap: wrap;
    }

    .page-link {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 40px;
        height: 40px;
        padding: 0 12px;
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
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
        color: #fff;
        border-color: transparent;
    }

    /* ===== NO RESULTS ===== */
    .no-results {
        text-align: center;
        padding: 80px 20px;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }

    .no-results i {
        font-size: 80px;
        color: #e9ecef;
        margin-bottom: 20px;
    }

    .no-results h3 {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .no-results p {
        color: #6c757d;
        margin-bottom: 25px;
        font-size: 16px;
    }

    .no-results .btn {
        display: inline-block;
        padding: 12px 35px;
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
        color: #fff;
        text-decoration: none;
        border-radius: 50px;
        font-weight: 600;
        font-size: 14px;
    }

    /* ===== RESPONSIVE FILTER BAR ===== */
    @media (max-width: 991px) {
        .filter-sidebar {
            display: none;
        }
        
        .mobile-filter-btn {
            display: flex;
        }
    }

    @media (max-width: 767px) {
        .filter-container {
            justify-content: flex-end;
        }
        
        .filter-tabs {
            display: none;
        }
        
        .sort-select {
            min-width: 120px;
        }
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

    .filter-tag i:hover {
        color: #dc3545;
    }

    .clear-all {
        color: #9b59b6;
        text-decoration: none;
        font-size: 12px;
        font-weight: 500;
    }
</style>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1 data-aos="fade-up">Our Professionals</h1>
        <p data-aos="fade-up" data-aos-delay="100">
            Meet our verified and trusted service experts (<?php echo $total_providers; ?>+ professionals)
        </p>
    </div>
</section>

<!-- Breadcrumb -->
<div class="container">
    <nav aria-label="breadcrumb" class="my-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item active">Professionals</li>
        </ol>
    </nav>
</div>

<!-- Filter Section -->
<section class="filter-section" id="filterSection">
    <div class="container">
        <div class="filter-container">
            <div class="filter-tabs">
                <a href="providers.php" class="filter-tab <?php echo $category_id == 0 ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> All Pros
                </a>
                <?php 
                $display_categories = array_slice($categories, 0, 4);
                foreach ($display_categories as $cat): 
                ?>
                <a href="?category=<?php echo $cat['id']; ?>" class="filter-tab <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                    <i class="<?php echo $cat['category_icon']; ?>"></i> <?php echo $cat['category_name']; ?>
                </a>
                <?php endforeach; ?>
            </div>
            
            <div class="d-flex gap-2">
                <select class="sort-select" onchange="changeSort(this.value)">
                    <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>Top Rated</option>
                    <option value="experience" <?php echo $sort_by == 'experience' ? 'selected' : ''; ?>>Most Experienced</option>
                    <option value="bookings" <?php echo $sort_by == 'bookings' ? 'selected' : ''; ?>>Most Booked</option>
                    <option value="name" <?php echo $sort_by == 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                </select>
                
                <button class="mobile-filter-btn" onclick="openMobileFilter()">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </div>
        
        <!-- Active Filters -->
        <?php if ($category_id > 0 || $service_id > 0 || !empty($search_term) || $min_rating > 0 || $availability == 1 || $verified == 1): ?>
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
                <i class="fas fa-folder"></i> <?php echo $cat_name; ?>
                <a href="?<?php echo http_build_query(array_filter([
                    'service' => $service_id,
                    'search' => $search_term,
                    'sort' => $sort_by,
                    'min_rating' => $min_rating,
                    'available' => $availability,
                    'verified' => $verified
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if ($service_id > 0): 
                $srv_name = '';
                foreach ($services_list as $srv) {
                    if ($srv['id'] == $service_id) {
                        $srv_name = $srv['service_name'];
                        break;
                    }
                }
            ?>
            <span class="filter-tag">
                <i class="fas fa-cog"></i> <?php echo $srv_name; ?>
                <a href="?<?php echo http_build_query(array_filter([
                    'category' => $category_id,
                    'search' => $search_term,
                    'sort' => $sort_by,
                    'min_rating' => $min_rating,
                    'available' => $availability,
                    'verified' => $verified
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if (!empty($search_term)): ?>
            <span class="filter-tag">
                <i class="fas fa-search"></i> "<?php echo htmlspecialchars(substr($search_term, 0, 20)) . (strlen($search_term) > 20 ? '...' : ''); ?>"
                <a href="?<?php echo http_build_query(array_filter([
                    'category' => $category_id,
                    'service' => $service_id,
                    'sort' => $sort_by,
                    'min_rating' => $min_rating,
                    'available' => $availability,
                    'verified' => $verified
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if ($min_rating > 0): ?>
            <span class="filter-tag">
                <i class="fas fa-star"></i> <?php echo $min_rating; ?>+ Stars
                <a href="?<?php echo http_build_query(array_filter([
                    'category' => $category_id,
                    'service' => $service_id,
                    'search' => $search_term,
                    'sort' => $sort_by,
                    'available' => $availability,
                    'verified' => $verified
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if ($availability == 1): ?>
            <span class="filter-tag">
                <i class="fas fa-check-circle"></i> Available Now
                <a href="?<?php echo http_build_query(array_filter([
                    'category' => $category_id,
                    'service' => $service_id,
                    'search' => $search_term,
                    'sort' => $sort_by,
                    'min_rating' => $min_rating,
                    'verified' => $verified
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if ($verified == 1): ?>
            <span class="filter-tag">
                <i class="fas fa-check-circle"></i> Verified Only
                <a href="?<?php echo http_build_query(array_filter([
                    'category' => $category_id,
                    'service' => $service_id,
                    'search' => $search_term,
                    'sort' => $sort_by,
                    'min_rating' => $min_rating,
                    'available' => $availability
                ])); ?>"><i class="fas fa-times"></i></a>
            </span>
            <?php endif; ?>
            
            <a href="providers.php" class="clear-all">Clear All</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Main Content -->
<section class="providers-section">
    <div class="container">
        <div class="row">
            <!-- Sidebar Filters (Desktop) -->
            <div class="col-lg-3 d-none d-lg-block">
                <div class="filter-sidebar" data-aos="fade-right">
                    <h3><i class="fas fa-filter"></i> Filter Professionals</h3>
                    
                    <!-- Search -->
                    <div class="filter-group">
                        <h4>Search</h4>
                        <form method="GET" id="searchForm">
                            <?php if ($category_id > 0): ?>
                            <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                            <?php endif; ?>
                            <?php if ($service_id > 0): ?>
                            <input type="hidden" name="service" value="<?php echo $service_id; ?>">
                            <?php endif; ?>
                            <?php if ($sort_by != 'rating'): ?>
                            <input type="hidden" name="sort" value="<?php echo $sort_by; ?>">
                            <?php endif; ?>
                            <?php if ($min_rating > 0): ?>
                            <input type="hidden" name="min_rating" value="<?php echo $min_rating; ?>">
                            <?php endif; ?>
                            <?php if ($availability == 1): ?>
                            <input type="hidden" name="available" value="1">
                            <?php endif; ?>
                            <?php if ($verified == 1): ?>
                            <input type="hidden" name="verified" value="1">
                            <?php endif; ?>
                            
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Search by name or service" 
                                       value="<?php echo htmlspecialchars($search_term); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Categories -->
                    <div class="filter-group">
                        <h4>Categories</h4>
                        <div class="filter-options">
                            <div class="filter-option">
                                <input type="radio" name="cat_radio" id="cat_all" 
                                       <?php echo $category_id == 0 ? 'checked' : ''; ?>
                                       onchange="window.location.href='providers.php?<?php echo http_build_query(array_filter([
                                           'service' => $service_id,
                                           'search' => $search_term,
                                           'sort' => $sort_by,
                                           'min_rating' => $min_rating,
                                           'available' => $availability,
                                           'verified' => $verified
                                       ])); ?>'">
                                <label for="cat_all">All Categories</label>
                            </div>
                            <?php foreach ($categories as $cat): ?>
                            <div class="filter-option">
                                <input type="radio" name="cat_radio" id="cat_<?php echo $cat['id']; ?>"
                                       value="<?php echo $cat['id']; ?>"
                                       <?php echo $category_id == $cat['id'] ? 'checked' : ''; ?>
                                       onchange="window.location.href='?<?php echo http_build_query(array_filter([
                                           'category' => $cat['id'],
                                           'service' => $service_id,
                                           'search' => $search_term,
                                           'sort' => $sort_by,
                                           'min_rating' => $min_rating,
                                           'available' => $availability,
                                           'verified' => $verified
                                       ])); ?>'">
                                <label for="cat_<?php echo $cat['id']; ?>">
                                    <?php echo $cat['category_name']; ?>
                                    <span class="count">(<?php echo $cat['provider_count']; ?>)</span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Services (if category selected) -->
                    <?php if ($category_id > 0 && !empty($services_list)): ?>
                    <div class="filter-group">
                        <h4>Specific Services</h4>
                        <div class="filter-options">
                            <div class="filter-option">
                                <input type="radio" name="service_radio" id="service_all" 
                                       <?php echo $service_id == 0 ? 'checked' : ''; ?>
                                       onchange="window.location.href='?<?php echo http_build_query(array_filter([
                                           'category' => $category_id,
                                           'search' => $search_term,
                                           'sort' => $sort_by,
                                           'min_rating' => $min_rating,
                                           'available' => $availability,
                                           'verified' => $verified
                                       ])); ?>'">
                                <label for="service_all">All Services in Category</label>
                            </div>
                            <?php foreach ($services_list as $srv): ?>
                            <div class="filter-option">
                                <input type="radio" name="service_radio" id="service_<?php echo $srv['id']; ?>"
                                       value="<?php echo $srv['id']; ?>"
                                       <?php echo $service_id == $srv['id'] ? 'checked' : ''; ?>
                                       onchange="window.location.href='?<?php echo http_build_query(array_filter([
                                           'category' => $category_id,
                                           'service' => $srv['id'],
                                           'search' => $search_term,
                                           'sort' => $sort_by,
                                           'min_rating' => $min_rating,
                                           'available' => $availability,
                                           'verified' => $verified
                                       ])); ?>'">
                                <label for="service_<?php echo $srv['id']; ?>">
                                    <?php echo $srv['service_name']; ?>
                                    <span class="count">(<?php echo $srv['provider_count']; ?>)</span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Rating Filter -->
                    <div class="filter-group">
                        <h4>Minimum Rating</h4>
                        <div class="rating-filter">
                            <?php foreach ($rating_range as $rating): ?>
                            <a href="?<?php echo http_build_query(array_filter([
                                'category' => $category_id,
                                'service' => $service_id,
                                'search' => $search_term,
                                'sort' => $sort_by,
                                'min_rating' => $rating,
                                'available' => $availability,
                                'verified' => $verified
                            ])); ?>" class="rating-option <?php echo $min_rating == $rating ? 'active' : ''; ?>">
                                <div class="rating-stars">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i <= $rating ? '' : '-o'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span>& Up</span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Additional Filters -->
                    <div class="filter-group">
                        <h4>Additional Filters</h4>
                        <?php if (in_array('is_available', $existing_columns)): ?>
                        <div class="filter-option">
                            <input type="checkbox" id="available_filter" 
                                   <?php echo $availability == 1 ? 'checked' : ''; ?>
                                   onchange="window.location.href='?<?php echo http_build_query(array_filter([
                                       'category' => $category_id,
                                       'service' => $service_id,
                                       'search' => $search_term,
                                       'sort' => $sort_by,
                                       'min_rating' => $min_rating,
                                       'available' => this.checked ? 1 : 0,
                                       'verified' => $verified
                                   ])); ?>'">
                            <label for="available_filter">Available Now</label>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('verified', $existing_columns)): ?>
                        <div class="filter-option">
                            <input type="checkbox" id="verified_filter" 
                                   <?php echo $verified == 1 ? 'checked' : ''; ?>
                                   onchange="window.location.href='?<?php echo http_build_query(array_filter([
                                       'category' => $category_id,
                                       'service' => $service_id,
                                       'search' => $search_term,
                                       'sort' => $sort_by,
                                       'min_rating' => $min_rating,
                                       'available' => $availability,
                                       'verified' => this.checked ? 1 : 0
                                   ])); ?>'">
                            <label for="verified_filter">Verified Only</label>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <a href="providers.php" class="clear-filters">Clear All Filters</a>
                </div>
            </div>
            
            <!-- Providers Grid -->
            <div class="col-lg-9">
                <?php if (count($providers) > 0): ?>
                <div class="providers-grid">
                    <?php foreach ($providers as $index => $provider): ?>
                    <div class="provider-card" data-aos="fade-up" data-aos-delay="<?php echo ($index % 8) * 50; ?>">
                        <!-- Badges -->
                        <div class="provider-badge">
                            <?php if (in_array('verified', $existing_columns) && isset($provider['verified']) && $provider['verified'] == 1): ?>
                            <span class="badge-verified">
                                <i class="fas fa-check-circle"></i> Verified
                            </span>
                            <?php endif; ?>
                            
                            <?php if (in_array('is_available', $existing_columns) && isset($provider['is_available']) && $provider['is_available'] == 1): ?>
                            <span class="badge-available">
                                <i class="fas fa-clock"></i> Available
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Provider Image/Initials -->
                        <div class="provider-image">
                            <?php if (!empty($provider['image'])): ?>
                            <img src="assets/images/providers/<?php echo $provider['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($provider['name']); ?>"
                                 loading="lazy"
                                 onerror="this.style.display='none'; this.parentNode.innerHTML += '<div class=\'provider-initials\'>'+'<?php echo strtoupper(substr($provider['name'], 0, 1)); ?>'+'</div>';">
                            <?php else: ?>
                            <div class="provider-initials">
                                <?php echo strtoupper(substr($provider['name'], 0, 1)); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Provider Info -->
                        <div class="provider-content">
                            <h3><?php echo htmlspecialchars($provider['name']); ?></h3>
                            <p class="provider-service">
                                <i class="<?php echo $provider['category_icon']; ?>"></i>
                                <?php echo htmlspecialchars($provider['service_name']); ?>
                            </p>
                            
                            <!-- Rating -->
                            <div class="provider-rating">
                                <div class="stars">
                                    <?php 
                                    $rating = isset($provider['rating']) ? $provider['rating'] : 0;
                                    for($i = 1; $i <= 5; $i++) {
                                        if($i <= $rating) {
                                            echo '<i class="fas fa-star"></i>';
                                        } elseif($i - 0.5 <= $rating) {
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    ?>
                                </div>
                                <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
                                <span class="rating-count">(<?php echo $provider['completed_bookings']; ?> jobs)</span>
                            </div>
                            
                            <!-- Meta Info -->
                            <div class="provider-meta">
                                <?php if (in_array('experience', $existing_columns) && !empty($provider['experience'])): ?>
                                <span class="meta-item">
                                    <i class="fas fa-briefcase"></i>
                                    <?php echo $provider['experience']; ?>
                                </span>
                                <?php endif; ?>
                                <span class="meta-item">
                                    <i class="fas fa-calendar-check"></i>
                                    <?php echo $provider['completed_bookings']; ?> jobs
                                </span>
                            </div>
                            
                            <!-- Actions -->
                            <div class="provider-actions">
                                <a href="provider-details.php?id=<?php echo $provider['id']; ?>" class="btn-view">
                                    <i class="fas fa-user"></i> View Profile
                                </a>
                                <a href="book-service.php?provider=<?php echo $provider['id']; ?>" class="btn-contact">
                                    <i class="fas fa-calendar-plus"></i>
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
                    <li>
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    for ($i = $start; $i <= $end; $i++): 
                    ?>
                    <li>
                        <a class="page-link <?php echo $i == $page ? 'active' : ''; ?>" 
                           href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li>
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <?php endif; ?>
                
                <?php else: ?>
                <!-- No Results -->
                <div class="no-results" data-aos="fade-up">
                    <i class="fas fa-user-tie"></i>
                    <h3>No Professionals Found</h3>
                    <p>We couldn't find any professionals matching your criteria. Try adjusting your filters.</p>
                    <a href="providers.php" class="btn">View All Professionals</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Mobile Filter Modal -->
<div class="mobile-filter-modal" id="mobileFilterModal">
    <div class="mobile-filter-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 style="font-size: 20px; font-weight: 700;">Filter Professionals</h3>
            <button class="btn btn-light" onclick="closeMobileFilter()" style="width: 40px; height: 40px; border-radius: 50%;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="GET" id="mobileFilterForm">
            <!-- Search -->
            <div class="mb-4">
                <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 12px;">Search</h4>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by name or service" 
                           value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
            </div>
            
            <!-- Categories -->
            <div class="mb-4">
                <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 12px;">Categories</h4>
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <a href="providers.php" class="filter-tab <?php echo $category_id == 0 ? 'active' : ''; ?>" style="margin: 0;">
                        <i class="fas fa-users"></i> All
                    </a>
                    <?php foreach ($categories as $cat): ?>
                    <a href="?category=<?php echo $cat['id']; ?>" class="filter-tab <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>" style="margin: 0;">
                        <i class="<?php echo $cat['category_icon']; ?>"></i> <?php echo $cat['category_name']; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Rating Filter -->
            <div class="mb-4">
                <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 12px;">Minimum Rating</h4>
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <?php foreach ($rating_range as $rating): ?>
                    <a href="?<?php echo http_build_query(array_filter([
                        'category' => $category_id,
                        'service' => $service_id,
                        'search' => $search_term,
                        'sort' => $sort_by,
                        'min_rating' => $rating,
                        'available' => $availability,
                        'verified' => $verified
                    ])); ?>" class="filter-tab <?php echo $min_rating == $rating ? 'active' : ''; ?>" style="margin: 0;">
                        <?php echo $rating; ?>+ <i class="fas fa-star"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Additional Filters -->
            <div class="mb-4">
                <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 12px;">Additional Filters</h4>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <?php if (in_array('is_available', $existing_columns)): ?>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" name="available" value="1" <?php echo $availability == 1 ? 'checked' : ''; ?>>
                        Available Now
                    </label>
                    <?php endif; ?>
                    
                    <?php if (in_array('verified', $existing_columns)): ?>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" name="verified" value="1" <?php echo $verified == 1 ? 'checked' : ''; ?>>
                        Verified Only
                    </label>
                    <?php endif; ?>
                </div>
            </div>
            
            <input type="hidden" name="sort" value="<?php echo $sort_by; ?>">
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1" style="padding: 12px;">
                    Apply Filters
                </button>
                <a href="providers.php" class="btn btn-light" style="padding: 12px 20px;">Clear</a>
            </div>
        </form>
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

    // Sticky filter on scroll
    window.addEventListener('scroll', function() {
        const filterSection = document.getElementById('filterSection');
        if (window.scrollY > 100) {
            filterSection.classList.add('scrolled');
        } else {
            filterSection.classList.remove('scrolled');
        }
    });

    // Handle checkbox filters
    document.getElementById('available_filter')?.addEventListener('change', function() {
        const url = new URL(window.location.href);
        if (this.checked) {
            url.searchParams.set('available', '1');
        } else {
            url.searchParams.delete('available');
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    });

    document.getElementById('verified_filter')?.addEventListener('change', function() {
        const url = new URL(window.location.href);
        if (this.checked) {
            url.searchParams.set('verified', '1');
        } else {
            url.searchParams.delete('verified');
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    });

    // Handle mobile form submission
    document.getElementById('mobileFilterForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const params = new URLSearchParams();
        
        for (let [key, value] of formData.entries()) {
            if (value) {
                params.append(key, value);
            }
        }
        
        window.location.href = 'providers.php?' + params.toString();
    });

    // Close modal on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMobileFilter();
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>