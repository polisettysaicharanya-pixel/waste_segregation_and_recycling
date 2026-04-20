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
    (SELECT COUNT(DISTINCT city) FROM users WHERE city IS NOT NULL) as total_cities,
    (SELECT COALESCE(SUM(quantity), 0) FROM pickups WHERE status = 'completed') as total_recycled
";
$statsStmt = $db->query($statsQuery);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Format numbers for display
$total_users = number_format($stats['total_users'] ?? 0);
$total_pickups = number_format($stats['total_pickups'] ?? 0);
$total_cities = number_format($stats['total_cities'] ?? 0);
$total_recycled = number_format($stats['total_recycled'] ?? 0);

// Fetch team members from database
$team_members = [];
$teamQuery = "SELECT * FROM team_members WHERE is_active = 1 ORDER BY display_order ASC LIMIT 3";
$teamStmt = $db->query($teamQuery);
$team_members = $teamStmt->fetchAll(PDO::FETCH_ASSOC);

// If no team members in database, use default ones
if (empty($team_members)) {
    $team_members = [
        ['name' => 'John Doe', 'position' => 'Founder & CEO', 'bio' => 'Passionate about environmental sustainability', 'image' => '', 'linkedin' => '#', 'twitter' => '#'],
        ['name' => 'Jane Smith', 'position' => 'Technical Lead', 'bio' => 'Expert in waste management technology', 'image' => '', 'linkedin' => '#', 'twitter' => '#'],
        ['name' => 'Mike Johnson', 'position' => 'Operations Manager', 'bio' => 'Ensuring smooth waste collection operations', 'image' => '', 'linkedin' => '#', 'twitter' => '#']
    ];
}

// Fetch milestones from database
$milestones = [];
$milestoneQuery = "SELECT * FROM milestones WHERE is_active = 1 ORDER BY year ASC";
$milestoneStmt = $db->query($milestoneQuery);
$milestones = $milestoneStmt->fetchAll(PDO::FETCH_ASSOC);

// If no milestones in database, use default ones
if (empty($milestones)) {
    $milestones = [
        ['year' => 2020, 'title' => 'Founded', 'description' => 'WasteSeg was founded with a vision to revolutionize waste management'],
        ['year' => 2021, 'title' => 'First 10,000 Users', 'description' => 'Reached 10,000 active users across 20 cities'],
        ['year' => 2022, 'title' => '50,000 Pickups', 'description' => 'Completed 50,000 successful waste pickups'],
        ['year' => 2023, 'title' => '500+ Tons Recycled', 'description' => 'Diverted over 500 tons of waste from landfills']
    ];
}

// Get about content from database
$about_content = [];
$contentQuery = "SELECT * FROM about_content WHERE is_active = 1";
$contentStmt = $db->query($contentQuery);
while ($row = $contentStmt->fetch(PDO::FETCH_ASSOC)) {
    $about_content[$row['section_key']] = $row['content'];
}

// Default about content if not in database
$story = $about_content['story'] ?? 'Founded in 2020, WasteSeg started with a simple idea: making waste management accessible and rewarding for everyone. What began as a small community initiative has grown into a comprehensive platform serving thousands of users across the country.';
$mission = $about_content['mission'] ?? 'At WasteSeg, we believe that proper waste management is key to environmental sustainability. Our mission is to make waste segregation easy, accessible, and rewarding for everyone.';
$vision = $about_content['vision'] ?? 'We envision a world where waste is properly managed, recycling is maximized, and communities work together to reduce their environmental footprint.';
$what_we_do = $about_content['what_we_do'] ?? 'We provide a comprehensive platform that educates users about waste segregation, facilitates easy pickup scheduling, and rewards responsible waste management practices.';

// Fetch values from database
$values = [];
$valueQuery = "SELECT * FROM core_values WHERE is_active = 1 ORDER BY display_order ASC";
$valueStmt = $db->query($valueQuery);
$values = $valueStmt->fetchAll(PDO::FETCH_ASSOC);

// If no values in database, use default ones
if (empty($values)) {
    $values = [
        ['title' => 'Sustainability', 'icon' => 'leaf', 'description' => 'Committed to environmental protection and sustainable practices'],
        ['title' => 'Community', 'icon' => 'users', 'description' => 'Building a community of responsible citizens'],
        ['title' => 'Innovation', 'icon' => 'lightbulb', 'description' => 'Using technology to solve environmental challenges'],
        ['title' => 'Integrity', 'icon' => 'hand-holding-heart', 'description' => 'Transparent and honest in all our operations']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Waste Segregation System</title>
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
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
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

        /* About Content */
        .about-content {
            padding: 60px 0;
            background: white;
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }

        .about-text h2 {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: #2ecc71;
        }

        .about-text p {
            margin-bottom: 1.5rem;
            color: #666;
        }

        .about-image {
            text-align: center;
        }

        .about-image img {
            max-width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        /* Mission Vision Section */
        .mission-vision {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .mv-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .mv-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .mv-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(46, 204, 113, 0.15);
        }

        .mv-card i {
            font-size: 3rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .mv-card h3 {
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .mv-card p {
            color: #666;
        }

        /* Values Section */
        .values-section {
            padding: 60px 0;
            background: white;
        }

        .values-section h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .values-section h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .value-card {
            text-align: center;
            padding: 2rem;
            background: #f5fbf5;
            border-radius: 15px;
            transition: all 0.3s;
        }

        .value-card:hover {
            transform: translateY(-5px);
        }

        .value-card i {
            font-size: 2.5rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .value-card h3 {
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

        /* Team Section */
        .team {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .team h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .team h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .team-member {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .team-member:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(46, 204, 113, 0.15);
        }

        .team-member img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .team-member h3 {
            margin: 1rem 0 0.5rem;
            color: #2d3e2d;
        }

        .team-member p {
            color: #666;
            margin-bottom: 1rem;
        }

        .member-social {
            padding: 1rem;
            display: flex;
            justify-content: center;
            gap: 1rem;
        }

        .member-social a {
            color: #2ecc71;
            font-size: 1.2rem;
            transition: color 0.3s;
        }

        .member-social a:hover {
            color: #27ae60;
        }

        /* Milestones Section */
        .milestones {
            padding: 60px 0;
            background: white;
        }

        .milestones h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .milestones h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .timeline {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            position: relative;
        }

        .timeline-item {
            text-align: center;
            position: relative;
            padding: 2rem;
            background: #f5fbf5;
            border-radius: 15px;
        }

        .timeline-year {
            font-size: 2rem;
            font-weight: 700;
            color: #2ecc71;
            margin-bottom: 0.5rem;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            padding: 60px 0;
            text-align: center;
            color: white;
        }

        .cta-section h2 {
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
            
            .about-grid {
                grid-template-columns: 1fr;
            }
            
            .team-grid {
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
                <li><a href="about.php" class="active">About</a></li>
                <li><a href="services.php">Services</a></li>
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
            <h1>About Us</h1>
            <p>Learn about our mission and vision for a sustainable future</p>
        </div>
    </section>

    <section class="about-content">
        <div class="container">
            <div class="about-grid">
                <div class="about-text">
                    <h2>Our Story</h2>
                    <p><?php echo htmlspecialchars($story); ?></p>
                    
                    <h2>Our Mission</h2>
                    <p><?php echo htmlspecialchars($mission); ?></p>
                    
                    <h2>Our Vision</h2>
                    <p><?php echo htmlspecialchars($vision); ?></p>
                    
                    <h2>What We Do</h2>
                    <p><?php echo htmlspecialchars($what_we_do); ?></p>
                </div>
                <div class="about-image">
                    <img src="https://via.placeholder.com/500x400?text=About+Us" alt="About Us">
                </div>
            </div>
        </div>
    </section>

    <section class="mission-vision">
        <div class="container">
            <div class="mv-grid">
                <div class="mv-card">
                    <i class="fas fa-bullseye"></i>
                    <h3>Our Goal</h3>
                    <p>To divert 1 million tons of waste from landfills by 2025 through proper segregation and recycling.</p>
                </div>
                <div class="mv-card">
                    <i class="fas fa-hand-holding-heart"></i>
                    <h3>Our Commitment</h3>
                    <p>Committed to transparency, sustainability, and continuous improvement in all our operations.</p>
                </div>
                <div class="mv-card">
                    <i class="fas fa-globe"></i>
                    <h3>Our Impact</h3>
                    <p>Creating a positive environmental impact through community engagement and innovative solutions.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="values-section">
        <div class="container">
            <h2>Our Core Values</h2>
            <div class="values-grid">
                <?php foreach ($values as $value): ?>
                <div class="value-card">
                    <i class="fas fa-<?php echo $value['icon']; ?>"></i>
                    <h3><?php echo htmlspecialchars($value['title']); ?></h3>
                    <p><?php echo htmlspecialchars($value['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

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
                    <div class="stat-number"><?php echo $total_cities; ?>+</div>
                    <p>Cities Covered</p>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_recycled; ?>+</div>
                    <p>Tons Recycled</p>
                </div>
            </div>
        </div>
    </section>

    <section class="team">
        <div class="container">
            <h2>Meet Our Leadership Team</h2>
            <div class="team-grid">
                <?php foreach ($team_members as $member): ?>
                <div class="team-member">
                    <img src="<?php echo !empty($member['image']) ? htmlspecialchars($member['image']) : 'https://via.placeholder.com/300x300?text=' . urlencode($member['name']); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                    <h3><?php echo htmlspecialchars($member['name']); ?></h3>
                    <p><?php echo htmlspecialchars($member['position']); ?></p>
                    <div class="member-social">
                        <?php if (!empty($member['linkedin'])): ?>
                        <a href="<?php echo htmlspecialchars($member['linkedin']); ?>"><i class="fab fa-linkedin"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($member['twitter'])): ?>
                        <a href="<?php echo htmlspecialchars($member['twitter']); ?>"><i class="fab fa-twitter"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="milestones">
        <div class="container">
            <h2>Our Journey</h2>
            <div class="timeline">
                <?php foreach ($milestones as $milestone): ?>
                <div class="timeline-item">
                    <div class="timeline-year"><?php echo $milestone['year']; ?></div>
                    <h3><?php echo htmlspecialchars($milestone['title']); ?></h3>
                    <p><?php echo htmlspecialchars($milestone['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <h2>Join Us in Making a Difference</h2>
            <p>Be part of the change. Start your sustainable journey today.</p>
            <br>
            <a href="auth/register.php" class="btn btn-primary">Get Started</a>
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