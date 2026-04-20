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

// Process issue form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_issue'])) {
    $issue_type = $_POST['issue_type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? '';
    $pickup_reference = trim($_POST['pickup_reference'] ?? '');
    
    // Validation
    $errors = [];
    if (empty($issue_type)) $errors[] = 'Issue type is required';
    if (empty($description)) $errors[] = 'Description is required';
    if (empty($priority)) $errors[] = 'Priority level is required';
    
    if (empty($errors)) {
        try {
            // Insert issue into database
            $sql = "INSERT INTO issues (user_id, user_name, issue_type, description, priority, pickup_reference, status, created_at) 
                    VALUES (:user_id, :user_name, :issue_type, :description, :priority, :pickup_reference, 'open', NOW())";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':user_id' => $user_id,
                ':user_name' => $user_name,
                ':issue_type' => $issue_type,
                ':description' => $description,
                ':priority' => $priority,
                ':pickup_reference' => $pickup_reference ?: null
            ]);
            
            $issue_id = $db->lastInsertId();
            
            // Log activity
            logActivity($user_id, 'issue_reported', "Issue ID: $issue_id, Type: $issue_type, Priority: $priority");
            
            $message = "Issue reported successfully! Our support team will get back to you within 24 hours.";
            $message_type = 'success';
            
            // Redirect after 2 seconds
            header("refresh:2;url=my-requests.php");
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}

// Get user's recent pickups for reference dropdown
$pickupQuery = "SELECT id, pickup_date, waste_type, quantity FROM pickups WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 10";
$pickupStmt = $db->prepare($pickupQuery);
$pickupStmt->execute([':user_id' => $user_id]);
$recent_pickups = $pickupStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issue - Waste Segregation System</title>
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
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1557683316-973673baf926?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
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

        /* Issues Section */
        .issues-section {
            padding: 60px 0;
        }

        .issues-section h1 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .issues-section > .container > p {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
        }

        .issue-form-container {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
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
            padding: 1rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
        }

        .btn-primary {
            background: #2ecc71;
            color: white;
        }

        .btn-primary:hover {
            background: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        /* Priority Guide Section */
        .priority-guide {
            padding: 60px 0;
            background: white;
        }

        .priority-guide h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .priority-guide h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .priority-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 2rem;
        }

        .priority-card {
            background: #f5fbf5;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .priority-card:hover {
            transform: translateY(-5px);
        }

        .priority-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .priority-card.low i { color: #2ecc71; }
        .priority-card.medium i { color: #f39c12; }
        .priority-card.high i { color: #e67e22; }
        .priority-card.urgent i { color: #e74c3c; }

        .priority-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .priority-card p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Quick Actions Section */
        .quick-actions {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .quick-actions h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .quick-actions h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .action-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .action-card i {
            font-size: 2rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .action-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .action-card p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Support Info Section */
        .support-info {
            padding: 60px 0;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .support-info h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .support-info > .container > p {
            text-align: center;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        .support-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .support-card {
            background: rgba(255,255,255,0.1);
            padding: 1.5rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }

        .support-card:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-3px);
        }

        .support-card i {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .support-card h3 {
            margin-bottom: 0.5rem;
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
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .issue-form-container {
                padding: 1.5rem;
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
                <li><a href="issues.php" class="active">Report Issue</a></li>
                <li><a href="rewards.php">Rewards</a></li>
                <li><a href="my-requests.php">My Requests</a></li>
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
            <h1>Report an Issue</h1>
            <p>Let us know about any problems so we can resolve them quickly</p>
        </div>
    </section>

    <section class="issues-section">
        <div class="container">
            <h1>Issue Report Form</h1>
            <p>Please provide detailed information about your issue</p>
            
            <?php if ($message): ?>
            <div class="alert-message alert-<?php echo $message_type; ?> show">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="issue-form-container">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="issue_type">📋 Issue Type</label>
                        <select id="issue_type" name="issue_type" required>
                            <option value="">Select issue type</option>
                            <option value="missed-pickup">🚫 Missed Pickup</option>
                            <option value="late-pickup">⏰ Late Pickup</option>
                            <option value="damaged-bin">🗑️ Damaged Bin</option>
                            <option value="incorrect-segregation">🔄 Incorrect Segregation by Collector</option>
                            <option value="billing">💰 Billing Issue</option>
                            <option value="other">❓ Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="description">📝 Description</label>
                        <textarea id="description" name="description" rows="5" required placeholder="Please describe the issue in detail. Include any relevant information such as date, time, and location."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="priority">⚠️ Priority Level</label>
                        <select id="priority" name="priority" required>
                            <option value="low">🟢 Low - Minor inconvenience</option>
                            <option value="medium">🟡 Medium - Needs attention</option>
                            <option value="high">🟠 High - Urgent matter</option>
                            <option value="urgent">🔴 Urgent - Critical issue</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="pickup_reference">🔢 Pickup Reference (Optional)</label>
                        <select id="pickup_reference" name="pickup_reference">
                            <option value="">Select a pickup (optional)</option>
                            <?php foreach ($recent_pickups as $pickup): ?>
                            <option value="<?php echo $pickup['id']; ?>">
                                #<?php echo $pickup['id']; ?> - <?php echo date('M d, Y', strtotime($pickup['pickup_date'])); ?> - <?php echo ucfirst($pickup['waste_type']); ?> (<?php echo $pickup['quantity']; ?> kg)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" name="submit_issue" class="btn btn-primary">Submit Issue ✓</button>
                </form>
            </div>
        </div>
    </section>

    <section class="priority-guide">
        <div class="container">
            <h2>Priority Level Guide</h2>
            <div class="priority-grid">
                <div class="priority-card low">
                    <i class="fas fa-circle" style="color: #2ecc71;"></i>
                    <h3>Low Priority</h3>
                    <p>Minor issues that don't affect service delivery. Response within 48 hours.</p>
                </div>
                <div class="priority-card medium">
                    <i class="fas fa-circle" style="color: #f39c12;"></i>
                    <h3>Medium Priority</h3>
                    <p>Issues that need attention but not immediately critical. Response within 24 hours.</p>
                </div>
                <div class="priority-card high">
                    <i class="fas fa-circle" style="color: #e67e22;"></i>
                    <h3>High Priority</h3>
                    <p>Urgent matters affecting service. Response within 12 hours.</p>
                </div>
                <div class="priority-card urgent">
                    <i class="fas fa-circle" style="color: #e74c3c;"></i>
                    <h3>Urgent Priority</h3>
                    <p>Critical issues requiring immediate attention. Response within 4 hours.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="quick-actions">
        <div class="container">
            <h2>Quick Actions</h2>
            <div class="actions-grid">
                <div class="action-card" onclick="window.location.href='schedule-pickup.php'">
                    <i class="fas fa-calendar-alt"></i>
                    <h3>Schedule Pickup</h3>
                    <p>Book a new waste pickup</p>
                </div>
                <div class="action-card" onclick="window.location.href='my-requests.php'">
                    <i class="fas fa-list-alt"></i>
                    <h3>View My Requests</h3>
                    <p>Check status of your issues</p>
                </div>
                <div class="action-card" onclick="window.location.href='contact.php'">
                    <i class="fas fa-headset"></i>
                    <h3>Contact Support</h3>
                    <p>Talk to customer service</p>
                </div>
            </div>
        </div>
    </section>

    <section class="support-info">
        <div class="container">
            <h2>Need Immediate Assistance?</h2>
            <p>Our support team is available 24/7 to help you</p>
            <div class="support-grid">
                <div class="support-card">
                    <i class="fas fa-phone-alt"></i>
                    <h3>Call Us</h3>
                    <p>+1 234 567 8900</p>
                    <p>Toll Free: 1-800-GREEN</p>
                </div>
                <div class="support-card">
                    <i class="fas fa-envelope"></i>
                    <h3>Email Us</h3>
                    <p>support@wasteseg.com</p>
                    <p>complaints@wasteseg.com</p>
                </div>
                <div class="support-card">
                    <i class="fas fa-comment-dots"></i>
                    <h3>Live Chat</h3>
                    <p>Chat with our support team</p>
                    <p>Available 24/7</p>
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
                        <li><a href="../contact.php">Contact</a></li>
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