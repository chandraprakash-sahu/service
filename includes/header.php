<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get cart count (uses session directly)
function getCartCount() {
    return isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
}

// Note: isLoggedIn() is already defined in config.php
// Do NOT redeclare it here
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 (Lightweight only for grid and components) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <style>
        /* ===== RESET & VARIABLES ===== */
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --info: #4895ef;
            --dark: #1e1e2c;
            --light: #f8f9fa;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-4: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 25px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
            --border-radius: 12px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--dark);
            background: #f4f7fc;
            overflow-x: hidden;
            width: 100%;
            position: relative;
        }

        body.menu-open {
            overflow: hidden;
            position: fixed;
            width: 100%;
            height: 100%;
        }

        /* ===== MODERN NAVIGATION ===== */
        .navbar-modern {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: var(--shadow-sm);
            padding: 12px 0;
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: var(--transition);
            width: 100%;
        }

        .navbar-modern.scrolled {
            padding: 8px 0;
            background: #fff;
            box-shadow: var(--shadow-md);
        }

        .navbar-modern .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Logo */
        .navbar-brand {
            font-size: 24px;
            font-weight: 800;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
            text-decoration: none;
            white-space: nowrap;
            z-index: 1001;
        }

        .navbar-brand i {
            -webkit-text-fill-color: initial;
            color: var(--primary);
            margin-right: 5px;
        }

        .navbar-brand:hover {
            opacity: 0.9;
        }

        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            width: 40px;
            height: 40px;
            background: var(--light);
            border-radius: 50%;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1001;
            transition: var(--transition);
            border: none;
            outline: none;
        }

        .mobile-menu-btn i {
            font-size: 20px;
            color: var(--dark);
            transition: var(--transition);
        }

        .mobile-menu-btn.active i {
            transform: rotate(90deg);
        }

        .mobile-menu-btn:hover {
            background: var(--primary);
        }

        .mobile-menu-btn:hover i {
            color: #fff;
        }

        /* Navigation Menu */
        .nav-menu {
            display: flex;
            align-items: center;
            gap: 20px;
            transition: var(--transition);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 5px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-link {
            font-weight: 500;
            color: var(--dark) !important;
            padding: 10px 18px !important;
            border-radius: 50px;
            transition: var(--transition);
            position: relative;
            text-decoration: none;
            font-size: 15px;
            white-space: nowrap;
        }

        .nav-link i {
            margin-right: 8px;
            font-size: 16px;
            color: var(--primary);
            transition: var(--transition);
        }

        .nav-link:hover {
            color: var(--primary) !important;
            background: rgba(67, 97, 238, 0.1);
        }

        .nav-link:hover i {
            transform: scale(1.1);
        }

        .nav-link.active {
            color: #fff !important;
            background: var(--gradient-1);
        }

        .nav-link.active i {
            color: #fff;
        }

        /* User Menu */
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-left: 10px;
        }

        /* Cart Icon */
        .cart-icon {
            position: relative;
            font-size: 22px;
            color: var(--dark);
            transition: var(--transition);
            text-decoration: none;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--light);
        }

        .cart-icon:hover {
            color: var(--primary);
            background: rgba(67, 97, 238, 0.1);
            transform: scale(1.1);
        }

        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--gradient-2);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
            border: 2px solid #fff;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* User Avatar */
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
            border: 2px solid transparent;
            transition: var(--transition);
            font-size: 18px;
        }

        .user-avatar:hover {
            transform: scale(1.05);
            border-color: var(--primary);
            box-shadow: var(--shadow-md);
        }

        /* Dropdown Menu */
        .dropdown-menu {
            border: none;
            box-shadow: var(--shadow-lg);
            border-radius: var(--border-radius);
            padding: 10px 0;
            margin-top: 15px;
            min-width: 240px;
            border: 1px solid rgba(0,0,0,0.05);
            animation: fadeInDown 0.3s ease;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-item {
            padding: 12px 20px;
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
            color: var(--dark);
            font-size: 14px;
            display: flex;
            align-items: center;
        }

        .dropdown-item i {
            width: 22px;
            margin-right: 12px;
            color: var(--primary);
            font-size: 16px;
        }

        .dropdown-item:hover {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
            padding-left: 25px;
        }

        .dropdown-item .badge {
            margin-left: auto;
            background: var(--danger);
            color: #fff;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 50px;
        }

        .dropdown-divider {
            margin: 8px 0;
            border-top: 1px solid var(--gray-light);
        }

        /* Auth Buttons */
        .auth-buttons {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--gradient-1);
            color: #fff;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-outline-primary {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            color: #fff;
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        /* ===== SEARCH BAR SECTION - FULLY FUNCTIONAL ===== */
        .search-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px 0;
            position: relative;
            z-index: 99;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .search-container {
            max-width: 800px;
            margin: 0 auto;
            position: relative;
        }

        .search-form {
            width: 100%;
        }

        .search-wrapper {
            display: flex;
            align-items: center;
            background: #fff;
            border-radius: 60px;
            padding: 5px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: all 0.3s;
        }

        .search-wrapper:focus-within {
            transform: scale(1.02);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }

        .search-icon {
            color: #667eea;
            font-size: 18px;
            margin-left: 20px;
        }

        .search-input {
            flex: 1;
            padding: 15px 15px 15px 10px;
            border: none;
            font-size: 16px;
            outline: none;
            background: transparent;
            color: #333;
        }

        .search-input::placeholder {
            color: #999;
        }

        .search-button {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .search-button:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }

        .search-button i {
            font-size: 14px;
            transition: transform 0.3s;
        }

        .search-button:hover i {
            transform: translateX(3px);
        }

        /* Popular Tags */
        .popular-tags {
            text-align: center;
            margin-top: 15px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }

        .tags-label {
            color: rgba(255,255,255,0.9);
            font-size: 14px;
            font-weight: 500;
        }

        .popular-tag {
            display: inline-block;
            padding: 6px 16px;
            background: rgba(255,255,255,0.15);
            border-radius: 30px;
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s;
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(5px);
        }

        .popular-tag:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
            color: #fff;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .popular-tag i {
            margin-right: 5px;
            font-size: 12px;
        }

        /* Live Search Results */
        .live-search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border-radius: 20px;
            margin-top: 10px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.3);
            display: none;
            z-index: 1000;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .live-search-results.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        .live-search-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #667eea10, #764ba210);
            border-bottom: 1px solid #e9ecef;
            font-size: 14px;
            font-weight: 600;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .live-search-header i {
            font-size: 16px;
        }

        .live-search-item {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            text-decoration: none;
            color: #1e1e2c;
            transition: all 0.3s;
            border-bottom: 1px solid #f0f0f0;
        }

        .live-search-item:hover {
            background: #f8f9fa;
            padding-left: 25px;
        }

        .live-search-item i {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea15, #764ba215);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
            margin-right: 15px;
            font-size: 20px;
        }

        .live-search-item .item-info {
            flex: 1;
        }

        .live-search-item .item-title {
            font-weight: 600;
            margin-bottom: 4px;
            font-size: 15px;
            color: #1e1e2c;
        }

        .live-search-item .item-subtitle {
            font-size: 12px;
            color: #718096;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .live-search-item .item-subtitle i {
            width: auto;
            height: auto;
            background: none;
            margin-right: 3px;
            font-size: 10px;
            color: #667eea;
        }

        .live-search-item .item-price {
            font-weight: 700;
            color: #27ae60;
            margin-left: 15px;
            font-size: 16px;
            background: #e8f5e9;
            padding: 5px 12px;
            border-radius: 30px;
        }

        .live-search-view-all {
            display: block;
            padding: 15px 20px;
            text-align: center;
            background: #f8f9fa;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            border-top: 1px solid #e9ecef;
        }

        .live-search-view-all:hover {
            background: #667eea;
            color: #fff;
        }

        .live-search-view-all i {
            margin-left: 5px;
            transition: transform 0.3s;
        }

        .live-search-view-all:hover i {
            transform: translateX(5px);
        }

        .no-results-search {
            padding: 30px 20px;
            text-align: center;
            color: #718096;
        }

        .no-results-search i {
            font-size: 40px;
            color: #e9ecef;
            margin-bottom: 10px;
        }

        /* ===== RESPONSIVE DESIGN ===== */

        /* Tablet (768px - 992px) */
        @media (max-width: 992px) {
            .navbar-brand {
                font-size: 22px;
            }

            .nav-link {
                padding: 8px 12px !important;
                font-size: 14px;
            }

            .nav-link i {
                margin-right: 5px;
                font-size: 14px;
            }

            .user-menu {
                gap: 10px;
            }

            .btn {
                padding: 8px 16px;
                font-size: 13px;
            }
            
            .search-button {
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .popular-tags {
                gap: 5px;
            }
            
            .popular-tag {
                padding: 4px 12px;
                font-size: 12px;
            }
        }

        /* Mobile Landscape & Portrait (up to 768px) */
        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: flex;
            }

            .nav-menu {
                position: fixed;
                top: 0;
                left: -100%;
                width: 85%;
                max-width: 350px;
                height: 100vh;
                background: #fff;
                flex-direction: column;
                justify-content: flex-start;
                align-items: stretch;
                padding: 80px 20px 30px;
                transition: left 0.3s ease;
                overflow-y: auto;
                z-index: 1000;
                box-shadow: var(--shadow-xl);
            }

            .nav-menu.active {
                left: 0;
            }

            .nav-links {
                flex-direction: column;
                align-items: stretch;
                gap: 5px;
                margin-bottom: 20px;
            }

            .nav-item {
                width: 100%;
            }

            .nav-link {
                padding: 15px 20px !important;
                font-size: 16px;
                display: flex;
                align-items: center;
                border-radius: 10px;
            }

            .nav-link i {
                width: 25px;
                font-size: 18px;
                margin-right: 15px;
            }

            .user-menu {
                flex-direction: column;
                align-items: stretch;
                margin-left: 0;
                padding-top: 20px;
                border-top: 2px solid var(--gray-light);
            }

            .cart-icon {
                align-self: flex-start;
                margin-bottom: 10px;
            }

            .auth-buttons {
                flex-direction: column;
                width: 100%;
            }

            .auth-buttons .btn {
                width: 100%;
                justify-content: center;
                padding: 12px;
            }

            .dropdown-menu {
                position: static !important;
                transform: none !important;
                box-shadow: none;
                border: 1px solid var(--gray-light);
                margin-top: 10px;
                animation: none;
                width: 100%;
            }

            .dropdown-item {
                padding: 12px 15px;
            }

            /* Menu Overlay */
            .menu-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 999;
                backdrop-filter: blur(3px);
                -webkit-backdrop-filter: blur(3px);
                transition: var(--transition);
            }

            .menu-overlay.active {
                display: block;
            }
            
            /* Search Section Mobile */
            .search-section {
                padding: 20px 0;
            }
            
            .search-wrapper {
                flex-direction: column;
                background: transparent;
                box-shadow: none;
                gap: 10px;
            }
            
            .search-input {
                width: 100%;
                background: #fff;
                border-radius: 50px;
                padding: 15px 20px;
                margin-left: 0;
                border: 1px solid rgba(255,255,255,0.2);
            }
            
            .search-icon {
                display: none;
            }
            
            .search-button {
                width: 100%;
                justify-content: center;
                padding: 15px 20px;
            }
            
            .popular-tags {
                display: none; /* Hide on mobile to save space */
            }
            
            .live-search-results {
                position: fixed;
                top: auto;
                left: 10px;
                right: 10px;
                max-height: 70vh;
                overflow-y: auto;
            }
        }

        /* Small Mobile (up to 480px) */
        @media (max-width: 480px) {
            .navbar-brand {
                font-size: 20px;
            }

            .navbar-brand i {
                font-size: 18px;
            }

            .nav-menu {
                width: 100%;
                max-width: none;
            }

            .cart-icon {
                width: 45px;
                height: 45px;
                font-size: 20px;
            }

            .user-avatar {
                width: 45px;
                height: 45px;
                font-size: 16px;
            }

            .btn {
                padding: 10px;
                font-size: 14px;
            }
        }

        /* Very Small Mobile (up to 360px) */
        @media (max-width: 360px) {
            .navbar-brand {
                font-size: 18px;
            }

            .navbar-brand i {
                font-size: 16px;
            }

            .mobile-menu-btn {
                width: 35px;
                height: 35px;
            }

            .mobile-menu-btn i {
                font-size: 18px;
            }
        }

        /* Landscape Mode */
        @media (max-height: 480px) and (orientation: landscape) {
            .nav-menu {
                padding-top: 70px;
            }

            .nav-link {
                padding: 10px 15px !important;
            }

            .nav-links {
                margin-bottom: 10px;
            }

            .user-menu {
                padding-top: 10px;
            }
            
            .live-search-results {
                max-height: 60vh;
            }
        }

        /* ===== UTILITY CLASSES ===== */
        .text-gradient {
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .shadow-hover:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* ===== WHATSAPP FLOAT ===== */
        .whatsapp-float {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 55px;
            height: 55px;
            background: #25d366;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            box-shadow: var(--shadow-lg);
            z-index: 999;
            transition: var(--transition);
            animation: bounce 2s infinite;
            text-decoration: none;
            border: 2px solid #fff;
        }

        @media (max-width: 768px) {
            .whatsapp-float {
                width: 50px;
                height: 50px;
                font-size: 24px;
                bottom: 15px;
                right: 15px;
            }
        }

        @media (max-width: 480px) {
            .whatsapp-float {
                width: 45px;
                height: 45px;
                font-size: 22px;
                bottom: 10px;
                right: 10px;
            }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .whatsapp-float:hover {
            transform: scale(1.1);
            color: #fff;
            background: #128c7e;
        }

        /* ===== SCROLL TO TOP ===== */
        .scroll-top {
            position: fixed;
            bottom: 20px;
            left: 20px;
            width: 50px;
            height: 50px;
            background: var(--gradient-1);
            color: #fff;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            z-index: 999;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            border: 2px solid #fff;
        }

        .scroll-top:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .scroll-top.show {
            display: flex;
        }

        @media (max-width: 768px) {
            .scroll-top {
                width: 45px;
                height: 45px;
                font-size: 18px;
                bottom: 15px;
                left: 15px;
            }
        }

        @media (max-width: 480px) {
            .scroll-top {
                width: 40px;
                height: 40px;
                font-size: 16px;
                bottom: 10px;
                left: 10px;
            }
        }

        /* ===== LOADING SPINNER ===== */
        .loading-spinner {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.95);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }

        .loading-spinner.active {
            display: flex;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid var(--gray-light);
            border-top: 5px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* ===== TOAST NOTIFICATIONS ===== */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 90%;
            width: 350px;
        }

        @media (max-width: 768px) {
            .toast-container {
                top: 10px;
                right: 10px;
                left: 10px;
                width: auto;
                max-width: none;
            }
        }

        .toast {
            background: #fff;
            border-radius: var(--border-radius);
            padding: 15px 20px;
            margin-bottom: 10px;
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInRight 0.3s ease;
            border-left: 4px solid;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        @media (max-width: 768px) {
            .toast {
                padding: 12px 15px;
                gap: 10px;
                font-size: 14px;
            }
        }

        .toast-success {
            border-left-color: var(--success);
        }

        .toast-error {
            border-left-color: var(--danger);
        }

        .toast-warning {
            border-left-color: var(--warning);
        }

        .toast i {
            font-size: 22px;
        }

        @media (max-width: 768px) {
            .toast i {
                font-size: 20px;
            }
        }

        .toast-success i {
            color: var(--success);
        }

        .toast-error i {
            color: var(--danger);
        }

        .toast-warning i {
            color: var(--warning);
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

        /* ===== PAGE HEADER ===== */
        .page-header {
            background: var(--gradient-1);
            color: #fff;
            padding: 50px 0;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 40px 0;
                margin-bottom: 30px;
            }
        }

        @media (max-width: 480px) {
            .page-header {
                padding: 30px 0;
                margin-bottom: 20px;
            }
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
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 32px;
            }
        }

        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 28px;
            }
        }

        .page-header .breadcrumb {
            background: transparent;
            padding: 0;
            margin: 0;
        }

        .page-header .breadcrumb-item a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: color 0.3s;
            font-size: 15px;
        }

        @media (max-width: 480px) {
            .page-header .breadcrumb-item a,
            .page-header .breadcrumb-item {
                font-size: 13px;
            }
        }

        .page-header .breadcrumb-item a:hover {
            color: #fff;
        }

        .page-header .breadcrumb-item.active {
            color: #fff;
        }

        .page-header .breadcrumb-item + .breadcrumb-item::before {
            color: rgba(255,255,255,0.5);
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Menu Overlay (for mobile) -->
    <div class="menu-overlay" id="menuOverlay" onclick="closeMobileMenu()"></div>

    <!-- Scroll to Top -->
    <div class="scroll-top" onclick="scrollToTop()">
        <i class="fas fa-arrow-up"></i>
    </div>

    <!-- WhatsApp Float Button -->
    <a href="https://wa.me/<?php echo WHATSAPP_NUMBER; ?>?text=Hi%20I%20need%20help%20with%20booking" 
       class="whatsapp-float" 
       target="_blank"
       data-aos="fade-up"
       data-aos-duration="1000">
        <i class="fab fa-whatsapp"></i>
    </a>

    <!-- Modern Navigation -->
    <nav class="navbar-modern" id="navbar">
        <div class="container">
            <!-- Logo -->
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-tools"></i> Service<span style="color: var(--primary);">Booking</span>
            </a>

            <!-- Mobile Menu Button -->
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>

            <!-- Navigation Menu -->
            <div class="nav-menu" id="navMenu">
                <ul class="nav-links">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" 
                           href="index.php">
                            <i class="fas fa-home"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'services.php' ? 'active' : ''; ?>" 
                           href="services.php">
                            <i class="fas fa-cogs"></i> Services
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'providers.php' ? 'active' : ''; ?>" 
                           href="providers.php">
                            <i class="fas fa-user-tie"></i> Professionals
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : ''; ?>" 
                           href="about.php">
                            <i class="fas fa-info-circle"></i> About
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>" 
                           href="contact.php">
                            <i class="fas fa-envelope"></i> Contact
                        </a>
                    </li>
                </ul>

                <!-- User Menu -->
                <div class="user-menu">
                    <a href="cart.php" class="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-badge" id="cartCount"><?php echo getCartCount(); ?></span>
                    </a>

                    <?php if (isLoggedIn()): ?>
                    <div class="dropdown">
                        <div class="user-avatar dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false">
                            <?php if (!empty($_SESSION['user_avatar'])): ?>
                                <img src="<?php echo htmlspecialchars($_SESSION['user_avatar']); ?>" alt="<?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="dashboard.php">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user"></i> My Profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="bookings.php">
                                    <i class="fas fa-calendar-check"></i> My Bookings
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="wishlist.php">
                                    <i class="fas fa-heart"></i> Wishlist
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="notifications.php">
                                    <i class="fas fa-bell"></i> Notifications
                                    <?php
                                    $unread_count = 0;
                                    if (isset($_SESSION['user_id'])) {
                                        $notif_check = mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
                                        if ($notif_check && mysqli_num_rows($notif_check) > 0) {
                                            $notif_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
                                            mysqli_stmt_bind_param($notif_stmt, "i", $_SESSION['user_id']);
                                            mysqli_stmt_execute($notif_stmt);
                                            $notif_row = mysqli_fetch_assoc(mysqli_stmt_get_result($notif_stmt));
                                            $unread_count = (int)$notif_row['cnt'];
                                        }
                                    }
                                    if ($unread_count > 0): ?>
                                    <span class="badge bg-danger"><?php echo $unread_count; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="logout.php">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </li>
                        </ul>
                    </div>
                    <?php else: ?>
                    <div class="auth-buttons">
                        <a href="login.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                        <a href="register.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-user-plus"></i> Register
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Search Bar Section - Fully Functional -->
    <section class="search-section">
        <div class="container">
            <div class="search-container">
                <form action="search.php" method="GET" class="search-form" id="globalSearchForm">
                    <div class="search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" 
                               name="q" 
                               id="globalSearchInput" 
                               class="search-input" 
                               placeholder="What service do you need? (e.g., Plumbing, Cleaning, Electrician)" 
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>"
                               autocomplete="off">
                        <button type="submit" class="search-button">
                            <span>Search</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>
                
                <!-- Live Search Results Dropdown -->
                <div class="live-search-results" id="liveSearchResults"></div>
            </div>
            
            <!-- Popular Search Tags - Clickable -->
            <div class="popular-tags">
                <span class="tags-label"><i class="fas fa-fire"></i> Popular:</span>
                <a href="search.php?q=plumbing" class="popular-tag"><i class="fas fa-wrench"></i> Plumbing</a>
                <a href="search.php?q=electrician" class="popular-tag"><i class="fas fa-bolt"></i> Electrician</a>
                <a href="search.php?q=cleaning" class="popular-tag"><i class="fas fa-broom"></i> Cleaning</a>
                <a href="search.php?q=ac+repair" class="popular-tag"><i class="fas fa-snowflake"></i> AC Repair</a>
                <a href="search.php?q=mechanic" class="popular-tag"><i class="fas fa-car"></i> Mechanic</a>
                <a href="search.php?q=salon" class="popular-tag"><i class="fas fa-cut"></i> Salon</a>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 50,
            disable: function() {
                return window.innerWidth < 768;
            }
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }

            // Scroll to top button
            const scrollTop = document.querySelector('.scroll-top');
            if (window.scrollY > 300) {
                scrollTop.classList.add('show');
            } else {
                scrollTop.classList.remove('show');
            }
        }, { passive: true });

        // Mobile menu functions
        function toggleMobileMenu() {
            const navMenu = document.getElementById('navMenu');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            const overlay = document.getElementById('menuOverlay');
            
            navMenu.classList.toggle('active');
            menuBtn.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.classList.toggle('menu-open');
            
            // Update button icon
            const icon = menuBtn.querySelector('i');
            if (navMenu.classList.contains('active')) {
                icon.className = 'fas fa-times';
            } else {
                icon.className = 'fas fa-bars';
            }
        }

        function closeMobileMenu() {
            const navMenu = document.getElementById('navMenu');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            const overlay = document.getElementById('menuOverlay');
            
            navMenu.classList.remove('active');
            menuBtn.classList.remove('active');
            overlay.classList.remove('active');
            document.body.classList.remove('menu-open');
            
            const icon = menuBtn.querySelector('i');
            icon.className = 'fas fa-bars';
        }

        // Close mobile menu on window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeMobileMenu();
            }
        });

        // Scroll to top function
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Loading spinner functions
        function showLoading() {
            document.getElementById('loadingSpinner').classList.add('active');
        }

        function hideLoading() {
            document.getElementById('loadingSpinner').classList.remove('active');
        }

        // Toast notification function
        function showToast(message, type = 'success') {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            toastContainer.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideInRight 0.3s reverse';
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }

        // Update cart count
        function updateCartCount(count) {
            const cartBadge = document.getElementById('cartCount');
            if (cartBadge) {
                cartBadge.textContent = count;
                cartBadge.style.animation = 'pulse 0.5s';
                setTimeout(() => {
                    cartBadge.style.animation = 'pulse 2s infinite';
                }, 500);
            }
        }

        // Add to cart function
        function addToCart(serviceId, serviceName, price) {
            showLoading();
            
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
                hideLoading();
                if (data.success) {
                    updateCartCount(data.cart_count);
                    showToast(serviceName + ' added to cart!', 'success');
                    
                    // Animate cart icon
                    const cartIcon = document.querySelector('.cart-icon');
                    cartIcon.style.transform = 'scale(1.2)';
                    setTimeout(() => {
                        cartIcon.style.transform = 'scale(1)';
                    }, 200);
                } else {
                    showToast(data.message || 'Failed to add to cart', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showToast('Network error. Please try again.', 'error');
                console.error('Error:', error);
            });
        }

        // ===== LIVE SEARCH FUNCTIONALITY =====
        const searchInput = document.getElementById('globalSearchInput');
        const liveResults = document.getElementById('liveSearchResults');
        const searchForm = document.getElementById('globalSearchForm');
        
        if (searchInput) {
            let searchTimeout;
            let previousTerm = '';
            
            searchInput.addEventListener('input', function() {
                const term = this.value.trim();
                
                // Don't search if term is too short or hasn't changed
                if (term.length < 2 || term === previousTerm) {
                    if (term.length < 2) {
                        liveResults.classList.remove('active');
                    }
                    return;
                }
                
                previousTerm = term;
                
                // Clear previous timeout
                clearTimeout(searchTimeout);
                
                // Show loading state
                liveResults.innerHTML = '<div class="live-search-header"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
                liveResults.classList.add('active');
                
                // Set timeout to avoid too many requests
                searchTimeout = setTimeout(() => {
                    fetch(`ajax/live-search.php?term=${encodeURIComponent(term)}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.length > 0) {
                                displayLiveSearchResults(data, term);
                            } else {
                                liveResults.innerHTML = `
                                    <div class="no-results-search">
                                        <i class="fas fa-search"></i>
                                        <p>No results found for "${term}"</p>
                                        <small>Try different keywords</small>
                                    </div>
                                `;
                                liveResults.classList.add('active');
                            }
                        })
                        .catch(error => {
                            console.error('Search error:', error);
                            liveResults.innerHTML = '<div class="live-search-header">Error loading results</div>';
                        });
                }, 300);
            });
            
            // Handle form submission
            if (searchForm) {
                searchForm.addEventListener('submit', function(e) {
                    const input = this.querySelector('input[name="q"]');
                    if (!input.value.trim()) {
                        e.preventDefault();
                        showToast('Please enter a search term', 'warning');
                    }
                });
            }
            
            // Close live search when clicking outside
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !liveResults.contains(e.target)) {
                    liveResults.classList.remove('active');
                }
            });
            
            // Close on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    liveResults.classList.remove('active');
                }
            });
        }

        function displayLiveSearchResults(results, term) {
            let html = '<div class="live-search-header"><i class="fas fa-bolt"></i> Quick Results</div>';
            let serviceCount = 0;
            let providerCount = 0;
            
            results.forEach(item => {
                if (item.type === 'service' && serviceCount < 5) {
                    serviceCount++;
                    html += `
                        <a href="service-details.php?id=${item.id}" class="live-search-item">
                            <i class="${item.icon}"></i>
                            <div class="item-info">
                                <div class="item-title">${highlightText(item.display, term)}</div>
                                <div class="item-subtitle">
                                    <i class="fas fa-tag"></i> ${item.category_name}
                                </div>
                            </div>
                            <div class="item-price">₹${item.price}</div>
                        </a>
                    `;
                } else if (item.type === 'provider' && providerCount < 3) {
                    providerCount++;
                    html += `
                        <a href="provider-details.php?id=${item.id}" class="live-search-item">
                            <i class="${item.icon}"></i>
                            <div class="item-info">
                                <div class="item-title">${highlightText(item.display, term)}</div>
                                <div class="item-subtitle">
                                    <i class="fas fa-briefcase"></i> Professional
                                </div>
                            </div>
                        </a>
                    `;
                }
            });
            
            html += `<a href="search.php?q=${encodeURIComponent(term)}" class="live-search-view-all">View all results <i class="fas fa-arrow-right"></i></a>`;
            
            liveResults.innerHTML = html;
            liveResults.classList.add('active');
        }

        // Helper function to highlight search term
        function highlightText(text, term) {
            if (!term) return text;
            const regex = new RegExp(`(${term})`, 'gi');
            return text.replace(regex, '<mark style="background: #fff3cd; padding: 0 2px;">$1</mark>');
        }

        // Close dropdowns on outside click
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.dropdown')) {
                const dropdowns = document.querySelectorAll('.dropdown-menu.show');
                dropdowns.forEach(dropdown => {
                    dropdown.classList.remove('show');
                });
            }
        });

        // Prevent touch scrolling issues on mobile
        document.addEventListener('touchmove', function(e) {
            if (document.body.classList.contains('menu-open')) {
                e.preventDefault();
            }
        }, { passive: false });

        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            // Check for saved theme preference
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-theme');
            }
            
            // Set search input value from URL if present
            const urlParams = new URLSearchParams(window.location.search);
            const searchQ = urlParams.get('q');
            if (searchQ && searchInput) {
                searchInput.value = searchQ;
            }
        });
    </script>