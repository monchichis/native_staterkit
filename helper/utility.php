<?php
// Fungsi untuk mengubah byte ke format yang lebih mudah dibaca
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max((float)$bytes, 0);
        $pow = $bytes > 0 ? floor(log($bytes) / log(1024)) : 0;
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

$currentMemoryUsage = memory_get_usage();
$peakMemoryUsage = max(1, memory_get_peak_usage());
$currentMemoryUsageFormatted = formatBytes($currentMemoryUsage);
$peakMemoryUsageFormatted = formatBytes($peakMemoryUsage);
$memoryUsagePercentage = ($currentMemoryUsage / $peakMemoryUsage) * 100;
$memoryUsagePercentageFormatted = number_format($memoryUsagePercentage, 2);

if (!function_exists('get_browser_name')) {
    function get_browser_name() {
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        if (strpos($user_agent, 'Opera') !== false || strpos($user_agent, 'OPR/') !== false) {
            return 'Opera';
        } elseif (strpos($user_agent, 'Edg') !== false) {
            return 'Microsoft Edge';
        } elseif (strpos($user_agent, 'Chrome') !== false) {
            return 'Google Chrome';
        } elseif (strpos($user_agent, 'Safari') !== false) {
            return 'Safari';
        } elseif (strpos($user_agent, 'Firefox') !== false) {
            return 'Mozilla Firefox';
        } elseif (strpos($user_agent, 'MSIE') !== false || strpos($user_agent, 'Trident/7') !== false) {
            return 'Internet Explorer';
        }

        return 'Other';
    }
}

$browser_name = get_browser_name();

if (!function_exists('get_ram_info')) {
    function get_ram_info() {
        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        if (!function_exists('shell_exec') || in_array('shell_exec', $disabled, true)) {
            return ['total_ram' => 'N/A', 'used_ram' => 'N/A', 'percentage_used' => 0];
        }

        $os = strtolower(php_uname('s'));
        $total_ram_in_kb = 0;
        $used_ram_in_kb = 0;

        if (strpos($os, 'linux') !== false) {
            $mem_info = @shell_exec('free -k | grep Mem');
            if ($mem_info) {
                $parts = preg_split('/\s+/', trim($mem_info));
                $total_ram_in_kb = isset($parts[1]) ? (float)$parts[1] : 0;
                $available = isset($parts[6]) ? (float)$parts[6] : (isset($parts[3]) ? (float)$parts[3] : 0);
                $used_ram_in_kb = max(0, $total_ram_in_kb - $available);
            }
        } elseif (strpos($os, 'windows') !== false) {
            // TotalPhysicalMemory is in BYTES; FreePhysicalMemory is in KILOBYTES
            $total_bytes_raw = @shell_exec('wmic ComputerSystem get TotalPhysicalMemory /Value 2>&1');
            $free_kb_raw = @shell_exec('wmic OS get FreePhysicalMemory /Value 2>&1');

            if ($total_bytes_raw && preg_match('/TotalPhysicalMemory=(\d+)/i', $total_bytes_raw, $mTotal) &&
                $free_kb_raw && preg_match('/FreePhysicalMemory=(\d+)/i', $free_kb_raw, $mFree)) {
                $total_ram_in_kb = ((float)$mTotal[1]) / 1024;
                $free_ram_in_kb = (float)$mFree[1];
                $used_ram_in_kb = max(0, $total_ram_in_kb - $free_ram_in_kb);
            } else {
                // Fallback for newer Windows 11 without wmic
                $ps = @shell_exec('powershell -NoProfile -Command "$cs=Get-CimInstance Win32_ComputerSystem;$os=Get-CimInstance Win32_OperatingSystem;\"{0},{1}\" -f [int64]($cs.TotalPhysicalMemory/1024),[int64]$os.FreePhysicalMemory"');
                if ($ps && preg_match('/(\d+),(\d+)/', trim($ps), $m)) {
                    $total_ram_in_kb = (float)$m[1];
                    $free_ram_in_kb = (float)$m[2];
                    $used_ram_in_kb = max(0, $total_ram_in_kb - $free_ram_in_kb);
                }
            }
        }

        if ($total_ram_in_kb <= 0) {
            return ['total_ram' => 'N/A', 'used_ram' => 'N/A', 'percentage_used' => 0];
        }

        $percentage_used = ($used_ram_in_kb / $total_ram_in_kb) * 100;
        $total_ram_in_gb = number_format($total_ram_in_kb / (1024 * 1024), 2);
        $used_ram_in_gb = number_format($used_ram_in_kb / (1024 * 1024), 2);

        return [
            'total_ram' => $total_ram_in_gb . ' GB',
            'used_ram' => $used_ram_in_gb . ' GB',
            'percentage_used' => round($percentage_used, 2),
        ];
    }
}

$ram_info = get_ram_info();
