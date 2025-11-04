<?php

require 'db.php';
$id = (int)($_GET['id'] ?? 0);

// Customer details select karne ke liye prepared statement bana rahe hain
$stmt = $mysqli->prepare("SELECT id, customer_name, company_name, address, gst_number, mobile, description, note, created_at, image_path FROM customers WHERE id = ?");

// ID ko prepared statement mein bind karte hain (SQL Injection se bachne ke liye)
$stmt->bind_param('i', $id);

// Query execute karte hain
$stmt->execute();

// Result fetch karte hain aur associative array ke form mein store karte hain
$customer = $stmt->get_result()->fetch_assoc();

// Statement close karte hain
$stmt->close();

// Agar customer nahi milta to 404 error code ke sath message show karte hain
if (!$customer) { 
    http_response_code(404); 
    echo "Customer not found"; 
    exit; 
}

// HTML output ke liye ek helper function bana rahe hain jo data ko escape kare (XSS se protection)
function e($s){ 
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Customer Details</title>

<!-- Bootstrap CSS include kar rahe hain for styling -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
  /* Basic styling ke liye custom CSS */
  body { background:#efefef; } /* page ka background light grey */
  .page { max-width: 900px; margin: 24px auto; } /* page ko center aur width limit */
  .card-header { background:#e9e4e3; } /* card header ka background color */
  .title { font-weight:800; font-size:22px; text-align:center; padding:10px 0; } /* title ke liye bold aur center style */
  .tbl td, .tbl th { border:1px solid #333; padding:10px; } /* table ke cells ke liye border aur padding */
  .tbl { width:100%; border-collapse:collapse; } /* table border collapse */
  .photo { text-align:center; padding:14px; } /* image area center aligned */
  .photo img { width:180px; height:180px; object-fit:cover; border-radius:10px; border:1px solid #ddd; } /* image styling */
</style>
</head>
<body>
<div class="page">
  <div class="card">
    <!-- Page ka heading area -->
    <div class="card-header"><div class="title">CUSTOMER DETAILS</div></div>
    <div class="card-body">
      
      <!-- Agar customer image path available hai to photo show karo -->
      <?php if (!empty($customer['image_path'])): ?>
        <div class="photo">
          <img src="<?= e($customer['image_path']) ?>" alt="<?= e($customer['customer_name']) ?>">
        </div>
      <?php endif; ?>

      <!-- Customer details table -->
      <table class="tbl">
        <tr><th>Customer Name</th><td><?= e($customer['customer_name']) ?></td></tr>
        <tr><th>Company Name</th><td><?= e($customer['company_name']) ?></td></tr>
        <tr><th>Address</th><td><?= e($customer['address']) ?></td></tr>
        <tr><th>GST Number</th><td><?= e($customer['gst_number']) ?: '-' ?></td></tr>
        <tr><th>Mobile Number</th><td><?= e($customer['mobile']) ?></td></tr>
        <tr><th>Description</th><td><?= nl2br(e($customer['description'])) ?: '-' ?></td></tr>
        <tr><th>Note</th><td><?= nl2br(e($customer['note'])) ?: '-' ?></td></tr>
        <tr><th>Created On</th><td><?= e($customer['created_at']) ?></td></tr>
      </table>
    </div>
  </div>
</div>
</body>
</html>
