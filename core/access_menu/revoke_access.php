<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requirePermission($conn, 'access_menu', 'delete', '../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$id_access = (int)($_POST['id_access'] ?? 0);
if ($id_access <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Access ID.']);
    exit();
}

$conn->begin_transaction();

try {
    $access = $db->fetchRow('SELECT role_id, menu_id FROM user_access_menu WHERE id = ? LIMIT 1', [$id_access]);
    if (!$access) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => 'Access record not found.']);
        exit();
    }

    $roleId = (int)$access['role_id'];
    $menuId = (int)$access['menu_id'];

    // Collect related module slugs to revoke their permissions as well
    $slugsToRevoke = [];
    $stmtSub = $conn->prepare('SELECT title FROM user_sub_menu WHERE menu_id = ?');
    $stmtSub->bind_param('i', $menuId);
    $stmtSub->execute();
    $resSub = $stmtSub->get_result();
    if ($resSub) {
        while ($row = $resSub->fetch_assoc()) {
            $slug = normalizeModuleName($row['title']);
            if ($slug !== '') {
                $slugsToRevoke[] = $slug;
            }
        }
        $resSub->free();
    }
    $stmtSub->close();

    $menuRow = $db->fetchRow('SELECT menu FROM user_menu WHERE id = ? LIMIT 1', [$menuId]);
    if ($menuRow) {
        $mSlug = normalizeModuleName($menuRow['menu']);
        if ($mSlug !== '') {
            $slugsToRevoke[] = $mSlug;
        }
    }

    $db->delete('user_access_menu', 'id = ?', [$id_access]);

    if (!empty($slugsToRevoke)) {
        $stmtDelPerm = $conn->prepare('DELETE FROM role_permissions WHERE role_id = ? AND module_name = ?');
        foreach (array_unique($slugsToRevoke) as $slug) {
            $stmtDelPerm->bind_param('is', $roleId, $slug);
            $stmtDelPerm->execute();
        }
        $stmtDelPerm->close();
    }

    $conn->commit();
    $_SESSION['notification'] = 'Access and related module permissions revoked.';
    $_SESSION['notification_type'] = 'success';
    echo json_encode(['status' => 'success', 'message' => 'Access revoked.']);
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Revoke access error: ' . $e->getMessage());
    $_SESSION['notification'] = 'Error revoking access.';
    $_SESSION['notification_type'] = 'error';
    echo json_encode(['status' => 'error', 'message' => 'Error revoking access.']);
}
exit();
