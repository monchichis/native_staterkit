<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requireSuperAdmin('../../dashboard.php', true);

if (isset($_GET['table'])) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$_GET['table']);
    $columns = [];

    if ($table !== '') {
        try {
            $result = $conn->query("SHOW FULL COLUMNS FROM `{$table}`");
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $columns[] = $row;
                }
                $result->free();
            }
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode([]);
            exit();
        }
    }

    echo json_encode($columns);
    exit();
}

if (isset($_GET['list_all_tables'])) {
    $tables = [];
    $result = $conn->query('SHOW TABLES');
    if ($result) {
        while ($row = $result->fetch_array()) {
            $tables[] = $row[0];
        }
        $result->free();
    }
    echo json_encode($tables);
    exit();
}

echo json_encode([]);
