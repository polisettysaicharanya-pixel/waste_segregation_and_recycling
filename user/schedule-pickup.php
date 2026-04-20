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

// Process pickup form submission
$message = '';
$message_type = '';
$points_earned = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_pickup'])) {
    $pickup_date = $_POST['pickup_date'] ?? '';
    $pickup_time = $_POST['pickup_time'] ?? '';
    $waste_type = $_POST['waste_type'] ?? '';
    $quantity = floatval($_POST['quantity'] ?? 0);
    $address = trim($_POST['address'] ?? '');
    $special_instructions = trim($_POST['special_instructions'] ?? '');
    
    // Validation
    $errors = [];
    if (empty($pickup_date)) $errors[] = 'Pickup date is required';
    if (empty($pickup_time)) $errors[] = 'Pickup time is required';
    if (empty($waste_type)) $errors[] = 'Waste type is required';
    if ($quantity <= 0) $errors[] = 'Valid quantity is required (minimum 0.1 kg)';
    if (empty($address)) $errors[] = 'Address is required';
    
    if (empty($errors)) {
        try {
            // Insert pickup into database
            $sql = "INSERT INTO pickups (user_id, user_name, pickup_date, pickup_time, waste_type, quantity, address, special_instructions, status, created_at) 
                    VALUES (:user_id, :user_name, :pickup_date, :pickup_time, :waste_type, :quantity, :address, :special_instructions, 'pending', NOW())";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':user_id' => $user_id,
                ':user_name' => $user_name,
                ':pickup_date' => $pickup_date,
                ':pickup_time' => $pickup_time,
                ':waste_type' => $waste_type,
                ':quantity' => $quantity,
                ':address' => $address,
                ':special_instructions' => $special_instructions
            ]);
            
            $pickup_id = $db->lastInsertId();
            
            // Calculate points earned (10 points per kg)
            $points_earned = floor($quantity * 10);
            
            // Update user points and stats
            $updateSql = "UPDATE users SET 
                          points = points + :points,
                          total_pickups = total_pickups + 1,
                          co2_saved = co2_saved + :co2_saved
                          WHERE id = :user_id";
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->execute([
                ':points' => $points_earned,
                ':co2_saved' => $quantity * 0.5,
                ':user_id' => $user_id
            ]);
            
            // Update session points
            $_SESSION['user_points'] = ($_SESSION['user_points'] ?? 0) + $points_earned;
            
            // Log activity
            logActivity($user_id, 'pickup_scheduled', "Pickup ID: $pickup_id, Quantity: $quantity kg, Type: $waste_type");
            
            $message = "Pickup scheduled successfully! You earned $points_earned points for this pickup!";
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

// Get pricing from database or use defaults
$pricing = [];
$pricingQuery = "SELECT * FROM pricing WHERE is_active = 1";
$pricingStmt = $db->query($pricingQuery);
while ($row = $pricingStmt->fetch(PDO::FETCH_ASSOC)) {
    $pricing[$row['waste_type']] = $row;
}

// Default pricing if not in database
$default_pricing = [
    'organic' => ['price' => 2.99, 'name' => 'Organic Waste', 'icon' => 'leaf', 'description' => 'Per pickup (up to 10kg)'],
    'recyclable' => ['price' => 1.99, 'name' => 'Recyclable Waste', 'icon' => 'recycle', 'description' => 'Per pickup (up to 10kg)'],
    'hazardous' => ['price' => 4.99, 'name' => 'Hazardous Waste', 'icon' => 'biohazard', 'description' => 'Per pickup (special handling)']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Pickup - Waste Segregation System</title>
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
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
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

        /* Pickup Section */
        .pickup-section {
            padding: 60px 0;
        }

        .pickup-section h1 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .pickup-section > .container > p {
            text-align: center;
            color: #666;
            margin-bottom: 2rem;
        }

        .pickup-form-container {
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

        /* Pricing Info Section */
        .pricing-info {
            padding: 60px 0;
            background: white;
        }

        .pricing-info h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .pricing-info h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .pricing-card {
            background: #f5fbf5;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .pricing-card i {
            font-size: 2rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .pricing-card h3 {
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        /* How It Works Section */
        .how-it-works {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .how-it-works h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .how-it-works h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .steps {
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

        /* Tips Section */
        .tips-section {
            padding: 60px 0;
            background: white;
        }

        .tips-section h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .tips-section h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .tip-card {
            background: #f5fbf5;
            padding: 1.5rem;
            border-radius: 15px;
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }

        .tip-card i {
            font-size: 2rem;
            color: #2ecc71;
        }

        .tip-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .tip-card p {
            color: #666;
            font-size: 0.9rem;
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
            
            .pickup-form-container {
                padding: 1.5rem;
            }
            
            .tip-card {
                flex-direction: column;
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
                <li><a href="schedule-pickup.php" class="active">Schedule Pickup</a></li>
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

    <section class="page-header">
        <div class="container">
            <h1>Schedule a Waste Pickup</h1>
            <p>Book your waste pickup in just a few simple steps</p>
        </div>
    </section>

    <section class="pickup-section">
        <div class="container">
            <h1>Pickup Request Form</h1>
            <p>Fill out the details below to schedule your waste pickup</p>
            
            <?php if ($message): ?>
            <div class="alert-message alert-<?php echo $message_type; ?> show">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="pickup-form-container">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="pickup_date">📅 Pickup Date</label>
                        <input type="date" id="pickup_date" name="pickup_date" required>
                    </div>

                    <div class="form-group">
                        <label for="pickup_time">⏰ Pickup Time</label>
                        <select id="pickup_time" name="pickup_time" required>
                            <option value="">Select time slot</option>
                            <option value="09:00-11:00">09:00 AM - 11:00 AM</option>
                            <option value="11:00-13:00">11:00 AM - 01:00 PM</option>
                            <option value="14:00-16:00">02:00 PM - 04:00 PM</option>
                            <option value="16:00-18:00">04:00 PM - 06:00 PM</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="waste_type">🗑️ Waste Type</label>
                        <select id="waste_type" name="waste_type" required>
                            <option value="">Select waste type</option>
                            <option value="organic">🌱 Organic Waste</option>
                            <option value="recyclable">♻️ Recyclable Waste</option>
                            <option value="hazardous">⚠️ Hazardous Waste</option>
                            <option value="mixed">📦 Mixed Waste</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="quantity">⚖️ Estimated Quantity (kg)</label>
                        <input type="number" id="quantity" name="quantity" step="0.1" min="0.1" required placeholder="e.g., 5.5">
                    </div>

                    <div class="form-group">
                        <label for="address">📍 Pickup Address</label>
                        <textarea id="address" name="address" rows="3" required placeholder="Enter your complete address with house number, street, city, and PIN code"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="special_instructions">📝 Special Instructions (Optional)</label>
                        <textarea id="special_instructions" name="special_instructions" rows="2" placeholder="Any special instructions for the pickup (e.g., gate code, floor number, etc.)"></textarea>
                    </div>

                    <button type="submit" name="schedule_pickup" class="btn btn-primary">Schedule Pickup ✓</button>
                </form>
            </div>
        </div>
    </section>

    <section class="pricing-info">
        <div class="container">
            <h2>Pickup Pricing</h2>
            <div class="pricing-grid">
                <?php foreach ($default_pricing as $key => $price): ?>
                <div class="pricing-card">
                    <i class="fas fa-<?php echo $price['icon']; ?>"></i>
                    <h3><?php echo $price['name']; ?></h3>
                    <div class="price">$<?php echo number_format($price['price'], 2); ?></div>
                    <p><?php echo $price['description']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="how-it-works">
        <div class="container">
            <h2>How It Works</h2>
            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Fill Details</h3>
                    <p>Enter pickup date, time, and waste type</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h3>Submit Request</h3>
                    <p>Review and submit your pickup request</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Get Confirmation</h3>
                    <p>Receive confirmation via email/SMS</p>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <h3>Waste Collected</h3>
                    <p>Our team collects waste on scheduled date</p>
                </div>
            </div>
        </div>
    </section>

    <section class="tips-section">
        <div class="container">
            <h2>Preparation Tips</h2>
            <div class="tips-grid">
                <div class="tip-card">
                    <i class="fas fa-trash-alt"></i>
                    <div>
                        <h3>Separate Waste</h3>
                        <p>Keep different types of waste in separate bags/bins before pickup</p>
                    </div>
                </div>
                <div class="tip-card">
                    <i class="fas fa-hand-holding-heart"></i>
                    <div>
                        <h3>Secure Packaging</h3>
                        <p>Use strong bags and ensure hazardous waste is properly sealed</p>
                    </div>
                </div>
                <div class="tip-card">
                    <i class="fas fa-clock"></i>
                    <div>
                        <h3>Be Ready on Time</h3>
                        <p>Keep waste ready at the designated pickup point during your time slot</p>
                    </div>
                </div>
                <div class="tip-card">
                    <i class="fas fa-phone-alt"></i>
                    <div>
                        <h3>Contact Support</h3>
                        <p>Call us if you need to reschedule or have special requirements</p>
                    </div>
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

        // Set minimum date to today
        const dateInput = document.getElementById('pickup_date');
        if (dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.min = today;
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