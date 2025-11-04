<?php
// delete.php
include('kb.php');

$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$type || !$id) {
    header("Location: index.php");
    exit;
}

if ($type === 'branch') {
    mysqli_query($connection, "UPDATE staff SET branch_id = NULL WHERE branch_id = $id");
    mysqli_query($connection, "DELETE FROM branch WHERE id = $id");
    header("Location: index.php?branch=deleted");
    exit;
}

if ($type === 'staff') {
    $r = mysqli_query($connection, "SELECT image_path FROM staff WHERE id = $id LIMIT 1");
    if ($row = mysqli_fetch_assoc($r)) {
    if (!empty($row['image_path'])) {
    $path = __DIR__ . '/' . $row['image_path'];
    if (file_exists($path)) @unlink($path);
    }
    }
    mysqli_query($connection, "DELETE FROM staff WHERE id = $id");
    header("Location: index.php?staff=deleted");
    exit;
}

header("Location: index.php");
exit;
?>