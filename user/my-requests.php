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

// Fetch user's pickups from database
$pickupQuery = "SELECT * FROM pickups WHERE user_id = :user_id ORDER BY created_at DESC";
$pickupStmt = $db->prepare($pickupQuery);
$pickupStmt->execute([':user_id' => $user_id]);
$pickups = $pickupStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user's issues from database
$issueQuery = "SELECT * FROM issues WHERE user_id = :user_id ORDER BY created_at DESC";
$issueStmt = $db->prepare($issueQuery);
$issueStmt->execute([':user_id' => $user_id]);
$issues = $issueStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user's redeemed rewards from database
$rewardQuery = "SELECT * FROM redeemed_rewards WHERE user_id = :user_id ORDER BY redeemed_at DESC";
$rewardStmt = $db->prepare($rewardQuery);
$rewardStmt->execute([':user_id' => $user_id]);
$rewards = $rewardStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary counts
$total_pickups = count($pickups);
$total_issues = count($issues);
$total_rewards = count($rewards);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - Waste Segregation System</title>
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

        /* Requests Section */
        .requests-section {
            padding: 60px 0;
        }

        .requests-section h1 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .requests-section > .container > p {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
        }

        /* Tabs */
        .request-tabs {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 0.8rem 2rem;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-family: inherit;
            font-weight: 600;
            color: #666;
        }

        .tab-btn:hover {
            border-color: #2ecc71;
            color: #2ecc71;
        }

        .tab-btn.active {
            background: #2ecc71;
            border-color: #2ecc71;
            color: white;
        }

        /* Tab Content */
        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .tab-content h2 {
            margin-bottom: 1.5rem;
            color: #2d3e2d;
            font-size: 1.5rem;
        }

        /* Requests List */
        .requests-list {
            display: grid;
            gap: 1rem;
        }

        .request-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border-left: 4px solid #2ecc71;
        }

        .request-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .request-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d3e2d;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-assigned {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .status-resolved {
            background: #d4edda;
            color: #155724;
        }

        .status-in-progress {
            background: #cce5ff;
            color: #004085;
        }

        .status-open {
            background: #fff3cd;
            color: #856404;
        }

        .request-details {
            color: #666;
            margin-bottom: 0.5rem;
        }

        .request-details p {
            margin: 0.5rem 0;
        }

        .request-meta {
            font-size: 0.85rem;
            color: #999;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #eee;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 15px;
            color: #999;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ddd;
        }

        .empty-state a {
            color: #2ecc71;
            text-decoration: none;
        }

        .empty-state a:hover {
            text-decoration: underline;
        }

        /* Summary Cards */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .summary-card:hover {
            transform: translateY(-3px);
        }

        .summary-card i {
            font-size: 2rem;
            color: #2ecc71;
            margin-bottom: 0.5rem;
        }

        .summary-card .count {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3e2d;
        }

        .summary-card .label {
            color: #666;
            font-size: 0.9rem;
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
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .request-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .request-tabs {
                flex-direction: column;
                align-items: stretch;
            }
            
            .tab-btn {
                text-align: center;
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
                <li><a href="my-requests.php" class="active">My Requests</a></li>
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
            <h1>My Requests</h1>
            <p>Track all your pickup requests, reported issues, and redeemed rewards</p>
        </div>
    </section>

    <section class="requests-section">
        <div class="container">
            <!-- Summary Cards -->
            <div class="summary-cards">
                <div class="summary-card">
                    <i class="fas fa-truck"></i>
                    <div class="count"><?php echo $total_pickups; ?></div>
                    <div class="label">Total Pickups</div>
                </div>
                <div class="summary-card">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="count"><?php echo $total_issues; ?></div>
                    <div class="label">Issues Reported</div>
                </div>
                <div class="summary-card">
                    <i class="fas fa-gift"></i>
                    <div class="count"><?php echo $total_rewards; ?></div>
                    <div class="label">Rewards Redeemed</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="request-tabs">
                <button class="tab-btn active" data-tab="pickups">
                    <i class="fas fa-truck"></i> Pickups
                </button>
                <button class="tab-btn" data-tab="issues">
                    <i class="fas fa-exclamation-triangle"></i> Issues
                </button>
                <button class="tab-btn" data-tab="rewards">
                    <i class="fas fa-gift"></i> Rewards
                </button>
            </div>

            <!-- Pickups Tab -->
            <div id="pickupsTab" class="tab-content active">
                <div id="pickupsList" class="requests-list">
                    <?php if (empty($pickups)): ?>
                    <div class="empty-state">
                        <i class="fas fa-truck"></i>
                        <p>No pickup requests found</p>
                        <a href="schedule-pickup.php">Schedule your first pickup →</a>
                    </div>
                    <?php else: ?>
                    <?php foreach ($pickups as $pickup): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <span class="request-title"><?php echo ucfirst(htmlspecialchars($pickup['waste_type'])); ?> Waste</span>
                            <span class="status-badge status-<?php echo $pickup['status']; ?>"><?php echo strtoupper($pickup['status']); ?></span>
                        </div>
                        <div class="request-details">
                            <p><i class="fas fa-calendar"></i> Date: <?php echo htmlspecialchars($pickup['pickup_date']); ?></p>
                            <p><i class="fas fa-clock"></i> Time: <?php echo htmlspecialchars($pickup['pickup_time']); ?></p>
                            <p><i class="fas fa-weight-hanging"></i> Quantity: <?php echo htmlspecialchars($pickup['quantity']); ?> kg</p>
                            <p><i class="fas fa-map-marker-alt"></i> Address: <?php echo htmlspecialchars(substr($pickup['address'], 0, 100)) . (strlen($pickup['address']) > 100 ? '...' : ''); ?></p>
                            <?php if (!empty($pickup['special_instructions'])): ?>
                            <p><i class="fas fa-info-circle"></i> Instructions: <?php echo htmlspecialchars(substr($pickup['special_instructions'], 0, 100)); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="request-meta">
                            Requested on: <?php echo date('M d, Y', strtotime($pickup['created_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Issues Tab -->
            <div id="issuesTab" class="tab-content">
                <div id="issuesList" class="requests-list">
                    <?php if (empty($issues)): ?>
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>No issues reported</p>
                        <a href="issues.php">Report an issue →</a>
                    </div>
                    <?php else: ?>
                    <?php foreach ($issues as $issue): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <span class="request-title"><?php echo strtoupper(str_replace('-', ' ', htmlspecialchars($issue['issue_type']))); ?></span>
                            <span class="status-badge status-<?php echo $issue['status'] === 'open' ? 'pending' : ($issue['status'] === 'resolved' ? 'completed' : 'in-progress'); ?>">
                                <?php echo strtoupper($issue['status']); ?>
                            </span>
                        </div>
                        <div class="request-details">
                            <p><i class="fas fa-align-left"></i> Description: <?php echo htmlspecialchars(substr($issue['description'], 0, 150)) . (strlen($issue['description']) > 150 ? '...' : ''); ?></p>
                            <p><i class="fas fa-flag"></i> Priority: <?php echo strtoupper(htmlspecialchars($issue['priority'])); ?></p>
                            <?php if (!empty($issue['admin_response'])): ?>
                            <p><i class="fas fa-reply"></i> Admin Response: <?php echo htmlspecialchars(substr($issue['admin_response'], 0, 150)); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="request-meta">
                            Reported on: <?php echo date('M d, Y', strtotime($issue['created_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Rewards Tab -->
            <div id="rewardsTab" class="tab-content">
                <div id="rewardsList" class="requests-list">
                    <?php if (empty($rewards)): ?>
                    <div class="empty-state">
                        <i class="fas fa-gift"></i>
                        <p>No rewards redeemed yet</p>
                        <a href="rewards.php">Explore rewards →</a>
                    </div>
                    <?php else: ?>
                    <?php foreach ($rewards as $reward): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <span class="request-title"><?php echo htmlspecialchars($reward['reward_name']); ?></span>
                            <span class="status-badge status-completed">REDEEMED</span>
                        </div>
                        <div class="request-details">
                            <p><i class="fas fa-star"></i> Points Used: <?php echo number_format($reward['points_cost']); ?></p>
                        </div>
                        <div class="request-meta">
                            Redeemed on: <?php echo date('M d, Y', strtotime($reward['redeemed_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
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

        // Tab switching
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const tabName = btn.dataset.tab;
                
                // Update active tab button
                tabBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                // Update active tab content
                tabContents.forEach(content => {
                    content.classList.remove('active');
                    if (content.id === `${tabName}Tab`) {
                        content.classList.add('active');
                    }
                });
            });
        });
    </script>
</body>
</html>