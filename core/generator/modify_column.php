<?php
include('../../connection/connection.php');

requireSuperAdmin('../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../generator_table.php');
    exit();
}

verifyCsrf(false, '../../generator_table.php', $conn);

$table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['table_name'] ?? ''));
$oldName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['old_name'] ?? ''));
$newName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['name'] ?? ''));
$definition = trim((string)($_POST['definition'] ?? ''));

if ($table === '' || $oldName === '' || $newName === '' || $definition === '') {
    $_SESSION['notification'] = 'Invalid column modification input.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
    exit();
}

// Reject stacked queries, SQL comments, and unexpected DDL/DML keywords
if (
    preg_match('/;|--|\/\*|\*\//', $definition) ||
    preg_match('/\b(DROP|DELETE|INSERT|UPDATE|ALTER|CREATE|GRANT|REVOKE|TRUNCATE|UNION|SELECT|INTO\s+OUTFILE)\b/i', $definition)
) {
    $_SESSION['notification'] = 'Unsafe or invalid column definition.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
    exit();
}

$sql = "ALTER TABLE `{$table}` CHANGE `{$oldName}` `{$newName}` {$definition}";

try {
    $conn->query($sql);
    $_SESSION['notification'] = 'Column updated successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error updating column: ' . $e->getMessage();
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
exit();
