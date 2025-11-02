<?php
// Amount of cars
$total_cars_sql = "SELECT COUNT(*) as count FROM cars";
// Amount of available cars
$available_cars_sql = "
    SELECT COUNT(*) as count 
    FROM cars c 
    LEFT JOIN rentals r ON c.car_id = r.car_id AND (r.return_date IS NULL OR r.return_date > CURDATE())
    WHERE r.rental_id IS NULL
";
// Amount of rented cars
$rented_cars_sql = "
    SELECT COUNT(DISTINCT car_id) as count 
    FROM rentals 
    WHERE return_date IS NULL OR return_date > CURDATE()
";
// Amount of customers
$total_customers_sql = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";

$total_cars = $conn->query($total_cars_sql)->fetch_assoc()['count'];
$available_cars = $conn->query($available_cars_sql)->fetch_assoc()['count'];
$rented_cars = $conn->query($rented_cars_sql)->fetch_assoc()['count'];
$total_customers = $conn->query($total_customers_sql)->fetch_assoc()['count'];
?>