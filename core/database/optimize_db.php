<?php
/**
 * Database Optimization API (SuperAdmin only)
 * Supports: optimize_all, optimize_table, analyze_all, check_all
 */
include('../../connection/connection.php');

header('Content-Type: application/json');

requireSuperAdmin('../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

if (!($conn instanceof mysqli) || empty($database_name)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection is not available.']);
    exit();
}

function fetchDbTableStats($conn, $dbName)
{
    $tables = [];
    $stmt = $conn->prepare(
        "SELECT
            TABLE_NAME AS name,
            COALESCE(ENGINE, 'Unknown') AS engine,
            COALESCE(TABLE_ROWS, 0) AS row_count,
            COALESCE(DATA_LENGTH, 0) AS data_bytes,
            COALESCE(INDEX_LENGTH, 0) AS index_bytes,
            COALESCE(DATA_FREE, 0) AS overhead_bytes
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
         ORDER BY (COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0)) DESC, TABLE_NAME ASC"
    );

    if (!$stmt) {
        return $tables;
    }

    $stmt->bind_param('s', $dbName);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $dataBytes = (int)$row['data_bytes'];
            $indexBytes = (int)$row['index_bytes'];
            $overheadBytes = (int)$row['overhead_bytes'];
            $tables[] = [
                'name' => $row['name'],
                'engine' => $row['engine'],
                'rows' => (int)$row['row_count'],
                'data_bytes' => $dataBytes,
                'index_bytes' => $indexBytes,
                'size_bytes' => $dataBytes + $indexBytes,
                'overhead_bytes' => $overheadBytes,
            ];
        }
        $res->free();
    }

    $stmt->close();
    return $tables;
}

function runMaintenanceQuery($conn, $sql)
{
    $messages = [];
    $status = 'OK';
    $res = $conn->query($sql);
    if ($res instanceof mysqli_result) {
        while ($row = $res->fetch_assoc()) {
            $msgType = strtolower((string)($row['Msg_type'] ?? 'status'));
            $msgText = (string)($row['Msg_text'] ?? 'OK');
            if ($msgType === 'error') {
                $status = 'ERROR';
            } elseif ($msgType === 'warning' && $status !== 'ERROR') {
                $status = 'WARNING';
            }
            $messages[] = [
                'type' => $msgType,
                'text' => $msgText,
            ];
        }
        $res->free();
    }

    // Drain any extra result sets safely to prevent "Commands out of sync"
    while ($conn->more_results() && $conn->next_result()) {
        $extra = $conn->store_result();
        if ($extra instanceof mysqli_result) {
            $extra->free();
        }
    }

    return ['status' => $status, 'messages' => $messages];
}

function summarizeTables(array $tables)
{
    $totalSize = 0;
    $totalOverhead = 0;
    foreach ($tables as $t) {
        $totalSize += $t['size_bytes'];
        $totalOverhead += $t['overhead_bytes'];
    }
    return [
        'total_size' => $totalSize,
        'total_overhead' => $totalOverhead,
    ];
}

$action = trim((string)($_POST['action'] ?? ''));
$allowedActions = ['optimize_all', 'optimize_table', 'analyze_all', 'check_all'];

if (!in_array($action, $allowedActions, true)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid optimization action.']);
    exit();
}

$startTime = microtime(true);

try {
    $beforeTables = fetchDbTableStats($conn, $database_name);
    $beforeSummary = summarizeTables($beforeTables);
    $validNames = array_column($beforeTables, 'name');

    $targetTables = [];
    if ($action === 'optimize_table') {
        $requestedTable = trim((string)($_POST['table'] ?? ''));
        if ($requestedTable === '' || !in_array($requestedTable, $validNames, true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Table not found in current database.']);
            exit();
        }
        $targetTables = [$requestedTable];
    } else {
        $targetTables = $validNames;
    }

    $results = [];
    $issuesCount = 0;

    foreach ($targetTables as $tbl) {
        $safeTbl = str_replace('`', '', $tbl);

        if ($action === 'optimize_all' || $action === 'optimize_table') {
            $opt = runMaintenanceQuery($conn, "OPTIMIZE TABLE `{$safeTbl}`");
            $anl = runMaintenanceQuery($conn, "ANALYZE TABLE `{$safeTbl}`");
            $tableStatus = ($opt['status'] === 'ERROR' || $anl['status'] === 'ERROR') ? 'ERROR' : 'OK';
            if ($tableStatus !== 'OK') {
                $issuesCount++;
            }
            $results[] = [
                'table' => $tbl,
                'status' => $tableStatus,
                'details' => array_merge($opt['messages'], $anl['messages']),
            ];
        } elseif ($action === 'analyze_all') {
            $anl = runMaintenanceQuery($conn, "ANALYZE TABLE `{$safeTbl}`");
            if ($anl['status'] === 'ERROR') {
                $issuesCount++;
            }
            $results[] = [
                'table' => $tbl,
                'status' => $anl['status'],
                'details' => $anl['messages'],
            ];
        } elseif ($action === 'check_all') {
            $chk = runMaintenanceQuery($conn, "CHECK TABLE `{$safeTbl}`");
            if ($chk['status'] !== 'OK') {
                $issuesCount++;
            }
            $results[] = [
                'table' => $tbl,
                'status' => $chk['status'],
                'details' => $chk['messages'],
            ];
        }
    }

    $afterTables = fetchDbTableStats($conn, $database_name);
    $afterSummary = summarizeTables($afterTables);
    $durationMs = (int)round((microtime(true) - $startTime) * 1000);
    $reclaimed = max(0, $beforeSummary['total_overhead'] - $afterSummary['total_overhead']);

    $labels = [
        'optimize_all' => 'All tables optimized and analyzed successfully.',
        'optimize_table' => "Table '{$targetTables[0]}' optimized and analyzed successfully.",
        'analyze_all' => 'All table index statistics refreshed successfully.',
        'check_all' => $issuesCount === 0
            ? 'Integrity check completed. All tables are healthy.'
            : "Integrity check completed with {$issuesCount} issue(s) detected.",
    ];

    echo json_encode([
        'status' => $issuesCount === 0 ? 'success' : 'warning',
        'action' => $action,
        'message' => $labels[$action],
        'summary' => [
            'tables_processed' => count($targetTables),
            'total_size_before' => $beforeSummary['total_size'],
            'total_size_after' => $afterSummary['total_size'],
            'overhead_before' => $beforeSummary['total_overhead'],
            'overhead_after' => $afterSummary['total_overhead'],
            'reclaimed_bytes' => $reclaimed,
            'issues_count' => $issuesCount,
            'duration_ms' => $durationMs,
        ],
        'results' => $results,
        'tables' => $afterTables,
    ]);
} catch (Throwable $e) {
    error_log('Database Optimization Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database optimization failed. Check server logs for details.',
    ]);
}
exit();
