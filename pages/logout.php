<?php
session_start();
session_unset();
session_destroy();
header("Location: /car_rental_system/index.php");
exit();
?>