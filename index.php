<?php
session_start();
require_once 'config/db.php';

// Fetch testimonials with error handling
$testimonials = [];
$stats = [
    'users' => 0,
    'waste_collected' => 0,
    'recycled' => 0,
    'points_awarded' => 0
];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if testimonials table exists
    $tableCheck = $db->query("SHOW TABLES LIKE 'testimonials'");
    if ($tableCheck->rowCount() > 0) {
        // Fetch approved testimonials
        $testimonialQuery = "SELECT * FROM testimonials WHERE is_approved = 1 ORDER BY created_at DESC LIMIT 6";
        $testimonialStmt = $db->query($testimonialQuery);
        $testimonials = $testimonialStmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Table doesn't exist, use empty array
        $testimonials = [];
    }
    
    // Fetch statistics with error handling for each table
    try {
        $userQuery = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
        $userStmt = $db->query($userQuery);
        $stats['users'] = $userStmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        $stats['users'] = 12450; // Fallback demo value
    }
    
    try {
        $wasteQuery = "SELECT SUM(amount) as total FROM waste_requests WHERE status = 'completed'";
        $wasteStmt = $db->query($wasteQuery);
        $stats['waste_collected'] = $wasteStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        $stats['waste_collected'] = 25000; // Fallback demo value
    }
    
    try {
        $recycledQuery = "SELECT SUM(recycled_amount) as total FROM waste_requests WHERE status = 'completed'";
        $recycledStmt = $db->query($recycledQuery);
        $stats['recycled'] = $recycledStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        $stats['recycled'] = 18750; // Fallback demo value
    }
    
    try {
        $pointsQuery = "SELECT SUM(points) as total FROM users";
        $pointsStmt = $db->query($pointsQuery);
        $stats['points_awarded'] = $pointsStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        $stats['points_awarded'] = 125000; // Fallback demo value
    }
    
} catch (PDOException $e) {
    // Log error but continue with demo data
    error_log("Database error in index.php: " . $e->getMessage());
    $testimonials = [];
    // Use fallback demo statistics
    $stats = [
        'users' => 12450,
        'waste_collected' => 25000,
        'recycled' => 18750,
        'points_awarded' => 125000
    ];
}

// Get current user info if logged in
$current_user = null;
if (isset($_SESSION['user_id'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        $userQuery = "SELECT * FROM users WHERE id = :id";
        $userStmt = $db->prepare($userQuery);
        $userStmt->execute([':id' => $_SESSION['user_id']]);
        $current_user = $userStmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $current_user = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waste Segregation & Recycling System</title>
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
            overflow-x: hidden;
            color: #333;
        }

        /* Navigation */
        .navbar {
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: 700;
            color: #2ecc71;
        }

        .logo i {
            font-size: 2rem;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #2ecc71;
        }

        .btn-login {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            color: white;
        }

        /* Hero Section */
        .hero {
            min-height: 100vh;
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.9), rgba(39, 174, 96, 0.9)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 0 20px;
        }

        .hero-content h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease;
        }

        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            animation: fadeInUp 1s ease;
        }

        .btn-cta {
            display: inline-block;
            padding: 1rem 2rem;
            background: white;
            color: #2ecc71;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s;
            animation: fadeInUp 1.2s ease;
        }

        .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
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

        /* Stats Section */
        .stats {
            padding: 4rem 5%;
            background: #f8f9fa;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-card {
            padding: 1.5rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2.5rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .stat-card h3 {
            font-size: 2rem;
            color: #2c3e50;
        }

        .stat-card p {
            color: #7f8c8d;
        }

        /* Features Section */
        .features {
            padding: 4rem 5%;
            text-align: center;
        }

        .section-title {
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2c3e50;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            padding: 2rem;
            border-radius: 15px;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .feature-card i {
            font-size: 3rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .feature-card h3 {
            margin-bottom: 1rem;
            color: #2c3e50;
        }

        /* Testimonials Section */
        .testimonials {
            padding: 4rem 5%;
            background: #f8f9fa;
            text-align: center;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .testimonial-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: left;
        }

        .testimonial-card i.fa-quote-left {
            color: #2ecc71;
            font-size: 2rem;
            opacity: 0.5;
            margin-bottom: 1rem;
        }

        .testimonial-card p {
            margin-bottom: 1rem;
            font-style: italic;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1rem;
        }

        .testimonial-author img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        .testimonial-author h4 {
            color: #2c3e50;
        }

        .rating {
            color: #f39c12;
            margin-top: 0.5rem;
        }

        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 3rem 5% 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            margin-bottom: 1rem;
        }

        .footer-section a {
            color: #ecf0f1;
            text-decoration: none;
            display: block;
            margin-bottom: 0.5rem;
        }

        .footer-section a:hover {
            color: #2ecc71;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #34495e;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 1rem;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-recycle"></i>
            <span>WasteSeg</span>
        </div>
        <div class="nav-links">
            <a href="#home">Home</a>
            <a href="#features">Features</a>
            <a href="#testimonials">Testimonials</a>
            <a href="#contact">Contact</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?php echo $_SESSION['user_role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn-login">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            <?php else: ?>
                <a href="auth/login.php" class="btn-login">Login</a>
                <a href="auth/register.php" class="btn-login" style="background: #3498db;">Register</a>
            <?php endif; ?>
        </div>
    </nav>

    <section class="hero" id="home">
        <div class="hero-content">
            <h1>Waste Segregation & Recycling System</h1>
            <p>Join us in creating a sustainable future through proper waste management and recycling</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="auth/register.php" class="btn-cta">Get Started Today</a>
            <?php else: ?>
                <a href="<?php echo $_SESSION['user_role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn-cta">Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="stats">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3><?php echo number_format($stats['users']); ?>+</h3>
            <p>Active Users</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-trash-alt"></i>
            <h3><?php echo number_format($stats['waste_collected']); ?> kg</h3>
            <p>Waste Collected</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-recycle"></i>
            <h3><?php echo number_format($stats['recycled']); ?> kg</h3>
            <p>Recycled</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-star"></i>
            <h3><?php echo number_format($stats['points_awarded']); ?></h3>
            <p>Eco Points Awarded</p>
        </div>
    </section>

    <section class="features" id="features">
        <h2 class="section-title">Why Choose Our System?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <i class="fas fa-chart-line"></i>
                <h3>Track Progress</h3>
                <p>Monitor your waste reduction and recycling achievements over time.</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-coins"></i>
                <h3>Earn Rewards</h3>
                <p>Collect Eco Points and redeem them for exciting rewards and discounts.</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-calendar-alt"></i>
                <h3>Schedule Pickups</h3>
                <p>Request waste collection at your convenience with our scheduling system.</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-chalkboard-teacher"></i>
                <h3>Educational Resources</h3>
                <p>Learn proper waste segregation techniques and recycling best practices.</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-chart-bar"></i>
                <h3>Analytics Dashboard</h3>
                <p>Get detailed insights about your environmental impact.</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-globe"></i>
                <h3>Community Impact</h3>
                <p>Join a community committed to making the planet cleaner and greener.</p>
            </div>
        </div>
    </section>

    <?php if (!empty($testimonials)): ?>
    <section class="testimonials" id="testimonials">
        <h2 class="section-title">What Our Users Say</h2>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $testimonial): ?>
            <div class="testimonial-card">
                <i class="fas fa-quote-left"></i>
                <p><?php echo htmlspecialchars($testimonial['content']); ?></p>
                <div class="testimonial-author">
                    <?php if (!empty($testimonial['image'])): ?>
                        <img src="<?php echo htmlspecialchars($testimonial['image']); ?>" alt="<?php echo htmlspecialchars($testimonial['name']); ?>">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($testimonial['name']); ?>&background=2ecc71&color=fff" alt="<?php echo htmlspecialchars($testimonial['name']); ?>">
                    <?php endif; ?>
                    <div>
                        <h4><?php echo htmlspecialchars($testimonial['name']); ?></h4>
                        <p><?php echo htmlspecialchars($testimonial['role']); ?></p>
                        <div class="rating">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <?php if($i <= $testimonial['rating']): ?>
                                    <i class="fas fa-star"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <footer class="footer" id="contact">
        <div class="footer-content">
            <div class="footer-section">
                <h3>About WasteSeg</h3>
                <p>We're dedicated to promoting sustainable waste management and recycling practices for a cleaner, greener future.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <a href="#home">Home</a>
                <a href="#features">Features</a>
                <a href="#testimonials">Testimonials</a>
                <a href="auth/login.php">Login</a>
                <a href="auth/register.php">Register</a>
            </div>
            <div class="footer-section">
                <h3>Contact Us</h3>
                <p><i class="fas fa-envelope"></i> info@wasteseg.com</p>
                <p><i class="fas fa-phone"></i> +1 234 567 890</p>
                <p><i class="fas fa-map-marker-alt"></i> 123 Green Street, Eco City</p>
            </div>
            <div class="footer-section">
                <h3>Follow Us</h3>
                <a href="#"><i class="fab fa-facebook"></i> Facebook</a>
                <a href="#"><i class="fab fa-twitter"></i> Twitter</a>
                <a href="#"><i class="fab fa-instagram"></i> Instagram</a>
                <a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Waste Segregation & Recycling System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>
</html>