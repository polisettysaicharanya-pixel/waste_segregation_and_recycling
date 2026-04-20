<?php
session_start();
require_once 'config/db.php';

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
        ['name' => 'Organic Waste', 'icon' => 'apple-alt', 'description' => 'Food scraps, vegetable peels, fruit waste, coffee grounds, eggshells, and garden waste.', 'tip' => 'Compost organic waste to create natural fertilizer for plants.', 'tip_icon' => '💡'],
        ['name' => 'Recyclable Waste', 'icon' => 'recycle', 'description' => 'Paper, cardboard, plastic bottles, glass containers, metal cans, and aluminum foil.', 'tip' => 'Rinse containers before recycling and remove any labels if possible.', 'tip_icon' => '💡'],
        ['name' => 'Hazardous Waste', 'icon' => 'biohazard', 'description' => 'Batteries, chemicals, paint, pesticides, medical waste, and electronic waste.', 'tip' => 'Never mix with regular waste. Contact specialized disposal services.', 'tip_icon' => '⚠️'],
        ['name' => 'General Waste', 'icon' => 'trash', 'description' => 'Items that cannot be recycled or composted, such as diapers, sanitary products, and broken ceramics.', 'tip' => 'Try to minimize this category by reusing and recycling whenever possible.', 'tip_icon' => '💡']
    ];
}

// Fetch recycling tips from database
$tips = [];
$tipQuery = "SELECT * FROM recycling_tips WHERE is_active = 1 ORDER BY display_order ASC LIMIT 4";
$tipStmt = $db->query($tipQuery);
$tips = $tipStmt->fetchAll(PDO::FETCH_ASSOC);

// If no tips in database, use default ones
if (empty($tips)) {
    $tips = [
        ['title' => 'Rinse First', 'icon' => 'water', 'description' => 'Always rinse containers before recycling to avoid contamination'],
        ['title' => 'Flatten Boxes', 'icon' => 'compress-alt', 'description' => 'Flatten cardboard boxes to save space in recycling bins'],
        ['title' => 'Remove Labels', 'icon' => 'tag', 'description' => 'Remove labels and caps from bottles for better recycling'],
        ['title' => 'Compost', 'icon' => 'leaf', 'description' => 'Start composting kitchen scraps to reduce organic waste']
    ];
}

// Get user's quiz score if logged in
$user_quiz_score = null;
$user_quiz_completed = false;
if (isset($_SESSION['user_id'])) {
    $quizQuery = "SELECT score, completed FROM user_quizzes WHERE user_id = :user_id ORDER BY completed_at DESC LIMIT 1";
    $quizStmt = $db->prepare($quizQuery);
    $quizStmt->execute([':user_id' => $_SESSION['user_id']]);
    $quizResult = $quizStmt->fetch(PDO::FETCH_ASSOC);
    if ($quizResult) {
        $user_quiz_score = $quizResult['score'];
        $user_quiz_completed = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Segregation Guide - Waste Segregation System</title>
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
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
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

        /* Guide Categories */
        .guide-categories {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .guide-categories .container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .category-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(46, 204, 113, 0.15);
        }

        .category-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .category-icon i {
            font-size: 2.5rem;
            color: #2ecc71;
        }

        .category-card h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #2d3e2d;
        }

        .category-card p {
            color: #666;
            margin-bottom: 1rem;
        }

        .tips {
            background: #f0f7f0;
            padding: 1rem;
            border-radius: 10px;
            text-align: left;
            border-left: 4px solid #2ecc71;
        }

        .tips strong {
            color: #2ecc71;
        }

        /* Color Code Guide */
        .color-code-guide {
            padding: 60px 0;
            background: white;
        }

        .color-code-guide h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .color-code-guide h2:after {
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

        .color-box.green {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .color-box.blue {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .color-box.red {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .color-box.black {
            background: linear-gradient(135deg, #34495e, #2c3e50);
        }

        .color-item span {
            font-weight: 500;
            color: #2d3e2d;
        }

        /* Detailed Guide Section */
        .detailed-guide {
            padding: 60px 0;
            background: #f5fbf5;
        }

        .detailed-guide h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #2d3e2d;
            position: relative;
        }

        .detailed-guide h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .guide-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }

        .guide-detail-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .guide-detail-card h3 {
            color: #2ecc71;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .guide-detail-card ul {
            list-style: none;
            padding-left: 0;
        }

        .guide-detail-card li {
            padding: 0.5rem 0;
            padding-left: 1.5rem;
            position: relative;
        }

        .guide-detail-card li:before {
            content: '✓';
            color: #2ecc71;
            position: absolute;
            left: 0;
            font-weight: bold;
        }

        /* Do's and Don'ts Section */
        .dos-donts {
            padding: 60px 0;
            background: white;
        }

        .dos-donts h2 {
            text-align: center;
            font-size: 2.5rem;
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
            font-size: 1.5rem;
        }

        .dos-card h3 {
            color: #2ecc71;
        }

        .donts-card h3 {
            color: #e74c3c;
        }

        .dos-card ul, .donts-card ul {
            list-style: none;
            padding-left: 0;
        }

        .dos-card li {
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

        .donts-card li {
            padding: 0.5rem 0;
            padding-left: 1.5rem;
            position: relative;
        }

        .donts-card li:before {
            content: '✗';
            color: #e74c3c;
            position: absolute;
            left: 0;
            font-weight: bold;
        }

        /* Recycling Tips Section */
        .recycling-tips {
            padding: 60px 0;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .recycling-tips h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            position: relative;
        }

        .recycling-tips h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: white;
        }

        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .tip-card {
            background: rgba(255,255,255,0.1);
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }

        .tip-card:hover {
            transform: translateY(-5px);
            background: rgba(255,255,255,0.2);
        }

        .tip-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .tip-card h3 {
            margin-bottom: 0.5rem;
        }

        /* Quiz Section */
        .quiz-section {
            padding: 60px 0;
            background: white;
        }

        .quiz-section h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #2d3e2d;
            position: relative;
        }

        .quiz-section h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #2ecc71;
        }

        .quiz-section > .container > p {
            text-align: center;
            margin-bottom: 2rem;
            color: #666;
        }

        .quiz-container {
            max-width: 600px;
            margin: 0 auto;
            background: #f5fbf5;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .quiz-question {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: #2d3e2d;
        }

        .quiz-options {
            display: grid;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .quiz-option {
            padding: 1rem;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: left;
            font-family: inherit;
        }

        .quiz-option:hover {
            border-color: #2ecc71;
            background: #f0f7f0;
        }

        .quiz-option.disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }

        .quiz-result {
            margin-top: 1rem;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
        }

        .quiz-result .correct {
            color: #2ecc71;
            font-weight: 600;
        }

        .quiz-result .incorrect {
            color: #e74c3c;
            font-weight: 600;
        }

        .quiz-final-result {
            text-align: center;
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
            
            .guide-categories .container {
                grid-template-columns: 1fr;
            }
            
            .color-codes {
                grid-template-columns: repeat(2, 1fr);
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
                <li><a href="guide.php" class="active">Guide</a></li>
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
            <h1>Waste Segregation Guide</h1>
            <p>Learn how to properly segregate different types of waste</p>
        </div>
    </section>

    <section class="guide-categories">
        <div class="container">
            <?php foreach ($categories as $category): ?>
            <div class="category-card">
                <div class="category-icon">
                    <i class="fas fa-<?php echo $category['icon']; ?>"></i>
                </div>
                <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                <p><?php echo htmlspecialchars($category['description']); ?></p>
                <div class="tips">
                    <strong><?php echo $category['tip_icon'] ?? '💡'; ?> Tips:</strong> <?php echo htmlspecialchars($category['tip']); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="color-code-guide">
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

    <section class="detailed-guide">
        <div class="container">
            <h2>Detailed Segregation Guide</h2>
            <div class="guide-details">
                <div class="guide-detail-card">
                    <h3>🏠 Household Waste</h3>
                    <ul>
                        <li>Kitchen waste - Organic/Green bin</li>
                        <li>Paper products - Recyclable/Blue bin</li>
                        <li>Plastic containers - Recyclable/Blue bin</li>
                        <li>Glass bottles - Recyclable/Blue bin</li>
                        <li>Metal cans - Recyclable/Blue bin</li>
                    </ul>
                </div>
                <div class="guide-detail-card">
                    <h3>🏢 Office Waste</h3>
                    <ul>
                        <li>Printer paper - Recyclable/Blue bin</li>
                        <li>Cardboard boxes - Recyclable/Blue bin</li>
                        <li>Food waste - Organic/Green bin</li>
                        <li>Electronics - Hazardous/Red bin</li>
                        <li>Batteries - Hazardous/Red bin</li>
                    </ul>
                </div>
                <div class="guide-detail-card">
                    <h3>🏭 Industrial Waste</h3>
                    <ul>
                        <li>Chemical containers - Hazardous/Red bin</li>
                        <li>Metal scraps - Recyclable/Blue bin</li>
                        <li>Packaging waste - Recyclable/Blue bin</li>
                        <li>Oil waste - Hazardous/Red bin</li>
                        <li>Construction debris - General/Black bin</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="dos-donts">
        <div class="container">
            <h2>Do's and Don'ts</h2>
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

    <section class="recycling-tips">
        <div class="container">
            <h2>Quick Recycling Tips</h2>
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

    <section class="quiz-section">
        <div class="container">
            <h2>Test Your Knowledge</h2>
            <p>Take our quick quiz to see how well you know waste segregation!</p>
            <?php if ($user_quiz_completed): ?>
            <div class="quiz-container" style="text-align: center;">
                <div class="quiz-final-result">
                    <i class="fas fa-trophy" style="font-size: 3rem; color: #f9ca24; margin-bottom: 1rem;"></i>
                    <h3>Your Previous Score</h3>
                    <p><strong>You scored <?php echo $user_quiz_score; ?> out of 5</strong></p>
                    <p>Percentage: <?php echo ($user_quiz_score / 5) * 100; ?>%</p>
                    <button onclick="location.reload()" class="btn btn-primary" style="margin-top: 1rem;">Retake Quiz</button>
                </div>
            </div>
            <?php else: ?>
            <div class="quiz-container">
                <div id="quiz-question" class="quiz-question"></div>
                <div id="quiz-options" class="quiz-options"></div>
                <button id="next-question" class="btn btn-primary" style="display: none;">Next Question</button>
                <div id="quiz-result" class="quiz-result"></div>
            </div>
            <?php endif; ?>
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

        <?php if (!$user_quiz_completed): ?>
        // Quiz functionality
        const quizQuestions = [
            {
                question: "Where should you dispose of fruit and vegetable peels?",
                options: ["Blue Bin (Recyclable)", "Green Bin (Organic)", "Black Bin (General)", "Red Bin (Hazardous)"],
                correct: 1
            },
            {
                question: "Which bin is for plastic bottles and paper?",
                options: ["Green Bin (Organic)", "Black Bin (General)", "Blue Bin (Recyclable)", "Red Bin (Hazardous)"],
                correct: 2
            },
            {
                question: "What should you do with old batteries?",
                options: ["Throw in regular trash", "Recycle with paper", "Use hazardous waste disposal (Red Bin)", "Compost them"],
                correct: 2
            },
            {
                question: "Which waste type goes in the Black Bin?",
                options: ["Food scraps", "Diapers and sanitary products", "Glass bottles", "Electronic waste"],
                correct: 1
            },
            {
                question: "What should you do before recycling plastic bottles?",
                options: ["Crush them", "Rinse them", "Remove labels", "All of the above"],
                correct: 3
            }
        ];
        
        let currentQuestion = 0;
        let score = 0;
        
        function loadQuestion() {
            const question = quizQuestions[currentQuestion];
            document.getElementById('quiz-question').textContent = question.question;
            
            const optionsHtml = question.options.map((option, index) => `
                <button class="quiz-option" data-index="${index}">${option}</button>
            `).join('');
            
            document.getElementById('quiz-options').innerHTML = optionsHtml;
            
            document.querySelectorAll('.quiz-option').forEach(btn => {
                btn.addEventListener('click', () => checkAnswer(parseInt(btn.dataset.index)));
            });
            
            document.getElementById('next-question').style.display = 'none';
            document.getElementById('quiz-result').innerHTML = '';
        }
        
        function checkAnswer(selected) {
            const isCorrect = selected === quizQuestions[currentQuestion].correct;
            if (isCorrect) {
                score++;
                showResult(true);
            } else {
                showResult(false, quizQuestions[currentQuestion].options[quizQuestions[currentQuestion].correct]);
            }
            
            document.querySelectorAll('.quiz-option').forEach(btn => {
                btn.disabled = true;
                btn.classList.add('disabled');
            });
            
            document.getElementById('next-question').style.display = 'block';
        }
        
        function showResult(isCorrect, correctAnswer = '') {
            const resultDiv = document.getElementById('quiz-result');
            if (isCorrect) {
                resultDiv.innerHTML = '<p class="correct">✅ Correct! Great job!</p>';
            } else {
                resultDiv.innerHTML = `<p class="incorrect">❌ Incorrect. The correct answer is: ${correctAnswer}</p>`;
            }
        }
        
        document.getElementById('next-question').addEventListener('click', () => {
            currentQuestion++;
            if (currentQuestion < quizQuestions.length) {
                loadQuestion();
            } else {
                // Quiz completed
                const percentage = (score / quizQuestions.length) * 100;
                document.getElementById('quiz-question').innerHTML = `<h3>🎉 Quiz Completed! 🎉</h3>`;
                document.getElementById('quiz-options').innerHTML = '';
                document.getElementById('next-question').style.display = 'none';
                document.getElementById('quiz-result').innerHTML = `
                    <div class="quiz-final-result">
                        <p><strong>You scored ${score} out of ${quizQuestions.length}</strong></p>
                        <p>Percentage: ${percentage}%</p>
                        ${percentage >= 80 ? '<p>🌟 Excellent! You\'re a waste segregation expert!</p>' : 
                          percentage >= 60 ? '<p>📚 Good job! Keep learning and you\'ll become an expert!</p>' :
                          '<p>📖 Keep studying the guide and try again! You can do it!</p>'}
                        <button onclick="location.reload()" class="btn btn-primary" style="margin-top: 1rem;">Retake Quiz</button>
                    </div>
                `;
                
                // Save quiz score to database if user is logged in
                <?php if (isset($_SESSION['user_id'])): ?>
                fetch('save_quiz_score.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'score=' + score + '&total=' + quizQuestions.length
                });
                <?php endif; ?>
            }
        });
        
        loadQuestion();
        <?php endif; ?>
    </script>
</body>
</html>