<?php
session_start();
require_once '../config/db.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Fetch data
$pickups = $db->query("SELECT * FROM pickups ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$users = $db->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$issues = $db->query("SELECT * FROM issues ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="wasteseg_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Pickups Report
fputcsv($output, array('=== PICKUPS REPORT ==='));
fputcsv($output, array('ID', 'User', 'Date', 'Time', 'Waste Type', 'Quantity (kg)', 'Address', 'Status', 'Created At'));

foreach ($pickups as $pickup) {
    fputcsv($output, array(
        $pickup['id'],
        $pickup['user_name'],
        $pickup['pickup_date'],
        $pickup['pickup_time'],
        $pickup['waste_type'],
        $pickup['quantity'],
        $pickup['address'],
        $pickup['status'],
        $pickup['created_at']
    ));
}

fputcsv($output, array());
fputcsv($output, array('=== USERS REPORT ==='));
fputcsv($output, array('ID', 'Name', 'Email', 'Role', 'Points', 'Total Pickups', 'CO₂ Saved (kg)', 'Status', 'Joined'));

foreach ($users as $user) {
    fputcsv($output, array(
        $user['id'],
        $user['fullname'],
        $user['email'],
        $user['role'],
        $user['points'],
        $user['total_pickups'],
        $user['co2_saved'],
        $user['is_active'] ? 'Active' : 'Inactive',
        $user['created_at']
    ));
}

fputcsv($output, array());
fputcsv($output, array('=== ISSUES REPORT ==='));
fputcsv($output, array('ID', 'User', 'Type', 'Description', 'Priority', 'Status', 'Admin Response', 'Created At'));

foreach ($issues as $issue) {
    fputcsv($output, array(
        $issue['id'],
        $issue['user_name'],
        $issue['issue_type'],
        $issue['description'],
        $issue['priority'],
        $issue['status'],
        $issue['admin_response'],
        $issue['created_at']
    ));
}

fclose($output);
exit();
?>