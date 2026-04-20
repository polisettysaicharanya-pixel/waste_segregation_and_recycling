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

// Handle issue response submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_response']) && isset($_POST['issue_id'])) {
    $issue_id = intval($_POST['issue_id']);
    $admin_response = trim($_POST['admin_response']);
    $new_status = $_POST['issue_status'];
    
    if (empty($admin_response) && $new_status !== 'resolved') {
        $error_message = 'Please enter a response before submitting.';
    } else {
        try {
            $updateSql = "UPDATE issues SET admin_response = :response, status = :status WHERE id = :id";
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->execute(array(
                ':response' => $admin_response,
                ':status' => $new_status,
                ':id' => $issue_id
            ));
            
            if ($new_status === 'resolved') {
                $resolvedSql = "UPDATE issues SET resolved_at = NOW() WHERE id = :id";
                $resolvedStmt = $db->prepare($resolvedSql);
                $resolvedStmt->execute(array(':id' => $issue_id));
            }
            
            $success_message = 'Response submitted successfully!';
        } catch (Exception $e) {
            $error_message = 'Error submitting response: ' . $e->getMessage();
        }
    }
}

// Get filter parameters from GET
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT * FROM issues WHERE 1=1";
$params = array();

if ($priority_filter !== 'all') {
    $sql .= " AND priority = :priority";
    $params[':priority'] = $priority_filter;
}

if ($status_filter !== 'all') {
    $sql .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search_term)) {
    $sql .= " AND (user_name LIKE :search OR issue_type LIKE :search OR description LIKE :search)";
    $params[':search'] = "%$search_term%";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$issues = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary
$total_issues = count($issues);
$open_issues = 0;
$in_progress_issues = 0;
$resolved_issues = 0;

foreach ($issues as $issue) {
    if ($issue['status'] === 'open') {
        $open_issues++;
    }
    if ($issue['status'] === 'in-progress') {
        $in_progress_issues++;
    }
    if ($issue['status'] === 'resolved') {
        $resolved_issues++;
    }
}

// Handle AJAX request for issue details
if (isset($_GET['ajax']) && $_GET['ajax'] == '1' && isset($_GET['get_issue']) && !empty($_GET['get_issue'])) {
    $issue_id = intval($_GET['get_issue']);
    $detailStmt = $db->prepare("SELECT * FROM issues WHERE id = :id");
    $detailStmt->execute(array(':id' => $issue_id));
    $issue_details = $detailStmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($issue_details);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Issues - Admin Dashboard</title>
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

        .admin-issues {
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

        .summary-value.open {
            color: #e74c3c;
        }

        .summary-value.resolved {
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

        .priority-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .priority-low {
            background: #d4edda;
            color: #155724;
        }

        .priority-medium {
            background: #fff3cd;
            color: #856404;
        }

        .priority-high {
            background: #ffe5cc;
            color: #e67e22;
        }

        .priority-urgent {
            background: #f8d7da;
            color: #c0392b;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-open {
            background: #f8d7da;
            color: #721c24;
        }

        .status-in-progress {
            background: #cce5ff;
            color: #004085;
        }

        .status-resolved {
            background: #d4edda;
            color: #155724;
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

        .respond-btn {
            background: #f39c12;
            color: white;
        }

        .respond-btn:hover {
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
            max-width: 500px;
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

        .modal-content textarea,
        .modal-content select {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
        }

        .modal-content textarea:focus,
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

        .detail-item {
            margin-bottom: 0.75rem;
        }

        .detail-item strong {
            color: #2c3e50;
            min-width: 120px;
            display: inline-block;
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
            
            .detail-item strong {
                display: block;
                margin-bottom: 0.25rem;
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
                <li><a href="pickups.php">Pickups</a></li>
                <li><a href="issues.php" class="active">Issues</a></li>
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
            <h1>Manage User Issues</h1>
            <p>View, track, and respond to user-reported issues</p>
        </div>
    </section>

    <section class="admin-issues">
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
                    <span class="summary-label">Total Issues</span>
                    <span class="summary-value"><?php echo $total_issues; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Open</span>
                    <span class="summary-value open"><?php echo $open_issues; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">In Progress</span>
                    <span class="summary-value"><?php echo $in_progress_issues; ?></span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Resolved</span>
                    <span class="summary-value resolved"><?php echo $resolved_issues; ?></span>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <form method="GET" action="" style="display: flex; gap: 1rem; flex-wrap: wrap; width: 100%;">
                    <select name="priority" style="flex: 1; min-width: 120px;">
                        <option value="all" <?php echo $priority_filter === 'all' ? 'selected' : ''; ?>>All Priorities</option>
                        <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                        <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                    </select>
                    <select name="status" style="flex: 1; min-width: 120px;">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>>Open</option>
                        <option value="in-progress" <?php echo $status_filter === 'in-progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                    <input type="text" name="search" placeholder="Search by user, type or description..." value="<?php echo htmlspecialchars($search_term); ?>" style="flex: 2;">
                    <button type="submit" class="btn btn-primary" style="width: auto; padding: 0.75rem 1.5rem;">Apply Filters</button>
                    <a href="issues.php" class="btn btn-primary" style="background: #95a5a6; width: auto; padding: 0.75rem 1.5rem; text-decoration: none; text-align: center;">Reset</a>
                </form>
            </div>

            <!-- Issues Table -->
            <div class="table-container">
                <?php if (empty($issues)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No issues found</p>
                </div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($issues as $issue): ?>
                        <tr>
                            <td>#<?php echo $issue['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($issue['user_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($issue['issue_type']); ?></td>
                            <td title="<?php echo htmlspecialchars($issue['description']); ?>"><?php echo substr(htmlspecialchars($issue['description']), 0, 40) . (strlen($issue['description']) > 40 ? '...' : ''); ?></td>
                            <td><span class="priority-badge priority-<?php echo $issue['priority']; ?>"><?php echo $issue['priority']; ?></span></td>
                            <td><span class="status-badge status-<?php echo $issue['status']; ?>"><?php echo $issue['status']; ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($issue['created_at'])); ?></td>
                            <td>
                                <button type="button" class="action-btn view-btn" onclick="viewIssueDetails(<?php echo $issue['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="action-btn respond-btn" onclick="respondToIssue(<?php echo $issue['id']; ?>, '<?php echo $issue['status']; ?>')">
                                    <i class="fas fa-reply"></i>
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

    <!-- Issue Response Modal -->
    <div id="issueResponseModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-reply"></i> Respond to Issue</h2>
            <form method="POST" action="">
                <input type="hidden" name="issue_id" id="responseIssueId">
                <textarea id="adminResponse" name="admin_response" rows="5" placeholder="Enter your response to the user..."></textarea>
                <select id="issueStatus" name="issue_status">
                    <option value="open">Open</option>
                    <option value="in-progress">In Progress</option>
                    <option value="resolved">Resolved</option>
                </select>
                <button type="submit" name="submit_response" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Response
                </button>
            </form>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="viewDetailsModal" class="modal">
        <div class="modal-content" style="max-width: 550px;">
            <span class="close">&times;</span>
            <h2><i class="fas fa-info-circle"></i> Issue Details</h2>
            <div id="issueDetails"></div>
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

        function viewIssueDetails(issueId) {
            var modal = document.getElementById('viewDetailsModal');
            var detailsDiv = document.getElementById('issueDetails');
            
            // Fetch issue details via AJAX
            fetch('issues.php?ajax=1&get_issue=' + issueId)
                .then(function(response) {
                    return response.json();
                })
                .then(function(issue) {
                    var priorityClass = 'priority-' + issue.priority;
                    var statusClass = 'status-' + issue.status;
                    detailsDiv.innerHTML = `
                        <div style="margin-top: 1rem;">
                            <div class="detail-item">
                                <strong><i class="fas fa-user"></i> User:</strong> ${escapeHtml(issue.user_name)}
                            </div>
                            <div class="detail-item">
                                <strong><i class="fas fa-tag"></i> Type:</strong> ${escapeHtml(issue.issue_type)}
                            </div>
                            <div class="detail-item">
                                <strong><i class="fas fa-flag"></i> Priority:</strong> 
                                <span class="priority-badge ${priorityClass}">${issue.priority}</span>
                            </div>
                            <div class="detail-item">
                                <strong><i class="fas fa-info-circle"></i> Status:</strong>
                                <span class="status-badge ${statusClass}">${issue.status}</span>
                            </div>
                            <div class="detail-item">
                                <strong><i class="fas fa-align-left"></i> Description:</strong><br>
                                ${escapeHtml(issue.description)}
                            </div>
                            ${issue.admin_response ? `
                                <div class="detail-item">
                                    <strong><i class="fas fa-reply"></i> Admin Response:</strong><br>
                                    ${escapeHtml(issue.admin_response)}
                                </div>
                            ` : ''}
                            <div class="detail-item">
                                <strong><i class="fas fa-calendar"></i> Reported:</strong> 
                                ${new Date(issue.created_at).toLocaleString()}
                            </div>
                        </div>
                    `;
                })
                .catch(function(error) {
                    console.error('Error fetching issue details:', error);
                    detailsDiv.innerHTML = '<p style="color: red;">Error loading issue details. Please try again.</p>';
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

        function respondToIssue(issueId, currentStatus) {
            var modal = document.getElementById('issueResponseModal');
            var issueIdField = document.getElementById('responseIssueId');
            var statusSelect = document.getElementById('issueStatus');
            
            issueIdField.value = issueId;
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