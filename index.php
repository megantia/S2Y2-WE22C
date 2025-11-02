<?php

include_once './includes/db.php';
session_start();


// Fetch cars to display in carousel
$featured_cars = $conn->query("
    SELECT c.*,
           CASE 
               WHEN r.rental_id IS NOT NULL AND (r.return_date IS NULL OR r.return_date > CURDATE()) THEN 'Rented'
               ELSE 'Available'
           END as rental_status
    FROM cars c 
    LEFT JOIN rentals r ON c.car_id = r.car_id AND (r.return_date IS NULL OR r.return_date > CURDATE())
    WHERE r.rental_id IS NULL 
    ORDER BY c.car_id 
    LIMIT 5
");
require_once './includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Page</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>

    <?php include './includes/header.php'; ?>

    <main class="home">
        <h1>SpeedyWheels Car Rentals</h1>
        <div>
            <h2>Welcome to SpeedyWheels Car Rentals</h2>
            <p>Our online rental system makes it easy to find and book the perfect vehicle for your needs. Browse
                available cars, manage your rentals, and enjoy competitive rates.</p>
            <p>Experience the personal touch of a family-owned business with the efficiency of modern technology.</p>
        </div>
        <div>
            <h2>Featured Cars</h2>
            <?php if ($featured_cars->num_rows > 0): ?>
                <div class="carousel" id="featuredCarousel">
                    <div class="carousel-inner" id="carouselInner">
                        <?php $car_count = 0; ?>
                        <?php while ($car = $featured_cars->fetch_assoc()): ?>
                            <div class="carousel-item" data-index="<?php echo $car_count; ?>">
                                <?php if (!empty($car['image_path'])): ?>
                                    <img src="<?php echo $car['image_path']; ?>"
                                        alt="<?php echo htmlspecialchars($car['make'] . ' ' . $car['model']); ?>">
                                <?php else: ?>
                                    <div class="no-image">
                                        <span>No Image Available</span>
                                    </div>
                                <?php endif; ?>

                                <div class="carousel-caption">
                                    <h3><?php echo htmlspecialchars($car['make'] . ' ' . $car['model']); ?></h3>
                                    <p>Year: <?php echo $car['year']; ?> | Status: <?php echo $car['rental_status']; ?></p>
                                    <p class="price">R<?php echo number_format($car['price'], 2); ?>/day</p>
                                </div>
                            </div>
                            <?php $car_count++; ?>
                        <?php endwhile; ?>
                    </div>

                    <div class="carousel-controls">
                        <button class="carousel-btn prev-btn" onclick="prevSlide()">❮</button>
                        <button class="carousel-btn next-btn" onclick="nextSlide()">❯</button>
                    </div>

                    <div class="carousel-dots" id="carouselDots">
                        <?php for ($i = 0; $i < $car_count; $i++): ?>
                            <span class="dot <?php echo $i === 0 ? 'active' : ''; ?>"
                                onclick="goToSlide(<?php echo $i; ?>)"></span>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="rental-action">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="./pages/rentals.php" class="btn">Rent Now</a>
                    <?php else: ?>
                        <a href="./pages/login.php" class="btn">Login to Rent</a>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <p>No featured cars available at the moment.</p>
            <?php endif; ?>
        </div>
        <div>
            <h2>Promotions</h2>
            <p>Get 10% discount by registering this week!</p>
        </div>
        <?php include './pages/summary_stats.php'; ?>
        <div class="homeSummaries">
            <div class="card">
                <h3>Total Cars</h3>
                <p><?php echo $total_cars; ?></p>
            </div>
            <div class="card">
                <h3>Available Cars</h3>
                <p><?php echo $available_cars; ?></p>
            </div>
            <div class="card">
                <h3>Rented Cars</h3>
                <p><?php echo $rented_cars; ?></p>
            </div>
            <div class="card">
                <h3>Total Customers</h3>
                <p><?php echo $total_customers; ?></p>
            </div>
        </div>
    </main>

    <?php include './includes/footer.php'; ?>
    <script src="<?php echo $js_path; ?>carousel.js"></script>

</body>

</html>