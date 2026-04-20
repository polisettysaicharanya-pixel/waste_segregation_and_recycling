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

// Get user points from database
$userQuery = "SELECT points, total_pickups, co2_saved FROM users WHERE id = :user_id";
$userStmt = $db->prepare($userQuery);
$userStmt->execute([':user_id' => $user_id]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);
$user_points = $user['points'] ?? 0;

// Update session points
$_SESSION['user_points'] = $user_points;

// Process reward redemption
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem_reward'])) {
    $reward_id = $_POST['reward_id'] ?? '';
    $reward_name = $_POST['reward_name'] ?? '';
    $points_cost = intval($_POST['points_cost'] ?? 0);
    
    if ($user_points >= $points_cost) {
        try {
            // Begin transaction
            $db->beginTransaction();
            
            // Deduct points from user
            $updateSql = "UPDATE users SET points = points - :points WHERE id = :user_id";
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->execute([
                ':points' => $points_cost,
                ':user_id' => $user_id
            ]);
            
            // Save redeemed reward
            $insertSql = "INSERT INTO redeemed_rewards (user_id, reward_type, reward_name, points_cost, status, redeemed_at) 
                          VALUES (:user_id, :reward_type, :reward_name, :points_cost, 'pending', NOW())";
            $insertStmt = $db->prepare($insertSql);
            $insertStmt->execute([
                ':user_id' => $user_id,
                ':reward_type' => $reward_id,
                ':reward_name' => $reward_name,
                ':points_cost' => $points_cost
            ]);
            
            // Commit transaction
            $db->commit();
            
            // Update session points
            $_SESSION['user_points'] = $user_points - $points_cost;
            
            // Log activity
            logActivity($user_id, 'reward_redeemed', "Reward: $reward_name, Points: $points_cost");
            
            $message = "Successfully redeemed $reward_name!";
            $message_type = 'success';
            
            // Refresh user points
            $user_points -= $points_cost;
        } catch (PDOException $e) {
            $db->rollBack();
            $message = "Database error: " . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        $message = "Insufficient points! You need $points_cost points for $reward_name.";
        $message_type = 'error';
    }
}

// Fetch rewards from database
$rewards = [];
$rewardQuery = "SELECT * FROM rewards WHERE is_active = 1 ORDER BY points_cost ASC";
$rewardStmt = $db->query($rewardQuery);
$rewards = $rewardStmt->fetchAll(PDO::FETCH_ASSOC);

// If no rewards in database, use default ones
if (empty($rewards)) {
    $rewards = [
        ['id' => 'tree', 'name' => 'Tree Plantation', 'description' => 'Plant a tree in your name and help fight climate change', 'points_cost' => 500, 'icon' => 'tree', 'category' => 'environmental'],
        ['id' => 'bag', 'name' => 'Eco-friendly Bag', 'description' => 'Reusable shopping bag made from recycled materials', 'points_cost' => 1000, 'icon' => 'shopping-bag', 'category' => 'merchandise'],
        ['id' => 'bottle', 'name' => 'Water Bottle', 'description' => 'Stainless steel water bottle - BPA free', 'points_cost' => 1500, 'icon' => 'tint', 'category' => 'merchandise'],
        ['id' => 'voucher', 'name' => 'Gift Voucher', 'description' => '$10 gift voucher for partner stores', 'points_cost' => 2000, 'icon' => 'gift-card', 'category' => 'voucher']
    ];
}

// Fetch redeemed rewards history
$redeemedQuery = "SELECT * FROM redeemed_rewards WHERE user_id = :user_id ORDER BY redeemed_at DESC";
$redeemedStmt = $db->prepare($redeemedQuery);
$redeemedStmt->execute([':user_id' => $user_id]);
$redeemed_rewards = $redeemedStmt->fetchAll(PDO::FETCH_ASSOC);

// Get earning methods from database
$earning_methods = [];
$earningQuery = "SELECT * FROM earning_methods WHERE is_active = 1";
$earningStmt = $db->query($earningQuery);
$earning_methods = $earningStmt->fetchAll(PDO::FETCH_ASSOC);

// Default earning methods if not in database
if (empty($earning_methods)) {
    $earning_methods = [
        ['title' => 'Schedule Pickup', 'icon' => 'truck', 'description' => 'Schedule a waste pickup', 'points_value' => '+10 points/kg'],
        ['title' => 'Complete Quiz', 'icon' => 'chalkboard-teacher', 'description' => 'Take our segregation quiz', 'points_value' => '+50 points'],
        ['title' => 'Refer a Friend', 'icon' => 'users', 'description' => 'Invite friends to join', 'points_value' => '+200 points'],
        ['title' => 'Consistent Pickups', 'icon' => 'calendar-check', 'description' => '5 consecutive pickups', 'points_value' => '+100 bonus']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards - Waste Segregation System</title>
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
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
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
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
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

        /* Rewards Section */
        .rewards-section {
            padding: 60px 0;
        }

        .points-display {
            text-align: center;
            margin-bottom: 3rem;
        }

        .points-display h2 {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .points-card {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 2rem;
            border-radius: 20px;
            display: inline-block;
            text-align: center;
            min-width: 280px;
            box-shadow: 0 10px 30px rgba(46, 204, 113, 0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.02);
            }
        }

        .points-card i {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .points-card span {
            font-size: 3rem;
            font-weight: bold;
            display: block;
            margin: 0.5rem 0;
        }

        .rewards-section > .container > h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 2rem;
            color: #2d3e2d;
            position: relative;
        }

        .rewards-section > .container > h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .reward-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }

        .reward-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(46, 204, 113, 0.15);
        }

        .reward-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, #2ecc71, #27ae60);
            transition: left 0.3s;
        }

        .reward-card:hover::before {
            left: 0;
        }

        .reward-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .reward-card i.fa-tree { color: #2ecc71; }
        .reward-card i.fa-shopping-bag { color: #3498db; }
        .reward-card i.fa-tint { color: #3498db; }
        .reward-card i.fa-gift-card { color: #e74c3c; }

        .reward-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .reward-card p {
            color: #666;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .points-cost {
            font-size: 1.25rem;
            font-weight: bold;
            color: #f39c12;
            margin: 1rem 0;
        }

        .btn {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-small {
            font-size: 0.875rem;
        }

        .btn-primary {
            background: #2ecc71;
            color: white;
        }

        .btn-primary:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #2ecc71;
            color: #2ecc71;
        }

        .btn-outline:hover {
            background: #2ecc71;
            color: white;
        }

        /* How to Earn Section */
        .how-to-earn {
            padding: 60px 0;
            background: white;
        }

        .how-to-earn h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .how-to-earn h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .earn-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .earn-card {
            background: #f5fbf5;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .earn-card:hover {
            transform: translateY(-5px);
        }

        .earn-card i {
            font-size: 2.5rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .earn-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .points-value {
            font-size: 1.2rem;
            font-weight: bold;
            color: #f39c12;
            margin-top: 0.5rem;
        }

        /* Redeemed History Section */
        .history-section {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .history-section h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 2rem;
            color: #2d3e2d;
            position: relative;
        }

        .history-section h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .history-list {
            max-width: 800px;
            margin: 0 auto;
        }

        .history-item {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }

        .history-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .history-info h4 {
            color: #2d3e2d;
            margin-bottom: 0.25rem;
        }

        .history-info p {
            color: #666;
            font-size: 0.85rem;
        }

        .history-points {
            font-weight: bold;
            color: #f39c12;
        }

        .empty-history {
            text-align: center;
            color: #666;
            padding: 2rem;
            background: white;
            border-radius: 10px;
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
            margin: 15% auto;
            padding: 2rem;
            width: 90%;
            max-width: 400px;
            border-radius: 20px;
            text-align: center;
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

        .modal-content h3 {
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1.5rem;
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
            
            .points-card span {
                font-size: 2rem;
            }
            
            .history-item {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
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
                <li><a href="rewards.php" class="active">Rewards</a></li>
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
            <h1>Rewards Program</h1>
            <p>Earn points and redeem exciting rewards for your eco-friendly efforts</p>
        </div>
    </section>

    <section class="rewards-section">
        <div class="container">
            <?php if ($message): ?>
            <div class="alert-message alert-<?php echo $message_type; ?> show">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="points-display">
                <h2>Your Points Balance</h2>
                <div class="points-card">
                    <i class="fas fa-star"></i>
                    <span id="userPoints"><?php echo number_format($user_points); ?></span>
                    <p>Available Points</p>
                </div>
            </div>

            <h2>Available Rewards</h2>
            <div class="rewards-grid">
                <?php foreach ($rewards as $reward): ?>
                <div class="reward-card">
                    <i class="fas fa-<?php echo $reward['icon']; ?>"></i>
                    <h3><?php echo htmlspecialchars($reward['title']); ?></h3>
                    <p><?php echo htmlspecialchars($reward['description']); ?></p>
                    <div class="points-cost"><?php echo number_format($reward['points_cost']); ?> points</div>
                    <form method="POST" action="" style="display: inline;">
                        <input type="hidden" name="reward_id" value="<?php echo $reward['id']; ?>">
                        <input type="hidden" name="reward_name" value="<?php echo htmlspecialchars($reward['title']); ?>">
                        <input type="hidden" name="points_cost" value="<?php echo $reward['points_cost']; ?>">
                        <button type="submit" name="redeem_reward" class="btn btn-primary btn-small" 
                            <?php echo ($user_points < $reward['points_cost']) ? 'disabled' : ''; ?>>
                            Redeem
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="how-to-earn">
        <div class="container">
            <h2>How to Earn Points</h2>
            <div class="earn-grid">
                <?php foreach ($earning_methods as $method): ?>
                <div class="earn-card">
                    <i class="fas fa-<?php echo $method['icon']; ?>"></i>
                    <h3><?php echo htmlspecialchars($method['title']); ?></h3>
                    <p><?php echo htmlspecialchars($method['description']); ?></p>
                    <div class="points-value"><?php echo htmlspecialchars($method['points_value']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="history-section">
        <div class="container">
            <h2>Redeemed Rewards History</h2>
            <div id="redeemedHistory" class="history-list">
                <?php if (empty($redeemed_rewards)): ?>
                <div class="empty-history">No rewards redeemed yet. Start earning points and redeem your first reward!</div>
                <?php else: ?>
                <?php foreach ($redeemed_rewards as $reward): ?>
                <div class="history-item">
                    <div class="history-info">
                        <h4><?php echo htmlspecialchars($reward['reward_name']); ?></h4>
                        <p>Redeemed on <?php echo date('M d, Y', strtotime($reward['redeemed_at'])); ?></p>
                    </div>
                    <div class="history-points">-<?php echo number_format($reward['points_cost']); ?> points</div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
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