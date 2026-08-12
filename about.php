<?php
$page_title = 'About Us - Your Trusted Service Partner';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Get company statistics (removed cities table reference)
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM users) as total_users,
                (SELECT COUNT(*) FROM providers) as total_providers,
                (SELECT COUNT(*) FROM bookings WHERE status = 'completed') as completed_bookings,
                (SELECT COUNT(*) FROM services) as total_services,
                (SELECT COALESCE(AVG(rating), 0) FROM providers WHERE rating > 0) as avg_provider_rating,
                (SELECT COUNT(*) FROM reviews) as total_reviews";
$stats_result = mysqli_query($conn, $stats_query);

// Check if query executed successfully
if ($stats_result) {
    $stats = mysqli_fetch_assoc($stats_result);
} else {
    // Fallback statistics if query fails
    $stats = [
        'total_users' => 5000,
        'total_providers' => 200,
        'completed_bookings' => 10000,
        'total_services' => 50,
        'avg_provider_rating' => 4.5,
        'total_reviews' => 2500
    ];
}

// Get team members (static data)
$team_members = [
    [
        'name' => 'Rajesh Kumar',
        'position' => 'Founder & CEO',
        'bio' => 'Former IIT Delhi graduate with 15+ years in service industry. Passionate about creating seamless service experiences.',
        'image' => 'team-1.jpg',
        'social' => ['facebook' => '#', 'linkedin' => '#', 'twitter' => '#']
    ],
    [
        'name' => 'Priya Sharma',
        'position' => 'Chief Operations Officer',
        'bio' => 'MBA from IIM Ahmedabad with expertise in operations management. Ensures quality service delivery.',
        'image' => 'team-2.jpg',
        'social' => ['facebook' => '#', 'linkedin' => '#', 'twitter' => '#']
    ],
    [
        'name' => 'Amit Patel',
        'position' => 'Technology Head',
        'bio' => 'Full-stack developer with 10+ years experience. Leads our tech team to build innovative solutions.',
        'image' => 'team-3.jpg',
        'social' => ['facebook' => '#', 'linkedin' => '#', 'twitter' => '#']
    ],
    [
        'name' => 'Sneha Reddy',
        'position' => 'Customer Success Head',
        'bio' => 'Dedicated to ensuring every customer has a 5-star experience. Leads our support team.',
        'image' => 'team-4.jpg',
        'social' => ['facebook' => '#', 'linkedin' => '#', 'twitter' => '#']
    ]
];

// Get testimonials from database
$testimonials_query = "SELECT r.*, u.name as user_name, u.city, s.service_name 
                       FROM reviews r
                       JOIN users u ON r.user_id = u.id
                       JOIN services s ON r.service_id = s.id
                       WHERE r.rating >= 4
                       ORDER BY r.created_at DESC
                       LIMIT 6";
$testimonials_result = mysqli_query($conn, $testimonials_query);
$testimonials = [];

if ($testimonials_result && mysqli_num_rows($testimonials_result) > 0) {
    while ($row = mysqli_fetch_assoc($testimonials_result)) {
        $testimonials[] = $row;
    }
}

// If no testimonials, use sample data
if (empty($testimonials)) {
    $testimonials = [
        [
            'user_name' => 'Rajesh Kumar',
            'city' => 'Mumbai',
            'service_name' => 'Plumbing Services',
            'rating' => 5,
            'comment' => 'Excellent service! The plumber was very professional and fixed all issues quickly. Highly recommended!'
        ],
        [
            'user_name' => 'Priya Sharma',
            'city' => 'Delhi',
            'service_name' => 'Home Cleaning',
            'rating' => 5,
            'comment' => 'Great experience with the cleaning service. My house looks spotless! Will definitely book again.'
        ],
        [
            'user_name' => 'Amit Patel',
            'city' => 'Bangalore',
            'service_name' => 'Electrical Repair',
            'rating' => 4,
            'comment' => 'Very professional electrician. Fixed all issues at a reasonable price. Slightly delayed but quality work.'
        ],
        [
            'user_name' => 'Sneha Reddy',
            'city' => 'Hyderabad',
            'service_name' => 'AC Service',
            'rating' => 5,
            'comment' => 'Best AC service in town! Quick response and thorough servicing. My AC is working like new.'
        ],
        [
            'user_name' => 'Vikram Singh',
            'city' => 'Pune',
            'service_name' => 'Car Mechanic',
            'rating' => 5,
            'comment' => 'Great mechanic! Diagnosed the problem accurately and fixed it at a reasonable price.'
        ],
        [
            'user_name' => 'Anita Desai',
            'city' => 'Chennai',
            'service_name' => 'Salon at Home',
            'rating' => 5,
            'comment' => 'Loved the salon service! The stylist was very skilled and punctual. Will book again.'
        ]
    ];
}

// Static list of cities (instead of querying database)
$cities = ['Mumbai', 'Delhi', 'Bangalore', 'Hyderabad', 'Chennai', 'Kolkata', 'Pune', 'Ahmedabad', 'Jaipur', 'Lucknow', 'Chandigarh', 'Bhopal', 'Indore', 'Nagpur', 'Patna'];
?>

<style>
    /* ===== ABOUT PAGE STYLES ===== */
    .about-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 100px 0;
        color: #fff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .about-hero::before {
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

    .about-hero h1 {
        font-size: 52px;
        font-weight: 800;
        margin-bottom: 20px;
        position: relative;
        z-index: 1;
    }

    .about-hero p {
        font-size: 20px;
        max-width: 700px;
        margin: 0 auto;
        opacity: 0.95;
        position: relative;
        z-index: 1;
    }

    /* ===== MISSION SECTION ===== */
    .mission-section {
        padding: 80px 0;
        background: #fff;
    }

    .mission-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 50px;
        align-items: center;
    }

    .mission-content h2 {
        font-size: 36px;
        font-weight: 700;
        margin-bottom: 25px;
        color: #1e1e2c;
        position: relative;
    }

    .mission-content h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 80px;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        border-radius: 2px;
    }

    .mission-content p {
        font-size: 16px;
        line-height: 1.8;
        color: #4a5568;
        margin-bottom: 20px;
    }

    .mission-stats {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
        margin-top: 40px;
    }

    .stat-box {
        text-align: center;
        padding: 25px;
        background: #f8fafc;
        border-radius: 15px;
        transition: all 0.3s;
    }

    .stat-box:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .stat-box i {
        font-size: 40px;
        color: #667eea;
        margin-bottom: 15px;
    }

    .stat-box h3 {
        font-size: 32px;
        font-weight: 800;
        color: #1e1e2c;
        margin-bottom: 5px;
    }

    .stat-box p {
        color: #718096;
        font-size: 14px;
        margin: 0;
    }

    .mission-image {
        position: relative;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 30px 60px rgba(0,0,0,0.2);
    }

    .mission-image img {
        width: 100%;
        height: auto;
        display: block;
        transition: transform 0.5s;
    }

    .mission-image:hover img {
        transform: scale(1.05);
    }

    .mission-image .video-btn {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 80px;
        height: 80px;
        background: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #667eea;
        font-size: 30px;
        cursor: pointer;
        animation: pulse 2s infinite;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    }

    @keyframes pulse {
        0% { transform: translate(-50%, -50%) scale(1); }
        50% { transform: translate(-50%, -50%) scale(1.1); }
        100% { transform: translate(-50%, -50%) scale(1); }
    }

    /* ===== VALUES SECTION ===== */
    .values-section {
        padding: 80px 0;
        background: #f8fafc;
    }

    .section-header {
        text-align: center;
        margin-bottom: 60px;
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
        font-size: 18px;
        color: #718096;
        max-width: 600px;
        margin: 0 auto;
    }

    .values-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
    }

    .value-card {
        background: #fff;
        padding: 35px 25px;
        border-radius: 15px;
        text-align: center;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .value-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(102,126,234,0.15);
    }

    .value-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea20, #764ba220);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 25px;
        transition: all 0.3s;
    }

    .value-card:hover .value-icon {
        background: linear-gradient(135deg, #667eea, #764ba2);
    }

    .value-icon i {
        font-size: 40px;
        color: #667eea;
        transition: all 0.3s;
    }

    .value-card:hover .value-icon i {
        color: #fff;
    }

    .value-card h3 {
        font-size: 20px;
        font-weight: 600;
        margin-bottom: 15px;
        color: #1e1e2c;
    }

    .value-card p {
        color: #718096;
        font-size: 14px;
        line-height: 1.6;
        margin: 0;
    }

    /* ===== TEAM SECTION ===== */
    .team-section {
        padding: 80px 0;
        background: #fff;
    }

    .team-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
    }

    .team-card {
        background: #fff;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .team-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(102,126,234,0.15);
    }

    .team-image {
        height: 250px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        position: relative;
        overflow: hidden;
    }

    .team-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s;
    }

    .team-card:hover .team-image img {
        transform: scale(1.1);
    }

    .team-image .placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 80px;
        font-weight: 700;
        color: rgba(255,255,255,0.3);
    }

    .team-social {
        position: absolute;
        bottom: -40px;
        left: 0;
        right: 0;
        display: flex;
        justify-content: center;
        gap: 10px;
        padding: 15px;
        background: rgba(255,255,255,0.9);
        backdrop-filter: blur(5px);
        transition: bottom 0.3s;
    }

    .team-card:hover .team-social {
        bottom: 0;
    }

    .team-social a {
        width: 35px;
        height: 35px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.3s;
    }

    .team-social a:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(102,126,234,0.4);
    }

    .team-info {
        padding: 20px;
        text-align: center;
    }

    .team-info h3 {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 5px;
        color: #1e1e2c;
    }

    .team-info .position {
        color: #667eea;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 10px;
    }

    .team-info p {
        color: #718096;
        font-size: 13px;
        line-height: 1.6;
        margin: 0;
    }

    /* ===== TIMELINE SECTION ===== */
    .timeline-section {
        padding: 80px 0;
        background: linear-gradient(135deg, #667eea10, #764ba210);
    }

    .timeline {
        position: relative;
        max-width: 1000px;
        margin: 0 auto;
    }

    .timeline::after {
        content: '';
        position: absolute;
        width: 4px;
        background: linear-gradient(180deg, #667eea, #764ba2);
        top: 0;
        bottom: 0;
        left: 50%;
        margin-left: -2px;
        border-radius: 2px;
    }

    .timeline-item {
        padding: 10px 40px;
        position: relative;
        width: 50%;
        box-sizing: border-box;
    }

    .timeline-item::after {
        content: '';
        position: absolute;
        width: 20px;
        height: 20px;
        background: #fff;
        border: 4px solid #667eea;
        border-radius: 50%;
        top: 15px;
        z-index: 1;
    }

    .timeline-item.left {
        left: 0;
    }

    .timeline-item.right {
        left: 50%;
    }

    .timeline-item.left::after {
        right: -10px;
    }

    .timeline-item.right::after {
        left: -10px;
    }

    .timeline-content {
        padding: 30px;
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        position: relative;
    }

    .timeline-content h3 {
        font-size: 20px;
        font-weight: 600;
        color: #1e1e2c;
        margin-bottom: 5px;
    }

    .timeline-content .date {
        color: #667eea;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 15px;
        display: block;
    }

    .timeline-content p {
        color: #718096;
        font-size: 14px;
        line-height: 1.6;
        margin: 0;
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
    }

    .testimonial-card {
        background: #f8fafc;
        padding: 30px;
        border-radius: 15px;
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .testimonial-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .testimonial-rating {
        color: #ffd700;
        margin-bottom: 20px;
    }

    .testimonial-rating i {
        margin-right: 3px;
        font-size: 16px;
    }

    .testimonial-text {
        color: #4a5568;
        font-size: 15px;
        line-height: 1.8;
        margin-bottom: 20px;
        font-style: italic;
    }

    .testimonial-author {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .author-avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-weight: 600;
        font-size: 18px;
    }

    .author-info h4 {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 3px;
        color: #1e1e2c;
    }

    .author-info p {
        color: #718096;
        font-size: 12px;
        margin: 0;
    }

    /* ===== CITIES SECTION ===== */
    .cities-section {
        padding: 60px 0;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
    }

    .cities-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 15px;
        text-align: center;
    }

    .city-item {
        padding: 20px 10px;
        background: rgba(255,255,255,0.1);
        border-radius: 10px;
        backdrop-filter: blur(5px);
        transition: all 0.3s;
        cursor: pointer;
    }

    .city-item:hover {
        background: rgba(255,255,255,0.2);
        transform: translateY(-5px);
    }

    .city-item i {
        font-size: 30px;
        margin-bottom: 10px;
        display: block;
    }

    .city-item span {
        font-size: 14px;
        font-weight: 500;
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

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1024px) {
        .values-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .team-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .testimonials-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .cities-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .about-hero h1 {
            font-size: 36px;
        }
        
        .about-hero p {
            font-size: 16px;
        }
        
        .mission-grid {
            grid-template-columns: 1fr;
            gap: 30px;
        }
        
        .mission-content h2 {
            font-size: 28px;
        }
        
        .mission-stats {
            grid-template-columns: 1fr;
        }
        
        .values-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .team-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .team-image {
            height: 200px;
        }
        
        .testimonials-grid {
            grid-template-columns: 1fr;
        }
        
        .cities-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .timeline::after {
            left: 31px;
        }
        
        .timeline-item {
            width: 100%;
            padding-left: 70px;
            padding-right: 25px;
        }
        
        .timeline-item.right {
            left: 0;
        }
        
        .timeline-item.left::after,
        .timeline-item.right::after {
            left: 21px;
        }
    }

    @media (max-width: 480px) {
        .values-grid {
            grid-template-columns: 1fr;
        }
        
        .team-grid {
            grid-template-columns: 1fr;
        }
        
        .cities-grid {
            grid-template-columns: 1fr;
        }
        
        .cta-content h2 {
            font-size: 28px;
        }
        
        .cta-buttons {
            flex-direction: column;
        }
        
        .btn-cta-primary,
        .btn-cta-secondary {
            width: 100%;
        }
    }
</style>

<!-- About Hero Section -->
<section class="about-hero">
    <div class="container">
        <h1 data-aos="fade-up">About ServiceBooking</h1>
        <p data-aos="fade-up" data-aos-delay="100">
            We're on a mission to transform how you access professional home services. 
            Trust, quality, and convenience are at the heart of everything we do.
        </p>
    </div>
</section>

<!-- Mission Section -->
<section class="mission-section">
    <div class="container">
        <div class="mission-grid">
            <div class="mission-content" data-aos="fade-right">
                <h2>Our Mission</h2>
                <p>At ServiceBooking, we believe that getting quality home services should be simple, reliable, and stress-free. Our mission is to connect you with trusted professionals who deliver exceptional service, right at your doorstep.</p>
                <p>Founded in 2020, we've grown from a small startup to a trusted platform serving thousands of happy customers across India. Our team works tirelessly to ensure that every booking meets our high standards of quality and professionalism.</p>
                
                <div class="mission-stats">
                    <div class="stat-box">
                        <i class="fas fa-users"></i>
                        <h3><?php echo number_format($stats['total_users']); ?>+</h3>
                        <p>Happy Customers</p>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-user-tie"></i>
                        <h3><?php echo number_format($stats['total_providers']); ?>+</h3>
                        <p>Expert Professionals</p>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-calendar-check"></i>
                        <h3><?php echo number_format($stats['completed_bookings']); ?>+</h3>
                        <p>Jobs Completed</p>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-star"></i>
                        <h3><?php echo number_format($stats['avg_provider_rating'], 1); ?></h3>
                        <p>Average Rating</p>
                    </div>
                </div>
            </div>
            
            <div class="mission-image" data-aos="fade-left">
                <img src="https://images.unsplash.com/photo-1556761175-b413da4baf72?ixlib=rb-1.2.1&auto=format&fit=crop&w=1000&q=80" 
                     alt="Our Team Working"
                     onerror="this.src='https://via.placeholder.com/600x400?text=Our+Team'">
                <div class="video-btn">
                    <i class="fas fa-play"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Values Section -->
<section class="values-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>Our Core Values</h2>
            <p>The principles that guide everything we do</p>
        </div>
        
        <div class="values-grid">
            <div class="value-card" data-aos="fade-up" data-aos-delay="0">
                <div class="value-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Trust & Safety</h3>
                <p>Every professional is verified and background-checked. Your safety is our top priority.</p>
            </div>
            
            <div class="value-card" data-aos="fade-up" data-aos-delay="50">
                <div class="value-icon">
                    <i class="fas fa-medal"></i>
                </div>
                <h3>Quality Service</h3>
                <p>We maintain high standards through regular quality checks and customer feedback.</p>
            </div>
            
            <div class="value-card" data-aos="fade-up" data-aos-delay="100">
                <div class="value-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3>On-Time Delivery</h3>
                <p>We value your time. Our professionals arrive on schedule, every time.</p>
            </div>
            
            <div class="value-card" data-aos="fade-up" data-aos-delay="150">
                <div class="value-icon">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
                <h3>Customer First</h3>
                <p>Your satisfaction drives us. We go the extra mile to make you happy.</p>
            </div>
        </div>
    </div>
</section>

<!-- Team Section -->
<section class="team-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>Meet Our Leadership</h2>
            <p>The passionate people behind ServiceBooking</p>
        </div>
        
        <div class="team-grid">
            <?php foreach ($team_members as $index => $member): ?>
            <div class="team-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                <div class="team-image">
                    <div class="placeholder">
                        <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                    </div>
                    <div class="team-social">
                        <a href="<?php echo $member['social']['facebook']; ?>"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo $member['social']['linkedin']; ?>"><i class="fab fa-linkedin-in"></i></a>
                        <a href="<?php echo $member['social']['twitter']; ?>"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="team-info">
                    <h3><?php echo $member['name']; ?></h3>
                    <div class="position"><?php echo $member['position']; ?></div>
                    <p><?php echo $member['bio']; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Timeline Section -->
<section class="timeline-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>Our Journey</h2>
            <p>How we grew to become India's trusted service platform</p>
        </div>
        
        <div class="timeline">
            <div class="timeline-item left" data-aos="fade-right">
                <div class="timeline-content">
                    <h3>The Beginning</h3>
                    <span class="date">January 2020</span>
                    <p>ServiceBooking was founded with a simple idea: make home services accessible, reliable, and hassle-free for everyone.</p>
                </div>
            </div>
            
            <div class="timeline-item right" data-aos="fade-left">
                <div class="timeline-content">
                    <h3>First 1000 Customers</h3>
                    <span class="date">June 2020</span>
                    <p>Within 6 months, we served our 1000th happy customer across Mumbai and Delhi.</p>
                </div>
            </div>
            
            <div class="timeline-item left" data-aos="fade-right">
                <div class="timeline-content">
                    <h3>Expansion to 10 Cities</h3>
                    <span class="date">March 2021</span>
                    <p>We expanded our services to 10 major cities including Bangalore, Chennai, and Hyderabad.</p>
                </div>
            </div>
            
            <div class="timeline-item right" data-aos="fade-left">
                <div class="timeline-content">
                    <h3>100+ Verified Professionals</h3>
                    <span class="date">September 2021</span>
                    <p>Our network grew to over 100 verified professionals across various service categories.</p>
                </div>
            </div>
            
            <div class="timeline-item left" data-aos="fade-right">
                <div class="timeline-content">
                    <h3>Mobile App Launch</h3>
                    <span class="date">January 2022</span>
                    <p>Launched our mobile app on iOS and Android for even easier booking experience.</p>
                </div>
            </div>
            
            <div class="timeline-item right" data-aos="fade-left">
                <div class="timeline-content">
                    <h3>10,000 Bookings Milestone</h3>
                    <span class="date">December 2022</span>
                    <p>Celebrated completing 10,000 successful bookings with an average rating of 4.8 stars.</p>
                </div>
            </div>
            
            <div class="timeline-item left" data-aos="fade-right">
                <div class="timeline-content">
                    <h3>Today & Beyond</h3>
                    <span class="date">2023</span>
                    <p>Continuing to grow and innovate, with plans to expand to 50+ cities and introduce new service categories.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <h2>What Our Customers Say</h2>
            <p>Real experiences from real people</p>
        </div>
        
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $index => $testimonial): ?>
            <div class="testimonial-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                <div class="testimonial-rating">
                    <?php for($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star<?php echo $i <= $testimonial['rating'] ? '' : '-o'; ?>"></i>
                    <?php endfor; ?>
                </div>
                <div class="testimonial-text">
                    "<?php echo htmlspecialchars($testimonial['comment']); ?>"
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <?php echo strtoupper(substr($testimonial['user_name'], 0, 1)); ?>
                    </div>
                    <div class="author-info">
                        <h4><?php echo htmlspecialchars($testimonial['user_name']); ?></h4>
                        <p><?php echo htmlspecialchars($testimonial['city'] ?? 'India'); ?> • <?php echo htmlspecialchars($testimonial['service_name']); ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Cities Section -->
<section class="cities-section">
    <div class="container">
        <div class="section-header" style="color: #fff;" data-aos="fade-up">
            <h2 style="color: #fff;">We're in Your City</h2>
            <p style="color: rgba(255,255,255,0.9);">Available across major cities in India</p>
        </div>
        
        <div class="cities-grid">
            <?php foreach ($cities as $city): ?>
            <div class="city-item" data-aos="zoom-in" data-aos-delay="<?php echo rand(0, 100); ?>">
                <i class="fas fa-map-marker-alt"></i>
                <span><?php echo $city; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <div class="cta-content" data-aos="fade-up">
            <h2>Ready to experience the best home services?</h2>
            <p>Join thousands of happy customers who trust us for their home service needs.</p>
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

<script>
    // Initialize AOS
    AOS.init({
        duration: 1000,
        once: true,
        offset: 100,
        disable: function() {
            return window.innerWidth < 768;
        }
    });

    // Video modal functionality
    document.querySelector('.video-btn')?.addEventListener('click', function() {
        // You can replace this with actual video modal
        alert('Company introduction video would play here');
    });

    // City item click
    document.querySelectorAll('.city-item').forEach(item => {
        item.addEventListener('click', function() {
            const city = this.querySelector('span').textContent;
            window.location.href = `services.php?city=${encodeURIComponent(city)}`;
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>