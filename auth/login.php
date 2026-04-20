<?php
session_start();
require_once '../config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../user/dashboard.php');
    }
    exit();
}

$error = '';
$success = '';
$remembered_email = '';

// Check for remember me cookie (only email, never password)
if (isset($_COOKIE['remember_email'])) {
    $remembered_email = htmlspecialchars($_COOKIE['remember_email']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']) ? true : false;
    
    // Validation
    $errors = [];
    
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    }
    
    if (empty($errors)) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Get user by email
            $sql = "SELECT * FROM users WHERE email = :email AND is_active = 1";
            $stmt = $db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Update last login
                $updateSql = "UPDATE users SET last_login = NOW() WHERE id = :id";
                $updateStmt = $db->prepare($updateSql);
                $updateStmt->execute([':id' => $user['id']]);
                
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_points'] = $user['points'] ?? 0;
                $_SESSION['logged_in_at'] = time();
                
                // Handle remember me (store only email, not password for security)
                if ($remember_me) {
                    setcookie('remember_email', $email, time() + (86400 * 30), "/", "", false, true); // HttpOnly for security
                } else {
                    setcookie('remember_email', '', time() - 3600, "/");
                }
                
                // Log activity (make sure function exists or handle gracefully)
                if (function_exists('logActivity')) {
                    logActivity($user['id'], 'login', 'User logged in successfully');
                }
                
                // Set success message and redirect
                $success = "Welcome back, " . htmlspecialchars(explode(' ', $user['fullname'])[0]) . "! Redirecting...";
                
                // Use JavaScript redirect for better UX with message display
                $redirectUrl = ($user['role'] === 'admin') ? '../admin/dashboard.php' : '../user/dashboard.php';
                echo "<script>setTimeout(function() { window.location.href = '$redirectUrl'; }, 1500);</script>";
                
            } else {
                // Check if account exists but is inactive
                $checkSql = "SELECT id, is_active FROM users WHERE email = :email";
                $checkStmt = $db->prepare($checkSql);
                $checkStmt->execute([':email' => $email]);
                $existingUser = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser && $existingUser['is_active'] == 0) {
                    $error = 'Your account has been deactivated. Please contact support.';
                } elseif ($existingUser) {
                    $error = 'Incorrect password. Please try again.';
                    // Add small delay to prevent brute force
                    usleep(rand(200000, 500000));
                } else {
                    $error = 'No account found with this email. Please register first.';
                }
                
                // Log failed attempt
                if (function_exists('logActivity')) {
                    logActivity(0, 'failed_login', "Failed login attempt for email: $email");
                }
            }
        } catch (PDOException $e) {
            // Log error internally but show generic message to user
            error_log("Login error: " . $e->getMessage());
            $error = 'Unable to process login at this time. Please try again later.';
        }
    } else {
        $error = 'Please correct the errors below.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Login | Waste Segregation System</title>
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
        }

        /* Auth Container */
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        .auth-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.1)" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') repeat-x bottom;
            background-size: cover;
            opacity: 0.3;
            animation: wave 15s linear infinite;
            pointer-events: none;
        }

        @keyframes wave {
            0% {
                background-position-x: 0;
            }
            100% {
                background-position-x: 1440px;
            }
        }

        /* Auth Card */
        .auth-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            padding: 2.5rem;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
            animation: slideInUp 0.5s ease;
            position: relative;
            z-index: 1;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Auth Header */
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .auth-header i {
            font-size: 3.5rem;
            color: #2ecc71;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .auth-header h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: 700;
        }

        .auth-header p {
            color: #95a5a6;
            font-size: 0.9rem;
        }

        /* Alert Messages */
        .alert-message {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: none;
            font-size: 0.85rem;
        }

        .alert-message.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
            transition: all 0.3s;
            font-size: 0.95rem;
            background: #fff;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2ecc71;
            box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.1);
        }

        .form-group input.error {
            border-color: #e74c3c;
        }

        .error-message {
            color: #e74c3c;
            font-size: 0.75rem;
            margin-top: 0.25rem;
            display: block;
            min-height: 1.25rem;
        }

        /* Password Field with Toggle */
        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #95a5a6;
            padding: 5px;
            transition: color 0.3s;
        }

        .password-toggle:hover {
            color: #2ecc71;
        }

        /* Remember Me & Forgot Password */
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-group input {
            width: auto;
            margin: 0;
            cursor: pointer;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
            font-weight: normal;
            font-size: 0.85rem;
            color: #666;
        }

        .forgot-link {
            font-size: 0.85rem;
            color: #2ecc71;
            text-decoration: none;
            transition: color 0.3s;
            cursor: pointer;
        }

        .forgot-link:hover {
            color: #27ae60;
            text-decoration: underline;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 1rem;
            font-size: 1rem;
            font-weight: 600;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Auth Footer */
        .auth-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #eee;
        }

        .auth-footer p {
            color: #95a5a6;
            font-size: 0.9rem;
        }

        .auth-footer a {
            color: #2ecc71;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .auth-footer a:hover {
            color: #27ae60;
            text-decoration: underline;
        }

        /* Demo Info Box */
        .demo-info {
            margin-top: 1.5rem;
            padding: 1rem;
            background: linear-gradient(135deg, #f5fbf5, #e8f5e9);
            border-radius: 10px;
            border-left: 4px solid #2ecc71;
        }

        .demo-info strong {
            color: #2c3e50;
            display: block;
            margin-bottom: 0.5rem;
        }

        .demo-info p {
            font-size: 0.85rem;
            color: #666;
            margin: 0.25rem 0;
        }

        .demo-info .user-demo {
            color: #2ecc71;
            font-weight: 600;
            cursor: pointer;
        }

        .demo-info .admin-demo {
            color: #e74c3c;
            font-weight: 600;
            cursor: pointer;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .auth-card {
                padding: 1.5rem;
                max-width: 95%;
            }
            
            .auth-header i {
                font-size: 2.5rem;
            }
            
            .auth-header h2 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .auth-container {
                padding: 15px;
            }
            
            .auth-card {
                padding: 1.25rem;
            }
            
            .form-group input {
                padding: 0.7rem 0.85rem;
            }
            
            .form-options {
                flex-direction: column;
                gap: 0.75rem;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <i class="fas fa-recycle"></i>
                <h2>Welcome Back</h2>
                <p>Login to your account</p>
            </div>

            <?php if ($error): ?>
            <div class="alert-message alert-error show">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert-message alert-success show">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <input type="email" id="email" name="email" placeholder="Email Address" autocomplete="email" value="<?php echo htmlspecialchars($remembered_email); ?>">
                    <div class="error-message" id="emailError"></div>
                </div>

                <div class="form-group">
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" placeholder="Password" autocomplete="current-password">
                        <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="error-message" id="passwordError"></div>
                </div>

                <div class="form-options">
                    <div class="checkbox-group">
                        <input type="checkbox" id="remember_me" name="remember_me" <?php echo isset($_COOKIE['remember_email']) ? 'checked' : ''; ?>>
                        <label for="remember_me">Remember me</label>
                    </div>
                    <div class="forgot-link" id="forgotPassword">Forgot Password?</div>
                </div>

                <button type="submit" class="btn-submit" id="loginBtn">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>

            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php">Create Account</a></p>
            </div>

            <div class="demo-info">
                <strong><i class="fas fa-info-circle"></i> Demo Accounts</strong>
                <p><span class="user-demo" onclick="fillDemo('user')">👤 User:</span> john@example.com / user123</p>
                <p><span class="admin-demo" onclick="fillDemo('admin')">👑 Admin:</span> admin@wasteseg.com / admin123</p>
                <p style="font-size:0.7rem; margin-top:5px;">✨ Click on any demo account to test quickly</p>
            </div>
        </div>
    </div>

    <script>
        // DOM Elements
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const emailInput = document.getElementById('email');
        const loginForm = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const emailErrorDiv = document.getElementById('emailError');
        const passwordErrorDiv = document.getElementById('passwordError');
        
        // Password toggle functionality
        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', () => {
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                const icon = togglePassword.querySelector('i');
                if (icon) {
                    icon.className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
                }
            });
        }
        
        // Demo account fill function
        function fillDemo(type) {
            if (type === 'user') {
                emailInput.value = 'john@example.com';
                passwordInput.value = 'user123';
            } else if (type === 'admin') {
                emailInput.value = 'admin@wasteseg.com';
                passwordInput.value = 'admin123';
            }
            
            // Clear any existing errors
            if (emailErrorDiv) emailErrorDiv.textContent = '';
            if (passwordErrorDiv) passwordErrorDiv.textContent = '';
            emailInput.classList.remove('error');
            passwordInput.classList.remove('error');
            
            // Remove existing alerts
            const existingAlerts = document.querySelectorAll('.alert-message');
            existingAlerts.forEach(alert => alert.classList.remove('show'));
            
            // Show success message
            const demoMessage = document.createElement('div');
            demoMessage.className = 'alert-message alert-success show';
            demoMessage.innerHTML = '<i class="fas fa-info-circle"></i> ✨ Demo credentials filled! Click Login to continue.';
            
            const authHeader = document.querySelector('.auth-header');
            authHeader.insertAdjacentElement('afterend', demoMessage);
            
            setTimeout(() => {
                demoMessage.classList.remove('show');
                setTimeout(() => demoMessage.remove(), 300);
            }, 3000);
        }
        
        // Forgot password functionality
        const forgotLink = document.getElementById('forgotPassword');
        if (forgotLink) {
            forgotLink.addEventListener('click', (e) => {
                e.preventDefault();
                const email = emailInput ? emailInput.value.trim() : '';
                
                if (email && email.includes('@') && email.includes('.')) {
                    alert(`🔐 Password Recovery\n\nIf an account exists with email: ${email}\nPlease contact administrator to reset your password.\n\nDemo accounts:\nUser: john@example.com / user123\nAdmin: admin@wasteseg.com / admin123`);
                } else {
                    alert(`🔑 Forgot Password?\n\nPlease enter your registered email address in the field above, then click 'Forgot Password' again.\n\nDemo accounts:\nUser: john@example.com\nAdmin: admin@wasteseg.com`);
                }
            });
        }
        
        // Real-time validation
        if (emailInput) {
            emailInput.addEventListener('input', function() {
                if (emailErrorDiv) emailErrorDiv.textContent = '';
                emailInput.classList.remove('error');
            });
            
            emailInput.addEventListener('blur', function() {
                const email = this.value.trim();
                if (email && !isValidEmail(email)) {
                    if (emailErrorDiv) emailErrorDiv.textContent = 'Please enter a valid email address';
                    emailInput.classList.add('error');
                }
            });
        }
        
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                if (passwordErrorDiv) passwordErrorDiv.textContent = '';
                passwordInput.classList.remove('error');
            });
        }
        
        // Email validation helper
        function isValidEmail(email) {
            const re = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
            return re.test(email);
        }
        
        // Form validation before submit
        if (loginForm) {
            loginForm.addEventListener('submit', function(e) {
                let isValid = true;
                const email = emailInput.value.trim();
                const password = passwordInput.value;
                
                // Validate email
                if (!email) {
                    if (emailErrorDiv) emailErrorDiv.textContent = 'Email is required';
                    emailInput.classList.add('error');
                    isValid = false;
                } else if (!isValidEmail(email)) {
                    if (emailErrorDiv) emailErrorDiv.textContent = 'Please enter a valid email address';
                    emailInput.classList.add('error');
                    isValid = false;
                } else {
                    if (emailErrorDiv) emailErrorDiv.textContent = '';
                    emailInput.classList.remove('error');
                }
                
                // Validate password
                if (!password) {
                    if (passwordErrorDiv) passwordErrorDiv.textContent = 'Password is required';
                    passwordInput.classList.add('error');
                    isValid = false;
                } else {
                    if (passwordErrorDiv) passwordErrorDiv.textContent = '';
                    passwordInput.classList.remove('error');
                }
                
                // Show loading state on button
                if (isValid) {
                    loginBtn.disabled = true;
                    const originalContent = loginBtn.innerHTML;
                    loginBtn.innerHTML = '<span class="loading-spinner"></span> Logging in...';
                    
                    // Store original content to restore if needed (though form will submit)
                    loginBtn.setAttribute('data-original', originalContent);
                } else {
                    e.preventDefault();
                }
            });
        }
        
        // Auto-hide alert messages after 5 seconds
        const alertMessage = document.querySelector('.alert-message.show');
        if (alertMessage) {
            setTimeout(() => {
                alertMessage.classList.remove('show');
            }, 5000);
        }
    </script>
</body>
</html>