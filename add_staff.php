<?php
include('kb.php'); 

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Agar form POST method se submit hua hai to code chalega
    $name = trim($_POST['name'] ?? ''); // Staff ka naam trim karke le rahe hain
    $designation = trim($_POST['designation'] ?? ''); // Staff ka designation trim karke le rahe hain
    $countries = $_POST['country'] ?? []; // Country select kiya gaya ya nahi check kar rahe hain
    $citiesIn = $_POST['city'] ?? []; // City data le rahe hain

    if ($name === '' || $designation === '') die("Error: Please enter staff name and designation."); // Agar naam ya designation blank ho to error
    if (empty($countries)) die("Error: Please select a country."); // Agar country select nahi ki gayi to error

    $country = is_array($countries) ? trim($countries[0]) : trim($countries); // Agar country array hai to first value le lo
    if ($country === '') die("Error: Invalid country selection."); // Agar country invalid hai to error

    if (!is_array($citiesIn)) $citiesIn = [$citiesIn]; // City ko array me convert kar rahe hain agar single value ho
    $cities = array_values(array_unique(array_filter(array_map('trim', $citiesIn), fn($c) => $c !== ''))); // Duplicate aur blank city remove kar rahe hain
    if (count($cities) === 0 || count($cities) > 2) die("Error: Select 1 or 2 cities for staff."); // 1 ya 2 city hi select honi chahiye

    // Branch find kar rahe hain jisme selected cities match ho
    $conds = [];
    $params = [$country];
    $types = 's';
    foreach ($cities as $c) {
        $conds[] = "city LIKE CONCAT('%', ?, '%')"; // City name ke hisaab se LIKE query bana rahe hain
        $params[] = $c;
        $types .= 's';
    }

    // Branch lookup query
    $sql = "SELECT id, city FROM branch
            WHERE country = ? ".(count($conds) ? " AND ".implode(' AND ', $conds) : '')."
            ORDER BY (city LIKE '%,%') DESC, LENGTH(city) DESC, id DESC
            LIMIT 1";

    $stmt = $connection->prepare($sql); // Query prepare kar rahe hain
    if (!$stmt) die('Prepare failed (branch lookup): ' . $connection->error); // Agar prepare fail ho jaye to error
    $stmt->bind_param($types, ...$params); // Parameters bind kar rahe hain
    $stmt->execute(); // Query execute kar rahe hain
    $res = $stmt->get_result(); // Result fetch kar rahe hain
    $branch = $res->fetch_assoc(); // Branch ka ek record le rahe hain
    $stmt->close(); // Statement close kar rahe hain

    if (!$branch) die("Error: No matching branch found for the selected country and cities."); // Agar koi branch match nahi hui to error

    $branch_id = (int)$branch['id']; // Branch ID integer me convert kar rahe hain

    // Staff image upload (optional)
    $relative_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) { // Agar image upload hui hai to
        $dir = __DIR__ . "/uploads/"; // Uploads folder ka path set kar rahe hain
        if (!is_dir($dir)) mkdir($dir, 0777, true); // Agar folder nahi hai to bana rahe hain
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION)); // File extension nikal rahe hain
        $allowed = ['jpg','jpeg','png','gif','webp']; // Allowed extensions define kiye hain
        if (!in_array($ext, $allowed, true)) die("Error: Only JPG, JPEG, PNG, GIF, WEBP allowed."); // Invalid file type par error
        $safe = preg_replace("/[^a-zA-Z0-9_-]/", "_", pathinfo($_FILES['image']['name'], PATHINFO_FILENAME)); // Filename clean kar rahe hain
        $final = time() . "_" . $safe . "." . $ext; // Final unique file name bana rahe hain
        $target = $dir . $final; // Final path create kar rahe hain
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) die("Error: Could not upload image."); // File move karte waqt error aaye to
        $relative_path = "uploads/" . $final; // Relative path save kar rahe hain
    }

    // Staff data ko database me insert kar rahe hain
    $name_s = mysqli_real_escape_string($connection, $name); // SQL injection se bachne ke liye escape kar rahe hain
    $des_s  = mysqli_real_escape_string($connection, $designation);
    $query = "INSERT INTO staff (name, designation, branch_id, country, city, image_path)
              VALUES ('$name_s', '$des_s', $branch_id, '".mysqli_real_escape_string($connection, $country)."', '".mysqli_real_escape_string($connection, $cities[0])."', ".($relative_path ? "'".mysqli_real_escape_string($connection, $relative_path)."'" : "NULL").")";
    
    if (mysqli_query($connection, $query)) { // Agar insert successful hai
        echo "<script>alert('Staff added successfully!');window.location='index.php';</script>"; // Success message aur redirect
    } else {
        die('Error inserting staff: ' . mysqli_error($connection)); // Insert fail hone par error
    }
}
?>
