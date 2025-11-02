<?php
// Check if the user is logged in and is an admin
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Redirect to home page if logged in but not an admin
if ($_SESSION['user_role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}
?>