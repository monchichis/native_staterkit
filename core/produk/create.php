<?php
include('../../connection/connection.php');

requirePermission($conn, 'produk', 'create', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../produk.php');
    exit();
}

verifyCsrf(false, '../../produk.php', $conn);

    $errors = [];
    if (!isset($_POST['id_jenis']) || trim((string)$_POST['id_jenis']) === '') {
        $errors[] = "Id jenis is required.";
    }
    if (!isset($_POST['nama_produk']) || trim((string)$_POST['nama_produk']) === '') {
        $errors[] = "Nama produk is required.";
    }
    if (!isset($_POST['harga_beli']) || trim((string)$_POST['harga_beli']) === '') {
        $errors[] = "Harga beli is required.";
    }
    if (isset($_POST['harga_beli'])) {
        $_POST['harga_beli'] = preg_replace('/[^0-9]/', '', (string)$_POST['harga_beli']);
    }
    if (!empty($_POST['harga_beli']) && !is_numeric($_POST['harga_beli'])) {
        $errors[] = "Harga beli must be a valid Rupiah amount.";
    }
    if (!isset($_POST['harga_jual']) || trim((string)$_POST['harga_jual']) === '') {
        $errors[] = "Harga jual is required.";
    }
    if (isset($_POST['harga_jual'])) {
        $_POST['harga_jual'] = preg_replace('/[^0-9]/', '', (string)$_POST['harga_jual']);
    }
    if (!empty($_POST['harga_jual']) && !is_numeric($_POST['harga_jual'])) {
        $errors[] = "Harga jual must be a valid Rupiah amount.";
    }
    if (isset($_POST['stok']) && $_POST['stok'] !== '' && !is_numeric($_POST['stok'])) {
        $errors[] = "Stok must be a number.";
    }
    if (!empty($errors)) {
        $_SESSION['notification'] = implode(' | ', $errors);
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../produk.php');
        exit();
    }

    $id_jenis = $_POST['id_jenis'] ?? '';
    $nama_produk = $_POST['nama_produk'] ?? '';
    $harga_beli = $_POST['harga_beli'] ?? '';
    $harga_jual = $_POST['harga_jual'] ?? '';
    $stok = $_POST['stok'] ?? '';

    $query = "INSERT INTO `tbl_produk` (`id_jenis`, `nama_produk`, `harga_beli`, `harga_jual`, `stok`) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('sssss', $id_jenis, $nama_produk, $harga_beli, $harga_jual, $stok);

    if ($stmt->execute()) {
        $_SESSION['notification'] = 'Data added successfully.';
        $_SESSION['notification_type'] = 'success';
    } else {
        $_SESSION['notification'] = 'Error saving data.';
        $_SESSION['notification_type'] = 'error';
    }
    $stmt->close();
    header('Location: ../../produk.php');
exit();
