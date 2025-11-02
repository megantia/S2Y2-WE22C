<?php
// Restrict access to Admins only
require_once '../includes/auth_check.php';
include_once '../includes/db.php';

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_car'])) {
        // Add new car
        $make = trim($_POST['make']);
        $model = trim($_POST['model']);
        $year = $_POST['year'];
        $price = $_POST['price'];

        // Handle image upload
        $image_path = null;
        if (isset($_FILES['car_image']) && $_FILES['car_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../images/cars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = pathinfo($_FILES['car_image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $filename;

            // Validate file type
            $allowed_types = ['jpg', 'jpeg', 'png'];
            if (in_array(strtolower($file_extension), $allowed_types)) {
                if (move_uploaded_file($_FILES['car_image']['tmp_name'], $target_path)) {
                    $image_path = 'images/cars/' . $filename;
                } else {
                    $error_message = "Error uploading image.";
                }
            } else {
                $error_message = "Invalid file type. Only JPG, JPEG, and PNG are allowed.";
            }
        }

        if (!$error_message) {
            $stmt = $conn->prepare("INSERT INTO cars (make, model, year, image_path, price) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisd", $make, $model, $year, $image_path, $price);

            if ($stmt->execute()) {
                $success_message = "Car added successfully!";
            } else {
                $error_message = "Error adding car: " . $conn->error;
            }
            $stmt->close();
        }
    }

    if (isset($_POST['update_car'])) {
        // Update existing car
        $car_id = $_POST['car_id'];
        $make = trim($_POST['make']);
        $model = trim($_POST['model']);
        $year = $_POST['year'];
        $price = $_POST['price'];

        // Handle image upload if new image provided
        $image_path = null;
        if (isset($_FILES['car_image']) && $_FILES['car_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../images/cars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = pathinfo($_FILES['car_image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $filename;

            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($file_extension), $allowed_types)) {
                if (move_uploaded_file($_FILES['car_image']['tmp_name'], $target_path)) {
                    $image_path = 'images/cars/' . $filename;
                }
            }
        }

        if ($image_path) {
            // Update with new image
            $stmt = $conn->prepare("UPDATE cars SET make = ?, model = ?, year = ?, image_path = ?, price = ? WHERE car_id = ?");
            $stmt->bind_param("ssissdi", $make, $model, $year, $image_path, $price, $car_id);
        } else {
            // Update without changing image
            $stmt = $conn->prepare("UPDATE cars SET make = ?, model = ?, year = ?, price = ? WHERE car_id = ?");
            $stmt->bind_param("ssidi", $make, $model, $year, $price, $car_id);
        }

        if ($stmt->execute()) {
            $success_message = "Car updated successfully!";
        } else {
            $error_message = "Error updating car: " . $conn->error;
        }
        $stmt->close();
    }

    if (isset($_POST['delete_car'])) {
        // Delete car
        $car_id = $_POST['car_id'];

        // First check if car has active rentals
        $check_rental = $conn->query("
        SELECT * FROM rentals 
        WHERE car_id = $car_id 
        AND (return_date IS NULL OR return_date > CURDATE())
    ");

        if ($check_rental->num_rows > 0) {
            $error_message = "Cannot delete car with active rentals!";
        } else {
            $stmt = $conn->prepare("DELETE FROM cars WHERE car_id = ?");
            $stmt->bind_param("i", $car_id);

            if ($stmt->execute()) {
                $success_message = "Car deleted successfully!";
            } else {
                $error_message = "Error deleting car: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Fetch all cars
$cars_result = $conn->query("
    SELECT c.*,
           CASE 
               WHEN r.rental_id IS NOT NULL AND (r.return_date IS NULL OR r.return_date > CURDATE()) THEN 'Rented'
               ELSE 'Available'
           END as rental_status
    FROM cars c 
    LEFT JOIN rentals r ON c.car_id = r.car_id AND (r.return_date IS NULL OR r.return_date > CURDATE())
    ORDER BY c.make, c.model
");

// Check if editing a specific car
$edit_car = null;
if (isset($_GET['edit'])) {
    $car_id = $_GET['edit'];
    $edit_result = $conn->query("SELECT * FROM cars WHERE car_id = $car_id");
    if ($edit_result->num_rows > 0) {
        $edit_car = $edit_result->fetch_assoc();
    }
}

require_once '../includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Cars</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <h1>Manage Cars</h1>

        <?php if ($success_message): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <section class="car-form">
            <h2><?php echo $edit_car ? 'Edit Car' : 'Add New Car'; ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <?php if ($edit_car): ?>
                    <input type="hidden" name="car_id" value="<?php echo $edit_car['car_id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="make">Make:</label>
                    <input type="text" name="make" id="make"
                        value="<?php echo $edit_car ? htmlspecialchars($edit_car['make']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label for="model">Model:</label>
                    <input type="text" name="model" id="model"
                        value="<?php echo $edit_car ? htmlspecialchars($edit_car['model']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label for="year">Year:</label>
                    <input type="number" name="year" id="year" min="1900" max="<?php echo date('Y') + 1; ?>"
                        value="<?php echo $edit_car ? $edit_car['year'] : date('Y'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="price">Daily Rental Price (R):</label>
                    <input type="number" name="price" id="price" min="1" max="10000" step="0.01"
                        value="<?php echo $edit_car ? $edit_car['price'] : '500'; ?>" required>
                    <small>Price per day in (R)Rands</small>
                </div>

                <div class="form-group">
                    <label for="car_image">Car Image:</label>
                    <input type="file" name="car_image" id="car_image" accept="image/*">
                    <?php if ($edit_car && $edit_car['image_path']): ?>
                        <div class="current-image">
                            <p>Current Image:</p>
                            <img src="../<?php echo $edit_car['image_path']; ?>" alt="Current car image"
                                style="max-width: 200px;">
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <?php if ($edit_car): ?>
                        <button type="submit" name="update_car" class="btn">Update Car</button>
                        <a href="add_vehicle.php" class="btn-cancel">Cancel</a>
                    <?php else: ?>
                        <button type="submit" name="add_car" class="btn">Add Car</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="cars-list">
            <h2>All Cars (<?php echo $cars_result->num_rows; ?>)</h2>

            <?php if ($cars_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Make</th>
                            <th>Model</th>
                            <th>Year</th>
                            <th>Price/Day</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($car = $cars_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if ($car['image_path']): ?>
                                        <img src="../<?php echo $car['image_path']; ?>"
                                            alt="<?php echo htmlspecialchars($car['make'] . ' ' . $car['model']); ?>"
                                            style="width: 80px; height: 60px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($car['make']); ?></td>
                                <td><?php echo htmlspecialchars($car['model']); ?></td>
                                <td><?php echo $car['year']; ?></td>
                                <td>R<?php echo number_format($car['price'], 2); ?></td>
                                <td>
                                    <span class="status-<?php echo strtolower($car['rental_status']); ?>">
                                        <?php echo $car['rental_status']; ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="?edit=<?php echo $car['car_id']; ?>" class="btn-edit">Edit</a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="car_id" value="<?php echo $car['car_id']; ?>">
                                        <button type="submit" name="delete_car" class="btn-delete"
                                            onclick="return confirm('Are you sure you want to delete this car?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No cars found in the database.</p>
            <?php endif; ?>
        </section>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>

</html>