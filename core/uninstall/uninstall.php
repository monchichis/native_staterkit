<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requireSuperAdmin('../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

// Always use the configured database name from connection.php (never trust POST)
$targetDatabase = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($database_name ?? ''));
if ($targetDatabase === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid configured database name.']);
    exit();
}

$rootPath = realpath(__DIR__ . '/../..');
$corePath = $rootPath . DIRECTORY_SEPARATOR . 'core';

$systemFolders = [
    'access_menu', 'api', 'database', 'foto_profile', 'generator', 'logo_aplikasi',
    'menu', 'permission', 'role', 'serverside', 'uninstall', 'user'
];
$deletedFiles = [];
$deletedFolders = [];

function deleteDirectoryRecursive($dir) {
    if (!is_dir($dir)) {
        return;
    }
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        if (is_dir($path)) {
            deleteDirectoryRecursive($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

// 1. Delete CRUD generated folders & matching root view files
if (is_dir($corePath)) {
    $folders = scandir($corePath);
    foreach ($folders as $folder) {
        if ($folder === '.' || $folder === '..') {
            continue;
        }
        $folderPath = $corePath . DIRECTORY_SEPARATOR . $folder;
        if (!is_dir($folderPath) || in_array($folder, $systemFolders, true)) {
            continue;
        }

        if (
            file_exists($folderPath . DIRECTORY_SEPARATOR . 'create.php') ||
            file_exists($folderPath . DIRECTORY_SEPARATOR . 'update.php') ||
            file_exists($folderPath . DIRECTORY_SEPARATOR . 'delete.php')
        ) {
            $safeFolder = preg_replace('/[^a-zA-Z0-9_]/', '', $folder);
            $viewFile = $rootPath . DIRECTORY_SEPARATOR . $safeFolder . '.php';
            if (is_file($viewFile)) {
                @unlink($viewFile);
                $deletedFiles[] = $safeFolder . '.php';
            }
            deleteDirectoryRecursive($folderPath);
            $deletedFolders[] = 'core/' . $safeFolder;
        }
    }
}

// 2. Drop configured database safely
$dbDropped = false;
$dbError = '';
try {
    if ($conn instanceof mysqli) {
        $conn->query("DROP DATABASE IF EXISTS `{$targetDatabase}`");
        $dbDropped = true;
    }
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    error_log('Uninstall drop DB error: ' . $dbError);
}

// 3. Delete connection.php
$connectionFilePath = $rootPath . DIRECTORY_SEPARATOR . 'connection' . DIRECTORY_SEPARATOR . 'connection.php';
if (is_file($connectionFilePath)) {
    @unlink($connectionFilePath);
}

// 4. Destroy current session cleanly
$_SESSION = [];
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

echo json_encode([
    'status' => $dbDropped ? 'success' : 'warning',
    'message' => $dbDropped
        ? 'Uninstall successful. Deleted ' . count($deletedFiles) . ' view file(s) and ' . count($deletedFolders) . ' core folder(s).'
        : 'Application files removed, but database drop encountered an error.',
    'deleted_files' => $deletedFiles,
    'deleted_folders' => $deletedFolders,
]);
exit();
