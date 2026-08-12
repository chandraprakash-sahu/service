<?php
// Get current year for copyright
$current_year = date('Y');

// Function to get setting if config is loaded
function getFooterSetting($key, $default = '') {
    if (function_exists('getSetting')) {
        return getSetting($key, $default);
    }
    return $default;
}

// Get footer settings with fallbacks
$footer_description = getFooterSetting('footer_description', 'Your trusted partner for all home services. We connect you with verified professionals for quality service at your doorstep.');
$facebook_url = getFooterSetting('facebook_url', '#');
$twitter_url = getFooterSetting('twitter_url', '#');
$instagram_url = getFooterSetting('instagram_url', '#');
$linkedin_url = getFooterSetting('linkedin_url', '#');
$youtube_url = getFooterSetting('youtube_url', '#');
$contact_email = getFooterSetting('contact_email', 'support@servicebooking.com');
$contact_phone = getFooterSetting('contact_phone', '+91 98765 43210');
$contact_address = getFooterSetting('contact_address', '123 Business Park, Andheri East, Mumbai - 400093');
?>

<!-- Footer Section -->
<footer class="footer-section">
    <div class="footer-wave">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
            <path fill="#ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
        </svg>
    </div>
    
    <div class="footer-main">
        <div class="container">
            <div class="footer-grid">
                <!-- Company Info -->
                <div class="footer-col" data-aos="fade-up">
                    <div class="footer-logo">
                        <a href="index.php">
                            <i class="fas fa-tools"></i> Service<span>Booking</span>
                        </a>
                    </div>
                    <p class="footer-description">
                        <?php echo $footer_description; ?>
                    </p>
                    <div class="footer-social">
                        <h4>Follow Us</h4>
                        <div class="social-links">
                            <a href="<?php echo $facebook_url; ?>" class="social-link" target="_blank" aria-label="Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="<?php echo $twitter_url; ?>" class="social-link" target="_blank" aria-label="Twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="<?php echo $instagram_url; ?>" class="social-link" target="_blank" aria-label="Instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="<?php echo $linkedin_url; ?>" class="social-link" target="_blank" aria-label="LinkedIn">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <a href="<?php echo $youtube_url; ?>" class="social-link" target="_blank" aria-label="YouTube">
                                <i class="fab fa-youtube"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="footer-col" data-aos="fade-up" data-aos-delay="100">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="index.php"><i class="fas fa-chevron-right"></i> Home</a></li>
                        <li><a href="services.php"><i class="fas fa-chevron-right"></i> Services</a></li>
                        <li><a href="providers.php"><i class="fas fa-chevron-right"></i> Professionals</a></li>
                        <li><a href="about.php"><i class="fas fa-chevron-right"></i> About Us</a></li>
                        <li><a href="contact.php"><i class="fas fa-chevron-right"></i> Contact Us</a></li>
                        <li><a href="blog.php"><i class="fas fa-chevron-right"></i> Blog</a></li>
                    </ul>
                </div>

                <!-- Services Links -->
                <div class="footer-col" data-aos="fade-up" data-aos-delay="200">
                    <h4>Popular Services</h4>
                    <ul class="footer-links">
                        <li><a href="services.php?category=1"><i class="fas fa-chevron-right"></i> Plumbing</a></li>
                        <li><a href="services.php?category=2"><i class="fas fa-chevron-right"></i> Electrical</a></li>
                        <li><a href="services.php?category=3"><i class="fas fa-chevron-right"></i> Mechanics</a></li>
                        <li><a href="services.php?category=4"><i class="fas fa-chevron-right"></i> Cleaning</a></li>
                        <li><a href="services.php?category=5"><i class="fas fa-chevron-right"></i> Salon</a></li>
                        <li><a href="services.php?category=6"><i class="fas fa-chevron-right"></i> AC Repair</a></li>
                        <li><a href="services.php"><i class="fas fa-chevron-right"></i> All Services</a></li>
                    </ul>
                </div>

                <!-- Customer Support -->
                <div class="footer-col" data-aos="fade-up" data-aos-delay="300">
                    <h4>Customer Support</h4>
                    <ul class="footer-links">
                        <li><a href="faq.php"><i class="fas fa-chevron-right"></i> FAQ</a></li>
                        <li><a href="help-center.php"><i class="fas fa-chevron-right"></i> Help Center</a></li>
                        <li><a href="support.php"><i class="fas fa-chevron-right"></i> Support</a></li>
                        <li><a href="terms.php"><i class="fas fa-chevron-right"></i> Terms & Conditions</a></li>
                        <li><a href="privacy.php"><i class="fas fa-chevron-right"></i> Privacy Policy</a></li>
                        <li><a href="refund.php"><i class="fas fa-chevron-right"></i> Refund Policy</a></li>
                        <li><a href="sitemap.php"><i class="fas fa-chevron-right"></i> Sitemap</a></li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div class="footer-col" data-aos="fade-up" data-aos-delay="400">
                    <h4>Contact Info</h4>
                    <div class="footer-contact">
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo $contact_address; ?></span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-phone-alt"></i>
                            <a href="tel:<?php echo str_replace(' ', '', $contact_phone); ?>"><?php echo $contact_phone; ?></a>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <a href="mailto:<?php echo $contact_email; ?>"><?php echo $contact_email; ?></a>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-clock"></i>
                            <span>Mon - Sat: 9:00 AM - 8:00 PM</span>
                        </div>
                    </div>

                    <!-- Newsletter -->
                    <div class="footer-newsletter">
                        <h4>Newsletter</h4>
                        <p>Subscribe for offers and updates</p>
                        <form class="newsletter-form" id="footerNewsletterForm" onsubmit="event.preventDefault(); subscribeNewsletterFooter();">
                            <div class="newsletter-input-group">
                                <input type="email" id="footerEmail" placeholder="Your email address" required>
                                <button type="submit" aria-label="Subscribe">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                            <div id="footerNewsletterMessage" class="newsletter-message"></div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- App Download Section -->
            <div class="footer-app" data-aos="fade-up">
                <h4>Download Our App</h4>
                <div class="app-buttons">
                    <a href="#" class="app-btn" target="_blank">
                        <i class="fab fa-apple"></i>
                        <div class="app-btn-text">
                            <small>Download on</small>
                            <span>App Store</span>
                        </div>
                    </a>
                    <a href="#" class="app-btn" target="_blank">
                        <i class="fab fa-google-play"></i>
                        <div class="app-btn-text">
                            <small>Get it on</small>
                            <span>Google Play</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="footer-payment" data-aos="fade-up">
                <h4>We Accept</h4>
                <div class="payment-methods">
                    <span class="payment-method"><i class="fab fa-cc-visa"></i> Visa</span>
                    <span class="payment-method"><i class="fab fa-cc-mastercard"></i> Mastercard</span>
                    <span class="payment-method"><i class="fab fa-cc-amex"></i> Amex</span>
                    <span class="payment-method"><i class="fab fa-cc-paypal"></i> PayPal</span>
                    <span class="payment-method"><i class="fas fa-mobile-alt"></i> UPI</span>
                    <span class="payment-method"><i class="fas fa-university"></i> NetBanking</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <div class="container">
            <div class="footer-bottom-content">
                <div class="copyright">
                    &copy; <?php echo $current_year; ?> ServiceBooking. All rights reserved. | Designed with <i class="fas fa-heart" style="color: #ff6b6b;"></i> in India
                </div>
                <div class="footer-bottom-links">
                    <a href="terms.php">Terms</a>
                    <a href="privacy.php">Privacy</a>
                    <a href="cookies.php">Cookies</a>
                    <a href="sitemap.php">Sitemap</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Newsletter subscription handler script -->
<script>
function subscribeNewsletterFooter() {
    const email = document.getElementById('footerEmail').value.trim();
    const messageDiv = document.getElementById('footerNewsletterMessage');
    
    if (!email) {
        messageDiv.innerHTML = '<span class="error">Please enter your email</span>';
        return;
    }
    
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        messageDiv.innerHTML = '<span class="error">Please enter a valid email</span>';
        return;
    }
    
    // Show loading
    const submitBtn = document.querySelector('#footerNewsletterForm button');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    submitBtn.disabled = true;
    
    fetch('ajax/subscribe-newsletter.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ email: email })
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        
        if (data.success) {
            messageDiv.innerHTML = '<span class="success">Thank you for subscribing!</span>';
            document.getElementById('footerEmail').value = '';
            
            // Clear success message after 3 seconds
            setTimeout(() => {
                messageDiv.innerHTML = '';
            }, 3000);
        } else {
            messageDiv.innerHTML = '<span class="error">' + (data.message || 'Subscription failed') + '</span>';
        }
    })
    .catch(error => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        messageDiv.innerHTML = '<span class="error">Network error. Please try again.</span>';
        console.error('Error:', error);
    });
}

// Smooth scroll to top for anchor links
document.querySelectorAll('.footer-links a, .footer-bottom-links a').forEach(link => {
    link.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href.startsWith('#')) {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        }
    });
});
</script>

<style>
/* ===== FOOTER STYLES ===== */
.footer-section {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    color: #fff;
    position: relative;
    margin-top: 50px;
}

/* Wave Shape */
.footer-wave {
    position: absolute;
    top: -50px;
    left: 0;
    width: 100%;
    line-height: 0;
    overflow: hidden;
}

.footer-wave svg {
    display: block;
    width: 100%;
    height: 50px;
}

/* Footer Main */
.footer-main {
    padding: 60px 0 30px;
    position: relative;
}

.footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr 1.5fr;
    gap: 30px;
    margin-bottom: 40px;
}

/* Footer Columns */
.footer-col h4 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 25px;
    position: relative;
    color: #fff;
}

.footer-col h4::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: -8px;
    width: 40px;
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 2px;
}

/* Logo */
.footer-logo {
    margin-bottom: 20px;
}

.footer-logo a {
    font-size: 28px;
    font-weight: 800;
    text-decoration: none;
    color: #fff;
}

.footer-logo a i {
    color: #667eea;
    margin-right: 5px;
}

.footer-logo a span {
    color: #667eea;
}

.footer-description {
    color: #b0b0b0;
    line-height: 1.8;
    margin-bottom: 25px;
    font-size: 14px;
}

/* Social Links */
.footer-social h4 {
    font-size: 16px;
    margin-bottom: 15px;
}

.social-links {
    display: flex;
    gap: 12px;
}

.social-link {
    width: 40px;
    height: 40px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    text-decoration: none;
    transition: all 0.3s;
    font-size: 16px;
}

.social-link:hover {
    background: #667eea;
    transform: translateY(-3px);
}

/* Footer Links */
.footer-links {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-links li {
    margin-bottom: 12px;
}

.footer-links a {
    color: #b0b0b0;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
}

.footer-links a i {
    font-size: 12px;
    margin-right: 8px;
    color: #667eea;
    transition: all 0.3s;
}

.footer-links a:hover {
    color: #fff;
    transform: translateX(5px);
}

.footer-links a:hover i {
    color: #fff;
}

/* Contact Info */
.footer-contact {
    margin-bottom: 25px;
}

.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 15px;
    color: #b0b0b0;
    font-size: 14px;
}

.contact-item i {
    color: #667eea;
    font-size: 16px;
    margin-top: 3px;
}

.contact-item a {
    color: #b0b0b0;
    text-decoration: none;
    transition: color 0.3s;
}

.contact-item a:hover {
    color: #667eea;
}

/* Newsletter */
.footer-newsletter h4 {
    margin-bottom: 10px;
}

.footer-newsletter p {
    color: #b0b0b0;
    font-size: 13px;
    margin-bottom: 15px;
}

.newsletter-input-group {
    display: flex;
    gap: 10px;
}

.newsletter-input-group input {
    flex: 1;
    padding: 12px 15px;
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 8px;
    background: rgba(255,255,255,0.05);
    color: #fff;
    font-size: 14px;
    transition: all 0.3s;
}

.newsletter-input-group input:focus {
    outline: none;
    border-color: #667eea;
    background: rgba(255,255,255,0.1);
}

.newsletter-input-group input::placeholder {
    color: #666;
}

.newsletter-input-group button {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border: none;
    border-radius: 8px;
    color: #fff;
    cursor: pointer;
    transition: all 0.3s;
}

.newsletter-input-group button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102,126,234,0.4);
}

.newsletter-message {
    margin-top: 10px;
    font-size: 12px;
}

.newsletter-message .success {
    color: #4caf50;
}

.newsletter-message .error {
    color: #f44336;
}

/* App Download Section */
.footer-app {
    text-align: center;
    padding: 40px 0;
    border-top: 1px solid rgba(255,255,255,0.1);
    border-bottom: 1px solid rgba(255,255,255,0.1);
    margin-bottom: 30px;
}

.footer-app h4 {
    font-size: 20px;
    margin-bottom: 20px;
}

.app-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.app-btn {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 25px;
    background: rgba(255,255,255,0.1);
    border-radius: 50px;
    text-decoration: none;
    color: #fff;
    transition: all 0.3s;
}

.app-btn:hover {
    background: #667eea;
    transform: translateY(-3px);
}

.app-btn i {
    font-size: 24px;
}

.app-btn-text {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.app-btn-text small {
    font-size: 10px;
    opacity: 0.8;
}

.app-btn-text span {
    font-size: 14px;
    font-weight: 600;
}

/* Payment Methods */
.footer-payment {
    text-align: center;
    margin-bottom: 30px;
}

.footer-payment h4 {
    font-size: 16px;
    margin-bottom: 15px;
    color: #b0b0b0;
}

.payment-methods {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.payment-method {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #b0b0b0;
    font-size: 14px;
    transition: color 0.3s;
}

.payment-method:hover {
    color: #fff;
}

.payment-method i {
    font-size: 20px;
    color: #667eea;
}

/* Footer Bottom */
.footer-bottom {
    background: rgba(0,0,0,0.3);
    padding: 20px 0;
}

.footer-bottom-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.copyright {
    color: #b0b0b0;
    font-size: 13px;
}

.copyright i {
    color: #ff6b6b;
    animation: heartbeat 1.5s ease infinite;
}

@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

.footer-bottom-links {
    display: flex;
    gap: 20px;
}

.footer-bottom-links a {
    color: #b0b0b0;
    text-decoration: none;
    font-size: 13px;
    transition: color 0.3s;
}

.footer-bottom-links a:hover {
    color: #667eea;
}

/* ===== RESPONSIVE DESIGN ===== */

/* Large Desktop */
@media (max-width: 1200px) {
    .footer-grid {
        grid-template-columns: 1.5fr 1fr 1fr 1fr 1.2fr;
        gap: 20px;
    }
}

/* Desktop */
@media (max-width: 992px) {
    .footer-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 30px;
    }
}

/* Tablet */
@media (max-width: 768px) {
    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
    }
    
    .footer-bottom-content {
        flex-direction: column;
        text-align: center;
    }
    
    .footer-bottom-links {
        justify-content: center;
    }
    
    .app-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .app-btn {
        width: 200px;
    }
}

/* Mobile */
@media (max-width: 576px) {
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .footer-col {
        text-align: center;
    }
    
    .footer-col h4::after {
        left: 50%;
        transform: translateX(-50%);
    }
    
    .social-links {
        justify-content: center;
    }
    
    .contact-item {
        justify-content: center;
    }
    
    .payment-methods {
        gap: 10px;
    }
    
    .payment-method {
        font-size: 12px;
    }
    
    .newsletter-input-group {
        flex-direction: column;
    }
    
    .newsletter-input-group button {
        width: 100%;
    }
}

/* Small Mobile */
@media (max-width: 380px) {
    .footer-bottom-links {
        flex-wrap: wrap;
        justify-content: center;
    }
}
</style>