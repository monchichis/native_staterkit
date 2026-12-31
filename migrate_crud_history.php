<?php
include 'connection/connection.php';

// Protect migration endpoint (SuperAdmin only)
requireSuperAdmin('index.php');

$errors = [];
$success = [];

$sql1 = "CREATE TABLE IF NOT EXISTS `crud_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `table_name` varchar(128) NOT NULL,
  `module_title` varchar(128) NOT NULL,
  `file_name` varchar(128) NOT NULL,
  `columns_config` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$sql2 = "CREATE TABLE IF NOT EXISTS `role_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `module_name` varchar(128) NOT NULL,
  `can_view` tinyint(1) NOT NULL DEFAULT 0,
  `can_create` tinyint(1) NOT NULL DEFAULT 0,
  `can_update` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_module` (`role_id`, `module_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    if ($conn->query($sql1)) {
        $success[] = 'Table crud_history created/verified successfully.';
    }
} catch (Throwable $e) {
    $errors[] = 'Error creating crud_history: ' . $e->getMessage();
}

try {
    if ($conn->query($sql2)) {
        $success[] = 'Table role_permissions created/verified successfully.';
    }
} catch (Throwable $e) {
    $errors[] = 'Error creating role_permissions: ' . $e->getMessage();
}

// Add dynamic csrf_enabled column to tbl_aplikasi if missing
try {
    $colCheck = $conn->query("SHOW COLUMNS FROM `tbl_aplikasi` LIKE 'csrf_enabled'");
    if ($colCheck instanceof mysqli_result) {
        if ($colCheck->num_rows === 0) {
            $conn->query("ALTER TABLE `tbl_aplikasi` ADD COLUMN `csrf_enabled` TINYINT(1) NOT NULL DEFAULT 1");
            $success[] = 'Column csrf_enabled added to tbl_aplikasi.';
        } else {
            $success[] = 'Column csrf_enabled already exists in tbl_aplikasi.';
        }
        $colCheck->free();
    }
} catch (Throwable $e) {
    $errors[] = 'Error verifying csrf_enabled column: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Migration Results | Native Starterkit</title>
</head>
<body style="font-family: sans-serif; padding: 20px;">
    <h2>Migration Results</h2>
    <?php if (!empty($success)): ?>
        <div style="color: green;">
            <?php foreach ($success as $msg): ?>
                <p>&#10004; <?= e($msg) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div style="color: red;">
            <?php foreach ($errors as $msg): ?>
                <p>&#10008; <?= e($msg) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <p>
        <a href="dashboard.php">Dashboard</a> |
        <a href="generator_crud.php">CRUD Generator</a> |
        <a href="role_permissions.php">Role Permissions</a>
    </p>
</body>
</html>
