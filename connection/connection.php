<?php
// Ensure this file is only included once
if (!defined('CONNECTION_LOADED')) {
    define('CONNECTION_LOADED', true);

    if (!defined('CSRF_ENABLED')) {
        define('CSRF_ENABLED', true);
    }

    // Load core classes and security helpers
    $coreDir = __DIR__ . '/../core';
    foreach (['Database.php', 'Permission.php', 'Security.php'] as $coreFile) {
        $corePath = $coreDir . '/' . $coreFile;
        if (file_exists($corePath)) {
            include_once $corePath;
        } else {
            die('Core file missing: ' . $coreFile);
        }
    }

    // Start hardened session
    startSecureSession();

    // Database Configuration
    $host = 'localhost';
    $username = 'root';
    $password = '';
    $database_name = 'native_db';

    $db = null;
    $conn = false;

    // Initialize Database Class
    try {
        $db = new Database($host, $username, $password, $database_name);
        $conn = $db->getConnection();
    } catch (Exception $e) {
        $db = null;
        $conn = false;
    }

    // Helper Functions
    if (!function_exists('base_url')) {
        function base_url($uri = '') {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
            $base_path = rtrim(str_replace('\\', '/', $scriptDir), '/');
            $uri = ltrim($uri, '/');
            return $protocol . $host . $base_path . ($uri ? '/' . $uri : '');
        }
    }

    if (!function_exists('checkInternetConnection')) {
        function checkInternetConnection($url = 'https://www.google.com') {
            if (!function_exists('curl_init')) {
                return false;
            }
            $timeout = 2;
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($httpCode >= 200 && $httpCode < 400);
        }
    }

    if (!function_exists('checkSession')) {
        function checkSession() {
            requireLogin('index.php');
        }
    }
}