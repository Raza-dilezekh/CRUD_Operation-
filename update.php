<?php
include('kb.php'); 

// URL se type aur id get karte hain (branch ya staff update ke liye)
$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
// agar type ya id missing hai to index.php par redirect 
if (!$type || !$id) {
  header("Location: index.php");
  exit;
}
// agar form POST method se submit hua hai to update process start 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //Branch update section
    if ($type === 'branch') {
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');

    // agar city ya country empty hai to error show karo
    if ($city === '' || $country === '') die("City & Country required.");

    // SQL injection se bachne ke liye values escape k
    $city_s = mysqli_real_escape_string($connection, $city);
    $country_s = mysqli_real_escape_string($connection, $country);

    // branch table mein update query
    $q = "UPDATE branch SET city='$city_s', country='$country_s' WHERE id = $id";

    // agar query chal gayi to redirect karo warna error show karo
    if (mysqli_query($connection, $q)) header("Location: index.php?branch=updated");
    else die("Error: " . mysqli_error($connection));
    exit;
    }

    //Staff update section
    if ($type === 'staff') {
    $name = trim($_POST['name'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    // branch_id optional hai, agar diya gaya to integer mein convert karte hain
    $branch_id = isset($_POST['branch_id']) && $_POST['branch_id'] !== '' ? intval($_POST['branch_id']) : "NULL";

    // agar name ya designation empty hai to error dikhao
    if ($name === '' || $designation === '') die("Name & Designation required.");

    // Optional image upload section
    $image_sql = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_dir_abs = __DIR__ . "/uploads/"; // uploads folder ka path
        // agar folder exist nahi karta to create karte hain
        if (!file_exists($upload_dir_abs)) mkdir($upload_dir_abs, 0777, true);

        $file_name = $_FILES['image']['name'];
        $file_tmp  = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];

        // sirf allowed image formats accept karte hain
        if (!in_array($ext, $allowed)) die("Only images allowed.");

        // file name ko safe banate hain (special chars replace karte hain)
        $safe = preg_replace("/[^a-zA-Z0-9_-]/", "_", pathinfo($file_name, PATHINFO_FILENAME));
        $final = time() . "_" . $safe . "." . $ext;
        $target = $upload_dir_abs . $final;

        // image ko uploads folder mein move karte hain
        if (!move_uploaded_file($file_tmp, $target)) die("Failed to move file.");

        $relative = "uploads/" . $final;
        // SQL query ke liye image path ka part bana rahe hain
        $image_sql = ", image_path = '" . mysqli_real_escape_string($connection, $relative) . "'";
        }

    // name aur designation ko escape karte hain
    $name_s = mysqli_real_escape_string($connection, $name);
    $des_s  = mysqli_real_escape_string($connection, $designation);
    $branch_sql_part = ($branch_id === "NULL") ? "NULL" : intval($branch_id);

    // staff table mein update query banate hain (image optional hai)
    $q = "UPDATE staff SET name='$name_s', designation='$des_s', branch_id = $branch_sql_part $image_sql WHERE id = $id";

    // query execute karte hain aur redirect ya error show karte hain
    if (mysqli_query($connection, $q)) header("Location: index.php?staff=updated");
    else die("Error: " . mysqli_error($connection));
    exit;
    }
}

// Agar POST nahi hai to edit form show karna hai
include('header.php');

// Branch ke liye edit form
if ($type === 'branch') {
    $r = mysqli_query($connection, "SELECT * FROM branch WHERE id = $id LIMIT 1");
    $row = mysqli_fetch_assoc($r);
    if (!$row) die("Branch not found.");
    ?>
    <h3>Edit Branch</h3>
    <form method="POST">
      <div class="mb-3">
        <label>City</label>
        <!-- branch city input -->
        <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($row['city']); ?>" required>
      </div>
      <div class="mb-3">
        <label>Country</label>
        <!-- branch country input -->
        <input type="text" name="country" class="form-control" value="<?php echo htmlspecialchars($row['country']); ?>" required>
      </div>
      <button class="btn btn-primary" type="submit">Update Branch</button>
      <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
    <?php
}

// Staff ke liye edit form
elseif ($type === 'staff') {
    $r = mysqli_query($connection, "SELECT * FROM staff WHERE id = $id LIMIT 1");
    $row = mysqli_fetch_assoc($r);
    if (!$row) die("Staff not found.");

    // sab branches fetch karte hain taaki dropdown ban sake
    $branches = mysqli_query($connection, "SELECT * FROM branch ORDER BY country, city");
    ?>
    <h3>Edit Staff</h3>
    <form method="POST" enctype="multipart/form-data">
      <div class="mb-3">
        <label>Name</label>
        <!-- staff name input -->
        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($row['name']); ?>" required>
      </div>
      <div class="mb-3">
        <label>Designation</label>
        <!-- staff designation input -->
        <input type="text" name="designation" class="form-control" value="<?php echo htmlspecialchars($row['designation']); ?>" required>
      </div>
      <div class="mb-3">
        <label>Branch</label>
        <!-- branch select dropdown -->
        <select name="branch_id" class="form-control">
          <option value="">-- Select Branch (optional) --</option>
          <?php 
          // har branch ke liye option generate karte hain
          while ($b = mysqli_fetch_assoc($branches)) {
             $sel = ($row['branch_id'] == $b['id']) ? "selected" : "";
             echo "<option value='{$b['id']}' {$sel}>".htmlspecialchars($b['city'])." - ".htmlspecialchars($b['country'])."</option>";
          } 
          ?>
        </select>
      </div>
      <div class="mb-3">
        <label>Replace Image (optional)</label>
        <!-- staff image replace karne ka option -->
        <input type="file" name="image" class="form-control" accept="image/*">
        <?php if (!empty($row['image_path'])): ?>
          <!-- current image preview -->
          <div class="mt-2">Current: 
            <img src="<?php echo htmlspecialchars($row['image_path']); ?>" width="80" height="80" style="object-fit:cover;border-radius:6px;">
          </div>
        <?php endif; ?>
      </div>
      <button class="btn btn-primary" type="submit">Update Staff</button>
      <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
    <?php
}

// footer include kar rahe hain
include('footer.php');
?>
