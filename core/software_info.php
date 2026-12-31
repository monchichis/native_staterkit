<?php
// Deteksi Informasi Web Server
$webServer = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$infoWebServer = strtok($webServer, '/');

// Deteksi Versi PHP
$phpVersion = phpversion();

// Deteksi Alamat IP Publik dengan timeout singkat agar tidak hang saat offline
$publicIP = 'Local / Offline';
if (function_exists('stream_context_create')) {
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 2,
            'ignore_errors' => true,
        ],
    ]);
    $rawIp = @file_get_contents('https://api64.ipify.org?format=json', false, $ctx);
    if ($rawIp !== false) {
        $decoded = json_decode($rawIp, true);
        if (!empty($decoded['ip'])) {
            $publicIP = $decoded['ip'];
        }
    }
}
