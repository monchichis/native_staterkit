<?php
include('../../connection/connection.php');

requireSuperAdmin('../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../generator_table.php');
    exit();
}

verifyCsrf(false, '../../generator_table_create.php', $conn);

$tableName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['table_name'] ?? ''));
if ($tableName === '') {
    $_SESSION['notification'] = 'Table Name is required.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

$columns = $_POST['columns'] ?? [];
if (!is_array($columns) || empty($columns)) {
    $_SESSION['notification'] = 'At least one column is required.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

$allowedTypes = [
    'INT', 'BIGINT', 'TINYINT', 'SMALLINT', 'MEDIUMINT',
    'VARCHAR', 'CHAR', 'TEXT', 'MEDIUMTEXT', 'LONGTEXT',
    'DATE', 'DATETIME', 'TIMESTAMP', 'TIME', 'YEAR',
    'BOOLEAN', 'DECIMAL', 'FLOAT', 'DOUBLE', 'ENUM'
];
$noLengthTypes = ['TEXT', 'MEDIUMTEXT', 'LONGTEXT', 'DATE', 'DATETIME', 'TIMESTAMP', 'TIME', 'BOOLEAN'];

$sqlParts = [];
$primaryKeys = [];

foreach ($columns as $col) {
    $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($col['name'] ?? ''));
    if ($name === '') {
        continue;
    }

    $type = strtoupper(trim((string)($col['type'] ?? 'VARCHAR')));
    if (!in_array($type, $allowedTypes, true)) {
        $_SESSION['notification'] = "Invalid column data type: {$type}.";
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../generator_table_create.php');
        exit();
    }

    $rawLength = trim((string)($col['length'] ?? ''));
    $length = '';
    if ($rawLength !== '' && !in_array($type, $noLengthTypes, true)) {
        if ($type === 'ENUM') {
            // Allow quoted comma-separated literals without semicolons or comments
            if (preg_match('/[;\-\/*]/', $rawLength)) {
                $_SESSION['notification'] = "Invalid ENUM values for column '{$name}'.";
                $_SESSION['notification_type'] = 'error';
                header('Location: ../../generator_table_create.php');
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

    $sqlParts[] = trim("`{$name}` {$type}{$length} {$nullable} {$default} {$autoIncrement}");

    if (isset($col['is_pk'])) {
        $primaryKeys[] = "`{$name}`";
    }
}

if (empty($sqlParts)) {
    $_SESSION['notification'] = 'Invalid column definitions.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

$sql = "CREATE TABLE `{$tableName}` (" . implode(', ', $sqlParts);
if (!empty($primaryKeys)) {
    $sql .= ', PRIMARY KEY (' . implode(', ', $primaryKeys) . ')';
}
$sql .= ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

try {
    $conn->query($sql);
    $_SESSION['notification'] = "Table `{$tableName}` created successfully.";
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error creating table: ' . $e->getMessage();
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../generator_table.php');
exit();
