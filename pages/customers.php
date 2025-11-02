<?php
// Restrict access to Admins only
require_once '../includes/auth_check.php';
include_once '../includes/db.php';

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_customer'])) {
        // Add new customer
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = 'user'; // Customers are always 'user' role

        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error_message = "Email already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $password, $role);

            if ($stmt->execute()) {
                $success_message = "Customer added successfully!";
            } else {
                $error_message = "Error adding customer: " . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }

    if (isset($_POST['update_customer'])) {
        // Update existing customer
        $user_id = $_POST['user_id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);

        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $check_stmt->bind_param("si", $email, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error_message = "Email already exists!";
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $name, $email, $user_id);

            if ($stmt->execute()) {
                $success_message = "Customer updated successfully!";
            } else {
                $error_message = "Error updating customer: " . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }

    if (isset($_POST['delete_customer'])) {
        // Delete customer
        $user_id = $_POST['user_id'];

        // First check if customer has active rentals
        $check_rental = $conn->query("SELECT * FROM rentals WHERE customer_id = $user_id AND (return_date IS NULL OR return_date > CURDATE())");
        if ($check_rental->num_rows > 0) {
            $error_message = "Cannot delete customer with active rentals!";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role = 'user'");
            $stmt->bind_param("i", $user_id);

            if ($stmt->execute()) {
                $success_message = "Customer deleted successfully!";
            } else {
                $error_message = "Error deleting customer: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Handle search for customers
$search_term = '';
$where_clause = "WHERE role = 'user'"; 

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    $search_param = "%$search_term%";
    $where_clause = "WHERE role = 'user' AND (username LIKE ? OR email LIKE ?)";
}

// Fetch customers
if ($where_clause === "WHERE role = 'user'") {
    $sql = "SELECT user_id, username, email FROM users $where_clause ORDER BY username";
    $stmt = $conn->prepare($sql);
} else {
    $sql = "SELECT user_id, username, email FROM users $where_clause ORDER BY username";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $search_param, $search_param);
}

$stmt->execute();
$customers_result = $stmt->get_result();

// Check if editing a specific customer
$edit_customer = null;
if (isset($_GET['edit'])) {
    $user_id = $_GET['edit'];
    $edit_result = $conn->query("SELECT * FROM users WHERE user_id = $user_id AND role = 'user'");
    if ($edit_result->num_rows > 0) {
        $edit_customer = $edit_result->fetch_assoc();
    }
}

require_once '../includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Customers</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <h1>Manage Customers</h1>

        <?php if ($success_message): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <section class="customer-form">
            <h2><?php echo $edit_customer ? 'Edit Customer' : 'Add New Customer'; ?></h2>
            <form method="POST">
                <?php if ($edit_customer): ?>
                    <input type="hidden" name="user_id" value="<?php echo $edit_customer['user_id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="name">Full Name:</label>
                    <input type="text" name="name" id="name"
                        value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['username']) : ''; ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" name="email" id="email"
                        value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['email']) : ''; ?>" required>
                </div>

                <?php if (!$edit_customer): ?>
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" name="password" id="password" required>
                    </div>
                <?php endif; ?>

                <div class="form-actions">
                    <?php if ($edit_customer): ?>
                        <button type="submit" name="update_customer" class="btn">Update Customer</button>
                        <a href="customers.php" class="btn-cancel">Cancel</a>
                    <?php else: ?>
                        <button type="submit" name="add_customer" class="btn">Add Customer</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="customer-search">
            <h2>Search Customers</h2>
            <form method="GET" class="search-form">
                <div class="form-group">
                    <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search_term); ?>"
                        placeholder="Search by name or email...">
                    <button type="submit" class="btn">Search</button>
                    <?php if ($search_term): ?>
                        <a href="customers.php" class="btn-cancel">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="customers-list">
            <h2>
                <?php if ($search_term): ?>
                    Search Results for "<?php echo htmlspecialchars($search_term); ?>"
                    (<?php echo $customers_result->num_rows; ?> found)
                <?php else: ?>
                    All Customers (<?php echo $customers_result->num_rows; ?>)
                <?php endif; ?>
            </h2>

            <?php if ($customers_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($customer = $customers_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $customer['user_id']; ?></td>
                                <td><?php echo htmlspecialchars($customer['username']); ?></td>
                                <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                <td class="actions">
                                    <a href="?edit=<?php echo $customer['user_id']; ?>" class="btn-edit">Edit</a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $customer['user_id']; ?>">
                                        <button type="submit" name="delete_customer" class="btn-delete"
                                            onclick="return confirm('Are you sure you want to delete this customer? This action cannot be undone.')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p><?php echo $search_term ? 'No customers found matching your search.' : 'No customers found in the database.'; ?>
                </p>
            <?php endif; ?>
        </section>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>

</html>