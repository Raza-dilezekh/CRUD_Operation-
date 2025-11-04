<?php
require 'db.php'; 
header('Content-Type: application/json; charset=UTF-8'); // Response JSON batata hai

// action GET ya POST ke liye agar nahi mila to empty string
$action = $_GET['action'] ?? $_POST['action'] ?? '';
// Helper function JSON mein response bhejne aur script stop karne ke liye
function jdie($ok, $dataOrErr = null){
  // agar $ok true ho to {ok:true, data:...} warna {ok:false, error:...}
  echo json_encode($ok ? ['ok'=>true,'data'=>$dataOrErr] : ['ok'=>false,'error'=>$dataOrErr], JSON_UNESCAPED_UNICODE);
  exit;
}

/*
  uploadcustomerimage
 
*/
function upload_customer_image(): ?string {
  // agar image nahi mili ya error hua to null 
  if (empty($_FILES['image']) || $_FILES['image']['error'] !== 0) return null;

  $allowed = ['jpg','jpeg','png','gif','webp'];
  $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, $allowed, true)) {
    jdie(false, 'Only JPG, JPEG, PNG, GIF, WEBP allowed.'); //bss yahi wale format dalne hai
  }

  $dir = __DIR__ . '/uploads/customers/';
  if (!is_dir($dir)) mkdir($dir, 0777, true); // directory create kare agar nahi hai

  // original filename se base nikal kr unsafe char replace 
  $base = pathinfo($_FILES['image']['name'], PATHINFO_FILENAME);
  $safe = preg_replace('/[^a-zA-Z0-9_-]/', '_', $base);
  $final = time() . '_' . $safe . '.' . $ext; // unique filename
  $abs   = $dir . $final;

  if (!move_uploaded_file($_FILES['image']['tmp_name'], $abs)) {
    jdie(false, 'Image upload failed.'); // agar move fail hua to error
  }
  return 'uploads/customers/' . $final; // relative path return hoga
}

/* 
   ACTION show  -> ek customer fetch karta id se
 */
if ($action === 'show') {
  $id = (int)($_GET['id'] ?? 0);
  if ($id <= 0) jdie(false, 'Invalid id');
  $stmt = $mysqli->prepare("SELECT * FROM customers WHERE id = ?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if (!$res) jdie(false, 'Not found');
  jdie(true, $res);
}

/* 
   ACTION add OR update
 POST fields padhta hai
 required fields check karta hai
 add: image optional, insert karta hai
 update: agar nayi image upload hui to purani delete karke update kare, warna bina image path badle update kare
 */
if ($action === 'add' || $action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  $customer_name = trim($_POST['customer_name'] ?? '');
  $company_name  = trim($_POST['company_name'] ?? '');
  $address       = trim($_POST['address'] ?? '');
  $gst_number    = trim($_POST['gst_number'] ?? '');
  $mobile        = trim($_POST['mobile'] ?? '');
  $description   = trim($_POST['description'] ?? '');
  $note          = trim($_POST['note'] ?? '');

  // basic required fields validation
  if ($customer_name === '' || $company_name === '' || $address === '' || $mobile === '') {
    jdie(false, 'Please fill all required fields.');
  }

  if ($action === 'add') {
    $image_path = upload_customer_image(); // image optional ho sakta
    $stmt = $mysqli->prepare("INSERT INTO customers (customer_name, company_name, address, gst_number, mobile, description, note, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('ssssssss', $customer_name, $company_name, $address, $gst_number, $mobile, $description, $note, $image_path);
    $ok = $stmt->execute();
    $err = $stmt->error;
    $newId = $mysqli->insert_id;
    $stmt->close();
    $ok ? jdie(true, ['id' => $newId]) : jdie(false, $err ?: 'Insert failed');
  } else { // update
    if ($id <= 0) jdie(false, 'Invalid id');

    $new_path = upload_customer_image(); // nayi image agar upload hui to path warna null

    if ($new_path) {
      // purani image path nikaal ke file delete 
      $old = $mysqli->prepare("SELECT image_path FROM customers WHERE id=?");
      $old->bind_param('i', $id);
      $old->execute();
      $res = $old->get_result()->fetch_assoc();
      $old->close();
      if (!empty($res['image_path'])) {
        $oldAbs = __DIR__ . '/' . $res['image_path'];
        if (is_file($oldAbs)) @unlink($oldAbs); // try delete (silence errors with @)
      }

      // image_path ko nayi value set karke update karo
      $stmt = $mysqli->prepare("UPDATE customers SET customer_name=?, company_name=?, address=?, gst_number=?, mobile=?, description=?, note=?, image_path=? WHERE id=?");
      $stmt->bind_param('ssssssssi', $customer_name, $company_name, $address, $gst_number, $mobile, $description, $note, $new_path, $id);
    } else {
      // agar image change nahi hui to image_path column ko touch mat karo
      $stmt = $mysqli->prepare("UPDATE customers SET customer_name=?, company_name=?, address=?, gst_number=?, mobile=?, description=?, note=? WHERE id=?");
      $stmt->bind_param('sssssssi', $customer_name, $company_name, $address, $gst_number, $mobile, $description, $note, $id);
    }

    $ok = $stmt->execute();
    $err = $stmt->error;
    $stmt->close();
    $ok ? jdie(true, ['id' => $id]) : jdie(false, $err ?: 'Update failed');
  }
}

/*
   ACTION: delete -> customer row delete karta hai aur agar image ho to file system se remove karta hai
*/
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) jdie(false, 'Invalid id');

  // pehle image path liya aur file delete
  $q = $mysqli->prepare("SELECT image_path FROM customers WHERE id=?");
  $q->bind_param('i', $id);
  $q->execute();
  $res = $q->get_result()->fetch_assoc();
  $q->close();
  if (!empty($res['image_path'])) {
    $abs = __DIR__ . '/' . $res['image_path'];
    if (is_file($abs)) @unlink($abs);
  }

  // fir DB se row delete 
  $stmt = $mysqli->prepare("DELETE FROM customers WHERE id = ?");
  $stmt->bind_param('i', $id);
  $ok = $stmt->execute();
  $err = $stmt->error;
  $stmt->close();
  $ok ? jdie(true, ['id' => $id]) : jdie(false, $err ?: 'Delete failed');
}

jdie(false, 'Unknown action'); // agar action match nahi hua to
