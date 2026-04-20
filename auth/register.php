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
$form_data = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $terms = isset($_POST['terms']) ? true : false;
    
    // Store form data for repopulation
    $form_data = ['fullname' => $fullname, 'email' => $email, 'role' => $role];
    
    // Validation
    $errors = [];
    
    if (empty($fullname)) {
        $errors['fullname'] = 'Full name is required';
    } elseif (strlen($fullname) < 2) {
        $errors['fullname'] = 'Name must be at least 2 characters';
    } elseif (strlen($fullname) > 100) {
        $errors['fullname'] = 'Name must be less than 100 characters';
    }
    
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters';
    } elseif (strlen($password) > 100) {
        $errors['password'] = 'Password must be less than 100 characters';
    }
    
    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    if (!$terms) {
        $errors['terms'] = 'You must accept the Terms of Service and Privacy Policy';
    }
    
    if (empty($errors)) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Check if email already exists
            $checkSql = "SELECT id FROM users WHERE email = :email";
            $checkStmt = $db->prepare($checkSql);
            $checkStmt->execute([':email' => $email]);
            
            if ($checkStmt->fetch()) {
                $error = 'Email already registered. Please login.';
            } else {
                // Create new user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $points = ($role === 'admin') ? 0 : 50;
                
                $sql = "INSERT INTO users (fullname, email, password, role, points, created_at, last_login, is_active) 
                        VALUES (:fullname, :email, :password, :role, :points, NOW(), NOW(), 1)";
                $stmt = $db->prepare($sql);
                
                if ($stmt->execute([
                    ':fullname' => $fullname,
                    ':email' => $email,
                    ':password' => $hashed_password,
                    ':role' => $role,
                    ':points' => $points
                ])) {
                    $user_id = $db->lastInsertId();
                    
                    // Regenerate session ID
                    session_regenerate_id(true);
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_name'] = $fullname;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_role'] = $role;
                    $_SESSION['user_points'] = $points;
                    $_SESSION['logged_in_at'] = time();
                    
                    // Log activity
                    if (function_exists('logActivity')) {
                        logActivity($user_id, 'registration', "New user registered with role: $role");
                    }
                    
                    $success_message = ($role === 'admin') 
                        ? "Welcome Admin " . htmlspecialchars(explode(' ', $fullname)[0]) . "! You have been registered as an Administrator."
                        : "Welcome to WasteSeg, " . htmlspecialchars(explode(' ', $fullname)[0]) . "! You've earned 50 Eco Points for joining!";
                    
                    $success = $success_message;
                    
                    // JavaScript redirect
                    $redirectUrl = ($role === 'admin') ? '../admin/dashboard.php' : '../user/dashboard.php';
                    echo "<script>setTimeout(function() { window.location.href = '$redirectUrl'; }, 2000);</script>";
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $error = 'Unable to process registration at this time. Please try again later.';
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
    <title>Register | Waste Segregation System</title>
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
            0% { background-position-x: 0; }
            100% { background-position-x: 1440px; }
        }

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
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }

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
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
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

        .form-group {
            margin-bottom: 1.25rem;
            position: relative;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
            transition: all 0.3s;
            font-size: 0.95rem;
            background: #fff;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #2ecc71;
            box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.1);
        }

        .form-group input.error,
        .form-group select.error {
            border-color: #e74c3c;
        }

        .error-message {
            color: #e74c3c;
            font-size: 0.75rem;
            margin-top: 0.25rem;
            display: block;
            min-height: 1.25rem;
        }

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

        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-bar {
            width: 0%;
            height: 100%;
            transition: width 0.3s;
        }

        .strength-text {
            display: block;
            margin-top: 5px;
            font-size: 0.7rem;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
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

        .checkbox-group a {
            color: #2ecc71;
            text-decoration: none;
        }

        .checkbox-group a:hover {
            text-decoration: underline;
        }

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
            margin-top: 0.5rem;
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
        }

        .demo-info .admin-demo {
            color: #e74c3c;
        }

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

        @media (max-width: 768px) {
            .auth-card { padding: 1.5rem; max-width: 95%; }
            .auth-header i { font-size: 2.5rem; }
            .auth-header h2 { font-size: 1.5rem; }
        }

        @media (max-width: 480px) {
            .auth-container { padding: 15px; }
            .auth-card { padding: 1.25rem; }
            .form-group input,
            .form-group select { padding: 0.7rem 0.85rem; }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <i class="fas fa-recycle"></i>
                <h2>Create Account</h2>
                <p>Join us in making a difference</p>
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

            <form method="POST" action="" id="registerForm">
                <div class="form-group">
                    <input type="text" id="fullname" name="fullname" placeholder="Full Name" autocomplete="name" value="<?php echo htmlspecialchars($form_data['fullname'] ?? ''); ?>">
                    <div class="error-message" id="fullnameError"><?php echo $errors['fullname'] ?? ''; ?></div>
                </div>

                <div class="form-group">
                    <input type="email" id="email" name="email" placeholder="Email Address" autocomplete="email" value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>">
                    <div class="error-message" id="emailError"><?php echo $errors['email'] ?? ''; ?></div>
                </div>

                <div class="form-group">
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" placeholder="Password" autocomplete="new-password">
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                    <div class="error-message" id="passwordError"><?php echo $errors['password'] ?? ''; ?></div>
                </div>

                <div class="form-group">
                    <div class="password-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" autocomplete="off">
                        <button type="button" class="password-toggle" id="toggleConfirmPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="error-message" id="confirmPasswordError"><?php echo $errors['confirm_password'] ?? ''; ?></div>
                </div>

                <div class="form-group">
                    <select id="role" name="role">
                        <option value="user" <?php echo (isset($form_data['role']) && $form_data['role'] == 'user') ? 'selected' : ''; ?>>👤 User - Regular Account</option>
                        <option value="admin" <?php echo (isset($form_data['role']) && $form_data['role'] == 'admin') ? 'selected' : ''; ?>>👑 Admin - Administrative Access</option>
                    </select>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="terms" name="terms">
                    <label for="terms">
                        I agree to the <a href="#" id="termsLink">Terms of Service</a> and <a href="#" id="privacyLink">Privacy Policy</a>
                    </label>
                </div>
                <div class="error-message" id="termsError"><?php echo $errors['terms'] ?? ''; ?></div>

                <button type="submit" class="btn-submit" id="registerBtn">
                    <i class="fas fa-user-plus"></i> Register
                </button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>

            <div class="demo-info">
                <strong><i class="fas fa-info-circle"></i> Demo Accounts</strong>
                <p><span class="user-demo">👤 User:</span> john@example.com / user123</p>
                <p><span class="admin-demo">👑 Admin:</span> admin@wasteseg.com / admin123</p>
                <p style="font-size:0.7rem; margin-top:5px;">✨ Register now to start your eco-journey!</p>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const registerForm = document.getElementById('registerForm');
        const registerBtn = document.getElementById('registerBtn');
        const fullnameInput = document.getElementById('fullname');
        const emailInput = document.getElementById('email');
        const termsCheckbox = document.getElementById('terms');
        
        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', () => {
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                togglePassword.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        }
        
        if (toggleConfirmPassword && confirmPasswordInput) {
            toggleConfirmPassword.addEventListener('click', () => {
                const type = confirmPasswordInput.type === 'password' ? 'text' : 'password';
                confirmPasswordInput.type = type;
                toggleConfirmPassword.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        }
        
        function calculatePasswordStrength(password) {
            if (!password) return 0;
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.length >= 10) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;
            return Math.min(strength, 4);
        }
        
        if (passwordInput && strengthBar && strengthText) {
            passwordInput.addEventListener('input', function() {
                const strength = calculatePasswordStrength(this.value);
                let width = 0, color = '#e74c3c', message = '';
                
                if (strength === 1) { width = 25; color = '#e74c3c'; message = 'Weak password'; }
                else if (strength === 2) { width = 50; color = '#f39c12'; message = 'Fair password'; }
                else if (strength === 3) { width = 75; color = '#3498db'; message = 'Good password'; }
                else if (strength === 4) { width = 100; color = '#2ecc71'; message = 'Strong password'; }
                else { width = 0; message = ''; }
                
                strengthBar.style.width = `${width}%`;
                strengthBar.style.backgroundColor = color;
                strengthText.textContent = message;
                strengthText.style.color = color;
                
                const confirmError = document.getElementById('confirmPasswordError');
                if (confirmPasswordInput && confirmPasswordInput.value) {
                    if (this.value !== confirmPasswordInput.value) {
                        confirmError.textContent = 'Passwords do not match';
                        confirmPasswordInput.classList.add('error');
                    } else {
                        confirmError.textContent = '';
                        confirmPasswordInput.classList.remove('error');
                    }
                }
            });
        }
        
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', function() {
                const passwordError = document.getElementById('confirmPasswordError');
                if (passwordInput && passwordInput.value !== this.value) {
                    passwordError.textContent = 'Passwords do not match';
                    this.classList.add('error');
                } else {
                    passwordError.textContent = '';
                    this.classList.remove('error');
                }
            });
        }
        
        const termsLink = document.getElementById('termsLink');
        const privacyLink = document.getElementById('privacyLink');
        
        if (termsLink) {
            termsLink.addEventListener('click', (e) => {
                e.preventDefault();
                alert("📜 Terms of Service\n\nBy using Waste Segregation System, you agree to:\n• Segregate waste responsibly\n• Follow local recycling guidelines\n• Contribute to a cleaner environment\n• Respect other users and admins");
            });
        }
        
        if (privacyLink) {
            privacyLink.addEventListener('click', (e) => {
                e.preventDefault();
                alert("🔒 Privacy Policy\n\nWe value your privacy:\n• Your data is stored securely\n• We don't share your information with third parties\n• You can delete your account anytime\n• All passwords are hashed for security");
            });
        }
        
        function isValidEmail(email) {
            const re = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
            return re.test(email);
        }
        
        if (registerForm) {
            registerForm.addEventListener('submit', function(e) {
                let isValid = true;
                const fullname = fullnameInput.value.trim();
                const email = emailInput.value.trim();
                const password = passwordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                const termsChecked = termsCheckbox.checked;
                
                const fullnameError = document.getElementById('fullnameError');
                const emailError = document.getElementById('emailError');
                const passwordError = document.getElementById('passwordError');
                const confirmError = document.getElementById('confirmPasswordError');
                const termsError = document.getElementById('termsError');
                
                if (!fullname) {
                    fullnameError.textContent = 'Full name is required';
                    fullnameInput.classList.add('error');
                    isValid = false;
                } else if (fullname.length < 2) {
                    fullnameError.textContent = 'Name must be at least 2 characters';
                    fullnameInput.classList.add('error');
                    isValid = false;
                } else {
                    fullnameError.textContent = '';
                    fullnameInput.classList.remove('error');
                }
                
                if (!email) {
                    emailError.textContent = 'Email is required';
                    emailInput.classList.add('error');
                    isValid = false;
                } else if (!isValidEmail(email)) {
                    emailError.textContent = 'Please enter a valid email address';
                    emailInput.classList.add('error');
                    isValid = false;
                } else {
                    emailError.textContent = '';
                    emailInput.classList.remove('error');
                }
                
                if (!password) {
                    passwordError.textContent = 'Password is required';
                    passwordInput.classList.add('error');
                    isValid = false;
                } else if (password.length < 6) {
                    passwordError.textContent = 'Password must be at least 6 characters';
                    passwordInput.classList.add('error');
                    isValid = false;
                } else {
                    passwordError.textContent = '';
                    passwordInput.classList.remove('error');
                }
                
                if (!confirmPassword) {
                    confirmError.textContent = 'Please confirm your password';
                    confirmPasswordInput.classList.add('error');
                    isValid = false;
                } else if (password !== confirmPassword) {
                    confirmError.textContent = 'Passwords do not match';
                    confirmPasswordInput.classList.add('error');
                    isValid = false;
                } else {
                    confirmError.textContent = '';
                    confirmPasswordInput.classList.remove('error');
                }
                
                if (!termsChecked) {
                    termsError.textContent = 'You must accept the Terms of Service and Privacy Policy';
                    isValid = false;
                } else {
                    termsError.textContent = '';
                }
                
                if (isValid) {
                    registerBtn.disabled = true;
                    registerBtn.innerHTML = '<span class="loading-spinner"></span> Creating account...';
                } else {
                    e.preventDefault();
                }
            });
        }
        
        const alertMessage = document.querySelector('.alert-message.show');
        if (alertMessage) {
            setTimeout(() => {
                alertMessage.classList.remove('show');
            }, 5000);
        }
    </script>
</body>
</html>