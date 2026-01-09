<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    // Get session ID before destroying session
    $session_id = session_id();
    $user_id = $_SESSION['user_id'];
    
    // Delete session from database
    if (isset($pdo)) {
        $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE session_id = ?");
        $stmt->execute([$session_id]);
    }
    
    // Clear remember me cookie if exists
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
    }
}

// Destroy session
session_destroy();

// Clear all session cookies
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Redirect to login
header('Location: login.php');
exit();
?>