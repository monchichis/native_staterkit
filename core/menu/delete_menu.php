<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requirePermission($conn, 'menu_submenu', 'delete', '../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$id_menu = (int)($_POST['id_menu'] ?? 0);
if ($id_menu <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Menu ID.']);
    exit();
}

try {
    $db->delete('user_menu', 'id = ?', [$id_menu]);
    $_SESSION['notification'] = 'Menu deleted successfully.';
    $_SESSION['notification_type'] = 'success';
    echo json_encode(['status' => 'success', 'message' => 'Menu deleted successfully.']);
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error deleting menu.';
    $_SESSION['notification_type'] = 'error';
    echo json_encode(['status' => 'error', 'message' => 'Error deleting menu.']);
}
exit();
