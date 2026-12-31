<?php
include('../../connection/connection.php');

requirePermission($conn, 'jenis_produk', 'delete', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['notification'] = 'Invalid request method.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../jenis_produk.php');
    exit();
}

verifyCsrf(false, '../../jenis_produk.php', $conn);

$id = $_POST['id'] ?? '';
if ($id === '') {
    header('Location: ../../jenis_produk.php');
    exit();
}

$stmt = $conn->prepare("DELETE FROM `jenis_produk` WHERE `id` = ?");
$stmt->bind_param('s', $id);
if ($stmt->execute()) {
    $_SESSION['notification'] = 'Data deleted successfully.';
    $_SESSION['notification_type'] = 'success';
} else {
    $_SESSION['notification'] = 'Error deleting data.';
    $_SESSION['notification_type'] = 'error';
}
$stmt->close();
header('Location: ../../jenis_produk.php');
exit();
