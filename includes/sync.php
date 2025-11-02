<?php
// Function to sync car status with rentals
function syncCarStatus($conn, $car_id)
{
    // Check if car has active rentals (return_date is NULL or in future)
    $check_rental = $conn->query("
        SELECT * FROM rentals 
        WHERE car_id = $car_id 
        AND (return_date IS NULL OR return_date > CURDATE())
    ");

    if ($check_rental->num_rows > 0) {
        // Car is rented
        $conn->query("UPDATE cars SET status = 'Rented' WHERE car_id = $car_id");
    } else {
        // Car is available
        $conn->query("UPDATE cars SET status = 'Available' WHERE car_id = $car_id");
    }
}

// Function to sync all cars status
function syncAllCarStatus($conn)
{
    $cars = $conn->query("SELECT car_id FROM cars");

    while ($car = $cars->fetch_assoc()) {
        syncCarStatus($conn, $car['car_id']);
    }
}
?>