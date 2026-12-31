<?php
include('../../connection/connection.php');

requirePermission($conn, 'produk', 'delete', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['notification'] = 'Invalid request method.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../produk.php');
    exit();
}

verifyCsrf(false, '../../produk.php', $conn);

$id = $_POST['id'] ?? '';
if ($id === '') {
    header('Location: ../../produk.php');
    exit();
}

$stmt = $conn->prepare("DELETE FROM `tbl_produk` WHERE `id` = ?");
$stmt->bind_param('s', $id);
if ($stmt->execute()) {
    $_SESSION['notification'] = 'Data deleted successfully.';
    $_SESSION['notification_type'] = 'success';
} else {
    $_SESSION['notification'] = 'Error deleting data.';
    $_SESSION['notification_type'] = 'error';
}
$stmt->close();
header('Location: ../../produk.php');
exit();
