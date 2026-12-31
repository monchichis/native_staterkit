<?php
include('../connection/connection.php');
include_once __DIR__ . '/count_table.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit();
}

if (!($conn instanceof mysqli) || empty($database_name)) {
    $_SESSION['notification'] = 'Database connection invalid.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

// Block importing SQL once the application is already installed
if (isAppInstalled($conn)) {
    $_SESSION['notification'] = 'Application is already installed. SQL import is disabled.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

// Respect dynamic CSRF setting configured in step 1
verifyCsrf(false, '../index.php', $conn);

// Validate uploaded SQL file
if (!isset($_FILES['sql_file'])) {
    $_SESSION['notification'] = 'No SQL file uploaded.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

$validation = validateUploadedFile($_FILES['sql_file'], ['sql'], 10 * 1024 * 1024, false);
if (!$validation['valid']) {
    $_SESSION['notification'] = $validation['error'];
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

$sqlContent = file_get_contents($_FILES['sql_file']['tmp_name']);
if ($sqlContent === false || trim($sqlContent) === '') {
    $_SESSION['notification'] = 'Uploaded SQL file is empty.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

$targetDb = $database_name;

// Disable strict exception mode while flushing multi_query statements
mysqli_report(MYSQLI_REPORT_OFF);

if (mysqli_multi_query($conn, $sqlContent)) {
    $hasError = false;
    $errorMsg = '';
    do {
        if ($result = mysqli_store_result($conn)) {
            mysqli_free_result($result);
        }
        if (mysqli_errno($conn)) {
            $hasError = true;
            $errorMsg = mysqli_error($conn);
            break;
        }
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));

    if ($hasError) {
        $_SESSION['notification'] = 'Import Error: ' . $errorMsg;
        $_SESSION['notification_type'] = 'error';
    } else {
        $_SESSION['notification'] = "Tables imported successfully to {$targetDb}.";
        $_SESSION['notification_type'] = 'success';
    }
} else {
    $_SESSION['notification'] = 'Import Error: ' . mysqli_error($conn);
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../index.php');
exit();
