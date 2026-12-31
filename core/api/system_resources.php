<?php
/**
 * System Resources API
 * Returns system information for dashboard monitoring and neofetch-style display.
 * Works both as a standalone JSON endpoint and when included internally.
 */

if (!defined('CONNECTION_LOADED')) {
    include_once __DIR__ . '/../Security.php';
    startSecureSession();
} else {
    startSecureSession();
}

// Check if user is logged in
if (empty($_SESSION['user_id']) || ($_SESSION['status'] ?? '') !== 'login') {
    if (!headers_sent()) {
        http_response_code(401);
        header('Content-Type: application/json');
    }
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
}

if (!function_exists('sysResIsShellEnabled')) {
    function sysResIsShellEnabled() {
        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        return function_exists('shell_exec') && !in_array('shell_exec', $disabled, true);
    }
}

if (!function_exists('sysResFormatGiB')) {
    function sysResFormatGiB($bytes, $precision = 2) {
        return round($bytes / (1024 * 1024 * 1024), $precision) . ' GiB';
    }
}

if (!function_exists('sysResFormatBytes')) {
    function sysResFormatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max(0, (float)$bytes);
        $pow = $bytes > 0 ? floor(log($bytes) / log(1024)) : 0;
        $pow = min($pow, count($units) - 1);
        return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
    }
}

if (!function_exists('sysResGetColor')) {
    function sysResGetColor($percent) {
        if ($percent < 50) return '#4caf50';
        if ($percent < 80) return '#ffeb3b';
        return '#f44336';
    }
}

if (!function_exists('sysResParseIniBytes')) {
    function sysResParseIniBytes($value) {
        $value = trim((string)$value);
        if ($value === '' || $value === '-1') return 0;
        $unit = strtolower(substr($value, -1));
        $num = (float)$value;
        switch ($unit) {
            case 'g': return (int)($num * 1024 * 1024 * 1024);
            case 'm': return (int)($num * 1024 * 1024);
            case 'k': return (int)($num * 1024);
            default: return (int)$num;
        }
    }
}

$isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
$shellOk = sysResIsShellEnabled();
$systemInfo = [];

// Basic identity
$username = getenv('USERNAME') ?: getenv('USER') ?: 'user';
$hostname = gethostname() ?: 'localhost';
$systemInfo['user'] = $username;
$systemInfo['hostname'] = $hostname;
$systemInfo['header'] = $username . '@' . $hostname;

// OS, Host, Kernel, Motherboard, Uptime, CPU, RAM
$os = PHP_OS;
$host = 'N/A';
$kernel = php_uname('r');
$motherboard = 'N/A';
$uptime = 'N/A';
$shell = $isWindows ? 'CMD / PowerShell' : (getenv('SHELL') ?: '/bin/bash');
$resolution = 'N/A';
$terminal = $isWindows ? (getenv('WT_SESSION') ? 'Windows Terminal' : 'Windows Console') : (getenv('TERM') ?: 'unknown');
$cpu = 'N/A';
$gpus = [];
$ramTotal = 0;
$ramUsed = 0;
$cpuUsage = 0;

if ($shellOk) {
    if ($isWindows) {
        // Try wmic first; fallback to PowerShell Get-CimInstance for newer Windows 11
        $wmicOS = @shell_exec('wmic os get Caption,OSArchitecture,Version,FreePhysicalMemory,LastBootUpTime /value 2>&1');
        if ($wmicOS && stripos($wmicOS, 'Caption=') !== false) {
            if (preg_match('/Caption=(.+)/i', $wmicOS, $m)) $os = trim($m[1]);
            if (preg_match('/OSArchitecture=(.+)/i', $wmicOS, $m)) $os .= ' [' . trim($m[1]) . ']';
            if (preg_match('/Version=(.+)/i', $wmicOS, $m)) $kernel = trim($m[1]);
            if (preg_match('/FreePhysicalMemory=(\d+)/i', $wmicOS, $m)) $ramFreeBytes = (int)$m[1] * 1024;
            if (preg_match('/LastBootUpTime=(\d{14})/i', $wmicOS, $m)) {
                $bootTime = DateTime::createFromFormat('YmdHis', $m[1]);
                if ($bootTime) {
                    $diff = (new DateTime())->diff($bootTime);
                    $parts = [];
                    if ($diff->d > 0) $parts[] = $diff->d . ' day' . ($diff->d > 1 ? 's' : '');
                    if ($diff->h > 0) $parts[] = $diff->h . ' hour' . ($diff->h > 1 ? 's' : '');
                    if ($diff->i > 0) $parts[] = $diff->i . ' min' . ($diff->i > 1 ? 's' : '');
                    $uptime = implode(', ', $parts) ?: '< 1 min';
                }
            }
            $wmicCS = @shell_exec('wmic computersystem get Manufacturer,Model,TotalPhysicalMemory /value 2>&1');
            if ($wmicCS) {
                $mfr = preg_match('/Manufacturer=(.+)/i', $wmicCS, $m) ? trim($m[1]) : '';
                $mdl = preg_match('/Model=(.+)/i', $wmicCS, $m) ? trim($m[1]) : '';
                $host = trim($mfr . ' ' . $mdl) ?: 'N/A';
                if (preg_match('/TotalPhysicalMemory=(\d+)/i', $wmicCS, $m)) {
                    $ramTotal = (int)$m[1];
                }
            }
            if ($ramTotal > 0 && isset($ramFreeBytes)) {
                $ramUsed = max(0, $ramTotal - $ramFreeBytes);
            }
            $wmicCPU = @shell_exec('wmic cpu get Name,MaxClockSpeed,LoadPercentage /value 2>&1');
            if ($wmicCPU) {
                if (preg_match('/Name=(.+)/i', $wmicCPU, $m)) $cpu = trim($m[1]);
                if (preg_match('/MaxClockSpeed=(\d+)/i', $wmicCPU, $m)) $cpu .= ' @ ' . round($m[1] / 1000, 2) . 'GHz';
                if (preg_match('/LoadPercentage=(\d+)/i', $wmicCPU, $m)) $cpuUsage = (int)$m[1];
            }
            $wmicMB = @shell_exec('wmic baseboard get Manufacturer,Product /value 2>&1');
            if ($wmicMB) {
                $mbMfr = preg_match('/Manufacturer=(.+)/i', $wmicMB, $m) ? trim($m[1]) : '';
                $mbPrd = preg_match('/Product=(.+)/i', $wmicMB, $m) ? trim($m[1]) : '';
                $motherboard = trim($mbMfr . ' ' . $mbPrd) ?: 'N/A';
            }
        } else {
            // PowerShell CIM fallback for Windows 11 builds without wmic
            $psCmd = 'powershell -NoProfile -Command "$os=Get-CimInstance Win32_OperatingSystem;$cs=Get-CimInstance Win32_ComputerSystem;$cpu=Get-CimInstance Win32_Processor|Select-Object -First 1;@{os=($os.Caption + \' [\' + $os.OSArchitecture + \']\');kernel=$os.Version;host=($cs.Manufacturer + \' \' + $cs.Model);ramTotal=[int64]$cs.TotalPhysicalMemory;ramFree=([int64]$os.FreePhysicalMemory*1024);cpu=$cpu.Name;cpuLoad=[int]$cpu.LoadPercentage}|ConvertTo-Json -Compress"';
            $psOut = @shell_exec($psCmd);
            if ($psOut) {
                $psJson = json_decode(trim($psOut), true);
                if (is_array($psJson)) {
                    $os = $psJson['os'] ?? $os;
                    $kernel = $psJson['kernel'] ?? $kernel;
                    $host = trim($psJson['host'] ?? '') ?: 'N/A';
                    $ramTotal = (int)($psJson['ramTotal'] ?? 0);
                    $ramFreeBytes = (int)($psJson['ramFree'] ?? 0);
                    $ramUsed = max(0, $ramTotal - $ramFreeBytes);
                    $cpu = $psJson['cpu'] ?? $cpu;
                    $cpuUsage = (int)($psJson['cpuLoad'] ?? 0);
                }
            }
        }
    } else {
        $osOut = @shell_exec('uname -o 2>/dev/null');
        if ($osOut) $os = trim($osOut);
        $uptimeOut = @shell_exec('uptime -p 2>/dev/null');
        if ($uptimeOut) $uptime = trim(str_replace('up ', '', $uptimeOut));
        $cpuInfo = @file_get_contents('/proc/cpuinfo');
        if ($cpuInfo && preg_match('/model name\s*:\s*(.+)/i', $cpuInfo, $m)) {
            $cpu = trim($m[1]);
        }
        $memInfo = @file_get_contents('/proc/meminfo');
        if ($memInfo) {
            if (preg_match('/MemTotal:\s+(\d+)/i', $memInfo, $m)) $ramTotal = (int)$m[1] * 1024;
            if (preg_match('/MemAvailable:\s+(\d+)/i', $memInfo, $m)) {
                $ramUsed = max(0, $ramTotal - ((int)$m[1] * 1024));
            }
        }
    }
}

$ramPercent = $ramTotal > 0 ? (int)round(($ramUsed / $ramTotal) * 100) : 0;

// Disk info
$diskPath = $isWindows ? 'C:' : '/';
$diskTotal = (float)(@disk_total_space($diskPath) ?: 0);
$diskFree = (float)(@disk_free_space($diskPath) ?: 0);
$diskUsed = max(0, $diskTotal - $diskFree);
$diskPercent = $diskTotal > 0 ? (int)round(($diskUsed / $diskTotal) * 100) : 0;
$diskDrive = $isWindows ? 'Disk (C:)' : 'Disk (/)';

// PHP Memory info
$phpUsed = memory_get_usage(true);
$phpLimitBytes = sysResParseIniBytes(ini_get('memory_limit'));
$phpPercent = $phpLimitBytes > 0 ? min(100, (int)round(($phpUsed / $phpLimitBytes) * 100)) : 0;

$systemInfo['os'] = $os;
$systemInfo['host'] = $host;
$systemInfo['kernel'] = $kernel;
$systemInfo['motherboard'] = $motherboard;
$systemInfo['uptime'] = $uptime;
$systemInfo['shell'] = $shell;
$systemInfo['resolution'] = $resolution;
$systemInfo['terminal'] = $terminal;
$systemInfo['cpu'] = $cpu;
$systemInfo['gpu'] = $gpus;
$systemInfo['memory'] = [
    'used' => $ramUsed,
    'total' => $ramTotal,
    'percent' => $ramPercent,
    'display' => sysResFormatGiB($ramUsed) . ' / ' . sysResFormatGiB($ramTotal) . ' (' . $ramPercent . '%)',
    'color' => sysResGetColor($ramPercent),
];
$systemInfo['disk'] = [
    'drive' => $diskDrive,
    'used' => $diskUsed,
    'total' => $diskTotal,
    'percent' => $diskPercent,
    'display' => sysResFormatGiB($diskUsed) . ' / ' . sysResFormatGiB($diskTotal) . ' (' . $diskPercent . '%)',
    'color' => sysResGetColor($diskPercent),
];
$systemInfo['cpuUsage'] = [
    'percent' => $cpuUsage,
    'color' => sysResGetColor($cpuUsage),
];

// Include top-level ram/disk/cpu/php keys expected by dashboard.php AJAX updater
echo json_encode([
    'success' => true,
    'timestamp' => date('Y-m-d H:i:s'),
    'ram' => [
        'used' => $ramUsed,
        'total' => $ramTotal,
        'percent' => $ramPercent,
        'usedFormatted' => sysResFormatBytes($ramUsed),
        'totalFormatted' => sysResFormatBytes($ramTotal),
        'color' => sysResGetColor($ramPercent),
    ],
    'disk' => [
        'used' => $diskUsed,
        'total' => $diskTotal,
        'percent' => $diskPercent,
        'usedFormatted' => sysResFormatBytes($diskUsed),
        'totalFormatted' => sysResFormatBytes($diskTotal),
        'color' => sysResGetColor($diskPercent),
    ],
    'cpu' => [
        'percent' => $cpuUsage,
        'color' => sysResGetColor($cpuUsage),
    ],
    'php' => [
        'used' => $phpUsed,
        'limit' => ini_get('memory_limit'),
        'percent' => $phpPercent,
        'usedFormatted' => sysResFormatBytes($phpUsed),
        'color' => sysResGetColor($phpPercent),
    ],
    'system' => $systemInfo,
]);
