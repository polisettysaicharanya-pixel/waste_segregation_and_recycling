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

// Fetch user data from database
$userQuery = "SELECT fullname, points, total_pickups, co2_saved FROM users WHERE id = :user_id";
$userStmt = $db->prepare($userQuery);
$userStmt->execute(array(':user_id' => $user_id));
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

// Update session variables
$_SESSION['user_points'] = isset($user['points']) ? $user['points'] : 0;
$_SESSION['user_total_pickups'] = isset($user['total_pickups']) ? $user['total_pickups'] : 0;

// Fetch user's pickups
$pickupQuery = "SELECT * FROM pickups WHERE user_id = :user_id ORDER BY created_at DESC";
$pickupStmt = $db->prepare($pickupQuery);
$pickupStmt->execute(array(':user_id' => $user_id));
$pickups = $pickupStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_pickups = count($pickups);
$total_points = isset($user['points']) ? $user['points'] : 0;
$co2_saved = isset($user['co2_saved']) ? $user['co2_saved'] : 0;
$upcoming_pickups = 0;

foreach ($pickups as $pickup) {
    if ($pickup['status'] === 'pending' || $pickup['status'] === 'assigned') {
        $upcoming_pickups++;
    }
}

// Get recent activities (last 5 pickups)
$recent_pickups = array_slice($pickups, 0, 5);

// ========== FIXED LINE 48 ==========
// Removed 'display_order' from ORDER BY clause
$tips = array();
$tipsQuery = "SELECT * FROM eco_tips WHERE is_active = 1 LIMIT 3";
$tipsStmt = $db->query($tipsQuery);
$tips = $tipsStmt->fetchAll(PDO::FETCH_ASSOC);

// Default tips if none in database
if (empty($tips)) {
    $tips = array(
        array('icon' => 'recycle', 'text' => 'Rinse recyclables before disposal'),
        array('icon' => 'compress-alt', 'text' => 'Flatten cardboard boxes to save space'),
        array('icon' => 'leaf', 'text' => 'Start composting kitchen scraps')
    );
}

// Calculate achievements
$achievements = array(
    array('name' => 'First Pickup', 'icon' => 'fa-truck', 'requirement' => 'Complete your first pickup', 'achieved' => $total_pickups >= 1),
    array('name' => 'Eco Warrior', 'icon' => 'fa-leaf', 'requirement' => 'Complete 10 pickups', 'achieved' => $total_pickups >= 10),
    array('name' => 'Points Collector', 'icon' => 'fa-star', 'requirement' => 'Earn 500 points', 'achieved' => $total_points >= 500),
    array('name' => 'Recycling Hero', 'icon' => 'fa-recycle', 'requirement' => 'Recycle 50kg of waste', 'achieved' => $co2_saved >= 50),
    array('name' => 'Green Champion', 'icon' => 'fa-trophy', 'requirement' => 'Complete 25 pickups', 'achieved' => $total_pickups >= 25),
    array('name' => 'Point Master', 'icon' => 'fa-gem', 'requirement' => 'Earn 2000 points', 'achieved' => $total_points >= 2000)
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Waste Segregation System</title>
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

        /* Dashboard Section */
        .dashboard {
            padding: 100px 0 60px;
            background: #f5fbf5;
        }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.05));
            padding: 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            text-align: center;
        }

        .welcome-section h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .welcome-section h1 span {
            color: #2ecc71;
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(46, 204, 113, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #2ecc71, #27ae60);
        }

        .stat-card i {
            font-size: 2.5rem;
            color: #2ecc71;
            margin-bottom: 0.5rem;
        }

        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 0.25rem;
            color: #2d3e2d;
        }

        /* Recent Activity */
        .recent-activity {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .recent-activity h2 {
            margin-bottom: 1rem;
            color: #2d3e2d;
            font-size: 1.5rem;
        }

        .activity-list {
            display: grid;
            gap: 1rem;
        }

        .activity-item {
            padding: 1rem;
            background: #f5fbf5;
            border-radius: 10px;
            border-left: 4px solid #2ecc71;
            transition: all 0.3s;
        }

        .activity-item:hover {
            transform: translateX(5px);
        }

        .activity-item strong {
            color: #2d3e2d;
        }

        /* Quick Actions Section */
        .quick-actions {
            margin-bottom: 2rem;
        }

        .quick-actions h2 {
            margin-bottom: 1rem;
            color: #2d3e2d;
            font-size: 1.5rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .action-btn {
            background: white;
            padding: 1rem;
            border-radius: 15px;
            text-align: center;
            text-decoration: none;
            color: #2d3e2d;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .action-btn:hover {
            background: #2ecc71;
            color: white;
            transform: translateY(-3px);
        }

        .action-btn i {
            font-size: 1.2rem;
        }

        /* Tips Section */
        .tips-section {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            padding: 2rem;
            border-radius: 20px;
            color: white;
            margin-bottom: 2rem;
        }

        .tips-section h3 {
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .tip-item {
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .tip-item i {
            font-size: 1.5rem;
        }

        /* Achievement Section */
        .achievement-section {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .achievement-section h2 {
            margin-bottom: 1rem;
            color: #2d3e2d;
            font-size: 1.5rem;
        }

        .achievement-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .achievement-card {
            text-align: center;
            padding: 1rem;
            background: #f5fbf5;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .achievement-card.locked {
            opacity: 0.5;
        }

        .achievement-card i {
            font-size: 2rem;
            color: #f39c12;
            margin-bottom: 0.5rem;
        }

        .achievement-card h4 {
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .achievement-card p {
            font-size: 0.8rem;
            color: #666;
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
            
            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .tips-grid {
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
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="segregation.php">Segregation</a></li>
                <li><a href="schedule-pickup.php">Schedule Pickup</a></li>
                <li><a href="issues.php">Report Issue</a></li>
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

    <section class="dashboard">
        <div class="container">
            <div class="welcome-section">
                <h1>Welcome, <span><?php echo htmlspecialchars($user_name); ?></span>!</h1>
                <p>Track your waste management progress and earn rewards</p>
            </div>

            <div class="stats-cards">
                <div class="stat-card">
                    <i class="fas fa-trash-alt"></i>
                    <h3><?php echo $total_pickups; ?></h3>
                    <p>Total Pickups</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-star"></i>
                    <h3><?php echo number_format($total_points); ?></h3>
                    <p>Reward Points</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-leaf"></i>
                    <h3><?php echo number_format($co2_saved, 1); ?></h3>
                    <p>CO2 Saved (kg)</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-calendar-check"></i>
                    <h3><?php echo $upcoming_pickups; ?></h3>
                    <p>Upcoming Pickups</p>
                </div>
            </div>

            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="actions-grid">
                    <a href="schedule-pickup.php" class="action-btn">
                        <i class="fas fa-calendar-plus"></i> Schedule Pickup
                    </a>
                    <a href="segregation.php" class="action-btn">
                        <i class="fas fa-chalkboard-teacher"></i> Learn Segregation
                    </a>
                    <a href="rewards.php" class="action-btn">
                        <i class="fas fa-gift"></i> View Rewards
                    </a>
                    <a href="issues.php" class="action-btn">
                        <i class="fas fa-exclamation-triangle"></i> Report Issue
                    </a>
                </div>
            </div>

            <div class="recent-activity">
                <h2>Recent Activity</h2>
                <div id="recentActivityList" class="activity-list">
                    <?php if (empty($recent_pickups)): ?>
                    <p>No recent activity. Schedule your first pickup!</p>
                    <?php else: ?>
                    <?php foreach ($recent_pickups as $activity): ?>
                    <div class="activity-item">
                        <strong><?php echo ucfirst(htmlspecialchars($activity['waste_type'])); ?> Waste Pickup</strong>
                        <br>
                        Date: <?php echo htmlspecialchars($activity['pickup_date']); ?> | Time: <?php echo htmlspecialchars($activity['pickup_time']); ?>
                        <br>
                        Quantity: <?php echo htmlspecialchars($activity['quantity']); ?> kg | Status: <?php echo strtoupper($activity['status']); ?>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tips-section">
                <h3><i class="fas fa-lightbulb"></i> Eco Tips of the Day</h3>
                <div class="tips-grid">
                    <?php foreach ($tips as $tip): ?>
                    <div class="tip-item">
                        <i class="fas fa-<?php echo $tip['icon']; ?>"></i>
                        <span><?php echo htmlspecialchars($tip['text']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="achievement-section">
                <h2><i class="fas fa-trophy"></i> Your Achievements</h2>
                <div class="achievement-grid">
                    <?php foreach ($achievements as $achievement): ?>
                    <div class="achievement-card <?php echo $achievement['achieved'] ? '' : 'locked'; ?>">
                        <i class="fas <?php echo $achievement['icon']; ?>"></i>
                        <h4><?php echo htmlspecialchars($achievement['name']); ?></h4>
                        <p><?php echo htmlspecialchars($achievement['requirement']); ?></p>
                        <?php if ($achievement['achieved']): ?>
                        <small style="color: #2ecc71;">Achieved</small>
                        <?php else: ?>
                        <small style="color: #999;">Locked</small>
                        <?php endif; ?>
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
        var hamburger = document.querySelector('.hamburger');
        var navMenu = document.querySelector('.nav-menu');
        
        if (hamburger) {
            hamburger.addEventListener('click', function() {
                navMenu.classList.toggle('active');
            });
        }

        // Close menu when clicking on a link
        var navLinks = document.querySelectorAll('.nav-menu a');
        for (var i = 0; i < navLinks.length; i++) {
            navLinks[i].addEventListener('click', function() {
                navMenu.classList.remove('active');
            });
        }

        // Logout functionality
        var logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', function() {
                fetch('../logout.php', { method: 'POST' })
                    .then(function() {
                        window.location.href = '../auth/login.php';
                    })
                    .catch(function() {
                        window.location.href = '../auth/login.php';
                    });
            });
        }
    </script>
</body>
</html>