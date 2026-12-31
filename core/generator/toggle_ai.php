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
$enable = isset($_POST['enable']) ? (int)$_POST['enable'] : 0;

if ($table === '' || $column === '') {
    $_SESSION['notification'] = 'Invalid table or column name.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

try {
    $result = $conn->query("SHOW FULL COLUMNS FROM `{$table}` WHERE Field = '" . $conn->real_escape_string($column) . "'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $result->free();
        $type = $row['Type'];
        $key = $row['Key'];

        if ($enable && empty($key)) {
            $_SESSION['notification'] = 'Error: Auto Increment requires a Primary Key or Index on the column.';
            $_SESSION['notification_type'] = 'error';
            header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
            exit();
        }

        $extra = $enable ? 'AUTO_INCREMENT' : '';
        $sql = "ALTER TABLE `{$table}` MODIFY `{$column}` {$type} NOT NULL {$extra}";
        $conn->query($sql);

        $_SESSION['notification'] = 'Auto Increment ' . ($enable ? 'enabled' : 'disabled') . " for {$column}.";
        $_SESSION['notification_type'] = 'success';
    } else {
        throw new Exception('Column not found.');
    }
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error: ' . $e->getMessage();
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
exit();
