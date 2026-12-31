<?php
require_once __DIR__ . '/Security.php';
startSecureSession();

// Block overwriting configuration once the application is already installed
$existingConfig = __DIR__ . '/../connection/connection.php';
if (is_file($existingConfig)) {
    include_once $existingConfig;
    if (isset($conn) && isAppInstalled($conn)) {
        $_SESSION['notification'] = 'Application is already installed. Configuration cannot be overwritten.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../index.php');
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit();
}

$dbHost = trim($_POST['db_host'] ?? 'localhost');
$dbHost = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $dbHost);
if ($dbHost === '') {
    $dbHost = 'localhost';
}

$dbUser = trim($_POST['db_user'] ?? 'root');
$dbPass = (string)($_POST['db_pass'] ?? '');
$databaseName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['database_name'] ?? ''));
$csrfEnabled = !(isset($_POST['csrf_enabled']) && $_POST['csrf_enabled'] === '0');

if ($databaseName === '') {
    $_SESSION['notification'] = 'Invalid database name. Use letters, numbers, and underscores only.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

// Parse optional host:port
$connectHost = $dbHost;
$connectPort = 3306;
if (strpos($dbHost, ':') !== false && substr_count($dbHost, ':') === 1) {
    list($h, $p) = explode(':', $dbHost, 2);
    if ($h !== '' && ctype_digit($p)) {
        $connectHost = $h;
        $connectPort = (int)$p;
    }
}

// 1. Create Database using MySQLi
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $tmpConn = new mysqli($connectHost, $dbUser, $dbPass, '', $connectPort);
    $tmpConn->set_charset('utf8mb4');
    $tmpConn->query("CREATE DATABASE IF NOT EXISTS `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $tmpConn->close();
} catch (Throwable $e) {
    error_log('Installer DB Creation Error: ' . $e->getMessage());
    $_SESSION['notification'] = 'Connection to MySQL server failed. Please check host, username, and password.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

// 2. Build safe connection.php using var_export to prevent code injection
$exportHost = var_export($dbHost, true);
$exportUser = var_export($dbUser, true);
$exportPass = var_export($dbPass, true);
$exportDb = var_export($databaseName, true);
$exportCsrf = $csrfEnabled ? 'true' : 'false';

$content = <<<PHP
<?php
// Ensure this file is only included once
if (!defined('CONNECTION_LOADED')) {
    define('CONNECTION_LOADED', true);

    if (!defined('CSRF_ENABLED')) {
        define('CSRF_ENABLED', {$exportCsrf});
    }

    // Load core classes and security helpers
    \$coreDir = __DIR__ . '/../core';
    foreach (['Database.php', 'Permission.php', 'Security.php'] as \$coreFile) {
        \$corePath = \$coreDir . '/' . \$coreFile;
        if (file_exists(\$corePath)) {
            include_once \$corePath;
        } else {
            die('Core file missing: ' . \$coreFile);
        }
    }

    // Start hardened session
    startSecureSession();

    // Database Configuration
    \$host = {$exportHost};
    \$username = {$exportUser};
    \$password = {$exportPass};
    \$database_name = {$exportDb};

    \$db = null;
    \$conn = false;

    // Initialize Database Class
    try {
        \$db = new Database(\$host, \$username, \$password, \$database_name);
        \$conn = \$db->getConnection();
    } catch (Exception \$e) {
        \$db = null;
        \$conn = false;
    }

    // Helper Functions
    if (!function_exists('base_url')) {
        function base_url(\$uri = '') {
            \$protocol = (!empty(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
            \$host = \$_SERVER['HTTP_HOST'] ?? 'localhost';
            \$scriptDir = dirname(\$_SERVER['SCRIPT_NAME'] ?? '');
            \$base_path = rtrim(str_replace('\\\\', '/', \$scriptDir), '/');
            \$uri = ltrim(\$uri, '/');
            return \$protocol . \$host . \$base_path . (\$uri ? '/' . \$uri : '');
        }
    }

    if (!function_exists('checkInternetConnection')) {
        function checkInternetConnection(\$url = 'https://www.google.com') {
            if (!function_exists('curl_init')) {
                return false;
            }
            \$timeout = 2;
            \$ch = curl_init(\$url);
            curl_setopt(\$ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt(\$ch, CURLOPT_NOBODY, true);
            curl_setopt(\$ch, CURLOPT_CONNECTTIMEOUT, \$timeout);
            curl_setopt(\$ch, CURLOPT_TIMEOUT, \$timeout);
            curl_exec(\$ch);
            \$httpCode = curl_getinfo(\$ch, CURLINFO_HTTP_CODE);
            curl_close(\$ch);
            return (\$httpCode >= 200 && \$httpCode < 400);
        }
    }

    if (!function_exists('checkSession')) {
        function checkSession() {
            requireLogin('index.php');
        }
    }
}
PHP;

// 3. Write connection.php
$folderPath = __DIR__ . '/../connection';
if (!is_dir($folderPath)) {
    mkdir($folderPath, 0755, true);
}

$filename = $folderPath . '/connection.php';
if (file_put_contents($filename, $content) !== false) {
    $_SESSION['notification'] = "Database '{$databaseName}' ready. CSRF Protection set to " . ($csrfEnabled ? 'ON' : 'OFF') . '.';
    $_SESSION['notification_type'] = 'success';
    header('Location: ../index.php');
    exit();
}

$_SESSION['notification'] = 'Failed to write connection configuration file.';
$_SESSION['notification_type'] = 'error';
header('Location: ../index.php');
exit();
