<?php
session_start();
require_once '../config/db.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// Handle user status toggle
if (isset($_POST['toggle_status']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $sql = "UPDATE users SET is_active = NOT is_active WHERE id = :id AND role != 'admin'";
    $stmt = $db->prepare($sql);
    if ($stmt->execute([':id' => $user_id])) {
        $success_message = "User status updated successfully!";
    }
}

// Handle user deletion
if (isset($_POST['delete_user']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    
    // Start transaction
    $db->beginTransaction();
    try {
        // Delete user's pickups
        $stmt = $db->prepare("DELETE FROM pickups WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        
        // Delete user's issues
        $stmt = $db->prepare("DELETE FROM issues WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        
        // Delete user's redeemed rewards
        $stmt = $db->prepare("DELETE FROM redeemed_rewards WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        
        // Delete user's activities
        $stmt = $db->prepare("DELETE FROM user_activities WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        
        // Delete user
        $stmt = $db->prepare("DELETE FROM users WHERE id = :id AND role != 'admin'");
        $stmt->execute([':id' => $user_id]);
        
        $db->commit();
        $success_message = "User deleted successfully!";
    } catch (Exception $e) {
        $db->rollBack();
        $error_message = "Error deleting user: " . $e->getMessage();
    }
}

// Handle add/edit user
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $edit_id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $points = intval($_POST['points'] ?? 0);
    
    $errors = [];
    
    if (empty($fullname)) {
        $errors[] = 'Full name is required';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    
    if (empty($errors)) {
        if ($user_id > 0) {
            // Update existing user
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    $errors[] = 'Password must be at least 6 characters';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET fullname = :fullname, email = :email, password = :password, role = :role, points = :points WHERE id = :id";
                    $stmt = $db->prepare($sql);
                    $stmt->execute([
                        ':fullname' => $fullname,
                        ':email' => $email,
                        ':password' => $hashed_password,
                        ':role' => $role,
                        ':points' => $points,
                        ':id' => $user_id
                    ]);
                    $success_message = "User updated successfully!";
                }
            } else {
                $sql = "UPDATE users SET fullname = :fullname, email = :email, role = :role, points = :points WHERE id = :id";
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':fullname' => $fullname,
                    ':email' => $email,
                    ':role' => $role,
                    ':points' => $points,
                    ':id' => $user_id
                ]);
                $success_message = "User updated successfully!";
            }
        } else {
            // Add new user
            if (empty($password)) {
                $errors[] = 'Password is required for new users';
            } elseif (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters';
            } else {
                // Check if email exists
                $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
                $stmt->execute([':email' => $email]);
                if ($stmt->fetch()) {
                    $errors[] = 'Email already registered';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO users (fullname, email, password, role, points, created_at) 
                            VALUES (:fullname, :email, :password, :role, :points, NOW())";
                    $stmt = $db->prepare($sql);
                    $stmt->execute([
                        ':fullname' => $fullname,
                        ':email' => $email,
                        ':password' => $hashed_password,
                        ':role' => $role,
                        ':points' => $points
                    ]);
                    $success_message = "User added successfully!";
                }
            }
        }
    }
    
    if (!empty($errors)) {
        $error_message = implode('<br>', $errors);
    }
}

// Fetch users
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT * FROM users ORDER BY created_at DESC";
$params = array();

if (!empty($search)) {
    $sql = "SELECT * FROM users WHERE fullname LIKE :search OR email LIKE :search ORDER BY created_at DESC";
    $params[':search'] = "%$search%";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary
$total_users = 0;
$admin_users = 0;
$active_users = 0;

foreach ($users as $user) {
    if ($user['role'] === 'user') {
        $total_users++;
    }
    if ($user['role'] === 'admin') {
        $admin_users++;
    }
    if ($user['is_active'] == 1) {
        $active_users++;
    }
}
$regular_users = $total_users;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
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
            background: linear-gradient(135deg, #f5fbf5 0%, #ffffff 100%);
        }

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
            color: #2c3e50;
            font-weight: 500;
            transition: color 0.3s;
            position: relative;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            color: #2ecc71;
        }

        .nav-menu a.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background: #2ecc71;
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

        .page-header {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1557683316-973673baf926?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            padding: 120px 0 60px;
            text-align: center;
            color: white;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.95;
        }

        .admin-users {
            padding: 80px 0 60px;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid #2ecc71;
        }

        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .summary-label {
            display: block;
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.5rem;
        }

        .summary-value {
            display: block;
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .user-controls {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            background: white;
            padding: 1rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .user-controls input {
            flex: 1;
            padding: 0.75rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
            transition: all 0.3s;
            min-width: 200px;
        }

        .user-controls input:focus {
            outline: none;
            border-color: #2ecc71;
            box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.1);
        }

        .user-controls form {
            flex: 1;
            display: flex;
            gap: 1rem;
        }

        .table-container {
            overflow-x: auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }

        .admin-table thead {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .admin-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        .admin-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            color: #2c3e50;
        }

        .admin-table tr:hover {
            background: #f9f9f9;
        }

        .role-badge {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .role-admin {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }

        .role-user {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .action-btn {
            padding: 0.4rem 0.8rem;
            margin: 0 0.2rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .action-btn i {
            font-size: 0.8rem;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .edit-btn {
            background: #3498db;
            color: white;
        }

        .edit-btn:hover {
            background: #2980b9;
        }

        .delete-btn {
            background: #e74c3c;
            color: white;
        }

        .delete-btn:hover {
            background: #c0392b;
        }

        .toggle-btn {
            background: #f39c12;
            color: white;
        }

        .toggle-btn:hover {
            background: #e67e22;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 2rem;
            width: 90%;
            max-width: 450px;
            border-radius: 20px;
            position: relative;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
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
            margin-bottom: 1.5rem;
            color: #2c3e50;
        }

        .modal-content input,
        .modal-content select {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
        }

        .modal-content input:focus,
        .modal-content select:focus {
            outline: none;
            border-color: #2ecc71;
        }

        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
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

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #999;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ddd;
        }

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
            
            .user-controls {
                flex-direction: column;
            }
            
            .user-controls form {
                flex-direction: column;
            }
            
            .admin-table {
                font-size: 0.85rem;
            }
            
            .admin-table th,
            .admin-table td {
                padding: 0.5rem;
            }
            
            .summary-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .summary-cards {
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
                <span>WasteSeg Admin</span>
            </div>
            <ul class="nav-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="pickups.php">Pickups</a></li>
                <li><a href="issues.php">Issues</a></li>
                <li><a href="users.php" class="active">Users</a></li>
                <li><a href="reports.php">Reports</a></li>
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
            <h1>User Management</h1>
            <p>Manage all registered users and their accounts</p>
        </div>
    </section>

    <section class="admin-users">
        <div class="container">
            <?php if ($success_message): ?>
            <div class="alert-message alert-success show">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
            <div class="alert-message alert-error show">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <div class="summary-cards">
                <div class="summary-card">
                    <span class="summary-label">Total Users</span>
                    <span class="summary-value"><?php echo $total_users; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Active Users</span>
                    <span class="summary-value"><?php echo $active_users; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Admin Users</span>
                    <span class="summary-value"><?php echo $admin_users; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Regular Users</span>
                    <span class="summary-value"><?php echo $regular_users; ?></span>
                </div>
            </div>

            <div class="user-controls">
                <form method="GET" action="">
                    <input type="text" name="search" placeholder="🔍 Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
                <button id="addUserBtn" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add New User
                </button>
            </div>

            <div class="table-container">
                <?php if (empty($users)): ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <p>No users found</p>
                </div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Points</th>
                            <th>Pickups</th>
                            <th>CO₂ Saved</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>#<?php echo $user['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="role-badge role-<?php echo $user['role']; ?>"><?php echo $user['role'] === 'admin' ? '👑 Admin' : '👤 User'; ?></span></td>
                            <td><?php echo number_format($user['points']); ?></td>
                            <td><?php echo $user['total_pickups']; ?></td>
                            <td><?php echo number_format($user['co2_saved'], 1); ?> kg</td>
                            <td>
                                <span class="status-badge status-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $user['is_active'] ? '✓ Active' : '✗ Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="?edit=<?php echo $user['id']; ?>" class="action-btn edit-btn">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <?php if ($user['role'] !== 'admin'): ?>
                                <form method="POST" action="" style="display: inline-block;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="delete_user" class="action-btn delete-btn" onclick="return confirm('⚠️ Are you sure you want to delete this user? This action cannot be undone.')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                                <form method="POST" action="" style="display: inline-block;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="toggle_status" class="action-btn toggle-btn">
                                        <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check-circle'; ?>"></i>
                                        <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 id="userModalTitle"><?php echo $edit_user ? 'Edit User' : 'Add New User'; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="user_id" value="<?php echo $edit_user['id'] ?? ''; ?>">
                <input type="text" name="fullname" placeholder="Full Name" required value="<?php echo htmlspecialchars($edit_user['fullname'] ?? ''); ?>">
                <input type="email" name="email" placeholder="Email Address" required value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>">
                <input type="password" name="password" placeholder="<?php echo $edit_user ? 'New Password (leave blank to keep current)' : 'Password'; ?>">
                <select name="role">
                    <option value="user" <?php echo (isset($edit_user['role']) && $edit_user['role'] === 'user') ? 'selected' : ''; ?>>👤 User - Regular Account</option>
                    <option value="admin" <?php echo (isset($edit_user['role']) && $edit_user['role'] === 'admin') ? 'selected' : ''; ?>>👑 Admin - Administrative Access</option>
                </select>
                <input type="number" name="points" placeholder="Points" value="<?php echo $edit_user['points'] ?? 0; ?>">
                <button type="submit" name="save_user" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save User
                </button>
            </form>
        </div>
    </div>

    <script>
        const hamburger = document.querySelector('.hamburger');
        const navMenu = document.querySelector('.nav-menu');
        
        if (hamburger) {
            hamburger.addEventListener('click', function() {
                navMenu.classList.toggle('active');
            });
        }

        const navLinks = document.querySelectorAll('.nav-menu a');
        navLinks.forEach(function(link) {
            link.addEventListener('click', function() {
                navMenu.classList.remove('active');
            });
        });

        const logoutBtn = document.getElementById('logoutBtn');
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

        const modal = document.getElementById('userModal');
        const addUserBtn = document.getElementById('addUserBtn');
        const closeBtn = modal.querySelector('.close');
        
        <?php if (isset($_GET['edit'])): ?>
        modal.style.display = 'block';
        <?php endif; ?>
        
        if (addUserBtn) {
            addUserBtn.addEventListener('click', function() {
                modal.style.display = 'block';
            });
        }
        
        if (closeBtn) {
            closeBtn.onclick = function() {
                modal.style.display = 'none';
            };
        }
        
        window.onclick = function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        };
        
        const alertMessages = document.querySelectorAll('.alert-message');
        alertMessages.forEach(function(alertMsg) {
            if (alertMsg.classList.contains('show')) {
                setTimeout(function() {
                    alertMsg.classList.remove('show');
                }, 5000);
            }
        });
    </script>
</body>
</html>