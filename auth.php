<?php
session_start();
require_once 'config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? '';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array(getUserRole(), $roles)) {
        header("Location: dashboard.php");
        exit();
    }
}

function logAction($action, $details, $user_id = null) {
    global $conn;
    $uid = $user_id ?? ($_SESSION['user_id'] ?? null);
    $stmt = $conn->prepare("INSERT INTO system_logs (action, details, user_id) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $action, $details, $uid);
    $stmt->execute();
}

function showAlert($message, $type = 'success') {
    $colors = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    $color = $colors[$type] ?? 'alert-info';
    return '<div class="alert ' . $color . ' alert-dismissible fade show" role="alert">'
         . htmlspecialchars($message) 
         . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
?>
