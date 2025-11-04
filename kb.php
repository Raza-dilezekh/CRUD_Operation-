<?php
// kb.php - database connection for branches/staff
$host = 'localhost';
$user = 'root';
$pass = ''; // change if your MySQL root has a password
$db   = 'myproject_db';

$connection = mysqli_connect($host, $user, $pass, $db);
if (!$connection) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>