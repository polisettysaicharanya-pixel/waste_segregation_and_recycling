<?php
session_start();
require_once 'config/db.php';

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Fetch statistics from database
$statsQuery = "SELECT 
    (SELECT COUNT(*) FROM users WHERE role = 'user' AND is_active = 1) as total_users,
    (SELECT COUNT(*) FROM pickups WHERE status = 'completed') as total_pickups,
    (SELECT COALESCE(SUM(quantity), 0) FROM pickups WHERE status = 'completed') as total_recycled,
    (SELECT COUNT(*) FROM pickups) as total_requests,
    (SELECT COUNT(*) FROM users) as total_registered
";
$statsStmt = $db->query($statsQuery);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Format numbers for display
$total_users = number_format($stats['total_users'] ?? 0);
$total_pickups = number_format($stats['total_pickups'] ?? 0);
$total_recycled = number_format($stats['total_recycled'] ?? 0);
$total_registered = number_format($stats['total_registered'] ?? 0);
$satisfaction_rate = '98%'; // This could be calculated from ratings if you have a ratings table

// Fetch testimonials from database (if you have a testimonials table)
$testimonials = [];
$testimonialQuery = "SELECT * FROM testimonials WHERE is_active = 1 ORDER BY id DESC LIMIT 3";
$testimonialStmt = $db->query($testimonialQuery);
$testimonials = $testimonialStmt->fetchAll(PDO::FETCH_ASSOC);

// If no testimonials in database, use default ones
if (empty($testimonials)) {
    $testimonials = [
        ['name' => 'John Doe', 'message' => 'Amazing service! The team is very professional and the rewards program is fantastic.', 'avatar' => 'user'],
        ['name' => 'Jane Smith', 'message' => 'Finally a waste management system that makes recycling easy and rewarding.', 'avatar' => 'user'],
        ['name' => 'Mike Johnson', 'message' => 'The segregation guide helped me understand exactly what goes where. Highly recommend!', 'avatar' => 'user']
    ];
}

// Fetch partners from database
$partners = [];
$partnerQuery = "SELECT * FROM partners WHERE is_active = 1 ORDER BY display_order ASC";
$partnerStmt = $db->query($partnerQuery);
$partners = $partnerStmt->fetchAll(PDO::FETCH_ASSOC);

// If no partners in database, use default ones
if (empty($partners)) {
    $partners = [
        ['name' => 'Eco Corp', 'icon' => 'building'],
        ['name' => 'Green Planet', 'icon' => 'leaf'],
        ['name' => 'Recycle Hub', 'icon' => 'recycle'],
        ['name' => 'Earth Care', 'icon' => 'globe']
    ];
}

// Fetch blog posts from database
$blogs = [];
$blogQuery = "SELECT * FROM blog_posts WHERE is_published = 1 ORDER BY created_at DESC LIMIT 3";
$blogStmt = $db->query($blogQuery);
$blogs = $blogStmt->fetchAll(PDO::FETCH_ASSOC);

// If no blogs in database, use default ones
if (empty($blogs)) {
    $blogs = [
        ['title' => '5 Tips for Better Recycling', 'content' => 'Learn how to improve your recycling habits and reduce waste effectively.', 'icon' => 'newspaper'],
        ['title' => '2024 Waste Reduction Goals', 'content' => 'Setting achievable environmental goals for the new year.', 'icon' => 'chart-line'],
        ['title' => 'Reward System Updates', 'content' => 'New rewards and bonus points for active users.', 'icon' => 'star']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - Waste Segregation System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
            color: #2d3e2d;
            background: #f5fbf5;
        }

        /* Navigation Styles */
        .navbar {
            background: white;
            box-shadow: 0 2px 20px rgba(46, 204, 113, 0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 20px;
        }

        .nav-brand {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2ecc71;
        }

        .nav-brand i {
            margin-right: 10px;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-menu a {
            text-decoration: none;
            color: #2d3e2d;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            color: #2ecc71;
        }

        .btn-login, .btn-register {
            padding: 0.5rem 1.2rem;
            border-radius: 25px;
            transition: all 0.3s;
        }

        .btn-login {
            color: #2ecc71;
            border: 2px solid #2ecc71;
        }

        .btn-login:hover {
            background: #2ecc71;
            color: white;
        }

        .btn-register {
            background: #2ecc71;
            color: white;
        }

        .btn-register:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }

        .hamburger {
            display: none;
            flex-direction: column;
            cursor: pointer;
        }

        .hamburger span {
            width: 25px;
            height: 3px;
            background: #2ecc71;
            margin: 3px 0;
            transition: 0.3s;
        }

        /* Page Header with Background Image */
        .page-header {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 140px 0 80px;
            text-align: center;
        }

        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: fadeInDown 0.8s ease;
        }

        .page-header p {
            font-size: 1.2rem;
            opacity: 0.95;
            animation: fadeInUp 0.8s ease;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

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

        /* Services List */
        .services-list {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .service-item {
            display: flex;
            gap: 2rem;
            background: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .service-item:hover {
            transform: translateX(10px);
            box-shadow: 0 8px 30px rgba(46, 204, 113, 0.15);
        }

        .service-icon {
            flex-shrink: 0;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .service-icon i {
            font-size: 2.5rem;
            color: #2ecc71;
        }

        .service-details h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .service-details p {
            color: #666;
        }

        /* Section Styles */
        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        /* Why Choose Us */
        .why-choose-us {
            padding: 60px 0;
            background: white;
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .benefit-card {
            text-align: center;
            padding: 2rem;
            background: #f5fbf5;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .benefit-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46, 204, 113, 0.1);
        }

        .benefit-card i {
            font-size: 3rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .benefit-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        /* Stats Section */
        .stats-section {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            padding: 60px 0;
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        /* Process Section */
        .process-section {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .process-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .step {
            text-align: center;
        }

        .step-number {
            width: 60px;
            height: 60px;
            background: #2ecc71;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 auto 1rem;
        }

        /* Testimonials */
        .testimonials-section {
            padding: 60px 0;
            background: white;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .testimonial-card {
            background: #f5fbf5;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46, 204, 113, 0.1);
        }

        .testimonial-avatar {
            width: 60px;
            height: 60px;
            background: #2ecc71;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .testimonial-avatar i {
            font-size: 2rem;
            color: white;
        }

        /* Pricing */
        .pricing-section {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .pricing-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .pricing-card.featured {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            transform: scale(1.05);
        }

        .price {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 1rem 0;
        }

        /* FAQ */
        .faq-section {
            padding: 60px 0;
            background: white;
        }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .faq-item {
            background: #f5fbf5;
            padding: 1.5rem;
            border-radius: 10px;
            cursor: pointer;
        }

        .faq-question {
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            color: #666;
        }

        .faq-item.active .faq-answer {
            max-height: 200px;
            margin-top: 1rem;
        }

        /* Partners */
        .partners-section {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .partners-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .partner-logo {
            padding: 1rem;
            background: white;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .partner-logo:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .partner-logo i {
            font-size: 3rem;
            color: #2ecc71;
        }

        /* Blog */
        .blog-section {
            padding: 60px 0;
            background: white;
        }

        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .blog-card {
            background: #f5fbf5;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .blog-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .blog-image {
            height: 200px;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .blog-image i {
            font-size: 4rem;
            color: white;
        }

        .blog-content {
            padding: 1.5rem;
        }

        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            padding: 60px 0;
            text-align: center;
            color: white;
        }

        .cta h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .btn {
            display: inline-block;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: white;
            color: #2ecc71;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Footer */
        footer {
            background: #1a3a1f;
            color: white;
            padding: 3rem 0 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section a {
            color: #a5d6a7;
            text-decoration: none;
        }

        .social-links {
            display: flex;
            gap: 1rem;
        }

        .social-links a {
            font-size: 1.5rem;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hamburger {
                display: flex;
            }
            
            .nav-menu {
                position: fixed;
                left: -100%;
                top: 70px;
                flex-direction: column;
                background: white;
                width: 100%;
                text-align: center;
                transition: 0.3s;
                padding: 2rem 0;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            }
            
            .nav-menu.active {
                left: 0;
            }
            
            .service-item {
                flex-direction: column;
                text-align: center;
            }
            
            .service-icon {
                margin: 0 auto;
            }
            
            .pricing-card.featured {
                transform: scale(1);
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <i class="fas fa-recycle"></i>
                <span>WasteSeg</span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="services.php" class="active">Services</a></li>
                <li><a href="guide.php">Guide</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <li><a href="admin/dashboard.php">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="user/dashboard.php">Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="btn-login">Logout</a></li>
                <?php else: ?>
                    <li><a href="auth/login.php" class="btn-login">Login</a></li>
                    <li><a href="auth/register.php" class="btn-register">Register</a></li>
                <?php endif; ?>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <section class="page-header">
        <div class="container">
            <h1>Our Services</h1>
            <p>Comprehensive waste management solutions for everyone</p>
        </div>
    </section>

    <section class="services-list">
        <div class="container">
            <div class="service-item">
                <div class="service-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="service-details">
                    <h3>Waste Segregation Education</h3>
                    <p>Interactive guides and tutorials to help you understand how to properly segregate different types of waste including organic, recyclable, hazardous, and electronic waste.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="service-details">
                    <h3>Pickup Scheduling</h3>
                    <p>Schedule waste pickups at your preferred date and time. Choose from one-time or recurring pickup options for your convenience.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">
                    <i class="fas fa-gift"></i>
                </div>
                <div class="service-details">
                    <h3>Rewards Program</h3>
                    <p>Earn points for every successful waste pickup and segregation activity. Redeem your points for exciting rewards and discounts.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="service-details">
                    <h3>Impact Tracking</h3>
                    <p>Track your environmental impact with detailed analytics showing how much waste you've properly managed and recycled.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="service-details">
                    <h3>Corporate Solutions</h3>
                    <p>Specialized waste management solutions for businesses, offices, and residential complexes.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 1: Why Choose Us -->
    <section class="why-choose-us">
        <div class="container">
            <h2 class="section-title">Why Choose Us</h2>
            <div class="benefits-grid">
                <div class="benefit-card">
                    <i class="fas fa-leaf"></i>
                    <h3>Eco-Friendly</h3>
                    <p>Sustainable practices for a better planet</p>
                </div>
                <div class="benefit-card">
                    <i class="fas fa-clock"></i>
                    <h3>24/7 Support</h3>
                    <p>Round-the-clock customer service</p>
                </div>
                <div class="benefit-card">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Secure & Safe</h3>
                    <p>Your data and waste handled securely</p>
                </div>
                <div class="benefit-card">
                    <i class="fas fa-truck"></i>
                    <h3>Fast Pickup</h3>
                    <p>Same-day pickup options available</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: Stats -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_users; ?>+</div>
                    <p>Active Users</p>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_pickups; ?>+</div>
                    <p>Pickups Completed</p>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_recycled; ?>+</div>
                    <p>Tons Recycled</p>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $satisfaction_rate; ?></div>
                    <p>Satisfaction Rate</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 3: How It Works -->
    <section class="process-section">
        <div class="container">
            <h2 class="section-title">How It Works</h2>
            <div class="process-steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Register</h3>
                    <p>Create your free account</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h3>Segregate</h3>
                    <p>Learn proper segregation</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Schedule</h3>
                    <p>Book a pickup</p>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <h3>Earn Rewards</h3>
                    <p>Get points & benefits</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 4: Testimonials -->
    <section class="testimonials-section">
        <div class="container">
            <h2 class="section-title">What Our Customers Say</h2>
            <div class="testimonials-grid">
                <?php foreach ($testimonials as $testimonial): ?>
                <div class="testimonial-card">
                    <div class="testimonial-avatar">
                        <i class="fas fa-<?php echo $testimonial['avatar'] ?? 'user'; ?>"></i>
                    </div>
                    <p>"<?php echo htmlspecialchars($testimonial['message']); ?>"</p>
                    <h4>- <?php echo htmlspecialchars($testimonial['name']); ?></h4>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section 5: Pricing Plans -->
    <section class="pricing-section">
        <div class="container">
            <h2 class="section-title">Pricing Plans</h2>
            <div class="pricing-grid">
                <div class="pricing-card">
                    <h3>Basic</h3>
                    <div class="price">Free</div>
                    <p>5 pickups/month</p>
                    <p>Basic rewards</p>
                    <p>Email support</p>
                    <br>
                    <a href="auth/register.php" class="btn btn-primary">Get Started</a>
                </div>
                <div class="pricing-card featured">
                    <h3>Pro</h3>
                    <div class="price">$9.99</div>
                    <p>Unlimited pickups</p>
                    <p>Premium rewards</p>
                    <p>Priority support</p>
                    <br>
                    <a href="auth/register.php" class="btn btn-primary" style="background: white; color: #2ecc71;">Get Started</a>
                </div>
                <div class="pricing-card">
                    <h3>Enterprise</h3>
                    <div class="price">Custom</div>
                    <p>Custom solutions</p>
                    <p>Dedicated manager</p>
                    <p>24/7 support</p>
                    <br>
                    <a href="contact.php" class="btn btn-primary">Contact Us</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 6: FAQ -->
    <section class="faq-section">
        <div class="container">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <div class="faq-grid">
                <div class="faq-item">
                    <div class="faq-question">
                        How do I schedule a pickup?
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        Simply log in to your account, go to the Schedule Pickup page, select your preferred date and time, and confirm your request.
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        How are reward points calculated?
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        You earn 10 points per kilogram of waste properly segregated and scheduled for pickup.
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        What happens if my pickup is missed?
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        Report the missed pickup through the Issues page, and we'll reschedule immediately at no extra cost.
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        Can I change my pickup schedule?
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        Yes, you can modify or cancel your pickup up to 24 hours before the scheduled time.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 7: Partners -->
    <section class="partners-section">
        <div class="container">
            <h2 class="section-title">Our Partners</h2>
            <div class="partners-grid">
                <?php foreach ($partners as $partner): ?>
                <div class="partner-logo">
                    <i class="fas fa-<?php echo $partner['icon']; ?>"></i>
                    <p><?php echo htmlspecialchars($partner['name']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section 8: Blog -->
    <section class="blog-section">
        <div class="container">
            <h2 class="section-title">Latest News & Tips</h2>
            <div class="blog-grid">
                <?php foreach ($blogs as $blog): ?>
                <div class="blog-card">
                    <div class="blog-image">
                        <i class="fas fa-<?php echo $blog['icon']; ?>"></i>
                    </div>
                    <div class="blog-content">
                        <h3><?php echo htmlspecialchars($blog['title']); ?></h3>
                        <p><?php echo htmlspecialchars($blog['content']); ?></p>
                        <a href="#" style="color: #2ecc71; text-decoration: none;">Read More →</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="container">
            <h2>Ready to Get Started?</h2>
            <p>Join thousands of users who are making a difference</p>
            <a href="auth/register.php" class="btn btn-primary">Register Now</a>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>WasteSeg</h3>
                    <p>Making waste management smarter and easier for everyone.</p>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="guide.php">Segregation Guide</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Follow Us</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Waste Segregation System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        const hamburger = document.querySelector('.hamburger');
        const navMenu = document.querySelector('.nav-menu');
        
        if (hamburger) {
            hamburger.addEventListener('click', () => {
                navMenu.classList.toggle('active');
            });
        }

        // FAQ accordion
        const faqItems = document.querySelectorAll('.faq-item');
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question');
            question.addEventListener('click', () => {
                item.classList.toggle('active');
                const icon = question.querySelector('i');
                if (item.classList.contains('active')) {
                    icon.style.transform = 'rotate(180deg)';
                } else {
                    icon.style.transform = 'rotate(0deg)';
                }
            });
        });

        // Animate stats on scroll
        const statsSection = document.querySelector('.stats-section');
        const statNumbers = document.querySelectorAll('.stat-number');
        let animated = false;

        function animateStats() {
            if (animated) return;
            statNumbers.forEach(stat => {
                const text = stat.innerText;
                const value = parseInt(text);
                if (!isNaN(value)) {
                    let current = 0;
                    const increment = value / 50;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= value) {
                            stat.innerText = text;
                            clearInterval(timer);
                        } else {
                            stat.innerText = Math.floor(current) + (text.includes('+') ? '+' : '');
                        }
                    }, 20);
                }
            });
            animated = true;
        }

        window.addEventListener('scroll', () => {
            if (statsSection) {
                const rect = statsSection.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    animateStats();
                }
            }
        });
    </script>
</body>
</html>