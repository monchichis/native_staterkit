<?php
include('../../connection/connection.php');

requireSuperAdmin('../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../generator_table.php');
    exit();
}

verifyCsrf(false, '../../generator_table.php', $conn);

$table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['table_name'] ?? ''));
if ($table === '') {
    $_SESSION['notification'] = 'Invalid table.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

$columns = $_POST['columns'] ?? [];
if (!is_array($columns) || empty($columns)) {
    $_SESSION['notification'] = 'No columns provided.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
    exit();
}

$allowedTypes = [
    'INT', 'BIGINT', 'TINYINT', 'SMALLINT', 'MEDIUMINT',
    'VARCHAR', 'CHAR', 'TEXT', 'MEDIUMTEXT', 'LONGTEXT',
    'DATE', 'DATETIME', 'TIMESTAMP', 'TIME', 'YEAR',
    'BOOLEAN', 'DECIMAL', 'FLOAT', 'DOUBLE', 'ENUM'
];
$noLengthTypes = ['TEXT', 'MEDIUMTEXT', 'LONGTEXT', 'DATE', 'DATETIME', 'TIMESTAMP', 'TIME', 'BOOLEAN'];

$addClauses = [];

foreach ($columns as $col) {
    $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($col['name'] ?? ''));
    if ($name === '') {
        continue;
    }

    $type = strtoupper(trim((string)($col['type'] ?? 'VARCHAR')));
    if (!in_array($type, $allowedTypes, true)) {
        $_SESSION['notification'] = "Invalid column data type: {$type}.";
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
        exit();
    }

    $rawLength = trim((string)($col['length'] ?? ''));
    $length = '';
    if ($rawLength !== '' && !in_array($type, $noLengthTypes, true)) {
        if ($type === 'ENUM') {
            if (preg_match('/[;\-\/*]/', $rawLength)) {
                $_SESSION['notification'] = "Invalid ENUM values for column '{$name}'.";
                $_SESSION['notification_type'] = 'error';
                header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
                exit();
            }
            $length = "({$rawLength})";
        } else {
            $safeLen = preg_replace('/[^0-9,]/', '', $rawLength);
            if ($safeLen !== '') {
                $length = "({$safeLen})";
            }
        }
    }

    $default = '';
    if (isset($col['default_value']) && $col['default_value'] !== '') {
        $escapedDefault = $conn->real_escape_string((string)$col['default_value']);
        $default = "DEFAULT '{$escapedDefault}'";
    }

    $nullable = isset($col['is_null']) ? 'NULL' : 'NOT NULL';
    $autoIncrement = isset($col['is_ai']) ? 'AUTO_INCREMENT' : '';

    $addClauses[] = trim("ADD `{$name}` {$type}{$length} {$nullable} {$default} {$autoIncrement}");
}

if (empty($addClauses)) {
    header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
    exit();
}

$sql = "ALTER TABLE `{$table}` " . implode(', ', $addClauses);

try {
    $conn->query($sql);
    $_SESSION['notification'] = 'Columns added successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error adding columns: ' . $e->getMessage();
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
exit();
