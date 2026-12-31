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
$column = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['column'] ?? ''));

if ($table === '' || $column === '') {
    $_SESSION['notification'] = 'Invalid table or column name.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

try {
    $conn->query("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
    $_SESSION['notification'] = "Column `{$column}` dropped successfully.";
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error dropping column: ' . $e->getMessage();
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
exit();
