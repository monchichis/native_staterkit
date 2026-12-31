<?php
include('../connection/connection.php');

header('Content-Type: application/json');

requireSuperAdmin('../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$enabled = (isset($_POST['enabled']) && $_POST['enabled'] === '1') ? 1 : 0;

try {
    // Ensure column exists if upgrading from an older schema
    $colCheck = $conn->query("SHOW COLUMNS FROM `tbl_aplikasi` LIKE 'csrf_enabled'");
    if ($colCheck instanceof mysqli_result) {
        if ($colCheck->num_rows === 0) {
            $conn->query("ALTER TABLE `tbl_aplikasi` ADD COLUMN `csrf_enabled` TINYINT(1) NOT NULL DEFAULT 1");
        }
        $colCheck->free();
    }

    $stmt = $conn->prepare("UPDATE `tbl_aplikasi` SET `csrf_enabled` = ?");
    $stmt->bind_param("i", $enabled);
    $stmt->execute();
    $stmt->close();

    syncCsrfConfigFile((bool)$enabled);
    isCsrfEnabled($conn, true);

    echo json_encode([
        'status' => 'success',
        'csrf_enabled' => (bool)$enabled,
        'csrf_token' => $enabled ? csrfToken() : '',
        'message' => 'CSRF Protection turned ' . ($enabled ? 'ON' : 'OFF') . '.',
    ]);
} catch (Throwable $e) {
    error_log('Toggle CSRF error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to update CSRF setting.']);
}
exit();
