<?php
/**
 * Core Security Helper
 * Handles secure sessions, dynamic CSRF protection, output escaping,
 * access control guards, file upload validation, and safe flash notifications.
 * Compatible with PHP 7.4 - 8.2+
 */

if (!function_exists('startSecureSession')) {
    function startSecureSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            );

            if (!headers_sent()) {
                if (PHP_VERSION_ID >= 70300) {
                    session_set_cookie_params([
                        'lifetime' => 0,
                        'path' => '/',
                        'domain' => '',
                        'secure' => $isHttps,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                } else {
                    session_set_cookie_params(0, '/; samesite=Lax', '', $isHttps, true);
                }
            }

            session_start();
        }
    }
}

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('normalizeModuleName')) {
    function normalizeModuleName($name)
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim((string)$name)));
        return trim($slug, '_');
    }
}

if (!function_exists('isCsrfEnabled')) {
    function isCsrfEnabled($conn = null, $forceRefresh = false)
    {
        static $cached = null;

        if ($forceRefresh) {
            $cached = null;
        }

        if ($cached !== null && $conn === null) {
            return $cached;
        }

        if ($conn === null && isset($GLOBALS['conn'])) {
            $conn = $GLOBALS['conn'];
        }

        if ($conn instanceof mysqli) {
            try {
                $result = @$conn->query("SELECT csrf_enabled FROM tbl_aplikasi ORDER BY id DESC LIMIT 1");
                if ($result instanceof mysqli_result) {
                    $row = $result->fetch_assoc();
                    $result->free();
                    if ($row !== null && array_key_exists('csrf_enabled', $row)) {
                        $cached = ((int)$row['csrf_enabled'] === 1);
                        return $cached;
                    }
                }
            } catch (Throwable $e) {
                // Table or column may not exist yet during installation/upgrade
            }
        }

        $cached = defined('CSRF_ENABLED') ? (bool)CSRF_ENABLED : true;
        return $cached;
    }
}

if (!function_exists('csrfToken')) {
    function csrfToken($regenerate = false)
    {
        startSecureSession();
        if ($regenerate || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrfField')) {
    function csrfField($conn = null)
    {
        if (!isCsrfEnabled($conn)) {
            return '';
        }
        return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
    }
}

if (!function_exists('isSafeRedirectUrl')) {
    function isSafeRedirectUrl($url)
    {
        if (!is_string($url) || $url === '') {
            return false;
        }
        // Reject newlines to prevent header injection
        if (preg_match('/[\r\n]/', $url)) {
            return false;
        }
        // Relative path (not protocol-relative)
        if (strpos($url, '//') === 0) {
            return false;
        }
        $parsed = parse_url($url);
        if ($parsed === false) {
            return false;
        }
        if (!isset($parsed['host'])) {
            return true;
        }
        $currentHost = $_SERVER['HTTP_HOST'] ?? '';
        $urlHost = $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
        return strcasecmp($parsed['host'], strtok($currentHost, ':')) === 0 || strcasecmp($urlHost, $currentHost) === 0;
    }
}

if (!function_exists('verifyCsrf')) {
    function verifyCsrf($isJson = false, $redirectUrl = null, $conn = null)
    {
        if (!isCsrfEnabled($conn)) {
            return true;
        }

        startSecureSession();

        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $valid = (
            is_string($token) &&
            $token !== '' &&
            !empty($_SESSION['csrf_token']) &&
            is_string($_SESSION['csrf_token']) &&
            hash_equals($_SESSION['csrf_token'], $token)
        );

        if (!$valid) {
            $isAjax = $isJson || (
                !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            );

            if ($isAjax) {
                if (!headers_sent()) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                }
                echo json_encode([
                    'status' => 'error',
                    'error' => 'Invalid CSRF token.',
                    'message' => 'Invalid CSRF token. Please refresh the page and try again.',
                ]);
                exit();
            }

            $_SESSION['notification'] = 'Invalid CSRF token. Please refresh the page and try again.';
            $_SESSION['notification_type'] = 'error';

            $target = $redirectUrl;
            if (!$target) {
                $referer = $_SERVER['HTTP_REFERER'] ?? '';
                $target = isSafeRedirectUrl($referer) ? $referer : 'index.php';
            }

            header('Location: ' . $target);
            exit();
        }

        return true;
    }
}

if (!function_exists('syncCsrfConfigFile')) {
    function syncCsrfConfigFile($enabled)
    {
        $configFile = __DIR__ . '/../connection/connection.php';
        if (!is_file($configFile) || !is_writable($configFile)) {
            return false;
        }

        $content = @file_get_contents($configFile);
        if ($content === false) {
            return false;
        }

        $boolStr = $enabled ? 'true' : 'false';
        $pattern = "/define\(\s*['\"]CSRF_ENABLED['\"]\s*,\s*(?:true|false)\s*\)\s*;/i";

        if (preg_match($pattern, $content)) {
            $updated = preg_replace($pattern, "define('CSRF_ENABLED', {$boolStr});", $content, 1);
            if ($updated !== null && $updated !== $content) {
                return @file_put_contents($configFile, $updated) !== false;
            }
            return true;
        }

        return false;
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin($redirect = 'index.php', $isJson = false)
    {
        startSecureSession();

        $loggedIn = (
            !empty($_SESSION['user_id']) &&
            !empty($_SESSION['username']) &&
            ($_SESSION['status'] ?? '') === 'login'
        );

        if (!$loggedIn) {
            if ($isJson) {
                if (!headers_sent()) {
                    http_response_code(401);
                    header('Content-Type: application/json');
                }
                echo json_encode([
                    'status' => 'error',
                    'error' => 'Unauthorized',
                    'message' => 'Authentication required.',
                ]);
                exit();
            }

            $_SESSION['notification'] = 'Please login to continue.';
            $_SESSION['notification_type'] = 'warning';
            header('Location: ' . $redirect);
            exit();
        }

        return true;
    }
}

if (!function_exists('requireSuperAdmin')) {
    function requireSuperAdmin($redirect = 'dashboard.php', $isJson = false)
    {
        $loginRedirect = ($redirect === 'dashboard.php') ? 'index.php' : $redirect;
        requireLogin($loginRedirect, $isJson);

        if (($_SESSION['level'] ?? '') !== 'SuperAdmin') {
            if ($isJson) {
                if (!headers_sent()) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                }
                echo json_encode([
                    'status' => 'error',
                    'error' => 'Forbidden',
                    'message' => 'SuperAdmin access required.',
                ]);
                exit();
            }

            $_SESSION['notification'] = 'Unauthorized access. SuperAdmin privileges required.';
            $_SESSION['notification_type'] = 'error';
            header('Location: ' . ($redirect ?: 'dashboard.php'));
            exit();
        }

        return true;
    }
}

if (!function_exists('requirePermission')) {
    function requirePermission($conn, $module, $action, $redirect = 'dashboard.php', $isJson = false)
    {
        $loginRedirect = (strpos($redirect, '../../') === 0) ? '../../index.php' : 'index.php';
        requireLogin($loginRedirect, $isJson);

        if (($_SESSION['level'] ?? '') === 'SuperAdmin') {
            return true;
        }

        $roleId = (int)($_SESSION['role_id'] ?? 0);
        $allowed = false;

        if (class_exists('Permission') && $conn instanceof mysqli && $roleId > 0) {
            $perm = new Permission($conn, $roleId, $_SESSION['level'] ?? null);
            $allowed = $perm->can($module, $action);
        }

        if (!$allowed) {
            if ($isJson) {
                if (!headers_sent()) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                }
                echo json_encode([
                    'status' => 'error',
                    'error' => 'Forbidden',
                    'message' => 'You do not have permission to perform this action.',
                ]);
                exit();
            }

            $_SESSION['notification'] = 'Access denied: you do not have permission to ' . $action . ' ' . $module . '.';
            $_SESSION['notification_type'] = 'error';
            header('Location: ' . ($redirect ?: 'dashboard.php'));
            exit();
        }

        return true;
    }
}

if (!function_exists('isAppInstalled')) {
    function isAppInstalled($conn)
    {
        if (!($conn instanceof mysqli)) {
            return false;
        }

        try {
            $result = @$conn->query("SELECT COUNT(*) AS cnt FROM tbl_aplikasi");
            if ($result instanceof mysqli_result) {
                $row = $result->fetch_assoc();
                $result->free();
                return ((int)($row['cnt'] ?? 0)) > 0;
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }
}

if (!function_exists('validateUploadedFile')) {
    function validateUploadedFile($file, array $allowedExtensions, $maxBytes, $requireImage = false)
    {
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
            return ['valid' => false, 'error' => 'Invalid upload payload.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => 'Upload failed with error code: ' . (int)$file['error']];
        }

        if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 2);
            return ['valid' => false, 'error' => "File size must be between 1 byte and {$maxMb} MB."];
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $normalizedAllowed = array_map(function ($item) {
            return strtolower(trim($item));
        }, $allowedExtensions);

        if ($ext === '' || !in_array($ext, $normalizedAllowed, true)) {
            return ['valid' => false, 'error' => 'Invalid file type. Allowed: ' . implode(', ', $normalizedAllowed)];
        }

        $mimeMap = [
            'jpg' => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png', 'image/x-png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
            'txt' => ['text/plain'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
            'sql' => ['text/plain', 'text/x-sql', 'application/sql', 'application/octet-stream'],
        ];

        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedMime = (string)@finfo_file($finfo, $file['tmp_name']);
                @finfo_close($finfo);
            }
        } elseif (function_exists('mime_content_type')) {
            $detectedMime = (string)@mime_content_type($file['tmp_name']);
        }

        if ($detectedMime !== '' && isset($mimeMap[$ext])) {
            if (!in_array(strtolower($detectedMime), $mimeMap[$ext], true)) {
                return ['valid' => false, 'error' => 'File MIME type does not match extension.'];
            }
        }

        if ($requireImage) {
            if (@getimagesize($file['tmp_name']) === false) {
                return ['valid' => false, 'error' => 'Uploaded file is not a valid image.'];
            }
        }

        $cleanBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
        $cleanBase = ltrim($cleanBase, '.');
        if ($cleanBase === '') {
            $cleanBase = 'file.' . $ext;
        }
        $safeName = bin2hex(random_bytes(8)) . '_' . $cleanBase;

        return [
            'valid' => true,
            'ext' => $ext,
            'mime' => $detectedMime,
            'safe_name' => $safeName,
        ];
    }
}

if (!function_exists('renderNotificationScript')) {
    function renderNotificationScript()
    {
        startSecureSession();
        if (!isset($_SESSION['notification']) || $_SESSION['notification'] === '') {
            return;
        }

        $notification = (string)$_SESSION['notification'];
        $rawType = strtolower((string)($_SESSION['notification_type'] ?? 'info'));
        $allowedTypes = ['info', 'success', 'warning', 'error'];
        $notificationType = in_array($rawType, $allowedTypes, true) ? $rawType : 'info';

        unset($_SESSION['notification'], $_SESSION['notification_type']);

        $jsonMessage = json_encode($notification, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        echo "<script>
            (function() {
                function showFlashNotification() {
                    if (typeof toastr !== 'undefined') {
                        toastr.options = {
                            closeButton: true,
                            progressBar: true,
                            showMethod: 'slideDown',
                            timeOut: 4000
                        };
                        toastr['{$notificationType}']({$jsonMessage});
                    }
                }
                if (document.readyState === 'complete') {
                    showFlashNotification();
                } else {
                    window.addEventListener('load', function() {
                        setTimeout(showFlashNotification, 150);
                    });
                }
            })();
        </script>\n";
    }
}
