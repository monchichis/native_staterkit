<?php
include('../../connection/connection.php');

requireSuperAdmin('../../dashboard.php');

function removeAutoIncrement($conn, $table) {
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` WHERE Extra LIKE '%auto_increment%'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $result->free();
        $colName = $row['Field'];
        $colType = $row['Type'];
        $conn->query("ALTER TABLE `{$table}` MODIFY `{$colName}` {$colType} NOT NULL");
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../generator_table.php');
    exit();
}

verifyCsrf(false, '../../generator_table.php', $conn);

$table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['table_name'] ?? ''));
$action = (string)($_POST['action'] ?? '');

if ($table === '') {
    $_SESSION['notification'] = 'Invalid table.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_table.php');
    exit();
}

try {
    if ($action === 'drop') {
        removeAutoIncrement($conn, $table);
        $conn->query("ALTER TABLE `{$table}` DROP PRIMARY KEY");
        $_SESSION['notification'] = 'Primary Key dropped successfully.';
        $_SESSION['notification_type'] = 'success';
    } elseif ($action === 'set' || $action === 'add') {
        $columns = $_POST['pk_columns'] ?? [];
        if (!is_array($columns) || empty($columns)) {
            throw new Exception('No columns selected for Primary Key.');
        }

        removeAutoIncrement($conn, $table);

        try {
            $conn->query("ALTER TABLE `{$table}` DROP PRIMARY KEY");
        } catch (Throwable $e) {
            // No existing PK to drop
        }

        $sanitizedCols = [];
        foreach ($columns as $col) {
            $clean = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$col);
            if ($clean !== '') {
                $sanitizedCols[] = "`{$clean}`";
            }
        }
        if (empty($sanitizedCols)) {
            throw new Exception('No valid columns selected for Primary Key.');
        }

        $conn->query("ALTER TABLE `{$table}` ADD PRIMARY KEY (" . implode(', ', $sanitizedCols) . ')');
        $_SESSION['notification'] = 'Primary Key updated successfully.';
        $_SESSION['notification_type'] = 'success';
    } else {
        throw new Exception('Invalid primary key action.');
    }
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error: ' . $e->getMessage();
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../generator_table_structure.php?table=' . urlencode($table));
exit();
