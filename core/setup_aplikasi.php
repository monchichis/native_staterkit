<?php
include('../connection/connection.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit();
}

if (!($conn instanceof mysqli)) {
    $_SESSION['notification'] = 'Database connection invalid.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

// Block re-running setup once application is already installed
if (isAppInstalled($conn)) {
    $_SESSION['notification'] = 'Application is already installed.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

verifyCsrf(false, '../index.php', $conn);

$namaAplikasi = trim($_POST['nama_aplikasi'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$telp = trim($_POST['telp'] ?? '');
$namaDeveloper = trim($_POST['nama_developer'] ?? '');
$csrfEnabled = (isset($_POST['csrf_enabled']) && $_POST['csrf_enabled'] === '0') ? 0 : 1;

if ($namaAplikasi === '' || $telp === '' || $namaDeveloper === '') {
    $_SESSION['notification'] = 'Please fill in all required application fields.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

$uploadDir = __DIR__ . '/logo_aplikasi/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$logoFileName = 'default_logo.png';
if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $validation = validateUploadedFile($_FILES['logo'], ['jpg', 'jpeg', 'png'], 1 * 1024 * 1024, true);
    if (!$validation['valid']) {
        $_SESSION['notification'] = $validation['error'];
        $_SESSION['notification_type'] = 'error';
        header('Location: ../index.php');
        exit();
    }

    $logoFileName = $validation['safe_name'];
    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $logoFileName)) {
        $_SESSION['notification'] = 'Failed to save uploaded logo.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../index.php');
        exit();
    }
}

try {
    // Ensure csrf_enabled column exists for older SQL dumps
    $colCheck = @$conn->query("SHOW COLUMNS FROM `tbl_aplikasi` LIKE 'csrf_enabled'");
    if ($colCheck instanceof mysqli_result) {
        if ($colCheck->num_rows === 0) {
            @$conn->query("ALTER TABLE `tbl_aplikasi` ADD COLUMN `csrf_enabled` TINYINT(1) NOT NULL DEFAULT 1");
        }
        $colCheck->free();
    }

    $db->insert('tbl_aplikasi', [
        'nama_aplikasi' => $namaAplikasi,
        'alamat' => $alamat,
        'telp' => $telp,
        'nama_developer' => $namaDeveloper,
        'logo' => $logoFileName,
        'csrf_enabled' => $csrfEnabled,
    ]);

    syncCsrfConfigFile((bool)$csrfEnabled);
    isCsrfEnabled($conn, true);

    $_SESSION['notification'] = 'Application setup completed! CSRF Protection: ' . ($csrfEnabled ? 'ON' : 'OFF') . '.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    error_log('Setup error: ' . $e->getMessage());
    $_SESSION['notification'] = 'Failed to save application settings.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../index.php');
exit();
