<?php
$page_title = 'Contact Us - Get in Touch';
require_once 'includes/config.php';
require_once 'includes/header.php';

// Handle contact form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_contact'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $subject = sanitize($_POST['subject']);
    $message = sanitize($_POST['message']);
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    
    if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Valid 10-digit phone number is required';
    }
    
    if (empty($subject)) {
        $errors[] = 'Subject is required';
    }
    
    if (empty($message)) {
        $errors[] = 'Message is required';
    }
    
    if (empty($errors)) {
        // Save to database (create a contacts table if needed)
        $query = "INSERT INTO contact_messages (name, email, phone, subject, message, created_at) 
                  VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $phone, $subject, $message);
        
        if (mysqli_stmt_execute($stmt)) {
            $success_message = 'Thank you for contacting us! We will get back to you soon.';
            
            // Send email notification (optional)
            $to = "support@servicebooking.com";
            $email_subject = "New Contact Form Submission: $subject";
            $email_message = "Name: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$message";
            $headers = "From: $email";
            
            // Uncomment to enable email
            // mail($to, $email_subject, $email_message, $headers);
        } else {
            $error_message = 'Failed to send message. Please try again.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Get contact information from settings or use defaults
$contact_email = getSetting('contact_email', 'support@servicebooking.com');
$contact_phone = getSetting('contact_phone', '+91 98765 43210');
$contact_address = getSetting('contact_address', '123 Business Park, Andheri East, Mumbai - 400093');
$contact_hours = getSetting('contact_hours', 'Monday - Saturday: 9:00 AM - 8:00 PM');
$map_api_key = 'YOUR_GOOGLE_MAPS_API_KEY'; // Replace with actual API key
?>

<style>
    /* ===== CONTACT PAGE STYLES ===== */
    .contact-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 80px 0;
        color: #fff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .contact-hero::before {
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

    .contact-hero h1 {
        font-size: 48px;
        font-weight: 800;
        margin-bottom: 15px;
        position: relative;
        z-index: 1;
    }

    .contact-hero p {
        font-size: 18px;
        max-width: 600px;
        margin: 0 auto;
        opacity: 0.95;
        position: relative;
        z-index: 1;
    }

    /* ===== CONTACT INFO SECTION ===== */
    .contact-info-section {
        padding: 60px 0;
        background: #fff;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
    }

    .info-card {
        background: #f8fafc;
        padding: 35px 25px;
        border-radius: 15px;
        text-align: center;
        transition: all 0.3s;
        border: 1px solid rgba(0,0,0,0.05);
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }

    .info-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(102,126,234,0.15);
    }

    .info-icon {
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

    .info-card:hover .info-icon {
        background: linear-gradient(135deg, #667eea, #764ba2);
    }

    .info-icon i {
        font-size: 35px;
        color: #667eea;
        transition: all 0.3s;
    }

    .info-card:hover .info-icon i {
        color: #fff;
    }

    .info-card h3 {
        font-size: 20px;
        font-weight: 600;
        margin-bottom: 10px;
        color: #1e1e2c;
    }

    .info-card p {
        color: #718096;
        font-size: 15px;
        line-height: 1.6;
        margin: 0;
    }

    .info-card .phone-link {
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
    }

    .info-card .phone-link:hover {
        color: #764ba2;
    }

    /* ===== CONTACT FORM & MAP SECTION ===== */
    .contact-form-section {
        padding: 60px 0;
        background: #f8fafc;
    }

    .contact-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
    }

    /* Form Styles */
    .form-container {
        background: #fff;
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }

    .form-container h2 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 30px;
        color: #1e1e2c;
        position: relative;
    }

    .form-container h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 60px;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        border-radius: 2px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #1e1e2c;
        font-size: 14px;
    }

    .form-group label i {
        color: #667eea;
        margin-right: 5px;
    }

    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        font-size: 15px;
        transition: all 0.3s;
        font-family: 'Poppins', sans-serif;
    }

    .form-control:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
    }

    textarea.form-control {
        resize: vertical;
        min-height: 120px;
    }

    .btn-submit {
        width: 100%;
        padding: 15px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .btn-submit:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(102,126,234,0.4);
    }

    .btn-submit i {
        font-size: 18px;
    }

    /* Alert Messages */
    .alert {
        padding: 15px 20px;
        border-radius: 10px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 10px;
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

    /* Map Container */
    .map-container {
        background: #fff;
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .map-container h2 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 30px;
        color: #1e1e2c;
        position: relative;
    }

    .map-container h2::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 60px;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        border-radius: 2px;
    }

    .map-wrapper {
        flex: 1;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 25px;
        min-height: 300px;
    }

    .map-wrapper iframe {
        width: 100%;
        height: 100%;
        border: 0;
    }

    .business-hours {
        background: #f8fafc;
        padding: 20px;
        border-radius: 10px;
    }

    .business-hours h3 {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 15px;
        color: #1e1e2c;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .business-hours h3 i {
        color: #667eea;
    }

    .hours-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px dashed #e9ecef;
    }

    .hours-item:last-child {
        border-bottom: none;
    }

    .hours-day {
        font-weight: 500;
        color: #1e1e2c;
    }

    .hours-time {
        color: #667eea;
        font-weight: 500;
    }

    /* ===== FAQ SECTION ===== */
    .faq-section {
        padding: 60px 0;
        background: #fff;
    }

    .faq-grid {
        max-width: 800px;
        margin: 0 auto;
    }

    .faq-item {
        background: #f8fafc;
        border-radius: 15px;
        margin-bottom: 15px;
        overflow: hidden;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .faq-question {
        padding: 20px 25px;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s;
    }

    .faq-question:hover {
        background: rgba(102,126,234,0.05);
    }

    .faq-question h3 {
        font-size: 16px;
        font-weight: 600;
        color: #1e1e2c;
        margin: 0;
    }

    .faq-question i {
        color: #667eea;
        transition: transform 0.3s;
    }

    .faq-item.active .faq-question i {
        transform: rotate(180deg);
    }

    .faq-answer {
        padding: 0 25px;
        max-height: 0;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .faq-item.active .faq-answer {
        padding: 0 25px 20px;
        max-height: 200px;
    }

    .faq-answer p {
        color: #718096;
        font-size: 14px;
        line-height: 1.6;
        margin: 0;
    }

    /* ===== SOCIAL SECTION ===== */
    .social-section {
        padding: 40px 0;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        text-align: center;
    }

    .social-section h2 {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 15px;
    }

    .social-section p {
        font-size: 16px;
        opacity: 0.95;
        margin-bottom: 30px;
    }

    .social-links {
        display: flex;
        justify-content: center;
        gap: 20px;
        flex-wrap: wrap;
    }

    .social-link {
        width: 60px;
        height: 60px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 24px;
        text-decoration: none;
        transition: all 0.3s;
        backdrop-filter: blur(5px);
    }

    .social-link:hover {
        background: #fff;
        color: #667eea;
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1024px) {
        .info-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .contact-grid {
            grid-template-columns: 1fr;
            gap: 30px;
        }
    }

    @media (max-width: 768px) {
        .contact-hero h1 {
            font-size: 36px;
        }
        
        .contact-hero p {
            font-size: 16px;
        }
        
        .info-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .form-row {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .form-container,
        .map-container {
            padding: 25px;
        }
        
        .form-container h2,
        .map-container h2 {
            font-size: 24px;
        }
        
        .social-link {
            width: 50px;
            height: 50px;
            font-size: 20px;
        }
    }

    @media (max-width: 480px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .contact-hero h1 {
            font-size: 28px;
        }
        
        .business-hours .hours-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }
        
        .social-links {
            gap: 10px;
        }
        
        .social-link {
            width: 45px;
            height: 45px;
            font-size: 18px;
        }
    }
</style>

<!-- Contact Hero Section -->
<section class="contact-hero">
    <div class="container">
        <h1 data-aos="fade-up">Get in Touch</h1>
        <p data-aos="fade-up" data-aos-delay="100">
            Have questions? We're here to help! Reach out to us anytime.
        </p>
    </div>
</section>

<!-- Contact Info Section -->
<section class="contact-info-section">
    <div class="container">
        <div class="info-grid">
            <div class="info-card" data-aos="fade-up">
                <div class="info-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <h3>Call Us</h3>
                <p>
                    <a href="tel:<?php echo str_replace(' ', '', $contact_phone); ?>" class="phone-link">
                        <?php echo $contact_phone; ?>
                    </a>
                </p>
                <p style="font-size: 13px; margin-top: 5px;">24/7 Customer Support</p>
            </div>
            
            <div class="info-card" data-aos="fade-up" data-aos-delay="50">
                <div class="info-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h3>Email Us</h3>
                <p>
                    <a href="mailto:<?php echo $contact_email; ?>" class="phone-link">
                        <?php echo $contact_email; ?>
                    </a>
                </p>
                <p style="font-size: 13px; margin-top: 5px;">We reply within 24 hours</p>
            </div>
            
            <div class="info-card" data-aos="fade-up" data-aos-delay="100">
                <div class="info-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h3>Visit Us</h3>
                <p><?php echo $contact_address; ?></p>
            </div>
            
            <div class="info-card" data-aos="fade-up" data-aos-delay="150">
                <div class="info-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3>Business Hours</h3>
                <p><?php echo $contact_hours; ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Contact Form & Map Section -->
<section class="contact-form-section">
    <div class="container">
        <div class="contact-grid">
            <!-- Contact Form -->
            <div class="form-container" data-aos="fade-right">
                <h2>Send us a Message</h2>
                
                <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="contactForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Your Name *</label>
                            <input type="text" name="name" class="form-control" 
                                   placeholder="Enter your full name" required
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="email" class="form-control" 
                                   placeholder="Enter your email" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone *</label>
                            <input type="tel" name="phone" class="form-control" 
                                   placeholder="10-digit mobile number" pattern="[0-9]{10}" required
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Subject *</label>
                            <input type="text" name="subject" class="form-control" 
                                   placeholder="What is this about?" required
                                   value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Message *</label>
                        <textarea name="message" class="form-control" 
                                  placeholder="Write your message here..." required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" name="submit_contact" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
            
            <!-- Map & Hours -->
            <div class="map-container" data-aos="fade-left">
                <h2>Find Us Here</h2>
                
                <div class="map-wrapper">
                    <!-- Google Maps Embed -->
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3769.7475474840593!2d72.87746731490226!3d19.116956987059845!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3be7c97c5a1b3b5d%3A0xbbf4f7b7b7b7b7b7!2sAndheri%20East%2C%20Mumbai%2C%20Maharashtra!5e0!3m2!1sen!2sin!4v1620000000000!5m2!1sen!2sin"
                        allowfullscreen="" 
                        loading="lazy">
                    </iframe>
                </div>
                
                <div class="business-hours">
                    <h3><i class="fas fa-clock"></i> Business Hours</h3>
                    <div class="hours-item">
                        <span class="hours-day">Monday - Friday</span>
                        <span class="hours-time">9:00 AM - 8:00 PM</span>
                    </div>
                    <div class="hours-item">
                        <span class="hours-day">Saturday</span>
                        <span class="hours-time">10:00 AM - 6:00 PM</span>
                    </div>
                    <div class="hours-item">
                        <span class="hours-day">Sunday</span>
                        <span class="hours-time">Closed</span>
                    </div>
                    <div class="hours-item">
                        <span class="hours-day">Emergency Support</span>
                        <span class="hours-time">24/7 Available</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="faq-section">
    <div class="container">
        <div class="section-header text-center" data-aos="fade-up">
            <h2>Frequently Asked Questions</h2>
            <p>Quick answers to common questions</p>
        </div>
        
        <div class="faq-grid">
            <div class="faq-item" data-aos="fade-up">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>How do I book a service?</h3>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Simply browse our services, select the one you need, choose your preferred date and time, and confirm your booking. You'll receive a confirmation via email and SMS.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="50">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>Are your professionals verified?</h3>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Yes! All our professionals undergo thorough background verification, identity checks, and skill assessments before they can join our platform.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="100">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>What if I need to cancel my booking?</h3>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>You can cancel up to 2 hours before the scheduled time for a full refund. Cancellations within 2 hours may incur a small fee.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="150">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>Do you offer any warranty on services?</h3>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Yes, we offer a 30-day service warranty on most services. If you're not satisfied, we'll send someone back to fix it at no extra cost.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="200">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    <h3>How do I make payment?</h3>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>We accept multiple payment methods including cash, credit/debit cards, UPI (Google Pay, PhonePe, Paytm), and net banking.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Social Media Section -->
<section class="social-section">
    <div class="container">
        <h2 data-aos="fade-up">Connect With Us</h2>
        <p data-aos="fade-up" data-aos-delay="50">Follow us on social media for updates, offers, and tips</p>
        
        <div class="social-links" data-aos="fade-up" data-aos-delay="100">
            <a href="#" class="social-link" target="_blank">
                <i class="fab fa-facebook-f"></i>
            </a>
            <a href="#" class="social-link" target="_blank">
                <i class="fab fa-twitter"></i>
            </a>
            <a href="#" class="social-link" target="_blank">
                <i class="fab fa-instagram"></i>
            </a>
            <a href="#" class="social-link" target="_blank">
                <i class="fab fa-linkedin-in"></i>
            </a>
            <a href="#" class="social-link" target="_blank">
                <i class="fab fa-youtube"></i>
            </a>
            <a href="#" class="social-link" target="_blank">
                <i class="fab fa-whatsapp"></i>
            </a>
        </div>
    </div>
</section>

<script>
    // Toggle FAQ
    function toggleFAQ(element) {
        const faqItem = element.closest('.faq-item');
        faqItem.classList.toggle('active');
    }

    // Form validation
    document.getElementById('contactForm')?.addEventListener('submit', function(e) {
        const phone = this.phone.value;
        if (!/^\d{10}$/.test(phone)) {
            e.preventDefault();
            alert('Please enter a valid 10-digit phone number');
        }
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // Open first FAQ by default
    document.addEventListener('DOMContentLoaded', function() {
        const firstFaq = document.querySelector('.faq-item');
        if (firstFaq) {
            firstFaq.classList.add('active');
        }
    });
</script>

<?php
// Create contact_messages table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    replied_at TIMESTAMP NULL,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

mysqli_query($conn, $create_table);

require_once 'includes/footer.php'; 
?>