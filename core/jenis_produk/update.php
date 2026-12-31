<?php
include('../../connection/connection.php');

requirePermission($conn, 'jenis_produk', 'update', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../jenis_produk.php');
    exit();
}

verifyCsrf(false, '../../jenis_produk.php', $conn);

    $id = $_POST['id'] ?? '';
    if ($id === '') {
        $_SESSION['notification'] = 'Invalid record ID.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../jenis_produk.php');
        exit();
    }
    $errors = [];
    if (!isset($_POST['nama_jenis']) || trim((string)$_POST['nama_jenis']) === '') {
        $errors[] = "Nama jenis is required.";
    }
    if (!empty($errors)) {
        $_SESSION['notification'] = implode(' | ', $errors);
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../jenis_produk.php');
        exit();
    }

    $nama_jenis = $_POST['nama_jenis'] ?? '';

    $query = "UPDATE `jenis_produk` SET `nama_jenis` = ? WHERE `id` = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ss', $nama_jenis, $id);

    if ($stmt->execute()) {
        $_SESSION['notification'] = 'Data updated successfully.';
        $_SESSION['notification_type'] = 'success';
    } else {
        $_SESSION['notification'] = 'Error updating data.';
        $_SESSION['notification_type'] = 'error';
    }
    $stmt->close();
    header('Location: ../../jenis_produk.php');
exit();
