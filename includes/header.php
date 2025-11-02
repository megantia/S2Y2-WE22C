<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);

require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SpeedyWheels Car Rentals</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>
    <header>
        <nav class="navbar">
            <ul>
                <li><a href="/car_rental_system/index.php"
                        class="<?= ($current_page == 'index.php') ? 'active' : '' ?>">Home</a></li>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- User is logged in -->

                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin'): ?>
                        <!-- Links ONLY for Admin users -->
                        <li><a href="/car_rental_system/pages/rentals.php"
                                class="<?= ($current_page == 'rentals.php') ? 'active' : '' ?>">All Rentals</a></li>
                        <li><a href="/car_rental_system/pages/customers.php"
                                class="<?= ($current_page == 'customers.php') ? 'active' : '' ?>">Manage Customers</a></li>
                        <li><a href="/car_rental_system/pages/add_vehicle.php"
                                class="<?= ($current_page == 'add_vehicle.php') ? 'active' : '' ?>">Manage Cars</a></li>
                    <?php endif; ?>

                    <!-- Logout link for all logged-in users (both admin and user) -->
                    <li><a href="/car_rental_system/pages/logout.php">Logout
                            (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>

                <?php else: ?>
                    <!-- Links for visitors who are NOT logged in -->
                    <li><a href="/car_rental_system/pages/login.php"
                            class="<?= ($current_page == 'login.php') ? 'active' : '' ?>">Log In</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>