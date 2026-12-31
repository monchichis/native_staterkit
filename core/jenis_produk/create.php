<?php
include('../../connection/connection.php');

requirePermission($conn, 'jenis_produk', 'create', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../jenis_produk.php');
    exit();
}

verifyCsrf(false, '../../jenis_produk.php', $conn);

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

    $query = "INSERT INTO `jenis_produk` (`nama_jenis`) VALUES (?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $nama_jenis);

    if ($stmt->execute()) {
        $_SESSION['notification'] = 'Data added successfully.';
        $_SESSION['notification_type'] = 'success';
    } else {
        $_SESSION['notification'] = 'Error saving data.';
        $_SESSION['notification_type'] = 'error';
    }
    $stmt->close();
    header('Location: ../../jenis_produk.php');
exit();
