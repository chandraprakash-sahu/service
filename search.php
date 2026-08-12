<?php
$page_title = 'Search Results - Find Services & Professionals';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Get and validate search query
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_query_encoded = urlencode($search_query);
$search_query_display = htmlspecialchars($search_query);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Initialize variables
$services = [];
$providers = [];
$total_services = 0;
$total_providers = 0;
$related_categories = [];

if (!empty($search_query)) {
    // Prepare search term for SQL (with wildcards for partial matching)
    $search_term = "%$search_query%";
    
    // Get total services count
    $count_query = "SELECT COUNT(DISTINCT s.id) as total 
                    FROM services s
                    LEFT JOIN categories c ON s.category_id = c.id
                    WHERE s.service_name LIKE ? 
                       OR s.description LIKE ? 
                       OR c.category_name LIKE ?";
    
    $stmt = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
    mysqli_stmt_execute($stmt);
    $count_result = mysqli_stmt_get_result($stmt);
    $total_services = mysqli_fetch_assoc($count_result)['total'];
    
    // Get paginated services with details
    $services_query = "SELECT s.*, 
                              c.category_name, 
                              c.category_icon,
                              COUNT(DISTINCT p.id) as provider_count,
                              COALESCE(AVG(r.rating), 0) as avg_rating,
                              COUNT(DISTINCT r.id) as review_count
                       FROM services s
                       JOIN categories c ON s.category_id = c.id
                       LEFT JOIN providers p ON s.id = p.service_id
                       LEFT JOIN reviews r ON s.id = r.service_id
                       WHERE s.service_name LIKE ? 
                          OR s.description LIKE ? 
                          OR c.category_name LIKE ?
                       GROUP BY s.id
                       ORDER BY 
                          CASE 
                              WHEN s.service_name LIKE ? THEN 1
                              WHEN c.category_name LIKE ? THEN 2
                              ELSE 3
                          END,
                          s.service_name
                       LIMIT ? OFFSET ?";
    
    $stmt = mysqli_prepare($conn, $services_query);
    $service_term = "%$search_query%";
    mysqli_stmt_bind_param($stmt, "sssssii", 
        $service_term, $service_term, $service_term, 
        $service_term, $service_term, 
        $per_page, $offset
    );
    mysqli_stmt_execute($stmt);
    $services_result = mysqli_stmt_get_result($stmt);
    $services = mysqli_fetch_all($services_result, MYSQLI_ASSOC);
    
    // Get providers (limited to 6)
    $providers_query = "SELECT p.*, 
                               s.service_name, 
                               c.category_name, 
                               c.category_icon,
                               COUNT(DISTINCT b.id) as total_bookings
                        FROM providers p
                        JOIN services s ON p.service_id = s.id
                        JOIN categories c ON s.category_id = c.id
                        LEFT JOIN bookings b ON p.id = b.provider_id
                        WHERE p.name LIKE ? 
                           OR s.service_name LIKE ? 
                           OR c.category_name LIKE ?
                        GROUP BY p.id
                        ORDER BY p.rating DESC
                        LIMIT 6";
    
    $stmt = mysqli_prepare($conn, $providers_query);
    mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
    mysqli_stmt_execute($stmt);
    $providers_result = mysqli_stmt_get_result($stmt);
    $providers = mysqli_fetch_all($providers_result, MYSQLI_ASSOC);
    $total_providers = count($providers);
    
    // Get related categories for suggestions
    $categories_query = "SELECT DISTINCT c.id, c.category_name, c.category_icon,
                                COUNT(s.id) as service_count
                         FROM categories c
                         JOIN services s ON c.id = s.category_id
                         WHERE c.category_name LIKE ?
                            OR s.service_name LIKE ?
                            OR s.description LIKE ?
                         GROUP BY c.id
                         LIMIT 5";
    
    $stmt = mysqli_prepare($conn, $categories_query);
    mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
    mysqli_stmt_execute($stmt);
    $categories_result = mysqli_stmt_get_result($stmt);
    $related_categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
    
    // Save search to session for recent searches
    if (!empty($search_query) && strlen($search_query) > 2) {
        if (!isset($_SESSION['recent_searches'])) {
            $_SESSION['recent_searches'] = [];
        }
        // Add to beginning, remove if exists, keep last 5
        $recent = $_SESSION['recent_searches'];
        if (($key = array_search($search_query, $recent)) !== false) {
            unset($recent[$key]);
        }
        array_unshift($recent, $search_query);
        $_SESSION['recent_searches'] = array_slice($recent, 0, 5);
    }
}

// Calculate total pages
$total_pages = ceil($total_services / $per_page);
?>

<style>
/* ===== SEARCH PAGE STYLES ===== */
.search-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 0;
    color: #fff;
    text-align: center;
    margin-bottom: 30px;
}

.search-header h1 {
    font-size: 36px;
    font-weight: 700;
    margin-bottom: 10px;
}

.search-header .search-query {
    font-size: 18px;
    opacity: 0.95;
}

.search-header .search-query strong {
    background: rgba(255,255,255,0.2);
    padding: 5px 15px;
    border-radius: 50px;
    display: inline-block;
    margin-top: 10px;
}

/* Search Info Bar */
.search-info-bar {
    background: #fff;
    padding: 20px 0;
    border-bottom: 1px solid #e9ecef;
    margin-bottom: 30px;
}

.search-info-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.search-stats {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.stat-badge {
    padding: 8px 20px;
    background: #f8f9fa;
    border-radius: 50px;
    font-size: 14px;
    color: #718096;
}

.stat-badge strong {
    color: #667eea;
    margin-right: 5px;
    font-size: 16px;
}

.search-filters {
    display: flex;
    gap: 15px;
    align-items: center;
}

.sort-select {
    padding: 8px 20px;
    border: 2px solid #e9ecef;
    border-radius: 50px;
    font-size: 14px;
    outline: none;
    cursor: pointer;
    background: #fff;
    min-width: 160px;
}

/* Tabs */
.search-tabs {
    display: flex;
    gap: 30px;
    margin-bottom: 30px;
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 10px;
}

.tab-btn {
    background: none;
    border: none;
    font-size: 18px;
    font-weight: 600;
    color: #718096;
    cursor: pointer;
    padding: 5px 0;
    position: relative;
    transition: all 0.3s;
}

.tab-btn:hover {
    color: #667eea;
}

.tab-btn.active {
    color: #667eea;
}

.tab-btn.active::after {
    content: '';
    position: absolute;
    bottom: -12px;
    left: 0;
    width: 100%;
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 3px 3px 0 0;
}

.tab-btn span {
    background: #e9ecef;
    padding: 2px 8px;
    border-radius: 30px;
    font-size: 12px;
    margin-left: 8px;
    color: #1e1e2c;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

/* Services Grid */
.services-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 40px;
}

.service-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: all 0.3s;
    border: 1px solid rgba(0,0,0,0.05);
}

.service-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(102,126,234,0.15);
}

.service-image {
    height: 160px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.service-image i {
    font-size: 50px;
    color: rgba(255,255,255,0.3);
    transition: all 0.3s;
}

.service-card:hover .service-image i {
    transform: scale(1.2);
    color: rgba(255,255,255,0.5);
}

.service-category {
    position: absolute;
    top: 15px;
    left: 15px;
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(5px);
    padding: 5px 12px;
    border-radius: 30px;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
}

.service-rating {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
    padding: 5px 12px;
    border-radius: 30px;
    color: #fff;
    font-size: 12px;
}

.service-rating i {
    font-size: 10px;
    color: #ffd700;
    margin-right: 3px;
}

.service-content {
    padding: 20px;
}

.service-content h3 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #1e1e2c;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.service-content p {
    color: #718096;
    font-size: 14px;
    margin-bottom: 15px;
    line-height: 1.6;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.service-meta {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
    color: #718096;
    font-size: 13px;
}

.service-price {
    font-size: 22px;
    font-weight: 700;
    color: #27ae60;
    margin-bottom: 15px;
}

.btn-view {
    display: inline-block;
    padding: 12px 20px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s;
    width: 100%;
    text-align: center;
    border: none;
    cursor: pointer;
}

.btn-view:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102,126,234,0.4);
}

/* Providers Grid */
.providers-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 40px;
}

.provider-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: all 0.3s;
    border: 1px solid rgba(0,0,0,0.05);
    text-align: center;
}

.provider-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(102,126,234,0.15);
}

.provider-image {
    height: 150px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
}

.provider-image i {
    font-size: 60px;
    color: rgba(255,255,255,0.3);
}

.provider-content {
    padding: 20px;
}

.provider-content h3 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 5px;
    color: #1e1e2c;
}

.provider-service {
    color: #667eea;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 10px;
}

.provider-rating {
    color: #ffd700;
    margin-bottom: 10px;
}

.provider-rating span {
    color: #718096;
    margin-left: 5px;
    font-size: 13px;
}

.provider-bookings {
    color: #718096;
    font-size: 13px;
    margin-bottom: 15px;
}

/* No Results */
.no-results-container {
    max-width: 600px;
    margin: 40px auto;
    text-align: center;
    padding: 50px 30px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

.no-results-icon {
    font-size: 80px;
    color: #e9ecef;
    margin-bottom: 20px;
}

.no-results-title {
    font-size: 28px;
    font-weight: 700;
    color: #1e1e2c;
    margin-bottom: 10px;
}

.no-results-text {
    color: #718096;
    margin-bottom: 25px;
    font-size: 16px;
}

.suggestions-box {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 15px;
    text-align: left;
    margin-top: 20px;
}

.suggestions-box h4 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    color: #1e1e2c;
}

.suggestions-list {
    list-style: none;
    padding: 0;
}

.suggestions-list li {
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #718096;
}

.suggestions-list li i {
    color: #27ae60;
    font-size: 14px;
}

.category-suggestions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.category-suggestion {
    padding: 8px 20px;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 50px;
    color: #667eea;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
}

.category-suggestion:hover {
    background: #667eea;
    color: #fff;
    border-color: #667eea;
}

/* Pagination */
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
    padding: 0 12px;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    color: #1e1e2c;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s;
}

.page-link:hover,
.page-link.active {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    border-color: transparent;
}

/* Recent Searches */
.recent-searches {
    margin-top: 40px;
    padding: 20px;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

.recent-searches h4 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    color: #1e1e2c;
    display: flex;
    align-items: center;
    gap: 8px;
}

.recent-searches h4 i {
    color: #667eea;
}

.recent-tags {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.recent-tag {
    padding: 8px 20px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 50px;
    color: #718096;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
}

.recent-tag:hover {
    background: #667eea;
    color: #fff;
    border-color: #667eea;
}

.recent-tag i {
    margin-right: 5px;
    font-size: 12px;
}

/* Responsive */
@media (max-width: 992px) {
    .services-grid,
    .providers-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .search-info-container {
        flex-direction: column;
        text-align: center;
    }
}

@media (max-width: 768px) {
    .search-header h1 {
        font-size: 28px;
    }
    
    .services-grid,
    .providers-grid {
        grid-template-columns: 1fr;
    }
    
    .search-tabs {
        gap: 15px;
    }
    
    .tab-btn {
        font-size: 16px;
    }
    
    .stat-badge {
        padding: 6px 15px;
        font-size: 13px;
    }
    
    .search-filters {
        flex-direction: column;
        width: 100%;
    }
    
    .sort-select {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .search-header {
        padding: 30px 0;
    }
    
    .search-header h1 {
        font-size: 24px;
    }
    
    .search-stats {
        justify-content: center;
    }
    
    .tab-btn span {
        display: none;
    }
    
    .pagination {
        gap: 5px;
    }
    
    .page-link {
        min-width: 35px;
        height: 35px;
        font-size: 13px;
    }
}
</style>

<!-- Search Header -->
<section class="search-header">
    <div class="container">
        <h1>Search Results</h1>
        <?php if (!empty($search_query)): ?>
        <div class="search-query">
            Showing results for <strong>"<?php echo $search_query_display; ?>"</strong>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($search_query)): ?>
<!-- Search Info Bar -->
<section class="search-info-bar">
    <div class="container">
        <div class="search-info-container">
            <div class="search-stats">
                <div class="stat-badge">
                    <strong><?php echo $total_services; ?></strong> Services
                </div>
                <div class="stat-badge">
                    <strong><?php echo $total_providers; ?></strong> Professionals
                </div>
                <?php if ($total_pages > 0): ?>
                <div class="stat-badge">
                    <strong><?php echo $total_pages; ?></strong> Pages
                </div>
                <?php endif; ?>
            </div>
            
            <div class="search-filters">
                <select class="sort-select" onchange="changeSort(this.value)">
                    <option value="relevance" <?php echo !isset($_GET['sort']) || $_GET['sort'] == 'relevance' ? 'selected' : ''; ?>>Sort by: Relevance</option>
                    <option value="price_low" <?php echo isset($_GET['sort']) && $_GET['sort'] == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo isset($_GET['sort']) && $_GET['sort'] == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="rating" <?php echo isset($_GET['sort']) && $_GET['sort'] == 'rating' ? 'selected' : ''; ?>>Top Rated</option>
                </select>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="py-4">
    <div class="container">
        <?php if (empty($search_query)): ?>
            <!-- Empty Search -->
            <div class="no-results-container">
                <div class="no-results-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h2 class="no-results-title">Enter a search term</h2>
                <p class="no-results-text">Please enter a keyword to search for services or professionals.</p>
                
                <!-- Popular Suggestions -->
                <div class="suggestions-box">
                    <h4>Popular searches:</h4>
                    <div class="category-suggestions">
                        <a href="?q=plumbing" class="category-suggestion"><i class="fas fa-wrench"></i> Plumbing</a>
                        <a href="?q=electrician" class="category-suggestion"><i class="fas fa-bolt"></i> Electrician</a>
                        <a href="?q=cleaning" class="category-suggestion"><i class="fas fa-broom"></i> Cleaning</a>
                        <a href="?q=ac+repair" class="category-suggestion"><i class="fas fa-snowflake"></i> AC Repair</a>
                        <a href="?q=mechanic" class="category-suggestion"><i class="fas fa-car"></i> Mechanic</a>
                        <a href="?q=salon" class="category-suggestion"><i class="fas fa-cut"></i> Salon</a>
                        <a href="?q=painting" class="category-suggestion"><i class="fas fa-paint-brush"></i> Painting</a>
                    </div>
                </div>
                
                <!-- Recent Searches -->
                <?php if (!empty($_SESSION['recent_searches'])): ?>
                <div class="recent-searches">
                    <h4><i class="fas fa-history"></i> Your Recent Searches</h4>
                    <div class="recent-tags">
                        <?php foreach ($_SESSION['recent_searches'] as $recent): ?>
                        <a href="?q=<?php echo urlencode($recent); ?>" class="recent-tag">
                            <i class="fas fa-search"></i> <?php echo htmlspecialchars($recent); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
        <?php elseif ($total_services == 0 && $total_providers == 0): ?>
            <!-- No Results Found -->
            <div class="no-results-container">
                <div class="no-results-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <h2 class="no-results-title">No results found</h2>
                <p class="no-results-text">We couldn't find any matches for "<?php echo $search_query_display; ?>"</p>
                
                <div class="suggestions-box">
                    <h4>Suggestions:</h4>
                    <ul class="suggestions-list">
                        <li><i class="fas fa-check-circle"></i> Check your spelling</li>
                        <li><i class="fas fa-check-circle"></i> Try more general keywords</li>
                        <li><i class="fas fa-check-circle"></i> Try different keywords</li>
                        <li><i class="fas fa-check-circle"></i> Browse categories instead</li>
                    </ul>
                    
                    <?php if (!empty($related_categories)): ?>
                    <h4 style="margin-top: 20px;">Related Categories:</h4>
                    <div class="category-suggestions">
                        <?php foreach ($related_categories as $cat): ?>
                        <a href="?q=<?php echo urlencode($cat['category_name']); ?>" class="category-suggestion">
                            <i class="<?php echo $cat['category_icon']; ?>"></i> <?php echo $cat['category_name']; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <a href="services.php" class="btn-view" style="display: inline-block; width: auto; padding: 12px 30px; margin-top: 20px;">
                    Browse All Services
                </a>
            </div>
            
        <?php else: ?>
            <!-- Search Tabs -->
            <div class="search-tabs">
                <button class="tab-btn active" onclick="showTab('services')">
                    Services <span><?php echo $total_services; ?></span>
                </button>
                <?php if (!empty($providers)): ?>
                <button class="tab-btn" onclick="showTab('providers')">
                    Professionals <span><?php echo count($providers); ?></span>
                </button>
                <?php endif; ?>
            </div>

            <!-- Services Tab -->
            <div id="services-tab" class="tab-content active">
                <?php if (!empty($services)): ?>
                <div class="services-grid">
                    <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <div class="service-image">
                            <i class="<?php echo getServiceIcon($service['category_name']); ?>"></i>
                            <span class="service-category"><?php echo htmlspecialchars($service['category_name']); ?></span>
                            <?php if ($service['review_count'] > 0): ?>
                            <span class="service-rating">
                                <i class="fas fa-star"></i> <?php echo number_format($service['avg_rating'], 1); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <div class="service-content">
                            <h3><?php echo htmlspecialchars($service['service_name']); ?></h3>
                            <p><?php echo substr(htmlspecialchars($service['description']), 0, 80); ?>...</p>
                            <div class="service-meta">
                                <span><i class="fas fa-user-tie"></i> <?php echo $service['provider_count']; ?> providers</span>
                            </div>
                            <div class="service-price">
                                ₹<?php echo number_format($service['price'], 0); ?>
                            </div>
                            <a href="service-details.php?id=<?php echo $service['id']; ?>" class="btn-view">
                                View Details
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                    <li>
                        <a class="page-link" href="?q=<?php echo $search_query_encoded; ?>&page=<?php echo $page-1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'] : ''; ?>">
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
                           href="?q=<?php echo $search_query_encoded; ?>&page=<?php echo $i; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'] : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li>
                        <a class="page-link" href="?q=<?php echo $search_query_encoded; ?>&page=<?php echo $page+1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'] : ''; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Providers Tab -->
            <?php if (!empty($providers)): ?>
            <div id="providers-tab" class="tab-content">
                <div class="providers-grid">
                    <?php foreach ($providers as $provider): ?>
                    <div class="provider-card">
                        <div class="provider-image">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="provider-content">
                            <h3><?php echo htmlspecialchars($provider['name']); ?></h3>
                            <div class="provider-service">
                                <i class="<?php echo $provider['category_icon']; ?>"></i>
                                <?php echo htmlspecialchars($provider['service_name']); ?>
                            </div>
                            <div class="provider-rating">
                                <?php 
                                $rating = $provider['rating'];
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
                                <span>(<?php echo number_format($rating, 1); ?>)</span>
                            </div>
                            <div class="provider-bookings">
                                <i class="fas fa-calendar-check"></i> <?php echo $provider['total_bookings']; ?> jobs
                            </div>
                            <a href="provider-details.php?id=<?php echo $provider['id']; ?>" class="btn-view">
                                View Profile
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Searches -->
            <?php if (!empty($_SESSION['recent_searches'])): ?>
            <div class="recent-searches">
                <h4><i class="fas fa-history"></i> Recent Searches</h4>
                <div class="recent-tags">
                    <?php foreach ($_SESSION['recent_searches'] as $recent): ?>
                    <a href="?q=<?php echo urlencode($recent); ?>" class="recent-tag">
                        <i class="fas fa-search"></i> <?php echo htmlspecialchars($recent); ?>
                    </a>
                    <?php endforeach; ?>
                    <a href="#" onclick="clearRecentSearches(); return false;" class="recent-tag" style="background: #fee;">
                        <i class="fas fa-trash"></i> Clear All
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>
</section>

<script>
// Show/hide tabs
function showTab(tab) {
    // Update tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Show selected tab content
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.getElementById(tab + '-tab').classList.add('active');
}

// Change sort option
function changeSort(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// Clear recent searches
function clearRecentSearches() {
    if (confirm('Clear your recent search history?')) {
        fetch('ajax/clear-searches.php')
            .then(() => {
                location.reload();
            });
    }
}

// Highlight search terms in results
document.addEventListener('DOMContentLoaded', function() {
    const searchTerm = '<?php echo addslashes($search_query); ?>';
    if (searchTerm && searchTerm.length > 1) {
        const elements = document.querySelectorAll('.service-content h3, .service-content p, .provider-content h3');
        elements.forEach(el => {
            const html = el.innerHTML;
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            el.innerHTML = html.replace(regex, '<mark style="background: #fff3cd; padding: 0 2px;">$1</mark>');
        });
    }
});

// Smooth scroll to top on page change
document.querySelectorAll('.page-link').forEach(link => {
    link.addEventListener('click', function(e) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?><?php
$page_title = 'Search Results - Find Services & Professionals';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Get and validate search query
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_query_encoded = urlencode($search_query);
$search_query_display = htmlspecialchars($search_query);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Initialize variables
$services = [];
$providers = [];
$total_services = 0;
$total_providers = 0;
$related_categories = [];

if (!empty($search_query)) {
    // Prepare search term for SQL (with wildcards for partial matching)
    $search_term = "%$search_query%";
    
    // Get total services count
    $count_query = "SELECT COUNT(DISTINCT s.id) as total 
                    FROM services s
                    LEFT JOIN categories c ON s.category_id = c.id
                    WHERE s.service_name LIKE ? 
                       OR s.description LIKE ? 
                       OR c.category_name LIKE ?";
    
    $stmt = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
    mysqli_stmt_execute($stmt);
    $count_result = mysqli_stmt_get_result($stmt);
    $total_services = mysqli_fetch_assoc($count_result)['total'];
    
    // Get paginated services with details
    $services_query = "SELECT s.*, 
                              c.category_name, 
                              c.category_icon,
                              COUNT(DISTINCT p.id) as provider_count,
                              COALESCE(AVG(r.rating), 0) as avg_rating,
                              COUNT(DISTINCT r.id) as review_count
                       FROM services s
                       JOIN categories c ON s.category_id = c.id
                       LEFT JOIN providers p ON s.id = p.service_id
                       LEFT JOIN reviews r ON s.id = r.service_id
                       WHERE s.service_name LIKE ? 
                          OR s.description LIKE ? 
                          OR c.category_name LIKE ?
                       GROUP BY s.id
                       ORDER BY 
                          CASE 
                              WHEN s.service_name LIKE ? THEN 1
                              WHEN c.category_name LIKE ? THEN 2
                              ELSE 3
                          END,
                          s.service_name
                       LIMIT ? OFFSET ?";
    
    $stmt = mysqli_prepare($conn, $services_query);
    $service_term = "%$search_query%";
    mysqli_stmt_bind_param($stmt, "sssssii", 
        $service_term, $service_term, $service_term, 
        $service_term, $service_term, 
        $per_page, $offset
    );
    mysqli_stmt_execute($stmt);
    $services_result = mysqli_stmt_get_result($stmt);
    $services = mysqli_fetch_all($services_result, MYSQLI_ASSOC);
    
    // Get providers (limited to 6)
    $providers_query = "SELECT p.*, 
                               s.service_name, 
                               c.category_name, 
                               c.category_icon,
                               COUNT(DISTINCT b.id) as total_bookings
                        FROM providers p
                        JOIN services s ON p.service_id = s.id
                        JOIN categories c ON s.category_id = c.id
                        LEFT JOIN bookings b ON p.id = b.provider_id
                        WHERE p.name LIKE ? 
                           OR s.service_name LIKE ? 
                           OR c.category_name LIKE ?
                        GROUP BY p.id
                        ORDER BY p.rating DESC
                        LIMIT 6";
    
    $stmt = mysqli_prepare($conn, $providers_query);
    mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
    mysqli_stmt_execute($stmt);
    $providers_result = mysqli_stmt_get_result($stmt);
    $providers = mysqli_fetch_all($providers_result, MYSQLI_ASSOC);
    $total_providers = count($providers);
    
    // Get related categories for suggestions
    $categories_query = "SELECT DISTINCT c.id, c.category_name, c.category_icon,
                                COUNT(s.id) as service_count
                         FROM categories c
                         JOIN services s ON c.id = s.category_id
                         WHERE c.category_name LIKE ?
                            OR s.service_name LIKE ?
                            OR s.description LIKE ?
                         GROUP BY c.id
                         LIMIT 5";
    
    $stmt = mysqli_prepare($conn, $categories_query);
    mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
    mysqli_stmt_execute($stmt);
    $categories_result = mysqli_stmt_get_result($stmt);
    $related_categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
    
    // Save search to session for recent searches
    if (!empty($search_query) && strlen($search_query) > 2) {
        if (!isset($_SESSION['recent_searches'])) {
            $_SESSION['recent_searches'] = [];
        }
        // Add to beginning, remove if exists, keep last 5
        $recent = $_SESSION['recent_searches'];
        if (($key = array_search($search_query, $recent)) !== false) {
            unset($recent[$key]);
        }
        array_unshift($recent, $search_query);
        $_SESSION['recent_searches'] = array_slice($recent, 0, 5);
    }
}

// Calculate total pages
$total_pages = ceil($total_services / $per_page);
?>

<style>
/* ===== SEARCH PAGE STYLES ===== */
.search-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 0;
    color: #fff;
    text-align: center;
    margin-bottom: 30px;
}

.search-header h1 {
    font-size: 36px;
    font-weight: 700;
    margin-bottom: 10px;
}

.search-header .search-query {
    font-size: 18px;
    opacity: 0.95;
}

.search-header .search-query strong {
    background: rgba(255,255,255,0.2);
    padding: 5px 15px;
    border-radius: 50px;
    display: inline-block;
    margin-top: 10px;
}

/* Search Info Bar */
.search-info-bar {
    background: #fff;
    padding: 20px 0;
    border-bottom: 1px solid #e9ecef;
    margin-bottom: 30px;
}

.search-info-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.search-stats {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.stat-badge {
    padding: 8px 20px;
    background: #f8f9fa;
    border-radius: 50px;
    font-size: 14px;
    color: #718096;
}

.stat-badge strong {
    color: #667eea;
    margin-right: 5px;
    font-size: 16px;
}

.search-filters {
    display: flex;
    gap: 15px;
    align-items: center;
}

.sort-select {
    padding: 8px 20px;
    border: 2px solid #e9ecef;
    border-radius: 50px;
    font-size: 14px;
    outline: none;
    cursor: pointer;
    background: #fff;
    min-width: 160px;
}

/* Tabs */
.search-tabs {
    display: flex;
    gap: 30px;
    margin-bottom: 30px;
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 10px;
}

.tab-btn {
    background: none;
    border: none;
    font-size: 18px;
    font-weight: 600;
    color: #718096;
    cursor: pointer;
    padding: 5px 0;
    position: relative;
    transition: all 0.3s;
}

.tab-btn:hover {
    color: #667eea;
}

.tab-btn.active {
    color: #667eea;
}

.tab-btn.active::after {
    content: '';
    position: absolute;
    bottom: -12px;
    left: 0;
    width: 100%;
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 3px 3px 0 0;
}

.tab-btn span {
    background: #e9ecef;
    padding: 2px 8px;
    border-radius: 30px;
    font-size: 12px;
    margin-left: 8px;
    color: #1e1e2c;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

/* Services Grid */
.services-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 40px;
}

.service-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: all 0.3s;
    border: 1px solid rgba(0,0,0,0.05);
}

.service-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(102,126,234,0.15);
}

.service-image {
    height: 160px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.service-image i {
    font-size: 50px;
    color: rgba(255,255,255,0.3);
    transition: all 0.3s;
}

.service-card:hover .service-image i {
    transform: scale(1.2);
    color: rgba(255,255,255,0.5);
}

.service-category {
    position: absolute;
    top: 15px;
    left: 15px;
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(5px);
    padding: 5px 12px;
    border-radius: 30px;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
}

.service-rating {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
    padding: 5px 12px;
    border-radius: 30px;
    color: #fff;
    font-size: 12px;
}

.service-rating i {
    font-size: 10px;
    color: #ffd700;
    margin-right: 3px;
}

.service-content {
    padding: 20px;
}

.service-content h3 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #1e1e2c;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.service-content p {
    color: #718096;
    font-size: 14px;
    margin-bottom: 15px;
    line-height: 1.6;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.service-meta {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
    color: #718096;
    font-size: 13px;
}

.service-price {
    font-size: 22px;
    font-weight: 700;
    color: #27ae60;
    margin-bottom: 15px;
}

.btn-view {
    display: inline-block;
    padding: 12px 20px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s;
    width: 100%;
    text-align: center;
    border: none;
    cursor: pointer;
}

.btn-view:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102,126,234,0.4);
}

/* Providers Grid */
.providers-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 40px;
}

.provider-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: all 0.3s;
    border: 1px solid rgba(0,0,0,0.05);
    text-align: center;
}

.provider-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(102,126,234,0.15);
}

.provider-image {
    height: 150px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
}

.provider-image i {
    font-size: 60px;
    color: rgba(255,255,255,0.3);
}

.provider-content {
    padding: 20px;
}

.provider-content h3 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 5px;
    color: #1e1e2c;
}

.provider-service {
    color: #667eea;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 10px;
}

.provider-rating {
    color: #ffd700;
    margin-bottom: 10px;
}

.provider-rating span {
    color: #718096;
    margin-left: 5px;
    font-size: 13px;
}

.provider-bookings {
    color: #718096;
    font-size: 13px;
    margin-bottom: 15px;
}

/* No Results */
.no-results-container {
    max-width: 600px;
    margin: 40px auto;
    text-align: center;
    padding: 50px 30px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

.no-results-icon {
    font-size: 80px;
    color: #e9ecef;
    margin-bottom: 20px;
}

.no-results-title {
    font-size: 28px;
    font-weight: 700;
    color: #1e1e2c;
    margin-bottom: 10px;
}

.no-results-text {
    color: #718096;
    margin-bottom: 25px;
    font-size: 16px;
}

.suggestions-box {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 15px;
    text-align: left;
    margin-top: 20px;
}

.suggestions-box h4 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    color: #1e1e2c;
}

.suggestions-list {
    list-style: none;
    padding: 0;
}

.suggestions-list li {
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #718096;
}

.suggestions-list li i {
    color: #27ae60;
    font-size: 14px;
}

.category-suggestions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.category-suggestion {
    padding: 8px 20px;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 50px;
    color: #667eea;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
}

.category-suggestion:hover {
    background: #667eea;
    color: #fff;
    border-color: #667eea;
}

/* Pagination */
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
    padding: 0 12px;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    color: #1e1e2c;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s;
}

.page-link:hover,
.page-link.active {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    border-color: transparent;
}

/* Recent Searches */
.recent-searches {
    margin-top: 40px;
    padding: 20px;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

.recent-searches h4 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    color: #1e1e2c;
    display: flex;
    align-items: center;
    gap: 8px;
}

.recent-searches h4 i {
    color: #667eea;
}

.recent-tags {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.recent-tag {
    padding: 8px 20px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 50px;
    color: #718096;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
}

.recent-tag:hover {
    background: #667eea;
    color: #fff;
    border-color: #667eea;
}

.recent-tag i {
    margin-right: 5px;
    font-size: 12px;
}

/* Responsive */
@media (max-width: 992px) {
    .services-grid,
    .providers-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .search-info-container {
        flex-direction: column;
        text-align: center;
    }
}

@media (max-width: 768px) {
    .search-header h1 {
        font-size: 28px;
    }
    
    .services-grid,
    .providers-grid {
        grid-template-columns: 1fr;
    }
    
    .search-tabs {
        gap: 15px;
    }
    
    .tab-btn {
        font-size: 16px;
    }
    
    .stat-badge {
        padding: 6px 15px;
        font-size: 13px;
    }
    
    .search-filters {
        flex-direction: column;
        width: 100%;
    }
    
    .sort-select {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .search-header {
        padding: 30px 0;
    }
    
    .search-header h1 {
        font-size: 24px;
    }
    
    .search-stats {
        justify-content: center;
    }
    
    .tab-btn span {
        display: none;
    }
    
    .pagination {
        gap: 5px;
    }
    
    .page-link {
        min-width: 35px;
        height: 35px;
        font-size: 13px;
    }
}
</style>

<!-- Search Header -->
<section class="search-header">
    <div class="container">
        <h1>Search Results</h1>
        <?php if (!empty($search_query)): ?>
        <div class="search-query">
            Showing results for <strong>"<?php echo $search_query_display; ?>"</strong>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($search_query)): ?>
<!-- Search Info Bar -->
<section class="search-info-bar">
    <div class="container">
        <div class="search-info-container">
            <div class="search-stats">
                <div class="stat-badge">
                    <strong><?php echo $total_services; ?></strong> Services
                </div>
                <div class="stat-badge">
                    <strong><?php echo $total_providers; ?></strong> Professionals
                </div>
                <?php if ($total_pages > 0): ?>
                <div class="stat-badge">
                    <strong><?php echo $total_pages; ?></strong> Pages
                </div>
                <?php endif; ?>
            </div>
            
            <div class="search-filters">
                <select class="sort-select" onchange="changeSort(this.value)">
                    <option value="relevance" <?php echo !isset($_GET['sort']) || $_GET['sort'] == 'relevance' ? 'selected' : ''; ?>>Sort by: Relevance</option>
                    <option value="price_low" <?php echo isset($_GET['sort']) && $_GET['sort'] == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo isset($_GET['sort']) && $_GET['sort'] == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="rating" <?php echo isset($_GET['sort']) && $_GET['sort'] == 'rating' ? 'selected' : ''; ?>>Top Rated</option>
                </select>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="py-4">
    <div class="container">
        <?php if (empty($search_query)): ?>
            <!-- Empty Search -->
            <div class="no-results-container">
                <div class="no-results-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h2 class="no-results-title">Enter a search term</h2>
                <p class="no-results-text">Please enter a keyword to search for services or professionals.</p>
                
                <!-- Popular Suggestions -->
                <div class="suggestions-box">
                    <h4>Popular searches:</h4>
                    <div class="category-suggestions">
                        <a href="?q=plumbing" class="category-suggestion"><i class="fas fa-wrench"></i> Plumbing</a>
                        <a href="?q=electrician" class="category-suggestion"><i class="fas fa-bolt"></i> Electrician</a>
                        <a href="?q=cleaning" class="category-suggestion"><i class="fas fa-broom"></i> Cleaning</a>
                        <a href="?q=ac+repair" class="category-suggestion"><i class="fas fa-snowflake"></i> AC Repair</a>
                        <a href="?q=mechanic" class="category-suggestion"><i class="fas fa-car"></i> Mechanic</a>
                        <a href="?q=salon" class="category-suggestion"><i class="fas fa-cut"></i> Salon</a>
                        <a href="?q=painting" class="category-suggestion"><i class="fas fa-paint-brush"></i> Painting</a>
                    </div>
                </div>
                
                <!-- Recent Searches -->
                <?php if (!empty($_SESSION['recent_searches'])): ?>
                <div class="recent-searches">
                    <h4><i class="fas fa-history"></i> Your Recent Searches</h4>
                    <div class="recent-tags">
                        <?php foreach ($_SESSION['recent_searches'] as $recent): ?>
                        <a href="?q=<?php echo urlencode($recent); ?>" class="recent-tag">
                            <i class="fas fa-search"></i> <?php echo htmlspecialchars($recent); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
        <?php elseif ($total_services == 0 && $total_providers == 0): ?>
            <!-- No Results Found -->
            <div class="no-results-container">
                <div class="no-results-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <h2 class="no-results-title">No results found</h2>
                <p class="no-results-text">We couldn't find any matches for "<?php echo $search_query_display; ?>"</p>
                
                <div class="suggestions-box">
                    <h4>Suggestions:</h4>
                    <ul class="suggestions-list">
                        <li><i class="fas fa-check-circle"></i> Check your spelling</li>
                        <li><i class="fas fa-check-circle"></i> Try more general keywords</li>
                        <li><i class="fas fa-check-circle"></i> Try different keywords</li>
                        <li><i class="fas fa-check-circle"></i> Browse categories instead</li>
                    </ul>
                    
                    <?php if (!empty($related_categories)): ?>
                    <h4 style="margin-top: 20px;">Related Categories:</h4>
                    <div class="category-suggestions">
                        <?php foreach ($related_categories as $cat): ?>
                        <a href="?q=<?php echo urlencode($cat['category_name']); ?>" class="category-suggestion">
                            <i class="<?php echo $cat['category_icon']; ?>"></i> <?php echo $cat['category_name']; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <a href="services.php" class="btn-view" style="display: inline-block; width: auto; padding: 12px 30px; margin-top: 20px;">
                    Browse All Services
                </a>
            </div>
            
        <?php else: ?>
            <!-- Search Tabs -->
            <div class="search-tabs">
                <button class="tab-btn active" onclick="showTab('services')">
                    Services <span><?php echo $total_services; ?></span>
                </button>
                <?php if (!empty($providers)): ?>
                <button class="tab-btn" onclick="showTab('providers')">
                    Professionals <span><?php echo count($providers); ?></span>
                </button>
                <?php endif; ?>
            </div>

            <!-- Services Tab -->
            <div id="services-tab" class="tab-content active">
                <?php if (!empty($services)): ?>
                <div class="services-grid">
                    <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <div class="service-image">
                            <i class="<?php echo getServiceIcon($service['category_name']); ?>"></i>
                            <span class="service-category"><?php echo htmlspecialchars($service['category_name']); ?></span>
                            <?php if ($service['review_count'] > 0): ?>
                            <span class="service-rating">
                                <i class="fas fa-star"></i> <?php echo number_format($service['avg_rating'], 1); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <div class="service-content">
                            <h3><?php echo htmlspecialchars($service['service_name']); ?></h3>
                            <p><?php echo substr(htmlspecialchars($service['description']), 0, 80); ?>...</p>
                            <div class="service-meta">
                                <span><i class="fas fa-user-tie"></i> <?php echo $service['provider_count']; ?> providers</span>
                            </div>
                            <div class="service-price">
                                ₹<?php echo number_format($service['price'], 0); ?>
                            </div>
                            <a href="service-details.php?id=<?php echo $service['id']; ?>" class="btn-view">
                                View Details
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                    <li>
                        <a class="page-link" href="?q=<?php echo $search_query_encoded; ?>&page=<?php echo $page-1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'] : ''; ?>">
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
                           href="?q=<?php echo $search_query_encoded; ?>&page=<?php echo $i; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'] : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li>
                        <a class="page-link" href="?q=<?php echo $search_query_encoded; ?>&page=<?php echo $page+1; ?><?php echo isset($_GET['sort']) ? '&sort='.$_GET['sort'] : ''; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Providers Tab -->
            <?php if (!empty($providers)): ?>
            <div id="providers-tab" class="tab-content">
                <div class="providers-grid">
                    <?php foreach ($providers as $provider): ?>
                    <div class="provider-card">
                        <div class="provider-image">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="provider-content">
                            <h3><?php echo htmlspecialchars($provider['name']); ?></h3>
                            <div class="provider-service">
                                <i class="<?php echo $provider['category_icon']; ?>"></i>
                                <?php echo htmlspecialchars($provider['service_name']); ?>
                            </div>
                            <div class="provider-rating">
                                <?php 
                                $rating = $provider['rating'];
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
                                <span>(<?php echo number_format($rating, 1); ?>)</span>
                            </div>
                            <div class="provider-bookings">
                                <i class="fas fa-calendar-check"></i> <?php echo $provider['total_bookings']; ?> jobs
                            </div>
                            <a href="provider-details.php?id=<?php echo $provider['id']; ?>" class="btn-view">
                                View Profile
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Searches -->
            <?php if (!empty($_SESSION['recent_searches'])): ?>
            <div class="recent-searches">
                <h4><i class="fas fa-history"></i> Recent Searches</h4>
                <div class="recent-tags">
                    <?php foreach ($_SESSION['recent_searches'] as $recent): ?>
                    <a href="?q=<?php echo urlencode($recent); ?>" class="recent-tag">
                        <i class="fas fa-search"></i> <?php echo htmlspecialchars($recent); ?>
                    </a>
                    <?php endforeach; ?>
                    <a href="#" onclick="clearRecentSearches(); return false;" class="recent-tag" style="background: #fee;">
                        <i class="fas fa-trash"></i> Clear All
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>
</section>

<script>
// Show/hide tabs
function showTab(tab) {
    // Update tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Show selected tab content
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.getElementById(tab + '-tab').classList.add('active');
}

// Change sort option
function changeSort(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// Clear recent searches
function clearRecentSearches() {
    if (confirm('Clear your recent search history?')) {
        fetch('ajax/clear-searches.php')
            .then(() => {
                location.reload();
            });
    }
}

// Highlight search terms in results
document.addEventListener('DOMContentLoaded', function() {
    const searchTerm = '<?php echo addslashes($search_query); ?>';
    if (searchTerm && searchTerm.length > 1) {
        const elements = document.querySelectorAll('.service-content h3, .service-content p, .provider-content h3');
        elements.forEach(el => {
            const html = el.innerHTML;
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            el.innerHTML = html.replace(regex, '<mark style="background: #fff3cd; padding: 0 2px;">$1</mark>');
        });
    }
});

// Smooth scroll to top on page change
document.querySelectorAll('.page-link').forEach(link => {
    link.addEventListener('click', function(e) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>