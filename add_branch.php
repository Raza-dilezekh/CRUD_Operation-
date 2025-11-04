<?php
include('kb.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $country = trim($_POST['country'] ?? '');

    $rawCities = $_POST['city'] ?? [];
    if (!is_array($rawCities)) $rawCities = [$rawCities];

    if ($country === '') die("Error: Please choose a country.");

    $cleanCities = array_values(array_unique(array_filter(array_map('trim', $rawCities), fn($c) => $c !== '')));
    if (count($cleanCities) === 0 || count($cleanCities) > 2) {
        die("Error: Please select 1 or 2 cities.");
    }
    $city_string = implode(', ', $cleanCities);

    $stmt = $connection->prepare("INSERT INTO branch (country, city) VALUES (?, ?)");
    if (!$stmt) die('Prepare failed: ' . $connection->error);
    $stmt->bind_param('ss', $country, $city_string);

    if ($stmt->execute()) {
        echo "<script>alert('Branch added successfully!'); window.location='index.php';</script>";
    } else {
        die('Error adding branch: ' . $stmt->error);
    }
    $stmt->close();
}
?>