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

// Fetch waste categories from database
$categories = [];
$categoryQuery = "SELECT * FROM waste_categories WHERE is_active = 1 ORDER BY display_order ASC";
$categoryStmt = $db->query($categoryQuery);
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// If no categories in database, use default ones
if (empty($categories)) {
    $categories = [
        ['name' => 'Organic Waste', 'type' => 'organic', 'icon' => 'apple-alt', 'description' => 'Food waste, kitchen scraps, garden waste'],
        ['name' => 'Recyclable Waste', 'type' => 'recyclable', 'icon' => 'recycle', 'description' => 'Paper, plastic, glass, metal'],
        ['name' => 'Hazardous Waste', 'type' => 'hazardous', 'icon' => 'biohazard', 'description' => 'Batteries, chemicals, e-waste'],
        ['name' => 'General Waste', 'type' => 'general', 'icon' => 'trash', 'description' => 'Non-recyclable household waste']
    ];
}

// Fetch quick tips from database
$tips = [];
$tipQuery = "SELECT * FROM quick_tips WHERE is_active = 1 ORDER BY display_order ASC LIMIT 4";
$tipStmt = $db->query($tipQuery);
$tips = $tipStmt->fetchAll(PDO::FETCH_ASSOC);

// If no tips in database, use default ones
if (empty($tips)) {
    $tips = [
        ['title' => 'Rinse Recyclables', 'icon' => 'water', 'description' => 'Always rinse containers before recycling to avoid contamination'],
        ['title' => 'Flatten Boxes', 'icon' => 'compress-alt', 'description' => 'Flatten cardboard boxes to save space in recycling bins'],
        ['title' => 'Remove Labels', 'icon' => 'tag', 'description' => 'Remove labels and caps from bottles for better recycling'],
        ['title' => 'Start Composting', 'icon' => 'leaf', 'description' => 'Turn kitchen scraps into nutrient-rich compost for plants']
    ];
}

// Fetch waste information details from database
$waste_info = [];
$infoQuery = "SELECT * FROM waste_info WHERE is_active = 1";
$infoStmt = $db->query($infoQuery);
while ($row = $infoStmt->fetch(PDO::FETCH_ASSOC)) {
    $waste_info[$row['waste_type']] = $row;
}

// Default waste info if not in database
$default_waste_info = [
    'organic' => [
        'title' => '🌱 Organic Waste Guide',
        'content' => '<p><strong>What is Organic Waste?</strong></p><p>Organic waste includes biodegradable materials that come from plants or animals.</p><p><strong>Examples:</strong></p><ul><li>Fruit and vegetable peels</li><li>Eggshells</li><li>Coffee grounds and tea bags</li><li>Garden waste (leaves, grass clippings)</li><li>Food scraps</li></ul><p><strong>Tips:</strong></p><ul><li>Use a compost bin for organic waste</li><li>Keep organic waste separate from recyclables</li><li>Store in a covered bin to avoid odors and pests</li></ul><p><strong>Bin Color:</strong> 🟢 Green Bin</p>'
    ],
    'recyclable' => [
        'title' => '♻️ Recyclable Waste Guide',
        'content' => '<p><strong>What is Recyclable Waste?</strong></p><p>Recyclable waste includes materials that can be processed and made into new products.</p><p><strong>Examples:</strong></p><ul><li>Paper and cardboard</li><li>Plastic bottles and containers</li><li>Glass bottles and jars</li><li>Metal cans and aluminum foil</li></ul><p><strong>Tips:</strong></p><ul><li>Rinse containers before recycling</li><li>Remove labels if possible</li><li>Flatten cardboard boxes to save space</li><li>Check local recycling guidelines</li></ul><p><strong>Bin Color:</strong> 🔵 Blue Bin</p>'
    ],
    'hazardous' => [
        'title' => '⚠️ Hazardous Waste Guide',
        'content' => '<p><strong>What is Hazardous Waste?</strong></p><p>Hazardous waste contains substances that can be harmful to human health or the environment.</p><p><strong>Examples:</strong></p><ul><li>Batteries (all types)</li><li>Paint and chemicals</li><li>Electronic waste (e-waste)</li><li>Medical waste</li><li>Pesticides and fertilizers</li></ul><p><strong>Important:</strong></p><ul><li>Never mix with regular waste</li><li>Use designated hazardous waste collection points</li><li>Keep in original containers when possible</li><li>Contact local authorities for proper disposal</li></ul><p><strong>Bin Color:</strong> 🔴 Red Bin</p>'
    ],
    'general' => [
        'title' => '🗑️ General Waste Guide',
        'content' => '<p><strong>What is General Waste?</strong></p><p>General waste includes items that cannot be recycled or composted.</p><p><strong>Examples:</strong></p><ul><li>Diapers and sanitary products</li><li>Broken ceramics and glassware</li><li>Soiled paper products</li><li>Old clothing and textiles</li></ul><p><strong>Tips:</strong></p><ul><li>Try to minimize general waste</li><li>Look for recycling alternatives</li><li>Consider donating usable items</li><li>Bag securely before disposal</li></ul><p><strong>Bin Color:</strong> ⚫ Black Bin</p>'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waste Segregation Guide - User Dashboard</title>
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

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 120px 0 60px;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        /* Segregation Section */
        .segregation-section {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .segregation-section h1 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #2d3e2d;
        }

        .segregation-section > .container > p {
            text-align: center;
            color: #666;
            margin-bottom: 3rem;
        }

        .segregation-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .segregation-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .segregation-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(46, 204, 113, 0.15);
        }

        .segregation-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .segregation-card[data-type="organic"] i { color: #2ecc71; }
        .segregation-card[data-type="recyclable"] i { color: #3498db; }
        .segregation-card[data-type="hazardous"] i { color: #e74c3c; }
        .segregation-card[data-type="general"] i { color: #95a5a6; }

        .segregation-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .segregation-card p {
            color: #666;
            margin-bottom: 1rem;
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

        /* Quick Tips Section */
        .quick-tips {
            padding: 60px 0;
            background: white;
        }

        .quick-tips h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .quick-tips h2:after {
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .tip-card {
            background: #f5fbf5;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .tip-card:hover {
            transform: translateY(-5px);
        }

        .tip-card i {
            font-size: 2rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .tip-card h3 {
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        /* Color Code Guide */
        .color-guide {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .color-guide h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .color-guide h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .color-codes {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .color-item {
            text-align: center;
        }

        .color-box {
            width: 80px;
            height: 80px;
            border-radius: 15px;
            margin: 0 auto 1rem;
            transition: transform 0.3s;
        }

        .color-box:hover {
            transform: scale(1.1);
        }

        .color-box.green { background: linear-gradient(135deg, #2ecc71, #27ae60); }
        .color-box.blue { background: linear-gradient(135deg, #3498db, #2980b9); }
        .color-box.red { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .color-box.black { background: linear-gradient(135deg, #34495e, #2c3e50); }

        .color-item span {
            font-weight: 500;
            color: #2d3e2d;
        }

        /* Do's and Don'ts */
        .dos-donts {
            padding: 60px 0;
            background: white;
        }

        .dos-donts h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .dos-donts h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .dos-donts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .dos-card, .donts-card {
            padding: 2rem;
            border-radius: 20px;
        }

        .dos-card {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-left: 5px solid #2ecc71;
        }

        .donts-card {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            border-left: 5px solid #e74c3c;
        }

        .dos-card h3, .donts-card h3 {
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .dos-card h3 { color: #2ecc71; }
        .donts-card h3 { color: #e74c3c; }

        .dos-card ul, .donts-card ul {
            list-style: none;
            padding-left: 0;
        }

        .dos-card li, .donts-card li {
            padding: 0.5rem 0;
            padding-left: 1.5rem;
            position: relative;
        }

        .dos-card li:before {
            content: '✓';
            color: #2ecc71;
            position: absolute;
            left: 0;
            font-weight: bold;
        }

        .donts-card li:before {
            content: '✗';
            color: #e74c3c;
            position: absolute;
            left: 0;
            font-weight: bold;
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
            margin: 10% auto;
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

        .modal-content h2 {
            color: #2ecc71;
            margin-bottom: 1rem;
        }

        .modal-content ul {
            padding-left: 1.5rem;
            margin: 1rem 0;
        }

        .modal-content li {
            margin: 0.5rem 0;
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
            
            .segregation-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                margin: 30% auto;
                width: 95%;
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
                <li><a href="segregation.php" class="active">Segregation</a></li>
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

    <section class="page-header">
        <div class="container">
            <h1>Waste Segregation Guide</h1>
            <p>Learn how to properly segregate different types of waste</p>
        </div>
    </section>

    <section class="segregation-section">
        <div class="container">
            <h1>Waste Categories</h1>
            <p>Select the type of waste you want to learn about</p>

            <div class="segregation-grid">
                <?php foreach ($categories as $category): ?>
                <div class="segregation-card" data-type="<?php echo $category['type']; ?>">
                    <i class="fas fa-<?php echo $category['icon']; ?>"></i>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p><?php echo htmlspecialchars($category['description']); ?></p>
                    <button class="btn btn-primary btn-small learn-more">Learn More</button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="quick-tips">
        <div class="container">
            <h2>Quick Segregation Tips</h2>
            <div class="tips-grid">
                <?php foreach ($tips as $tip): ?>
                <div class="tip-card">
                    <i class="fas fa-<?php echo $tip['icon']; ?>"></i>
                    <h3><?php echo htmlspecialchars($tip['title']); ?></h3>
                    <p><?php echo htmlspecialchars($tip['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="color-guide">
        <div class="container">
            <h2>Color Code System</h2>
            <div class="color-codes">
                <div class="color-item">
                    <div class="color-box green"></div>
                    <span>Green - Organic Waste</span>
                </div>
                <div class="color-item">
                    <div class="color-box blue"></div>
                    <span>Blue - Recyclable Waste</span>
                </div>
                <div class="color-item">
                    <div class="color-box red"></div>
                    <span>Red - Hazardous Waste</span>
                </div>
                <div class="color-item">
                    <div class="color-box black"></div>
                    <span>Black - General Waste</span>
                </div>
            </div>
        </div>
    </section>

    <section class="dos-donts">
        <div class="container">
            <h2>Do's and Don'ts of Waste Segregation</h2>
            <div class="dos-donts-grid">
                <div class="dos-card">
                    <h3>✓ Do's</h3>
                    <ul>
                        <li>Rinse recyclables before disposal</li>
                        <li>Flatten cardboard boxes to save space</li>
                        <li>Remove caps and labels from bottles</li>
                        <li>Compost organic waste when possible</li>
                        <li>Use separate bins for different waste types</li>
                        <li>Check local recycling guidelines</li>
                    </ul>
                </div>
                <div class="donts-card">
                    <h3>✗ Don'ts</h3>
                    <ul>
                        <li>Don't mix hazardous waste with regular trash</li>
                        <li>Don't put plastic bags in recycling bins</li>
                        <li>Don't recycle greasy pizza boxes</li>
                        <li>Don't throw batteries in regular trash</li>
                        <li>Don't contaminate recyclables with food waste</li>
                        <li>Don't ignore recycling symbols on products</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <div id="infoModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 id="modalTitle"></h2>
            <div id="modalContent"></div>
        </div>
    </div>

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
                localStorage.removeItem('currentUser');
                window.location.href = '../auth/login.php';
            });
        }

        // Modal functionality with dynamic content
        const modal = document.getElementById('infoModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalContent = document.getElementById('modalContent');
        const closeBtn = document.querySelector('.close');

        <?php
        // Prepare waste info as JavaScript object
        $waste_info_js = [];
        foreach (['organic', 'recyclable', 'hazardous', 'general'] as $type) {
            if (isset($waste_info[$type])) {
                $waste_info_js[$type] = [
                    'title' => $waste_info[$type]['title'],
                    'content' => $waste_info[$type]['content']
                ];
            } else {
                $waste_info_js[$type] = $default_waste_info[$type];
            }
        }
        ?>
        
        const wasteInfo = <?php echo json_encode($waste_info_js); ?>;

        const learnMoreBtns = document.querySelectorAll('.learn-more');
        learnMoreBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const card = btn.closest('.segregation-card');
                const type = card.dataset.type;
                const info = wasteInfo[type];
                if (info) {
                    modalTitle.textContent = info.title;
                    modalContent.innerHTML = info.content;
                    modal.style.display = 'block';
                }
            });
        });

        // Also make clicking the card trigger the modal
        const cards = document.querySelectorAll('.segregation-card');
        cards.forEach(card => {
            card.addEventListener('click', (e) => {
                if (e.target.tagName !== 'BUTTON') {
                    const type = card.dataset.type;
                    const info = wasteInfo[type];
                    if (info) {
                        modalTitle.textContent = info.title;
                        modalContent.innerHTML = info.content;
                        modal.style.display = 'block';
                    }
                }
            });
        });

        if (closeBtn) {
            closeBtn.onclick = () => {
                modal.style.display = 'none';
            };
        }

        window.onclick = (event) => {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        };
    </script>
</body>
</html>