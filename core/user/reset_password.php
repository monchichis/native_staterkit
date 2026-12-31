<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requirePermission($conn, 'user', 'update', '../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$id_user = (int)($_POST['id_user'] ?? 0);
if ($id_user <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Valid User ID is required.']);
    exit();
}

try {
    $target = $db->fetchRow('SELECT role_id FROM mst_user WHERE id_user = ? LIMIT 1', [$id_user]);
    if (!$target) {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
        exit();
    }

    if ((int)$target['role_id'] === 1) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot reset SuperAdmin password here.']);
        exit();
    }

    // Cryptographically secure random 10-character password
    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $maxIdx = strlen($chars) - 1;
    $random_password = '';
    for ($i = 0; $i < 10; $i++) {
        $random_password .= $chars[random_int(0, $maxIdx)];
    }

    $hashed_password = password_hash($random_password, PASSWORD_DEFAULT);
    $db->update('mst_user', ['password' => $hashed_password], 'id_user = ?', [$id_user]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Password reset successful.',
        'new_password' => $random_password,
    ]);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to reset password.']);
}
exit();
