<?php
include('../../connection/connection.php');

requireSuperAdmin('../../dashboard.php');

function deleteCrudDirectory($dir) {
    if (!is_dir($dir)) {
        return true;
    }
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        if (is_dir($path)) {
            if (!deleteCrudDirectory($path)) {
                return false;
            }
        } else {
            if (!unlink($path)) {
                return false;
            }
        }
    }
    return rmdir($dir);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../generator_crud.php');
    exit();
}

verifyCsrf(false, '../../generator_crud.php', $conn);

$historyId = (int)($_POST['history_id'] ?? 0);
$dropTable = isset($_POST['drop_table']) && $_POST['drop_table'] === '1';

if ($historyId <= 0) {
    $_SESSION['notification'] = 'Invalid history ID.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_crud.php');
    exit();
}

$history = $db->fetchRow('SELECT * FROM crud_history WHERE id = ? LIMIT 1', [$historyId]);
if (!$history) {
    $_SESSION['notification'] = 'CRUD history not found.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_crud.php');
    exit();
}

$tableName = preg_replace('/[^a-zA-Z0-9_]/', '', $history['table_name']);
$fileName = preg_replace('/[^a-zA-Z0-9_]/', '', $history['file_name']);
$moduleTitle = $history['module_title'];

$errors = [];
$protectedTables = [
    'mst_user', 'user_role', 'user_menu', 'user_sub_menu',
    'user_access_menu', 'role_permissions', 'tbl_aplikasi', 'crud_history'
];

// 1. Delete view file
$viewFile = __DIR__ . '/../../' . $fileName . '.php';
if (is_file($viewFile) && !@unlink($viewFile)) {
    $errors[] = "Failed to delete {$fileName}.php";
}

// 2. Delete core folder recursively
$coreFolder = __DIR__ . '/../' . $fileName;
if (is_dir($coreFolder) && !deleteCrudDirectory($coreFolder)) {
    $errors[] = "Failed to delete core/{$fileName} folder";
}

// 3. Remove related menu/submenu & permission entries
$moduleSlug = normalizeModuleName($fileName);
try {
    $subRows = $db->fetchAll('SELECT id, title FROM user_sub_menu');
    foreach ($subRows as $sr) {
        if (normalizeModuleName($sr['title']) === $moduleSlug) {
            $db->delete('user_sub_menu', 'id = ?', [(int)$sr['id']]);
        }
    }
    $menuRows = $db->fetchAll(
        'SELECT um.id, um.menu FROM user_menu um WHERE NOT EXISTS (SELECT 1 FROM user_sub_menu usm WHERE usm.menu_id = um.id)'
    );
    foreach ($menuRows as $mr) {
        if (normalizeModuleName($mr['menu']) === $moduleSlug) {
            $db->delete('user_menu', 'id = ?', [(int)$mr['id']]);
        }
    }
    $db->delete('role_permissions', 'module_name = ?', [$moduleSlug]);
} catch (Throwable $e) {
    error_log('CRUD menu cleanup error: ' . $e->getMessage());
}

// 4. Optionally drop the table (skip protected system tables)
if ($dropTable && $tableName !== '') {
    if (in_array(strtolower($tableName), $protectedTables, true)) {
        $errors[] = "Cannot drop protected system table '{$tableName}'";
    } else {
        try {
            $conn->query("DROP TABLE IF EXISTS `{$tableName}`");
        } catch (Throwable $e) {
            $errors[] = "Failed to drop table {$tableName}: " . $e->getMessage();
        }
    }
}

// 5. Delete history record
$db->delete('crud_history', 'id = ?', [$historyId]);

if (empty($errors)) {
    $msg = "CRUD '{$moduleTitle}' deleted successfully.";
    if ($dropTable) {
        $msg .= " Table '{$tableName}' was also dropped.";
    }
    $_SESSION['notification'] = $msg;
    $_SESSION['notification_type'] = 'success';
} else {
    $_SESSION['notification'] = 'Partial deletion: ' . implode(', ', $errors);
    $_SESSION['notification_type'] = 'warning';
}

header('Location: ../../generator_crud.php');
exit();
