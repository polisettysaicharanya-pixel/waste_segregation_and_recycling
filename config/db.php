<?php
// Database configuration file
// Save this as: config/db.php

class Database {
    private $host = 'localhost';
    private $db_name = 'waste_segregation_db';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            die("Database connection failed. Please try again later.");
        }

        return $this->conn;
    }
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    redirectIfNotLoggedIn();
    if (!isAdmin()) {
        header('Location: ../user/dashboard.php');
        exit();
    }
}

function logActivity($user_id, $action, $details = null) {
    $database = new Database();
    $db = $database->getConnection();
    
    $sql = "INSERT INTO user_activities (user_id, action, details, ip_address, user_agent) 
            VALUES (:user_id, :action, :details, :ip, :ua)";
    $stmt = $db->prepare($sql);
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    $stmt->execute([
        ':user_id' => $user_id,
        ':action' => $action,
        ':details' => $details,
        ':ip' => $ip,
        ':ua' => $ua
    ]);
}

function getDemoAccounts() {
    return [
        'user' => ['email' => 'john@example.com', 'password' => 'user123'],
        'admin' => ['email' => 'admin@wasteseg.com', 'password' => 'admin123']
    ];
}
?>