<?php
require_once 'auth.php';
if (isLoggedIn()) {
    logAction('User Logout', 'User ID ' . $_SESSION['user_id'] . ' logged out', $_SESSION['user_id']);
}
session_destroy();
header("Location: login.php");
exit();
?>
