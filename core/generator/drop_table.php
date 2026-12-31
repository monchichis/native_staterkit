<?php
include('../../connection/connection.php');

requireSuperAdmin('../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['notification'] = 'Invalid request method.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

verifyCsrf(false, '../../generator_table.php', $conn);

$table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['table'] ?? ''));

$protectedTables = [
    'mst_user',
    'user_role',
    'user_menu',
    'user_sub_menu',
    'user_access_menu',
    'role_permissions',
    'tbl_aplikasi',
    'crud_history',
];

if ($table === '') {
    $_SESSION['notification'] = 'Invalid table name.';
    $_SESSION['notification_type'] = 'error';
} elseif (in_array(strtolower($table), $protectedTables, true)) {
    $_SESSION['notification'] = "Cannot drop protected system table '{$table}'.";
    $_SESSION['notification_type'] = 'error';
} else {
    try {
        $conn->query("DROP TABLE IF EXISTS `{$table}`");
        $_SESSION['notification'] = "Table `{$table}` dropped successfully.";
        $_SESSION['notification_type'] = 'success';
    } catch (Throwable $e) {
        $_SESSION['notification'] = 'Error dropping table: ' . $e->getMessage();
        $_SESSION['notification_type'] = 'error';
    }
}

header('Location: ../../generator_table.php');
exit();
