<?php
include '../../connection/connection.php';

header('Content-Type: application/json');

requireSuperAdmin('../../dashboard.php', true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$draw = isset($_POST['draw']) ? (int)$_POST['draw'] : 1;
$start = isset($_POST['start']) ? max(0, (int)$_POST['start']) : 0;
$length = isset($_POST['length']) ? (int)$_POST['length'] : 10;
if ($length <= 0 || $length > 100) {
    $length = 10;
}

// Whitelist sortable columns and direction
$allowedColumns = ['id_user', 'nama', 'email', 'level'];
$colIndex = isset($_POST['order'][0]['column']) ? (int)$_POST['order'][0]['column'] : 0;
$columnName = $allowedColumns[$colIndex] ?? 'id_user';
$rawDir = strtolower($_POST['order'][0]['dir'] ?? 'asc');
$sortDir = ($rawDir === 'desc') ? 'DESC' : 'ASC';

$search = trim((string)($_POST['search']['value'] ?? ''));

try {
    // Total records
    $totalRow = $db->fetchRow('SELECT COUNT(*) AS total FROM mst_user');
    $totalRecords = (int)($totalRow['total'] ?? 0);

    // Filtered records count (fixes pagination bug)
    if ($search !== '') {
        $like = '%' . $search . '%';
        $filteredRow = $db->fetchRow(
            'SELECT COUNT(*) AS total FROM mst_user WHERE nama LIKE ? OR email LIKE ? OR level LIKE ?',
            [$like, $like, $like]
        );
        $recordsFiltered = (int)($filteredRow['total'] ?? 0);

        $rows = $db->fetchAll(
            "SELECT id_user, nama, email, level, image FROM mst_user
             WHERE nama LIKE ? OR email LIKE ? OR level LIKE ?
             ORDER BY `{$columnName}` {$sortDir}
             LIMIT ?, ?",
            [$like, $like, $like, $start, $length]
        );
    } else {
        $recordsFiltered = $totalRecords;
        $rows = $db->fetchAll(
            "SELECT id_user, nama, email, level, image FROM mst_user
             ORDER BY `{$columnName}` {$sortDir}
             LIMIT ?, ?",
            [$start, $length]
        );
    }

    $data = [];
    $no = $start + 1;
    foreach ($rows as $row) {
        $safeImage = e($row['image']);
        $data[] = [
            'DT_RowId' => (int)$row['id_user'],
            'No' => $no++,
            'Nama' => e($row['nama']),
            'Email' => e($row['email']),
            'Level' => e($row['level']),
            'Image' => "<img src='core/{$safeImage}' width='80' height='80' alt='avatar'>",
        ];
    }

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $totalRecords,
        'recordsFiltered' => $recordsFiltered,
        'data' => $data,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Failed to load data.',
    ]);
}
