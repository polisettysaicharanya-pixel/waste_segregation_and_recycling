// Auth functionality for Waste Segregation System

document.addEventListener('DOMContentLoaded', function() {
    // Check if user is already logged in
    const currentUser = Storage.getCurrentUser();
    if (currentUser && (window.location.pathname.includes('login.html') || window.location.pathname.includes('register.html'))) {
        redirectBasedOnRole(currentUser.role);
    }
    
    // Registration form
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
        setupPasswordToggle('register');
        setupPasswordStrengthMeter();
    }
    
    // Login form
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
        setupPasswordToggle('login');
        
        // Add demo account info for testing
        addDemoAccountInfo();
    }
    
    // Forgot password link
    const forgotPasswordLink = document.getElementById('forgotPassword');
    if (forgotPasswordLink) {
        forgotPasswordLink.addEventListener('click', handleForgotPassword);
    }
});

function handleRegister(e) {
    e.preventDefault();
    
    const fullname = document.getElementById('fullname').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const role = document.getElementById('role').value;
    const termsAccepted = document.getElementById('terms')?.checked;
    
    // Clear previous errors
    clearErrors();
    
    // Validation
    let hasError = false;
    
    if (!fullname) {
        showFieldError('fullname', 'Full name is required');
        hasError = true;
    } else if (fullname.length < 2) {
        showFieldError('fullname', 'Name must be at least 2 characters');
        hasError = true;
    }
    
    if (!email) {
        showFieldError('email', 'Email is required');
        hasError = true;
    } else if (!validateEmail(email)) {
        showFieldError('email', 'Please enter a valid email address');
        hasError = true;
    }
    
    if (!password) {
        showFieldError('password', 'Password is required');
        hasError = true;
    } else if (password.length < 6) {
        showFieldError('password', 'Password must be at least 6 characters long');
        hasError = true;
    } else if (!validatePasswordStrength(password)) {
        showFieldError('password', 'Password must contain at least one number and one letter');
        hasError = true;
    }
    
    if (password !== confirmPassword) {
        showFieldError('confirmPassword', 'Passwords do not match');
        hasError = true;
    }
    
    if (!termsAccepted) {
        showFieldError('terms', 'You must accept the Terms and Conditions');
        hasError = true;
    }
    
    if (hasError) return;
    
    // Get existing users
    let users = Storage.getUsers();
    
    // Check if email already exists
    if (users.find(user => user.email === email)) {
        showNotification('Email already registered! Please login instead.', 'error');
        return;
    }
    
    // Create new user
    const newUser = {
        id: Date.now(),
        fullname,
        email,
        password,
        role,
        points: 0,
        totalPickups: 0,
        co2Saved: 0,
        createdAt: new Date().toISOString(),
        lastLogin: new Date().toISOString(),
        isActive: true
    };
    
    users.push(newUser);
    localStorage.setItem('users', JSON.stringify(users));
    
    // Auto login after registration
    Storage.setCurrentUser(newUser);
    
    // Track registration
    trackUserActivity('registration', newUser.id);
    
    showNotification(`Welcome to WasteSeg, ${fullname}! Registration successful.`, 'success');
    
    setTimeout(() => {
        redirectBasedOnRole(role);
    }, 1500);
}

function handleLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const rememberMe = document.getElementById('rememberMe')?.checked || false;
    
    // Clear previous errors
    clearErrors();
    
    // Validation
    let hasError = false;
    
    if (!email) {
        showFieldError('email', 'Email is required');
        hasError = true;
    }
    
    if (!password) {
        showFieldError('password', 'Password is required');
        hasError = true;
    }
    
    if (hasError) return;
    
    const users = Storage.getUsers();
    const user = users.find(u => u.email === email && u.password === password);
    
    if (user) {
        if (!user.isActive) {
            showNotification('Your account has been deactivated. Please contact support.', 'error');
            return;
        }
        
        // Update last login
        user.lastLogin = new Date().toISOString();
        Storage.updateUser(user);
        
        // Set current user
        Storage.setCurrentUser(user);
        
        // Set remember me cookie
        if (rememberMe) {
            setCookie('rememberedEmail', email, 30);
        } else {
            deleteCookie('rememberedEmail');
        }
        
        // Track login
        trackUserActivity('login', user.id);
        
        showNotification(`Welcome back, ${user.fullname}!`, 'success');
        
        setTimeout(() => {
            redirectBasedOnRole(user.role);
        }, 1000);
    } else {
        showNotification('Invalid email or password! Please try again.', 'error');
        
        // Track failed login attempt
        trackFailedLogin(email);
    }
}

function redirectBasedOnRole(role) {
    if (role === 'admin') {
        window.location.href = '../admin/dashboard.html';
    } else {
        window.location.href = '../user/dashboard.html';
    }
}

// Logout function (to be called from other pages)
function logout() {
    const currentUser = Storage.getCurrentUser();
    if (currentUser) {
        trackUserActivity('logout', currentUser.id);
    }
    Storage.clearCurrentUser();
    showNotification('You have been logged out successfully.', 'success');
    setTimeout(() => {
        window.location.href = '../index.html';
    }, 500);
}

// Password strength meter
function setupPasswordStrengthMeter() {
    const passwordInput = document.getElementById('password');
    if (!passwordInput) return;
    
    const strengthMeter = document.createElement('div');
    strengthMeter.className = 'password-strength';
    strengthMeter.style.cssText = `
        margin-top: 5px;
        height: 4px;
        background: #e0e0e0;
        border-radius: 2px;
        overflow: hidden;
    `;
    
    const strengthBar = document.createElement('div');
    strengthBar.style.cssText = `
        width: 0%;
        height: 100%;
        transition: width 0.3s;
    `;
    strengthMeter.appendChild(strengthBar);
    passwordInput.parentNode.appendChild(strengthMeter);
    
    const strengthText = document.createElement('small');
    strengthText.style.cssText = `
        display: block;
        margin-top: 5px;
        font-size: 0.75rem;
        color: #666;
    `;
    passwordInput.parentNode.appendChild(strengthText);
    
    passwordInput.addEventListener('input', function() {
        const strength = calculatePasswordStrength(this.value);
        let width = 0;
        let color = '#e74c3c';
        let message = '';
        
        if (strength === 0) {
            width = 0;
            message = 'Enter a password';
        } else if (strength === 1) {
            width = 25;
            color = '#e74c3c';
            message = 'Weak password';
        } else if (strength === 2) {
            width = 50;
            color = '#f39c12';
            message = 'Fair password';
        } else if (strength === 3) {
            width = 75;
            color = '#3498db';
            message = 'Good password';
        } else if (strength === 4) {
            width = 100;
            color = '#2ecc71';
            message = 'Strong password';
        }
        
        strengthBar.style.width = `${width}%`;
        strengthBar.style.background = color;
        strengthText.textContent = message;
        strengthText.style.color = color;
    });
}

function calculatePasswordStrength(password) {
    if (!password) return 0;
    
    let strength = 0;
    
    // Length check
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    
    // Contains number
    if (/\d/.test(password)) strength++;
    
    // Contains uppercase and lowercase
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
    
    // Contains special character
    if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;
    
    return Math.min(strength, 4);
}

function validatePasswordStrength(password) {
    // At least 6 chars and contains at least one number and one letter
    return password.length >= 6 && /[0-9]/.test(password) && /[a-zA-Z]/.test(password);
}

// Password toggle visibility
function setupPasswordToggle(formType) {
    const passwordInput = document.getElementById('password');
    if (!passwordInput) return;
    
    const toggleBtn = document.createElement('button');
    toggleBtn.type = 'button';
    toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
    toggleBtn.style.cssText = `
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: #999;
        padding: 5px;
    `;
    
    const container = passwordInput.parentNode;
    container.style.position = 'relative';
    container.appendChild(toggleBtn);
    
    toggleBtn.addEventListener('click', () => {
        const type = passwordInput.type === 'password' ? 'text' : 'password';
        passwordInput.type = type;
        toggleBtn.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
    
    // Also add toggle for confirm password if on register page
    if (formType === 'register') {
        const confirmInput = document.getElementById('confirmPassword');
        if (confirmInput) {
            const confirmToggle = document.createElement('button');
            confirmToggle.type = 'button';
            confirmToggle.innerHTML = '<i class="fas fa-eye"></i>';
            confirmToggle.style.cssText = `
                position: absolute;
                right: 10px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                cursor: pointer;
                color: #999;
                padding: 5px;
            `;
            
            const confirmContainer = confirmInput.parentNode;
            confirmContainer.style.position = 'relative';
            confirmContainer.appendChild(confirmToggle);
            
            confirmToggle.addEventListener('click', () => {
                const type = confirmInput.type === 'password' ? 'text' : 'password';
                confirmInput.type = type;
                confirmToggle.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        }
    }
}

// Demo account info
function addDemoAccountInfo() {
    const formContainer = document.querySelector('.auth-card');
    if (!formContainer) return;
    
    const demoInfo = document.createElement('div');
    demoInfo.className = 'demo-info';
    demoInfo.style.cssText = `
        margin-top: 20px;
        padding: 15px;
        background: #f5fbf5;
        border-radius: 10px;
        font-size: 0.85rem;
    `;
    demoInfo.innerHTML = `
        <strong><i class="fas fa-info-circle"></i> Demo Accounts:</strong><br>
        <span style="color: #2ecc71;">👤 User:</span> john@example.com / user123<br>
        <span style="color: #e74c3c;">👑 Admin:</span> admin@wasteseg.com / admin123
    `;
    formContainer.appendChild(demoInfo);
}

// Forgot password handler
function handleForgotPassword(e) {
    e.preventDefault();
    
    const email = prompt('Please enter your registered email address:');
    if (!email) return;
    
    if (!validateEmail(email)) {
        showNotification('Please enter a valid email address', 'error');
        return;
    }
    
    const users = Storage.getUsers();
    const user = users.find(u => u.email === email);
    
    if (user) {
        // Generate reset token
        const resetToken = generateResetToken();
        const resetLink = `${window.location.origin}/auth/reset-password.html?token=${resetToken}`;
        
        // Store reset token (in real app, send email)
        const resetRequests = JSON.parse(localStorage.getItem('passwordResetRequests')) || {};
        resetRequests[resetToken] = {
            email: email,
            expires: new Date().getTime() + 3600000 // 1 hour
        };
        localStorage.setItem('passwordResetRequests', JSON.stringify(resetRequests));
        
        // In a real app, you'd send an email. For demo, show the link
        showNotification(`Password reset link: ${resetLink}\n(This is a demo - in production, this would be emailed to you)`, 'info');
    } else {
        showNotification('No account found with that email address', 'error');
    }
}

function generateResetToken() {
    return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
}

// Field error handling
function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    field.style.borderColor = '#e74c3c';
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.cssText = `
        color: #e74c3c;
        font-size: 0.75rem;
        margin-top: 5px;
    `;
    errorDiv.textContent = message;
    
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) existingError.remove();
    
    field.parentNode.appendChild(errorDiv);
    
    field.addEventListener('input', function() {
        field.style.borderColor = '#e0e0e0';
        const error = field.parentNode.querySelector('.field-error');
        if (error) error.remove();
    }, { once: true });
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(error => error.remove());
    document.querySelectorAll('input, select, textarea').forEach(field => {
        field.style.borderColor = '#e0e0e0';
    });
}

// Activity tracking
function trackUserActivity(action, userId) {
    const activities = JSON.parse(localStorage.getItem('userActivities')) || [];
    activities.push({
        id: Date.now(),
        userId: userId,
        action: action,
        timestamp: new Date().toISOString(),
        userAgent: navigator.userAgent
    });
    
    // Keep only last 100 activities
    if (activities.length > 100) activities.shift();
    localStorage.setItem('userActivities', JSON.stringify(activities));
}

function trackFailedLogin(email) {
    const failedAttempts = JSON.parse(localStorage.getItem('failedLoginAttempts')) || [];
    failedAttempts.push({
        email: email,
        timestamp: new Date().toISOString(),
        ip: 'client-side' // In production, get from server
    });
    
    // Keep only last 50 attempts
    if (failedAttempts.length > 50) failedAttempts.shift();
    localStorage.setItem('failedLoginAttempts', JSON.stringify(failedAttempts));
}

// Helper functions (if not already defined)
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : (type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle')}"></i>
        <span>${message}</span>
    `;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        background: ${type === 'success' ? '#2ecc71' : (type === 'error' ? '#e74c3c' : '#3498db')};
        color: white;
        border-radius: 10px;
        z-index: 10000;
        animation: slideInRight 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 500;
        box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 5000);
}

function setCookie(name, value, days) {
    const date = new Date();
    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
    document.cookie = `${name}=${value};expires=${date.toUTCString()};path=/`;
}

function deleteCookie(name) {
    document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`;
}

// Add animation styles if not already present
if (!document.querySelector('#auth-styles')) {
    const style = document.createElement('style');
    style.id = 'auth-styles';
    style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .field-error {
            animation: shake 0.3s ease;
        }
    `;
    document.head.appendChild(style);
}

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        handleRegister,
        handleLogin,
        logout,
        validateEmail,
        validatePasswordStrength
    };
}