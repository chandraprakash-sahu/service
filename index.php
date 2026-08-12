<?php
$page_title = 'Home - Professional Services at Your Doorstep';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Fetch all categories with service counts
$categories_query = "SELECT c.*, COUNT(s.id) as service_count 
                     FROM categories c 
                     LEFT JOIN services s ON c.id = s.category_id 
                     GROUP BY c.id 
                     ORDER BY c.category_name 
                     LIMIT 8";
$categories_result = mysqli_query($conn, $categories_query);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Fetch featured services with provider count and average rating
$featured_query = "SELECT s.*, c.category_name, c.category_icon,
                          COUNT(DISTINCT p.id) as provider_count,
                          COALESCE(AVG(r.rating), 0) as avg_rating,
                          COUNT(DISTINCT r.id) as review_count
                   FROM services s
                   JOIN categories c ON s.category_id = c.id
                   LEFT JOIN providers p ON s.id = p.service_id
                   LEFT JOIN reviews r ON s.id = r.service_id
                   GROUP BY s.id
                   ORDER BY s.id DESC 
                   LIMIT 8";
$featured_result = mysqli_query($conn, $featured_query);
$featured_services = mysqli_fetch_all($featured_result, MYSQLI_ASSOC);

// Fetch top rated providers
$top_providers_query = "SELECT p.*, s.service_name, c.category_name,
                               COUNT(b.id) as total_bookings
                        FROM providers p
                        JOIN services s ON p.service_id = s.id
                        JOIN categories c ON s.category_id = c.id
                        LEFT JOIN bookings b ON p.id = b.provider_id
                        GROUP BY p.id
                        ORDER BY p.rating DESC, total_bookings DESC
                        LIMIT 4";
$top_providers_result = mysqli_query($conn, $top_providers_query);
$top_providers = mysqli_fetch_all($top_providers_result, MYSQLI_ASSOC);

// Fetch testimonials
$testimonials_query = "SELECT r.*, u.name as user_name, u.city, s.service_name
                       FROM reviews r
                       JOIN users u ON r.user_id = u.id
                       JOIN services s ON r.service_id = s.id
                       WHERE r.rating >= 4
                       ORDER BY r.created_at DESC
                       LIMIT 6";
$testimonials_result = mysqli_query($conn, $testimonials_query);
$testimonials = mysqli_fetch_all($testimonials_result, MYSQLI_ASSOC);

// Get platform statistics
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM users) as total_users,
                (SELECT COUNT(*) FROM providers) as total_providers,
                (SELECT COUNT(*) FROM bookings WHERE status = 'completed') as total_bookings,
                (SELECT COUNT(*) FROM services) as total_services,
                (SELECT COALESCE(AVG(rating), 0) FROM providers) as avg_rating";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<style>
    /* ===== HERO SECTION ===== */
    .hero-section {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 600px;
        display: flex;
        align-items: center;
        position: relative;
        overflow: hidden;
        padding: 80px 0;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
        background-repeat: no-repeat;
        background-position: bottom;
        background-size: cover;
        opacity: 0.3;
        animation: wave 20s linear infinite;
    }

    @keyframes wave {
        0% { transform: translateX(0); }
        50% { transform: translateX(-10%); }
        100% { transform: translateX(0); }
    }

    .hero-content {
        position: relative;
        z-index: 2;
        color: #fff;
        max-width: 800px;
        margin: 0 auto;
        text-align: center;
        padding: 0 20px;
    }

    .hero-title {
        font-size: 52px;
        font-weight: 800;
        margin-bottom: 20px;
        line-height: 1.2;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        animation: fadeInUp 1s ease;
    }

    .hero-subtitle {
        font-size: 20px;
        margin-bottom: 30px;
        opacity: 0.95;
        line-height: 1.6;
        animation: fadeInUp 1s ease 0.2s both;
    }

    .hero-search {
        max-width: 700px;
        margin: 0 auto 40px;
        display: flex;
        background: #fff;
        border-radius: 60px;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        animation: fadeInUp 1s ease 0.4s both;
    }

    .hero-search input {
        flex: 1;
        padding: 18px 25px;
        border: none;
        font-size: 16px;
        outline: none;
        background: transparent;
    }

    .hero-search button {
        padding: 18px 35px;
        background: #f39c12;
        color: #fff;
        border: none;
        cursor: pointer;
        font-size: 16px;
        font-weight: 600;
        transition: all 0.3s;
        white-space: nowrap;
    }

    .hero-search button:hover {
        background: #e67e22;
    }

    .hero-stats {
        display: flex;
        justify-content: center;
        gap: 50px;
        flex-wrap: wrap;
        animation: fadeInUp 1s ease 0.6s both;
    }

    .stat-item {
        text-align: center;
    }

    .stat-number {
        font-size: 36px;
        font-weight: 800;
        display: block;
        line-height: 1.2;
    }

    .stat-label {
        font-size: 14px;
        opacity: 0.9;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* ===== CATEGORIES SECTION ===== */
    .categories-section {
        padding: 80px 0;
        background: #f8fafc;
    }

    .section-header {
        text-align: center;
        margin-bottom: 50px;
        padding: 0 20px;
    }

    .section-header h2 {
        font-size: 36px;
        font-weight: 700;
        color: #1e1e2c;
        margin-bottom: 15px;
        position: relative;
        display: inline-block;
    }

    .section-header h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 50%;
        transform: translateX(-50%);
        width: 80px;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        border-radius: 2px;
    }

    .section-header p {
        color: #6c757d;
        font-size: 18px;
        max-width: 600px;
        margin: 0 auto;
    }

    /* Category Grid - RESPONSIVE GRID */
    .category-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        padding: 0 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Tablet (768px - 1024px) */
    @media (max-width: 1024px) {
        .category-grid {
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
    }

    /* Mobile (480px - 768px) */
    @media (max-width: 768px) {
        .category-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
    }

    /* Small Mobile (< 480px) */
    @media (max-width: 480px) {
        .category-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
    }

    .category-card {
        background: #fff;
        padding: 30px 20px;
        border-radius: 20px;
        text-align: center;
        text-decoration: none;
        color: #1e1e2c;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: all 0.3s;
        position: relative;
        overflow: hidden;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .category-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        transform: translateX(-100%);
        transition: transform 0.3s;
    }

    .category-card:hover::before {
        transform: translateX(0);
    }

    .category-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .category-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea20, #764ba220);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        transition: all 0.3s;
    }

    .category-card:hover .category-icon {
        background: linear-gradient(135deg, #667eea, #764ba2);
        transform: scale(1.1);
    }

    .category-icon i {
        font-size: 40px;
        color: #667eea;
        transition: all 0.3s;
    }

    .category-card:hover .category-icon i {
        color: #fff;
    }

    .category-card h3 {
        font-size: 18px;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .category-card p {
        color: #6c757d;
        font-size: 14px;
        margin: 0;
    }

    .category-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: linear-gradient(135deg, #f093fb, #f5576c);
        color: #fff;
        padding: 4px 10px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(245,87,108,0.3);
    }

    /* Mobile adjustments for category cards */
    @media (max-width: 768px) {
        .category-card {
            padding: 20px 15px;
        }
        
        .category-icon {
            width: 60px;
            height: 60px;
            margin-bottom: 15px;
        }
        
        .category-icon i {
            font-size: 30px;
        }
        
        .category-card h3 {
            font-size: 16px;
        }
        
        .category-card p {
            font-size: 12px;
        }
        
        .category-badge {
            top: 10px;
            right: 10px;
            padding: 3px 8px;
            font-size: 10px;
        }
    }

    @media (max-width: 480px) {
        .category-card {
            padding: 15px 10px;
        }
        
        .category-icon {
            width: 50px;
            height: 50px;
            margin-bottom: 12px;
        }
        
        .category-icon i {
            font-size: 24px;
        }
        
        .category-card h3 {
            font-size: 14px;
            margin-bottom: 4px;
        }
        
        .category-card p {
            font-size: 11px;
        }
    }

    /* ===== SERVICES SECTION ===== */
    .services-section {
        padding: 80px 0;
        background: #fff;
    }

    .services-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        padding: 0 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Tablet */
    @media (max-width: 1024px) {
        .services-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    /* Mobile */
    @media (max-width: 768px) {
        .services-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
    }

    /* Small Mobile */
    @media (max-width: 480px) {
        .services-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
    }

    .service-card {
        background: #fff;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
        display: flex;
        flex-direction: column;
    }

    .service-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .service-image {
        height: 180px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .service-image i {
        font-size: 60px;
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
        color: #fff;
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        z-index: 1;
    }

    .service-rating {
        position: absolute;
        top: 15px;
        right: 15px;
        background: rgba(0,0,0,0.5);
        backdrop-filter: blur(5px);
        color: #fff;
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 12px;
        z-index: 1;
    }

    .service-rating i {
        font-size: 12px;
        color: #ffd700;
        margin-right: 4px;
    }

    .service-content {
        padding: 20px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .service-content h3 {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 8px;
        color: #1e1e2c;
        line-height: 1.4;
    }

    .service-content p {
        color: #6c757d;
        font-size: 14px;
        margin-bottom: 12px;
        line-height: 1.5;
        flex: 1;
    }

    .service-meta {
        display: flex;
        gap: 15px;
        margin-bottom: 12px;
        color: #6c757d;
        font-size: 13px;
    }

    .service-meta i {
        color: #667eea;
        margin-right: 5px;
    }

    .service-price {
        font-size: 22px;
        font-weight: 700;
        color: #27ae60;
        margin-bottom: 15px;
    }

    .service-price small {
        font-size: 13px;
        color: #6c757d;
        font-weight: normal;
    }

    .service-actions {
        display: flex;
        gap: 10px;
    }

    .btn-book {
        flex: 1;
        padding: 10px;
        background: linear-gradient(135deg, #667eea, #764ba2);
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

    .btn-book:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(102,126,234,0.3);
    }

    .btn-details {
        padding: 10px 15px;
        background: #f8f9fa;
        color: #1e1e2c;
        text-decoration: none;
        border-radius: 50px;
        transition: all 0.3s;
        border: 1px solid #e9ecef;
    }

    .btn-details:hover {
        background: #e9ecef;
    }

    /* Mobile adjustments for service cards */
    @media (max-width: 768px) {
        .service-image {
            height: 140px;
        }
        
        .service-image i {
            font-size: 40px;
        }
        
        .service-content {
            padding: 15px;
        }
        
        .service-content h3 {
            font-size: 16px;
            margin-bottom: 6px;
        }
        
        .service-content p {
            font-size: 12px;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .service-meta {
            gap: 10px;
            font-size: 11px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        
        .service-price {
            font-size: 18px;
            margin-bottom: 12px;
        }
        
        .btn-book, .btn-details {
            padding: 8px;
            font-size: 12px;
        }
    }

    @media (max-width: 480px) {
        .service-image {
            height: 120px;
        }
        
        .service-image i {
            font-size: 30px;
        }
        
        .service-category, .service-rating {
            font-size: 10px;
            padding: 4px 8px;
        }
        
        .service-content {
            padding: 12px;
        }
        
        .service-content h3 {
            font-size: 14px;
        }
        
        .service-meta {
            font-size: 10px;
        }
        
        .service-price {
            font-size: 16px;
        }
        
        .service-actions {
            flex-direction: column;
            gap: 8px;
        }
        
        .btn-book, .btn-details {
            width: 100%;
        }
    }

    /* ===== PROVIDERS SECTION ===== */
    .providers-section {
        padding: 80px 0;
        background: linear-gradient(135deg, #667eea10, #764ba210);
    }

    .providers-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        padding: 0 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    @media (max-width: 1024px) {
        .providers-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .providers-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
    }

    @media (max-width: 480px) {
        .providers-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
    }

    .provider-card {
        background: #fff;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: all 0.3s;
        text-align: center;
        padding: 25px 20px;
    }

    .provider-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .provider-avatar {
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        color: #fff;
        font-size: 40px;
        font-weight: 700;
        border: 4px solid #fff;
        box-shadow: 0 10px 20px rgba(102,126,234,0.3);
    }

    .provider-card h3 {
        font-size: 20px;
        margin-bottom: 5px;
        font-weight: 600;
    }

    .provider-service {
        color: #667eea;
        font-size: 14px;
        margin-bottom: 10px;
        font-weight: 500;
    }

    .provider-rating {
        color: #ffd700;
        margin-bottom: 12px;
    }

    .provider-rating span {
        color: #6c757d;
        margin-left: 5px;
        font-size: 13px;
    }

    .provider-experience {
        color: #6c757d;
        font-size: 14px;
        margin-bottom: 10px;
    }

    .provider-bookings {
        color: #27ae60;
        font-size: 14px;
        font-weight: 500;
    }

    @media (max-width: 768px) {
        .provider-card {
            padding: 20px 15px;
        }
        
        .provider-avatar {
            width: 80px;
            height: 80px;
            font-size: 32px;
        }
        
        .provider-card h3 {
            font-size: 18px;
        }
        
        .provider-service, .provider-experience, .provider-bookings {
            font-size: 13px;
        }
    }

    /* ===== TESTIMONIALS SECTION ===== */
    .testimonials-section {
        padding: 80px 0;
        background: #fff;
    }

    .testimonials-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 25px;
        padding: 0 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    @media (max-width: 1024px) {
        .testimonials-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .testimonials-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }
    }

    .testimonial-card {
        background: #f8fafc;
        border-radius: 20px;
        padding: 30px;
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .testimonial-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .testimonial-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }

    .testimonial-avatar {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 24px;
        font-weight: 600;
    }

    .testimonial-info h4 {
        font-size: 18px;
        margin-bottom: 5px;
    }

    .testimonial-info p {
        color: #6c757d;
        font-size: 13px;
    }

    .testimonial-rating {
        color: #ffd700;
        margin-bottom: 15px;
    }

    .testimonial-text {
        color: #1e1e2c;
        font-size: 15px;
        line-height: 1.6;
        margin-bottom: 15px;
        font-style: italic;
    }

    .testimonial-service {
        color: #667eea;
        font-size: 13px;
        font-weight: 500;
    }

    @media (max-width: 768px) {
        .testimonial-card {
            padding: 25px;
        }
        
        .testimonial-avatar {
            width: 50px;
            height: 50px;
            font-size: 20px;
        }
        
        .testimonial-info h4 {
            font-size: 16px;
        }
        
        .testimonial-text {
            font-size: 14px;
        }
    }

    /* ===== CTA SECTION ===== */
    .cta-section {
        padding: 80px 0;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        text-align: center;
    }

    .cta-content {
        max-width: 700px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .cta-content h2 {
        font-size: 42px;
        font-weight: 800;
        margin-bottom: 20px;
    }

    .cta-content p {
        font-size: 18px;
        margin-bottom: 30px;
        opacity: 0.95;
    }

    .cta-buttons {
        display: flex;
        gap: 20px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn-cta-primary {
        padding: 15px 40px;
        background: #fff;
        color: #667eea;
        text-decoration: none;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .btn-cta-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    }

    .btn-cta-secondary {
        padding: 15px 40px;
        background: transparent;
        color: #fff;
        text-decoration: none;
        border-radius: 50px;
        font-weight: 600;
        border: 2px solid #fff;
        transition: all 0.3s;
    }

    .btn-cta-secondary:hover {
        background: #fff;
        color: #667eea;
        transform: translateY(-3px);
    }

    @media (max-width: 768px) {
        .cta-content h2 {
            font-size: 32px;
        }
        
        .cta-content p {
            font-size: 16px;
        }
        
        .btn-cta-primary, .btn-cta-secondary {
            padding: 12px 30px;
        }
    }

    @media (max-width: 480px) {
        .cta-content h2 {
            font-size: 28px;
        }
        
        .cta-buttons {
            flex-direction: column;
            gap: 15px;
        }
        
        .btn-cta-primary, .btn-cta-secondary {
            width: 100%;
        }
    }

    /* ===== APP DOWNLOAD SECTION ===== */
    .app-section {
        padding: 80px 0;
        background: #fff;
    }

    .app-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 50px;
        align-items: center;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    @media (max-width: 768px) {
        .app-grid {
            grid-template-columns: 1fr;
            text-align: center;
            gap: 30px;
        }
    }

    .app-content h2 {
        font-size: 36px;
        font-weight: 700;
        margin-bottom: 20px;
        color: #1e1e2c;
    }

    .app-content p {
        font-size: 18px;
        color: #6c757d;
        margin-bottom: 30px;
        line-height: 1.6;
    }

    .app-buttons {
        display: flex;
        gap: 20px;
    }

    @media (max-width: 768px) {
        .app-buttons {
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .app-buttons {
            flex-direction: column;
            gap: 15px;
        }
    }

    .app-button {
        padding: 12px 25px;
        background: #1e1e2c;
        color: #fff;
        text-decoration: none;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
    }

    .app-button:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    }

    .app-button i {
        font-size: 24px;
    }

    .app-icon {
        text-align: center;
    }

    .app-icon i {
        font-size: 250px;
        color: linear-gradient(135deg, #667eea, #764ba2);
        background: linear-gradient(135deg, #667eea, #764ba2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    @media (max-width: 768px) {
        .app-icon i {
            font-size: 200px;
        }
    }

    @media (max-width: 480px) {
        .app-icon i {
            font-size: 150px;
        }
    }

    /* ===== NEWSLETTER SECTION ===== */
    .newsletter-section {
        padding: 60px 0;
        background: #f8fafc;
        text-align: center;
    }

    .newsletter-content {
        max-width: 500px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .newsletter-content h3 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 15px;
        color: #1e1e2c;
    }

    .newsletter-content p {
        color: #6c757d;
        margin-bottom: 25px;
    }

    .newsletter-form {
        display: flex;
        gap: 10px;
    }

    @media (max-width: 480px) {
        .newsletter-form {
            flex-direction: column;
        }
    }

    .newsletter-form input {
        flex: 1;
        padding: 15px 20px;
        border: 2px solid #e9ecef;
        border-radius: 50px;
        font-size: 16px;
        outline: none;
        transition: all 0.3s;
    }

    .newsletter-form input:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
    }

    .newsletter-form button {
       
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border: none;
        border-radius: 50px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        white-space: nowrap;
    }

    .newsletter-form button:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(102,126,234,0.3);
    }

    @media (max-width: 480px) {
        .newsletter-form button {
            width: 100%;
        }
    }

    /* ===== ANIMATIONS ===== */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* ===== VIEW ALL BUTTON ===== */
    .view-all-container {
        text-align: center;
        margin-top: 40px;
    }

    .btn-view-all {
        display: inline-block;
        padding: 12px 35px;
        background: transparent;
        color: #667eea;
        text-decoration: none;
        border-radius: 50px;
        font-weight: 600;
        border: 2px solid #667eea;
        transition: all 0.3s;
    }

    .btn-view-all:hover {
        background: #667eea;
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(102,126,234,0.3);
    }
</style>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title" data-aos="fade-up">Professional Services at Your Doorstep</h1>
            <p class="hero-subtitle" data-aos="fade-up" data-aos-delay="100">
                Book trusted professionals for all your home needs. From plumbing to painting, 
                we've got you covered with 100% satisfaction guarantee.
            </p>
            
           
           
            
            <!-- Stats -->
            <div class="hero-stats" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['total_providers']); ?>+</span>
                    <span class="stat-label">Trusted Pros</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['total_bookings']); ?>+</span>
                    <span class="stat-label">Happy Customers</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['total_services']); ?>+</span>
                    <span class="stat-label">Services</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['avg_rating'], 1); ?></span>
                    <span class="stat-label">Avg Rating</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="categories-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>Popular Categories</h2>
            <p>Choose from our wide range of professional services</p>
        </div>
        
        <div class="category-grid">
            <?php foreach ($categories as $index => $category): ?>
            <a href="services.php?category=<?php echo $category['id']; ?>" 
               class="category-card" 
               data-aos="fade-up" 
               data-aos-delay="<?php echo $index * 50; ?>">
                <div class="category-icon">
                    <i class="<?php echo htmlspecialchars($category['category_icon'] ?: 'fa fa-cog'); ?>"></i>
                </div>
                <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                <p><?php echo $category['service_count']; ?> Services</p>
                <?php if ($category['service_count'] > 5): ?>
                <span class="category-badge">Popular</span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Services Section -->
<section class="services-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>Featured Services</h2>
            <p>Most booked services by our happy customers</p>
        </div>
        
        <div class="services-grid">
            <?php foreach ($featured_services as $index => $service): ?>
            <div class="service-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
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
                    <p><?php echo substr(htmlspecialchars($service['description']), 0, 60); ?>...</p>
                    
                    <div class="service-meta">
                        <span><i class="fas fa-user-tie"></i> <?php echo $service['provider_count']; ?> pros</span>
                        <span><i class="fas fa-clock"></i> 60 min</span>
                    </div>
                    
                    <div class="service-price">
                        ₹<?php echo number_format($service['price'], 2); ?>
                        <small>+ GST</small>
                    </div>
                    
                    <div class="service-actions">
                        <?php if (isLoggedIn()): ?>
                        <button onclick="addToCart(<?php echo $service['id']; ?>, '<?php echo addslashes($service['service_name']); ?>', <?php echo $service['price']; ?>)" 
                                class="btn-book">
                            <i class="fas fa-shopping-cart"></i> Book
                        </button>
                        <?php else: ?>
                        <a href="login.php" class="btn-book">
                            <i class="fas fa-sign-in-alt"></i> Login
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
        
        <div class="view-all-container" data-aos="fade-up">
            <a href="services.php" class="btn-view-all">
                View All Services <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- Top Providers Section -->
<section class="providers-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>Top Rated Professionals</h2>
            <p>Meet our highest-rated service experts</p>
        </div>
        
        <div class="providers-grid">
            <?php foreach ($top_providers as $index => $provider): ?>
            <div class="provider-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                <div class="provider-avatar">
                    <?php echo strtoupper(substr($provider['name'], 0, 1)); ?>
                </div>
                <h3><?php echo htmlspecialchars($provider['name']); ?></h3>
                <p class="provider-service"><?php echo htmlspecialchars($provider['service_name']); ?></p>
                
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
                
                <p class="provider-experience">
                    <i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($provider['experience'] ?: '5+ years'); ?>
                </p>
                
                <p class="provider-bookings">
                    <i class="fas fa-check-circle"></i> <?php echo $provider['total_bookings']; ?> jobs done
                </p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>What Our Customers Say</h2>
            <p>Real experiences from real customers</p>
        </div>
        
        <div class="testimonials-grid">
            <?php if (!empty($testimonials)): ?>
                <?php foreach ($testimonials as $index => $testimonial): ?>
                <div class="testimonial-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="testimonial-header">
                        <div class="testimonial-avatar">
                            <?php echo strtoupper(substr($testimonial['user_name'], 0, 1)); ?>
                        </div>
                        <div class="testimonial-info">
                            <h4><?php echo htmlspecialchars($testimonial['user_name']); ?></h4>
                            <p><?php echo htmlspecialchars($testimonial['city'] ?: 'Verified Customer'); ?></p>
                        </div>
                    </div>
                    
                    <div class="testimonial-rating">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star<?php echo $i <= $testimonial['rating'] ? '' : '-o'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    
                    <div class="testimonial-text">
                        "<?php echo htmlspecialchars($testimonial['comment']); ?>"
                    </div>
                    
                    <div class="testimonial-service">
                        Service: <?php echo htmlspecialchars($testimonial['service_name']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Sample testimonials if none exist -->
                <div class="testimonial-card" data-aos="fade-up">
                    <div class="testimonial-header">
                        <div class="testimonial-avatar">R</div>
                        <div class="testimonial-info">
                            <h4>Rajesh Kumar</h4>
                            <p>Mumbai</p>
                        </div>
                    </div>
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <div class="testimonial-text">
                        "Excellent plumbing service! The professional was very skilled and completed the job quickly. Highly recommended!"
                    </div>
                    <div class="testimonial-service">Service: Plumbing</div>
                </div>
                <div class="testimonial-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="testimonial-header">
                        <div class="testimonial-avatar">P</div>
                        <div class="testimonial-info">
                            <h4>Priya Sharma</h4>
                            <p>Delhi</p>
                        </div>
                    </div>
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                    </div>
                    <div class="testimonial-text">
                        "Great experience with the cleaning service. My house looks spotless! Will definitely book again."
                    </div>
                    <div class="testimonial-service">Service: Home Cleaning</div>
                </div>
                <div class="testimonial-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="testimonial-header">
                        <div class="testimonial-avatar">A</div>
                        <div class="testimonial-info">
                            <h4>Amit Patel</h4>
                            <p>Bangalore</p>
                        </div>
                    </div>
                    <div class="testimonial-rating">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <div class="testimonial-text">
                        "The electrician was very professional and fixed all issues. Fair pricing and great service!"
                    </div>
                    <div class="testimonial-service">Service: Electrical</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="categories-section" style="background: #fff;">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>How It Works</h2>
            <p>Book a service in 3 simple steps</p>
        </div>
        
        <div class="category-grid">
            <div class="category-card" style="cursor: default;" data-aos="fade-up">
                <div class="category-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                    <i class="fas fa-search" style="color: #fff;"></i>
                </div>
                <h3>1. Search</h3>
                <p>Find the service you need from our wide range of professional services</p>
            </div>
            
            <div class="category-card" style="cursor: default;" data-aos="fade-up" data-aos-delay="100">
                <div class="category-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                    <i class="fas fa-calendar-check" style="color: #fff;"></i>
                </div>
                <h3>2. Book</h3>
                <p>Select your preferred date and time, and confirm your booking</p>
            </div>
            
            <div class="category-card" style="cursor: default;" data-aos="fade-up" data-aos-delay="200">
                <div class="category-icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
                    <i class="fas fa-smile" style="color: #fff;"></i>
                </div>
                <h3>3. Relax</h3>
                <p>Our professional arrives and completes the job while you relax</p>
            </div>
            
            <div class="category-card" style="cursor: default;" data-aos="fade-up" data-aos-delay="300">
                <div class="category-icon" style="background: linear-gradient(135deg, #fa709a, #fee140);">
                    <i class="fas fa-star" style="color: #fff;"></i>
                </div>
                <h3>4. Review</h3>
                <p>Rate your experience and help others make informed decisions</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <div class="cta-content" data-aos="fade-up">
            <h2>Ready to get started?</h2>
            <p>Join thousands of happy customers who trust us for their home service needs</p>
            <div class="cta-buttons">
                <?php if (isLoggedIn()): ?>
                <a href="services.php" class="btn-cta-primary">Browse Services</a>
                <a href="dashboard.php" class="btn-cta-secondary">Go to Dashboard</a>
                <?php else: ?>
                <a href="register.php" class="btn-cta-primary">Create Account</a>
                <a href="services.php" class="btn-cta-secondary">Explore Services</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- App Download Section -->
<section class="app-section">
    <div class="container">
        <div class="app-grid">
            <div class="app-content" data-aos="fade-right">
                <h2>Get the App</h2>
                <p>Download our mobile app for a seamless booking experience. Book services on the go, track your appointments, and get exclusive offers!</p>
                <div class="app-buttons">
                    <a href="#" class="app-button">
                        <i class="fab fa-apple"></i>
                        <div>
                            <small>Download on</small><br>
                            <strong>App Store</strong>
                        </div>
                    </a>
                    <a href="#" class="app-button">
                        <i class="fab fa-google-play"></i>
                        <div>
                            <small>Get it on</small><br>
                            <strong>Google Play</strong>
                        </div>
                    </a>
                </div>
            </div>
            <div class="app-icon" data-aos="fade-left">
                <i class="fas fa-mobile-alt"></i>
            </div>
        </div>
    </div>
</section>

<!-- Newsletter Section -->
<section class="newsletter-section">
    <div class="container">
        <div class="newsletter-content" data-aos="fade-up">
            <h3>Subscribe to Our Newsletter</h3>
            <p>Get updates on new services, special offers, and exclusive discounts</p>
            <div class="newsletter-form">
                <input type="email" id="newsletterEmail" placeholder="Enter your email address">
                <button onclick="subscribeNewsletter()">Subscribe</button>
            </div>
            <p style="margin-top: 15px; font-size: 13px; color: #6c757d;">
                <i class="fas fa-shield-alt"></i> We'll never share your email. Unsubscribe anytime.
            </p>
        </div>
    </div>
</section>

<script>
    // Search functionality
    function searchServices() {
        const query = document.getElementById('searchInput').value.trim();
        if (query.length > 2) {
            window.location.href = `search.php?q=${encodeURIComponent(query)}`;
        } else {
            showToast('Please enter at least 3 characters to search', 'warning');
        }
    }

    // Handle enter key in search
    document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchServices();
        }
    });

    // Newsletter subscription
    function subscribeNewsletter() {
        const email = document.getElementById('newsletterEmail').value.trim();
        
        if (!email) {
            showToast('Please enter your email address', 'warning');
            return;
        }
        
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showToast('Please enter a valid email address', 'error');
            return;
        }
        
        showLoading();
        
        fetch('ajax/subscribe-newsletter.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ email: email })
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                showToast('Thank you for subscribing!', 'success');
                document.getElementById('newsletterEmail').value = '';
            } else {
                showToast(data.message || 'Subscription failed', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Network error. Please try again.', 'error');
        });
    }

    // Lazy load images
    document.addEventListener('DOMContentLoaded', function() {
        const images = document.querySelectorAll('img[data-src]');
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    });

    // Animate stats counter
    function animateValue(element, start, end, duration) {
        const range = end - start;
        const increment = range / (duration / 10);
        let current = start;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= end) {
                element.textContent = end.toLocaleString() + '+';
                clearInterval(timer);
            } else {
                element.textContent = Math.floor(current).toLocaleString() + '+';
            }
        }, 10);
    }

    // Start counter animation when stats are in view
    const statsObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const statNumbers = document.querySelectorAll('.stat-number');
                statNumbers.forEach(stat => {
                    const value = parseInt(stat.textContent);
                    animateValue(stat, 0, value, 2000);
                });
                statsObserver.disconnect();
            }
        });
    });
    
    statsObserver.observe(document.querySelector('.hero-stats'));
</script>

<?php require_once 'includes/footer.php'; ?>