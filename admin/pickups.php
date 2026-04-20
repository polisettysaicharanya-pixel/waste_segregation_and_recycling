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

// Handle pickup status update via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && isset($_POST['pickup_id']) && isset($_POST['new_status'])) {
    $pickup_id = intval($_POST['pickup_id']);
    $new_status = $_POST['new_status'];
    
    // Start transaction
    $db->beginTransaction();
    try {
        // Get pickup details before update
        $pickupQuery = "SELECT user_id, quantity FROM pickups WHERE id = :id";
        $pickupStmt = $db->prepare($pickupQuery);
        $pickupStmt->execute(array(':id' => $pickup_id));
        $pickup = $pickupStmt->fetch(PDO::FETCH_ASSOC);
        
        // Update pickup status
        $updateSql = "UPDATE pickups SET status = :status WHERE id = :id";
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->execute(array(':status' => $new_status, ':id' => $pickup_id));
        
        // If completed, update user points
        if ($new_status === 'completed' && $pickup) {
            $pointsEarned = floor($pickup['quantity'] * 10);
            $userSql = "UPDATE users SET 
                        points = points + :points,
                        total_pickups = total_pickups + 1,
                        co2_saved = co2_saved + :co2
                        WHERE id = :user_id";
            $userStmt = $db->prepare($userSql);
            $userStmt->execute(array(
                ':points' => $pointsEarned,
                ':co2' => $pickup['quantity'] * 0.5,
                ':user_id' => $pickup['user_id']
            ));
            $success_message = "Pickup status updated! User earned $pointsEarned points.";
        } else {
            $success_message = "Pickup status updated successfully!";
        }
        
        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        $error_message = "Error updating pickup: " . $e->getMessage();
    }
}

// Get filter parameters from GET
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$waste_type_filter = isset($_GET['waste_type']) ? $_GET['waste_type'] : 'all';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Build query
$sql = "SELECT * FROM pickups WHERE 1=1";
$params = array();

if ($status_filter !== 'all') {
    $sql .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if ($waste_type_filter !== 'all') {
    $sql .= " AND waste_type = :waste_type";
    $params[':waste_type'] = $waste_type_filter;
}

if (!empty($search_term)) {
    $sql .= " AND (user_name LIKE :search OR address LIKE :search OR id LIKE :search)";
    $params[':search'] = "%$search_term%";
}

if (!empty($date_filter)) {
    $sql .= " AND pickup_date = :date";
    $params[':date'] = $date_filter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$pickups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary for filtered results only
$total_pickups = count($pickups);
$pending_pickups = 0;
$assigned_pickups = 0;
$completed_pickups = 0;
$total_waste = 0;

foreach ($pickups as $pickup) {
    if ($pickup['status'] === 'pending') {
        $pending_pickups++;
    }
    if ($pickup['status'] === 'assigned') {
        $assigned_pickups++;
    }
    if ($pickup['status'] === 'completed') {
        $completed_pickups++;
    }
    $total_waste += $pickup['quantity'];
}

// Handle AJAX request for pickup details
if (isset($_GET['ajax']) && $_GET['ajax'] == '1' && isset($_GET['get_pickup']) && !empty($_GET['get_pickup'])) {
    $pickup_id = intval($_GET['get_pickup']);
    $detailStmt = $db->prepare("SELECT * FROM pickups WHERE id = :id");
    $detailStmt->execute(array(':id' => $pickup_id));
    $pickup_details = $detailStmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($pickup_details);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pickups - Admin Dashboard</title>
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
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.92), rgba(39, 174, 96, 0.92)), url('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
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

        .admin-pickups {
            padding: 80px 0 60px;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .summary-value.pending {
            color: #f39c12;
        }

        .summary-value.completed {
            color: #27ae60;
        }

        .filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .filters select,
        .filters input {
            padding: 0.75rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
            transition: all 0.3s;
            background: white;
        }

        .filters select:focus,
        .filters input:focus {
            outline: none;
            border-color: #2ecc71;
            box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.1);
        }

        .filters input {
            flex: 1;
            min-width: 200px;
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

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-assigned {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .waste-badge {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .waste-organic {
            background: #27ae60;
            color: white;
        }

        .waste-recyclable {
            background: #3498db;
            color: white;
        }

        .waste-hazardous {
            background: #e74c3c;
            color: white;
        }

        .waste-mixed {
            background: #f39c12;
            color: white;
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

        .view-btn {
            background: #3498db;
            color: white;
        }

        .view-btn:hover {
            background: #2980b9;
        }

        .edit-btn {
            background: #f39c12;
            color: white;
        }

        .edit-btn:hover {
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
            margin: 15% auto;
            padding: 2rem;
            width: 90%;
            max-width: 400px;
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

        .modal-content select {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
        }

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
            width: 100%;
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
            
            .filters {
                flex-direction: column;
            }
            
            .filters input {
                width: 100%;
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
            
            .action-btn {
                padding: 0.3rem 0.5rem;
                font-size: 0.7rem;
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
                <li><a href="pickups.php" class="active">Pickups</a></li>
                <li><a href="issues.php">Issues</a></li>
                <li><a href="users.php">Users</a></li>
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
            <h1>Manage Pickup Requests</h1>
            <p>View and manage all waste pickup requests from users</p>
        </div>
    </section>

    <section class="admin-pickups">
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

            <!-- Summary Cards -->
            <div class="summary-cards">
                <div class="summary-card">
                    <span class="summary-label">Total Pickups</span>
                    <span class="summary-value"><?php echo $total_pickups; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Pending</span>
                    <span class="summary-value pending"><?php echo $pending_pickups; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Assigned</span>
                    <span class="summary-value"><?php echo $assigned_pickups; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Completed</span>
                    <span class="summary-value completed"><?php echo $completed_pickups; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Total Waste</span>
                    <span class="summary-value"><?php echo number_format($total_waste, 1); ?> kg</span>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <form method="GET" action="" style="display: flex; gap: 1rem; flex-wrap: wrap; width: 100%;">
                    <select name="status" style="flex: 1; min-width: 120px;">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="assigned" <?php echo $status_filter === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <select name="waste_type" style="flex: 1; min-width: 120px;">
                        <option value="all" <?php echo $waste_type_filter === 'all' ? 'selected' : ''; ?>>All Waste Types</option>
                        <option value="organic" <?php echo $waste_type_filter === 'organic' ? 'selected' : ''; ?>>Organic</option>
                        <option value="recyclable" <?php echo $waste_type_filter === 'recyclable' ? 'selected' : ''; ?>>Recyclable</option>
                        <option value="hazardous" <?php echo $waste_type_filter === 'hazardous' ? 'selected' : ''; ?>>Hazardous</option>
                        <option value="mixed" <?php echo $waste_type_filter === 'mixed' ? 'selected' : ''; ?>>Mixed</option>
                    </select>
                    <input type="text" name="search" placeholder="Search by user, address or ID..." value="<?php echo htmlspecialchars($search_term); ?>" style="flex: 2;">
                    <input type="date" name="date" placeholder="Filter by date" value="<?php echo htmlspecialchars($date_filter); ?>" style="flex: 1;">
                    <button type="submit" class="btn btn-primary" style="width: auto; padding: 0.75rem 1.5rem;">Apply Filters</button>
                    <a href="pickups.php" class="btn btn-primary" style="background: #95a5a6; width: auto; padding: 0.75rem 1.5rem; text-decoration: none; text-align: center;">Reset</a>
                </form>
            </div>

            <!-- Pickups Table -->
            <div class="table-container">
                <?php if (empty($pickups)): ?>
                <div class="empty-state">
                    <i class="fas fa-truck"></i>
                    <p>No pickups found</p>
                </div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Date & Time</th>
                            <th>Waste Type</th>
                            <th>Quantity</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pickups as $pickup): ?>
                        <tr>
                            <td>#<?php echo $pickup['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($pickup['user_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($pickup['pickup_date']); ?><br><small><?php echo htmlspecialchars($pickup['pickup_time']); ?></small></td>
                            <td><span class="waste-badge waste-<?php echo $pickup['waste_type']; ?>"><?php echo $pickup['waste_type']; ?></span></td>
                            <td><?php echo $pickup['quantity']; ?> kg</td>
                            <td title="<?php echo htmlspecialchars($pickup['address']); ?>"><?php echo substr(htmlspecialchars($pickup['address']), 0, 30) . (strlen($pickup['address']) > 30 ? '...' : ''); ?></td>
                            <td><span class="status-badge status-<?php echo $pickup['status']; ?>"><?php echo $pickup['status']; ?></span></td>
                            <td>
                                <button type="button" class="action-btn view-btn" onclick="viewPickupDetails(<?php echo $pickup['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="action-btn edit-btn" onclick="updatePickupStatus(<?php echo $pickup['id']; ?>, '<?php echo $pickup['status']; ?>')">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Update Status Modal -->
    <div id="updateStatusModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-edit"></i> Update Pickup Status</h2>
            <form method="POST" action="">
                <input type="hidden" name="pickup_id" id="updatePickupId">
                <select name="new_status" id="newStatusSelect" required>
                    <option value="pending">Pending</option>
                    <option value="assigned">Assigned</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <button type="submit" name="update_status" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Status
                </button>
            </form>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="viewDetailsModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <span class="close">&times;</span>
            <h2><i class="fas fa-truck"></i> Pickup Details</h2>
            <div id="pickupDetails"></div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        var hamburger = document.querySelector('.hamburger');
        var navMenu = document.querySelector('.nav-menu');
        
        if (hamburger) {
            hamburger.addEventListener('click', function() {
                navMenu.classList.toggle('active');
            });
        }

        // Close menu when clicking on a link
        var navLinks = document.querySelectorAll('.nav-menu a');
        for (var i = 0; i < navLinks.length; i++) {
            navLinks[i].addEventListener('click', function() {
                navMenu.classList.remove('active');
            });
        }

        // Logout functionality
        var logoutBtn = document.getElementById('logoutBtn');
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

        function escapeHtml(text) {
            if (!text) return '';
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function viewPickupDetails(pickupId) {
            var modal = document.getElementById('viewDetailsModal');
            var detailsDiv = document.getElementById('pickupDetails');
            
            // Fetch pickup details via AJAX
            fetch('pickups.php?ajax=1&get_pickup=' + pickupId)
                .then(function(response) {
                    return response.json();
                })
                .then(function(pickup) {
                    var statusClass = 'status-' + pickup.status;
                    detailsDiv.innerHTML = `
                        <div style="margin-top: 1rem;">
                            <p><strong><i class="fas fa-user"></i> User:</strong> ${escapeHtml(pickup.user_name)}</p>
                            <p><strong><i class="fas fa-calendar"></i> Date:</strong> ${pickup.pickup_date}</p>
                            <p><strong><i class="fas fa-clock"></i> Time:</strong> ${pickup.pickup_time}</p>
                            <p><strong><i class="fas fa-trash"></i> Waste Type:</strong> ${pickup.waste_type}</p>
                            <p><strong><i class="fas fa-weight-hanging"></i> Quantity:</strong> ${pickup.quantity} kg</p>
                            <p><strong><i class="fas fa-map-marker-alt"></i> Address:</strong> ${escapeHtml(pickup.address)}</p>
                            <p><strong><i class="fas fa-info-circle"></i> Status:</strong> <span class="status-badge ${statusClass}">${pickup.status}</span></p>
                            ${pickup.special_instructions ? `<p><strong><i class="fas fa-comment"></i> Instructions:</strong> ${escapeHtml(pickup.special_instructions)}</p>` : ''}
                            <p><strong><i class="fas fa-calendar-plus"></i> Created:</strong> ${new Date(pickup.created_at).toLocaleString()}</p>
                        </div>
                    `;
                })
                .catch(function(error) {
                    console.error('Error fetching pickup details:', error);
                    detailsDiv.innerHTML = '<p style="color: red;">Error loading pickup details. Please try again.</p>';
                });
            
            modal.style.display = 'block';
            
            var closeBtn = modal.querySelector('.close');
            closeBtn.onclick = function() {
                modal.style.display = 'none';
            };
            
            window.onclick = function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            };
        }

        function updatePickupStatus(pickupId, currentStatus) {
            var modal = document.getElementById('updateStatusModal');
            var pickupIdField = document.getElementById('updatePickupId');
            var statusSelect = document.getElementById('newStatusSelect');
            
            pickupIdField.value = pickupId;
            statusSelect.value = currentStatus;
            
            modal.style.display = 'block';
            
            var closeBtn = modal.querySelector('.close');
            closeBtn.onclick = function() {
                modal.style.display = 'none';
            };
            
            window.onclick = function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            };
        }

        // Auto-hide alert messages after 5 seconds
        var alertMessages = document.querySelectorAll('.alert-message');
        for (var i = 0; i < alertMessages.length; i++) {
            if (alertMessages[i].classList.contains('show')) {
                setTimeout(function(msg) {
                    return function() {
                        msg.classList.remove('show');
                    };
                }(alertMessages[i]), 5000);
            }
        }
    </script>
</body>
</html>