<?php
session_start();
require_once 'config/db.php';

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Process contact form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message_text = trim($_POST['message'] ?? '');
    
    // Validation
    $errors = [];
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($email)) $errors[] = 'Email is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if (empty($subject)) $errors[] = 'Subject is required';
    if (empty($message_text)) $errors[] = 'Message is required';
    
    if (empty($errors)) {
        // Save to database
        $user_id = $_SESSION['user_id'] ?? null;
        
        $sql = "INSERT INTO contact_messages (user_id, user_name, email, subject, message, created_at) 
                VALUES (:user_id, :name, :email, :subject, :message, NOW())";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([
            ':user_id' => $user_id,
            ':name' => $name,
            ':email' => $email,
            ':subject' => $subject,
            ':message' => $message_text
        ])) {
            $message = 'Thank you for your message! We will get back to you within 24 hours.';
            $message_type = 'success';
        } else {
            $message = 'Something went wrong. Please try again.';
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}

// Process newsletter subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe_newsletter'])) {
    $newsletter_email = trim($_POST['newsletter_email'] ?? '');
    
    if (filter_var($newsletter_email, FILTER_VALIDATE_EMAIL)) {
        // Check if already subscribed
        $checkSql = "SELECT id FROM newsletter_subscribers WHERE email = :email";
        $checkStmt = $db->prepare($checkSql);
        $checkStmt->execute([':email' => $newsletter_email]);
        
        if (!$checkStmt->fetch()) {
            $sql = "INSERT INTO newsletter_subscribers (email, subscribed_at) VALUES (:email, NOW())";
            $stmt = $db->prepare($sql);
            if ($stmt->execute([':email' => $newsletter_email])) {
                $message = 'Successfully subscribed to our newsletter!';
                $message_type = 'success';
            } else {
                $message = 'Subscription failed. Please try again.';
                $message_type = 'error';
            }
        } else {
            $message = 'You are already subscribed to our newsletter!';
            $message_type = 'info';
        }
    } else {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    }
}

// Fetch FAQ from database
$faqs = [];
$faqQuery = "SELECT * FROM faqs WHERE is_active = 1 ORDER BY display_order ASC LIMIT 4";
$faqStmt = $db->query($faqQuery);
$faqs = $faqStmt->fetchAll(PDO::FETCH_ASSOC);

// If no FAQs in database, use default ones
if (empty($faqs)) {
    $faqs = [
        ['question' => 'How quickly do you respond to inquiries?', 'answer' => 'We typically respond to all inquiries within 24 hours during business days. For urgent matters, please call our support hotline.'],
        ['question' => 'Do you offer support on weekends?', 'answer' => 'Yes, our support team is available on weekends from 10 AM to 6 PM. Emergency support is available 24/7.'],
        ['question' => 'Can I visit your office?', 'answer' => 'Yes, our office is open for visitors during business hours. We recommend scheduling an appointment beforehand.'],
        ['question' => 'How can I become a partner?', 'answer' => 'Please fill out the contact form with "Partnership Opportunity" as the subject, and our partnership team will reach out to you.']
    ];
}

// Get site settings
$settings = [];
$settingsQuery = "SELECT setting_key, setting_value FROM site_settings";
$settingsStmt = $db->query($settingsQuery);
while ($row = $settingsStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Default contact info if not in database
$contact_info = [
    'address_line1' => $settings['address_line1'] ?? '123 Green Street, Eco City, 12345',
    'address_line2' => $settings['address_line2'] ?? 'Sustainable District, Green Planet',
    'phone1' => $settings['phone1'] ?? '+1 234 567 8900',
    'phone2' => $settings['phone2'] ?? '+1 234 567 8901',
    'toll_free' => $settings['toll_free'] ?? '1-800-GREEN',
    'email_info' => $settings['email_info'] ?? 'info@wasteseg.com',
    'email_support' => $settings['email_support'] ?? 'support@wasteseg.com',
    'email_careers' => $settings['email_careers'] ?? 'careers@wasteseg.com'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Waste Segregation System</title>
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

        /* Alert Messages */
        .alert-message {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: none;
        }

        .alert-message.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Page Header with Background Image */
        .page-header {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1423666639041-f56000c27a9a?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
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

        /* Contact Info Section */
        .contact-info {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }

        .contact-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .contact-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .contact-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(46, 204, 113, 0.15);
        }

        .contact-card i {
            font-size: 2.5rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .contact-card h3 {
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .contact-card p {
            color: #666;
            margin: 0.5rem 0;
        }

        .contact-form {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .contact-form h3 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: #2d3e2d;
            text-align: center;
        }

        .contact-form input,
        .contact-form textarea,
        .contact-form select {
            width: 100%;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .contact-form input:focus,
        .contact-form textarea:focus,
        .contact-form select:focus {
            outline: none;
            border-color: #2ecc71;
        }

        /* Map Section */
        .map-section {
            padding: 60px 0;
            background: white;
        }

        .map-section h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .map-section h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .map-container {
            background: #f5fbf5;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
        }

        .map-placeholder {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            padding: 4rem;
            border-radius: 15px;
            color: white;
        }

        .map-placeholder i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        /* Business Hours Section */
        .business-hours {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .business-hours h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .business-hours h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .hours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .hours-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
        }

        .hours-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .hours-card i {
            font-size: 2rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .hours-card h3 {
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .hours-card p {
            color: #666;
            margin: 0.5rem 0;
        }

        /* FAQ Section */
        .faq-section {
            padding: 60px 0;
            background: white;
        }

        .faq-section h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .faq-section h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .faq-item {
            background: #f5fbf5;
            padding: 1.5rem;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .faq-item:hover {
            transform: translateX(5px);
        }

        .faq-question {
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #2d3e2d;
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            color: #666;
            margin-top: 0;
        }

        .faq-item.active .faq-answer {
            max-height: 200px;
            margin-top: 1rem;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        /* Social Connect Section */
        .social-connect {
            padding: 60px 0;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .social-connect h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .social-connect > .container > p {
            text-align: center;
            margin-bottom: 3rem;
            opacity: 0.95;
        }

        .social-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .social-card {
            background: rgba(255,255,255,0.1);
            padding: 2rem;
            border-radius: 15px;
            transition: all 0.3s;
            cursor: pointer;
            backdrop-filter: blur(10px);
        }

        .social-card:hover {
            transform: translateY(-10px);
            background: rgba(255,255,255,0.2);
        }

        .social-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .social-card h3 {
            margin-bottom: 0.5rem;
        }

        /* Newsletter Section */
        .newsletter-section {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .newsletter-section h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .newsletter-section > .container > p {
            text-align: center;
            margin-bottom: 2rem;
            color: #666;
        }

        .newsletter-form {
            max-width: 500px;
            margin: 0 auto;
            display: flex;
            gap: 1rem;
        }

        .newsletter-form input {
            flex: 1;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
        }

        .newsletter-form input:focus {
            outline: none;
            border-color: #2ecc71;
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
            background: #2ecc71;
            color: white;
        }

        .btn-primary:hover {
            background: #27ae60;
            transform: translateY(-2px);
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
            transition: color 0.3s;
        }

        .footer-section a:hover {
            color: #2ecc71;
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
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .contact-grid {
                grid-template-columns: 1fr;
            }
            
            .newsletter-form {
                flex-direction: column;
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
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
                <li><a href="services.php">Services</a></li>
                <li><a href="guide.php">Guide</a></li>
                <li><a href="contact.php" class="active">Contact</a></li>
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
            <h1>Contact Us</h1>
            <p>Get in touch with our team</p>
        </div>
    </section>

    <section class="contact-info">
        <div class="container">
            <?php if ($message): ?>
            <div class="alert-message alert-<?php echo $message_type; ?> show">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="contact-grid">
                <div class="contact-details">
                    <div class="contact-card">
                        <i class="fas fa-map-marker-alt"></i>
                        <h3>Address</h3>
                        <p><?php echo htmlspecialchars($contact_info['address_line1']); ?></p>
                        <p><?php echo htmlspecialchars($contact_info['address_line2']); ?></p>
                    </div>
                    <div class="contact-card">
                        <i class="fas fa-phone"></i>
                        <h3>Phone</h3>
                        <p><?php echo htmlspecialchars($contact_info['phone1']); ?></p>
                        <p><?php echo htmlspecialchars($contact_info['phone2']); ?></p>
                        <p>Toll Free: <?php echo htmlspecialchars($contact_info['toll_free']); ?></p>
                    </div>
                    <div class="contact-card">
                        <i class="fas fa-envelope"></i>
                        <h3>Email</h3>
                        <p><?php echo htmlspecialchars($contact_info['email_info']); ?></p>
                        <p><?php echo htmlspecialchars($contact_info['email_support']); ?></p>
                        <p><?php echo htmlspecialchars($contact_info['email_careers']); ?></p>
                    </div>
                </div>
                <div class="contact-form">
                    <h3>Send us a message</h3>
                    <form method="POST" action="">
                        <input type="text" id="name" name="name" placeholder="Your Name" required value="<?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : ''; ?>">
                        <input type="email" id="email" name="email" placeholder="Your Email" required value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?>">
                        <select id="subject" name="subject" required>
                            <option value="">Select Subject</option>
                            <option value="general">General Inquiry</option>
                            <option value="support">Technical Support</option>
                            <option value="partnership">Partnership Opportunity</option>
                            <option value="feedback">Feedback</option>
                        </select>
                        <textarea id="message" name="message" rows="5" placeholder="Your Message" required></textarea>
                        <button type="submit" name="submit_contact" class="btn btn-primary">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="map-section">
        <div class="container">
            <h2>Find Us Here</h2>
            <div class="map-container">
                <div class="map-placeholder">
                    <i class="fas fa-map-marked-alt"></i>
                    <h3>Interactive Map</h3>
                    <p><?php echo htmlspecialchars($contact_info['address_line1']); ?></p>
                    <p>📍 View on Google Maps</p>
                </div>
            </div>
        </div>
    </section>

    <section class="business-hours">
        <div class="container">
            <h2>Business Hours</h2>
            <div class="hours-grid">
                <div class="hours-card">
                    <i class="fas fa-calendar-day"></i>
                    <h3>Weekdays</h3>
                    <p>Monday - Friday</p>
                    <p><strong>9:00 AM - 8:00 PM</strong></p>
                </div>
                <div class="hours-card">
                    <i class="fas fa-calendar-weekend"></i>
                    <h3>Weekends</h3>
                    <p>Saturday - Sunday</p>
                    <p><strong>10:00 AM - 6:00 PM</strong></p>
                </div>
                <div class="hours-card">
                    <i class="fas fa-clock"></i>
                    <h3>Support Hours</h3>
                    <p>24/7 Emergency Support</p>
                    <p><strong>Always Available</strong></p>
                </div>
            </div>
        </div>
    </section>

    <section class="faq-section">
        <div class="container">
            <h2>Frequently Asked Questions</h2>
            <div class="faq-grid">
                <?php foreach ($faqs as $faq): ?>
                <div class="faq-item">
                    <div class="faq-question">
                        <?php echo htmlspecialchars($faq['question']); ?>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <?php echo htmlspecialchars($faq['answer']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="social-connect">
        <div class="container">
            <h2>Connect With Us</h2>
            <p>Follow us on social media for updates, tips, and news</p>
            <div class="social-grid">
                <div class="social-card">
                    <i class="fab fa-facebook"></i>
                    <h3>Facebook</h3>
                    <p>/wasteseg</p>
                </div>
                <div class="social-card">
                    <i class="fab fa-twitter"></i>
                    <h3>Twitter</h3>
                    <p>@wasteseg</p>
                </div>
                <div class="social-card">
                    <i class="fab fa-instagram"></i>
                    <h3>Instagram</h3>
                    <p>@wasteseg</p>
                </div>
                <div class="social-card">
                    <i class="fab fa-linkedin"></i>
                    <h3>LinkedIn</h3>
                    <p>/company/wasteseg</p>
                </div>
            </div>
        </div>
    </section>

    <section class="newsletter-section">
        <div class="container">
            <h2>Subscribe to Our Newsletter</h2>
            <p>Get the latest waste management tips and updates directly in your inbox</p>
            <form method="POST" action="" class="newsletter-form">
                <input type="email" name="newsletter_email" placeholder="Enter your email address" required>
                <button type="submit" name="subscribe_newsletter" class="btn btn-primary">Subscribe</button>
            </form>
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

        // Close menu when clicking on a link
        const navLinks = document.querySelectorAll('.nav-menu a');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
            });
        });

        // FAQ accordion
        const faqItems = document.querySelectorAll('.faq-item');
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question');
            question.addEventListener('click', () => {
                item.classList.toggle('active');
            });
        });

        // Auto-hide alert messages after 5 seconds
        const alertMessage = document.querySelector('.alert-message');
        if (alertMessage) {
            setTimeout(() => {
                alertMessage.classList.remove('show');
            }, 5000);
        }
    </script>
</body>
</html>