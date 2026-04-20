<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get user details
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Process contact form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $subject = $_POST['subject'] ?? '';
    $message_text = trim($_POST['message'] ?? '');
    $priority = $_POST['priority'] ?? 'medium';
    $attach_pickup = isset($_POST['attach_pickup']) ? true : false;
    $pickup_id = $_POST['pickup_id'] ?? null;
    
    // Validation
    $errors = [];
    if (empty($subject)) $errors[] = 'Subject is required';
    if (empty($message_text)) $errors[] = 'Message is required';
    
    if (empty($errors)) {
        try {
            // Insert contact message into database
            $sql = "INSERT INTO contact_messages (user_id, user_name, email, subject, message, priority, pickup_id, status, created_at) 
                    VALUES (:user_id, :user_name, :email, :subject, :message, :priority, :pickup_id, 'pending', NOW())";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':user_id' => $user_id,
                ':user_name' => $user_name,
                ':email' => $user_email,
                ':subject' => $subject,
                ':message' => $message_text,
                ':priority' => $priority,
                ':pickup_id' => $attach_pickup ? $pickup_id : null
            ]);
            
            $contact_id = $db->lastInsertId();
            
            // Log activity
            logActivity($user_id, 'contact_message', "Contact ID: $contact_id, Subject: $subject");
            
            $message = "Thank you for contacting us! Our support team will respond within 24 hours.";
            $message_type = 'success';
            
            // Clear form data from session
            unset($_SESSION['contact_form_data']);
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
        // Store form data in session to repopulate
        $_SESSION['contact_form_data'] = $_POST;
    }
}

// Fetch user's pickups for attachment dropdown
$pickupQuery = "SELECT id, pickup_date, waste_type, quantity, status FROM pickups 
                WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 10";
$pickupStmt = $db->prepare($pickupQuery);
$pickupStmt->execute([':user_id' => $user_id]);
$recent_pickups = $pickupStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch FAQs from database
$faqs = [];
$faqQuery = "SELECT * FROM faqs WHERE is_active = 1 AND category = 'user' ORDER BY display_order ASC LIMIT 4";
$faqStmt = $db->query($faqQuery);
$faqs = $faqStmt->fetchAll(PDO::FETCH_ASSOC);

// Default FAQs if none in database
if (empty($faqs)) {
    $faqs = [
        ['question' => 'How do I schedule a waste pickup?', 'answer' => 'You can schedule a pickup from your dashboard by clicking on "Schedule Pickup" in the navigation menu. Fill in the date, time, waste type, and quantity to complete the scheduling process.'],
        ['question' => 'How are reward points calculated?', 'answer' => 'You earn 10 points per kilogram of waste properly segregated and scheduled for pickup. Additional bonus points are awarded for consistent recycling.'],
        ['question' => 'What happens if my pickup is missed?', 'answer' => 'If your scheduled pickup is missed, please report it through the "Report Issue" page. Our team will investigate and reschedule your pickup as soon as possible.'],
        ['question' => 'How do I redeem my reward points?', 'answer' => 'Go to the "Rewards" page to view available rewards. Click on "Redeem" next to any reward you\'re interested in, and confirm your redemption.']
    ];
}

// Get site contact info from database
$contactInfo = [];
$infoQuery = "SELECT * FROM contact_info WHERE is_active = 1";
$infoStmt = $db->query($infoQuery);
while ($row = $infoStmt->fetch(PDO::FETCH_ASSOC)) {
    $contactInfo[$row['info_key']] = $row['info_value'];
}

// Default contact info
$defaultContactInfo = [
    'phone' => '+1 234 567 8900',
    'email' => 'support@wasteseg.com',
    'address' => '123 Green Street, Eco City, 12345',
    'hours_weekday' => '9:00 AM - 8:00 PM',
    'hours_saturday' => '10:00 AM - 6:00 PM',
    'hours_sunday' => '10:00 AM - 4:00 PM'
];

// Merge with defaults
$contactInfo = array_merge($defaultContactInfo, $contactInfo);

// Restore form data if available
$form_data = $_SESSION['contact_form_data'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Support - Waste Segregation System</title>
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
            padding: 120px 0 60px;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            animation: fadeInDown 0.8s ease;
        }

        .page-header p {
            font-size: 1.1rem;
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

        /* Contact Section */
        .contact-section {
            padding: 60px 0;
        }

        .contact-section h1 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .contact-section > .container > p {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        /* Info Cards */
        .info-card {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            transition: all 0.3s;
        }

        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(46, 204, 113, 0.1);
        }

        .info-card i:first-child {
            font-size: 2rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .info-card h3 {
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .contact-detail {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1rem;
            padding: 0.75rem;
            background: #f5fbf5;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .contact-detail:hover {
            background: #e8f5e9;
        }

        .contact-detail i {
            font-size: 1.25rem;
            margin: 0;
            color: #2ecc71;
        }

        .hours p {
            margin-bottom: 0.5rem;
        }

        .map-placeholder {
            background: #f5fbf5;
            padding: 1rem;
            text-align: center;
            border-radius: 10px;
            margin-top: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .map-placeholder:hover {
            background: #e8f5e9;
            transform: translateY(-2px);
        }

        .map-placeholder i {
            font-size: 2rem;
            color: #2ecc71;
            margin-bottom: 0.5rem;
        }

        .help-links {
            list-style: none;
            margin-top: 1rem;
        }

        .help-links li {
            margin-bottom: 0.75rem;
        }

        .help-links a {
            color: #2ecc71;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
        }

        .help-links a:hover {
            transform: translateX(5px);
            text-decoration: underline;
        }

        /* Form Card */
        .form-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }

        .form-card h3 {
            margin-bottom: 1.5rem;
            color: #2d3e2d;
            font-size: 1.3rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2d3e2d;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2ecc71;
            box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.1);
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
            width: 100%;
        }

        .btn-primary:hover {
            background: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid white;
            color: white;
        }

        .btn-secondary:hover {
            background: white;
            color: #2ecc71;
        }

        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Live Chat */
        .live-chat {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 1.5rem;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .live-chat:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46, 204, 113, 0.3);
        }

        .live-chat i {
            font-size: 2.5rem;
        }

        .chat-info h4 {
            margin-bottom: 0.25rem;
        }

        .chat-info p {
            font-size: 0.875rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }

        /* FAQ Section */
        .faq-preview {
            margin-top: 3rem;
        }

        .faq-preview h2 {
            text-align: center;
            font-size: 1.8rem;
            margin-bottom: 2rem;
            color: #2d3e2d;
            position: relative;
        }

        .faq-preview h2:after {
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
            gap: 1rem;
        }

        .faq-item {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .faq-item:hover {
            transform: translateY(-2px);
        }

        .faq-question {
            padding: 1rem;
            background: #f5fbf5;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.3s;
            font-weight: 600;
        }

        .faq-question:hover {
            background: #e8f5e9;
        }

        .faq-question i {
            color: #2ecc71;
            transition: transform 0.3s;
        }

        .faq-item.active .faq-question i {
            transform: rotate(90deg);
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            padding: 0 1rem;
            color: #666;
        }

        .faq-item.active .faq-answer {
            max-height: 200px;
            padding: 1rem;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            border-radius: 20px;
            position: relative;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close {
            position: absolute;
            right: 1rem;
            top: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
        }

        .close:hover {
            color: #2ecc71;
        }

        .chat-modal {
            height: 550px;
            display: flex;
            flex-direction: column;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            background: #f9f9f9;
            margin: 1rem 0;
            border-radius: 10px;
        }

        .chat-message {
            margin-bottom: 1rem;
            padding: 0.75rem;
            border-radius: 10px;
        }

        .chat-message.user {
            background: #2ecc71;
            color: white;
            margin-left: 2rem;
        }

        .chat-message.support {
            background: #f0f0f0;
            margin-right: 2rem;
        }

        .chat-message .time {
            font-size: 0.7rem;
            opacity: 0.7;
            display: block;
            margin-top: 0.25rem;
        }

        .chat-input-area {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .chat-input-area input {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
        }

        .chat-input-area input:focus {
            outline: none;
            border-color: #2ecc71;
        }

        .chat-footer {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
            font-size: 0.75rem;
            color: #999;
        }

        /* Footer */
        footer {
            background: #1a3a1f;
            color: white;
            padding: 3rem 0 1rem;
            margin-top: 3rem;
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
            
            .contact-grid {
                grid-template-columns: 1fr;
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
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
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="segregation.php">Segregation</a></li>
                <li><a href="schedule-pickup.php">Schedule Pickup</a></li>
                <li><a href="issues.php">Report Issue</a></li>
                <li><a href="rewards.php">Rewards</a></li>
                <li><a href="my-requests.php">My Requests</a></li>
                <li><a href="contact.php" class="active">Contact</a></li>
                <li><a href="#" id="logoutBtn">Logout</a></li>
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
            <h1>Contact Support</h1>
            <p>Have questions or need assistance? We're here to help!</p>
        </div>
    </section>

    <section class="contact-section">
        <div class="container">
            <?php if ($message): ?>
            <div class="alert-message alert-<?php echo $message_type; ?> show">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="contact-grid">
                <div class="contact-info-side">
                    <div class="info-card">
                        <i class="fas fa-headset"></i>
                        <h3>Customer Support</h3>
                        <p>Our support team is available 24/7 to assist you with any issues or questions.</p>
                        <div class="contact-detail">
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars($contactInfo['phone']); ?></span>
                        </div>
                        <div class="contact-detail">
                            <i class="fas fa-envelope"></i>
                            <span><?php echo htmlspecialchars($contactInfo['email']); ?></span>
                        </div>
                    </div>

                    <div class="info-card">
                        <i class="fas fa-clock"></i>
                        <h3>Operating Hours</h3>
                        <div class="hours">
                            <p><strong>Monday - Friday:</strong> <?php echo htmlspecialchars($contactInfo['hours_weekday']); ?></p>
                            <p><strong>Saturday:</strong> <?php echo htmlspecialchars($contactInfo['hours_saturday']); ?></p>
                            <p><strong>Sunday:</strong> <?php echo htmlspecialchars($contactInfo['hours_sunday']); ?></p>
                        </div>
                    </div>

                    <div class="info-card">
                        <i class="fas fa-map-marker-alt"></i>
                        <h3>Office Location</h3>
                        <p><?php echo htmlspecialchars($contactInfo['address']); ?></p>
                        <div class="map-placeholder">
                            <i class="fas fa-map"></i>
                            <p>View on Google Maps</p>
                        </div>
                    </div>

                    <div class="info-card">
                        <i class="fas fa-question-circle"></i>
                        <h3>Quick Help</h3>
                        <ul class="help-links">
                            <li><a href="../guide.php">Waste Segregation Guide</a></li>
                            <li><a href="my-requests.php">Track Your Requests</a></li>
                            <li><a href="issues.php">Report an Issue</a></li>
                        </ul>
                    </div>
                </div>

                <div class="contact-form-side">
                    <div class="form-card">
                        <h3>Send us a message</h3>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="subject">Subject</label>
                                <select id="subject" name="subject" required>
                                    <option value="">Select a subject</option>
                                    <option value="general" <?php echo (isset($form_data['subject']) && $form_data['subject'] == 'general') ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="pickup" <?php echo (isset($form_data['subject']) && $form_data['subject'] == 'pickup') ? 'selected' : ''; ?>>Pickup Related</option>
                                    <option value="billing" <?php echo (isset($form_data['subject']) && $form_data['subject'] == 'billing') ? 'selected' : ''; ?>>Billing Question</option>
                                    <option value="technical" <?php echo (isset($form_data['subject']) && $form_data['subject'] == 'technical') ? 'selected' : ''; ?>>Technical Issue</option>
                                    <option value="feedback" <?php echo (isset($form_data['subject']) && $form_data['subject'] == 'feedback') ? 'selected' : ''; ?>>Feedback/Suggestion</option>
                                    <option value="complaint" <?php echo (isset($form_data['subject']) && $form_data['subject'] == 'complaint') ? 'selected' : ''; ?>>Complaint</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="message">Message</label>
                                <textarea id="message" name="message" rows="5" required placeholder="Please provide detailed information about your inquiry..."><?php echo htmlspecialchars($form_data['message'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="priority">Priority</label>
                                <select id="priority" name="priority">
                                    <option value="low" <?php echo (isset($form_data['priority']) && $form_data['priority'] == 'low') ? 'selected' : ''; ?>>Low - General question</option>
                                    <option value="medium" <?php echo (isset($form_data['priority']) && $form_data['priority'] == 'medium') ? 'selected' : ''; ?>>Medium - Need assistance</option>
                                    <option value="high" <?php echo (isset($form_data['priority']) && $form_data['priority'] == 'high') ? 'selected' : ''; ?>>High - Urgent issue</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>
                                    <input type="checkbox" id="attachPickup" name="attach_pickup" value="1" <?php echo isset($form_data['attach_pickup']) ? 'checked' : ''; ?>> 
                                    Attach related pickup request
                                </label>
                                <select id="pickupSelect" name="pickup_id" style="display: none; margin-top: 10px;">
                                    <option value="">Select a pickup request</option>
                                    <?php foreach ($recent_pickups as $pickup): ?>
                                    <option value="<?php echo $pickup['id']; ?>" <?php echo (isset($form_data['pickup_id']) && $form_data['pickup_id'] == $pickup['id']) ? 'selected' : ''; ?>>
                                        <?php echo date('M d, Y', strtotime($pickup['pickup_date'])); ?> - <?php echo ucfirst($pickup['waste_type']); ?> (<?php echo $pickup['quantity']; ?> kg) - <?php echo strtoupper($pickup['status']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" name="submit_contact" class="btn btn-primary">Send Message</button>
                        </form>
                    </div>

                    <div class="live-chat" id="startChatBtn">
                        <i class="fas fa-comment-dots"></i>
                        <div class="chat-info">
                            <h4>Live Chat Support</h4>
                            <p>Chat with our support team in real-time</p>
                            <button class="btn btn-secondary btn-small">Start Chat</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="faq-preview">
                <h2>Frequently Asked Questions</h2>
                <div class="faq-grid">
                    <?php foreach ($faqs as $faq): ?>
                    <div class="faq-item">
                        <div class="faq-question">
                            <i class="fas fa-chevron-right"></i>
                            <span><?php echo htmlspecialchars($faq['question']); ?></span>
                        </div>
                        <div class="faq-answer">
                            <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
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
                        <li><a href="../about.php">About Us</a></li>
                        <li><a href="../services.php">Services</a></li>
                        <li><a href="../guide.php">Segregation Guide</a></li>
                        <li><a href="contact.php">Contact Support</a></li>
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

    <div id="chatModal" class="modal">
        <div class="modal-content chat-modal">
            <span class="close">&times;</span>
            <h2><i class="fas fa-comment-dots"></i> Live Chat Support</h2>
            <div id="chatMessages" class="chat-messages">
                <div class="chat-message support">
                    <strong>Support Agent:</strong>
                    <p>Hello! How can I help you today?</p>
                    <span class="time">Just now</span>
                </div>
            </div>
            <div class="chat-input-area">
                <input type="text" id="chatInput" placeholder="Type your message...">
                <button id="sendChatBtn" class="btn btn-primary">Send</button>
            </div>
            <div class="chat-footer">
                <p>Our average response time is under 2 minutes</p>
            </div>
        </div>
    </div>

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

        // Logout functionality
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', () => {
                fetch('../logout.php', { method: 'POST' })
                    .then(() => {
                        window.location.href = '../auth/login.php';
                    })
                    .catch(() => {
                        window.location.href = '../auth/login.php';
                    });
            });
        }

        // Toggle pickup select visibility
        const attachCheckbox = document.getElementById('attachPickup');
        const pickupSelect = document.getElementById('pickupSelect');
        
        if (attachCheckbox && pickupSelect) {
            // Set initial state
            pickupSelect.style.display = attachCheckbox.checked ? 'block' : 'none';
            
            attachCheckbox.addEventListener('change', function() {
                pickupSelect.style.display = this.checked ? 'block' : 'none';
            });
        }

        // FAQ accordion functionality
        const faqItems = document.querySelectorAll('.faq-item');
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question');
            question.addEventListener('click', () => {
                const isActive = item.classList.contains('active');
                faqItems.forEach(faq => faq.classList.remove('active'));
                if (!isActive) {
                    item.classList.add('active');
                }
            });
        });

        // Auto-hide alert messages after 5 seconds
        const alertMessage = document.querySelector('.alert-message');
        if (alertMessage) {
            setTimeout(() => {
                alertMessage.classList.remove('show');
            }, 5000);
        }

        // Live chat functionality
        const chatModal = document.getElementById('chatModal');
        const startChatBtn = document.getElementById('startChatBtn');
        const closeBtn = chatModal ? chatModal.querySelector('.close') : null;
        const sendChatBtn = document.getElementById('sendChatBtn');
        const chatInput = document.getElementById('chatInput');
        const chatMessages = document.getElementById('chatMessages');
        
        if (startChatBtn && chatModal) {
            startChatBtn.addEventListener('click', () => {
                chatModal.style.display = 'block';
                if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
            });
        }
        
        if (closeBtn) {
            closeBtn.onclick = () => {
                chatModal.style.display = 'none';
            };
        }
        
        function addMessage(text, isUser = true) {
            if (!chatMessages) return;
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `chat-message ${isUser ? 'user' : 'support'}`;
            const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            if (isUser) {
                messageDiv.innerHTML = `
                    <strong>You:</strong>
                    <p>${escapeHtml(text)}</p>
                    <span class="time">${time}</span>
                `;
            } else {
                messageDiv.innerHTML = `
                    <strong>Support Agent:</strong>
                    <p>${escapeHtml(text)}</p>
                    <span class="time">${time}</span>
                `;
            }
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        if (sendChatBtn && chatInput) {
            sendChatBtn.addEventListener('click', () => {
                const message = chatInput.value.trim();
                if (message) {
                    addMessage(message, true);
                    chatInput.value = '';
                    
                    setTimeout(() => {
                        const responses = [
                            "Thank you for your message. How can I assist you further?",
                            "I understand your concern. Let me help you with that.",
                            "Thanks for reaching out. I'll look into this for you.",
                            "Is there anything specific you'd like to know about our waste segregation system?"
                        ];
                        const randomResponse = responses[Math.floor(Math.random() * responses.length)];
                        addMessage(randomResponse, false);
                    }, 1000);
                }
            });
            
            chatInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    sendChatBtn.click();
                }
            });
        }
        
        window.onclick = (event) => {
            if (chatModal && event.target === chatModal) {
                chatModal.style.display = 'none';
            }
        };
    </script>
</body>
</html>