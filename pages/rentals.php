<?php
// Restrict access to Admins only
require_once '../includes/auth_check.php';
include_once '../includes/db.php';
require_once '../includes/sync.php';

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_rental'])) {
        // Add new rental
        $car_id = $_POST['car_id'];
        $customer_id = $_POST['customer_id'];
        $rental_date = $_POST['rental_date'];
        $return_date = $_POST['return_date'];

        // Get car price first
        $price_stmt = $conn->prepare("SELECT price FROM cars WHERE car_id = ?");
        $price_stmt->bind_param("i", $car_id);
        $price_stmt->execute();
        $price_result = $price_stmt->get_result();
        $car_data = $price_result->fetch_assoc();
        $daily_rate = $car_data['price'];
        $price_stmt->close();

        // Calculate total cost
        $days = (strtotime($return_date) - strtotime($rental_date)) / (60 * 60 * 24);
        $total_cost = $days * $daily_rate;

        // Insert rental record with cost_calc
        $stmt = $conn->prepare("INSERT INTO rentals (car_id, customer_id, rental_date, return_date, cost_calc) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iissi", $car_id, $customer_id, $rental_date, $return_date, $total_cost);

        if ($stmt->execute()) {
            // Sync car status (will set to 'Rented')
            syncCarStatus($conn, $car_id);
            $success_message = "Rental added successfully! Total cost: R" . number_format($total_cost, 2);
        } else {
            $error_message = "Error adding rental: " . $conn->error;
        }
        $stmt->close();
    }

    if (isset($_POST['mark_returned'])) {
        // Mark rental as returned
        $rental_id = $_POST['rental_id'];
        $car_id = $_POST['car_id'];
        $return_date = date('Y-m-d');

        // Get rental data and car price to recalculate cost
        $calc_stmt = $conn->prepare("
        SELECT r.rental_date, c.price 
        FROM rentals r 
        JOIN cars c ON r.car_id = c.car_id 
        WHERE r.rental_id = ?
    ");
        $calc_stmt->bind_param("i", $rental_id);
        $calc_stmt->execute();
        $calc_result = $calc_stmt->get_result();
        $rental_data = $calc_result->fetch_assoc();
        $calc_stmt->close();

        // Recalculate final cost based on actual return date
        $days = (strtotime($return_date) - strtotime($rental_data['rental_date'])) / (60 * 60 * 24);
        $final_cost = $days * $rental_data['price'];

        // Update rental record with final cost
        $stmt = $conn->prepare("UPDATE rentals SET return_date = ?, cost_calc = ? WHERE rental_id = ?");
        $stmt->bind_param("sii", $return_date, $final_cost, $rental_id);

        if ($stmt->execute()) {
            // Sync car status (will set to 'Available')
            syncCarStatus($conn, $car_id);
            $success_message = "Rental marked as returned! Final cost: R" . number_format($final_cost, 2);
        } else {
            $error_message = "Error updating rental: " . $conn->error;
        }
        $stmt->close();
    }

    if (isset($_POST['update_return_date'])) {
        // Update return date only
        $rental_id = $_POST['rental_id'];
        $return_date = $_POST['return_date'];

        $calc_stmt = $conn->prepare("
        SELECT r.rental_date, c.price 
        FROM rentals r 
        JOIN cars c ON r.car_id = c.car_id 
        WHERE r.rental_id = ?
    ");
        $calc_stmt->bind_param("i", $rental_id);
        $calc_stmt->execute();
        $calc_result = $calc_stmt->get_result();
        $rental_data = $calc_result->fetch_assoc();
        $calc_stmt->close();

        // Recalculate cost with new return date
        $days = (strtotime($return_date) - strtotime($rental_data['rental_date'])) / (60 * 60 * 24);
        $updated_cost = $days * $rental_data['price'];

        $stmt = $conn->prepare("UPDATE rentals SET return_date = ?, cost_calc = ? WHERE rental_id = ?");
        $stmt->bind_param("sii", $return_date, $updated_cost, $rental_id);

        if ($stmt->execute()) {
            $success_message = "Return date updated successfully! Updated cost: R" . number_format($updated_cost, 2);
        } else {
            $error_message = "Error updating return date: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle filter
$status_filter = $_GET['status'] ?? 'all';
$where_clause = "";

if ($status_filter === 'ongoing') {
    // Ongoing: return_date is in the future or NULL
    $where_clause = "WHERE (r.return_date IS NULL OR r.return_date > CURDATE())";
} elseif ($status_filter === 'returned') {
    // Returned: return_date is in the past
    $where_clause = "WHERE r.return_date IS NOT NULL AND r.return_date <= CURDATE()";
}

// Fetch rentals
$sql = "SELECT r.*, c.make, c.model, c.car_id, c.status as car_status, c.price as daily_rate,
               u.username, u.user_id,
               DATEDIFF(COALESCE(r.return_date, CURDATE()), r.rental_date) as rental_days
        FROM rentals r 
        JOIN cars c ON r.car_id = c.car_id 
        JOIN users u ON r.customer_id = u.user_id 
        $where_clause
        ORDER BY r.rental_date DESC";

$result = $conn->query($sql);

// Fetch available cars for dropdown
$available_cars = $conn->query("
    SELECT c.* 
    FROM cars c 
    LEFT JOIN rentals r ON c.car_id = r.car_id AND (r.return_date IS NULL OR r.return_date > CURDATE())
    WHERE r.rental_id IS NULL 
    ORDER BY c.make, c.model
");

// Fetch customers for dropdown
$customers = $conn->query("SELECT user_id, username FROM users WHERE role = 'user'");

require_once '../includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Rentals Management</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <h1>Rentals Management</h1>

        <?php if (isset($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <section class="rental-form">
            <h2>Add New Rental</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="car_id">Car:</label>
                    <select name="car_id" id="car_id" required>
                        <option value="">Select a Car</option>
                        <?php while ($car = $available_cars->fetch_assoc()): ?>
                            <option value="<?php echo $car['car_id']; ?>">
                                <?php echo htmlspecialchars($car['make'] . ' ' . $car['model'] . ' (' . $car['year'] . ')'); ?>
                                - R<?php echo number_format($car['price'], 2); ?>/day
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="customer_id">Customer:</label>
                    <select name="customer_id" id="customer_id" required>
                        <option value="">Select a Customer</option>
                        <?php while ($customer = $customers->fetch_assoc()): ?>
                            <option value="<?php echo $customer['user_id']; ?>">
                                <?php echo htmlspecialchars($customer['username']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="rental_date">Rental Date:</label>
                    <input type="date" name="rental_date" id="rental_date" value="<?php echo date('Y-m-d'); ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="return_date">Expected Return Date:</label>
                    <input type="date" name="return_date" id="return_date"
                        min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                        value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                    <small>Select the expected return date for this rental</small>
                </div>

                <button type="submit" name="add_rental" class="btn">Add Rental</button>
            </form>
        </section>

        <section class="rental-filter">
            <h2>Filter Rentals</h2>
            <div class="filter-buttons">
                <a href="?status=all" class="btn <?php echo $status_filter === 'all' ? 'active' : ''; ?>">All
                    Rentals</a>
                <a href="?status=ongoing"
                    class="btn <?php echo $status_filter === 'ongoing' ? 'active' : ''; ?>">Ongoing</a>
                <a href="?status=returned"
                    class="btn <?php echo $status_filter === 'returned' ? 'active' : ''; ?>">Returned</a>
            </div>
        </section>

        <section class="rentals-list">
            <h2>
                <?php
                echo match ($status_filter) {
                    'ongoing' => 'Ongoing Rentals',
                    'returned' => 'Returned Rentals',
                    default => 'All Rentals'
                };
                ?>
            </h2>

            <?php if ($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Car</th>
                            <th>Customer</th>
                            <th>Rental Date</th>
                            <th>Return Date</th>
                            <th>Daily Rate</th>
                            <th>Days</th>
                            <th>Total Cost</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($rental = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($rental['make'] . ' ' . $rental['model']); ?></td>
                                <td><?php echo htmlspecialchars($rental['username']); ?></td>
                                <td><?php echo $rental['rental_date']; ?></td>
                                <td>
                                    <?php echo $rental['return_date'] ?? 'Not Set'; ?>
                                    <?php if ($rental['return_date'] === null): ?>
                                        <br>
                                        <form method="POST" style="display: inline; margin-top: 5px;">
                                            <input type="hidden" name="rental_id" value="<?php echo $rental['rental_id']; ?>">
                                            <input type="date" name="return_date" value=""
                                                min="<?php echo $rental['rental_date']; ?>" style="font-size: 12px; padding: 2px;">
                                            <button type="submit" name="update_return_date" class="btn-small">Update</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td>R<?php echo number_format($rental['daily_rate'], 2); ?></td>
                                <td><?php echo $rental['rental_days']; ?> days</td>
                                <td><strong>R<?php echo number_format($rental['cost_calc'], 2); ?></strong></td>
                                <td>
                                    <?php
                                    $is_ongoing = ($rental['return_date'] === null || strtotime($rental['return_date']) > time());
                                    if ($is_ongoing): ?>
                                        <span class="status-ongoing">Ongoing</span>
                                    <?php else: ?>
                                        <span class="status-returned">Returned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($is_ongoing): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="rental_id" value="<?php echo $rental['rental_id']; ?>">
                                            <input type="hidden" name="car_id" value="<?php echo $rental['car_id']; ?>">
                                            <button type="submit" name="mark_returned" class="btn-return">Mark Returned</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="completed">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No rental records found.</p>
            <?php endif; ?>
        </section>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>

</html>