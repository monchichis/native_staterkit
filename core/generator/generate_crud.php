<?php
include('../../connection/connection.php');

requireSuperAdmin('../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../generator_crud.php');
    exit();
}

verifyCsrf(false, '../../generator_crud.php', $conn);

$tableName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['table_name'] ?? ''));
$moduleTitle = trim((string)($_POST['module_title'] ?? ''));
$columns = $_POST['cols'] ?? [];
$menuGroupId = isset($_POST['menu_group_id']) ? (int)$_POST['menu_group_id'] : 0;
$menuIcon = trim((string)($_POST['menu_icon'] ?? 'fa fa-table'));
if ($menuIcon === '') {
    $menuIcon = 'fa fa-table';
}

// Generate clean file name from module title (lowercase, underscores)
$fileName = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $moduleTitle));
$fileName = trim($fileName, '_');

if ($tableName === '' || $fileName === '' || !is_array($columns) || empty($columns)) {
    $_SESSION['notification'] = 'Invalid input.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_crud.php');
    exit();
}

// Prevent overwriting core system files
$reservedNames = [
    'index', 'dashboard', 'user', 'list_role', 'menu-submenu', 'access_menu',
    'role_permissions', 'profile', 'generator_crud', 'generator_table',
    'generator_table_create', 'generator_table_structure', 'migrate_crud_history'
];
if (in_array($fileName, $reservedNames, true)) {
    $_SESSION['notification'] = "Module name '{$fileName}' is reserved by the system.";
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_crud.php');
    exit();
}

// Verify table exists
$tableCheck = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($tableName) . "'");
if (!$tableCheck || $tableCheck->num_rows === 0) {
    $_SESSION['notification'] = "Table '{$tableName}' does not exist.";
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../generator_crud.php');
    exit();
}
$tableCheck->free();

$coreDir = __DIR__ . '/../' . $fileName;
if (!is_dir($coreDir)) {
    mkdir($coreDir, 0755, true);
}

// Helper to detect primary key of any table dynamically
function detectPrimaryKey($conn, $tbl) {
    $safeTbl = preg_replace('/[^a-zA-Z0-9_]/', '', $tbl);
    $res = @$conn->query("SHOW KEYS FROM `{$safeTbl}` WHERE Key_name = 'PRIMARY'");
    if ($res instanceof mysqli_result) {
        $row = $res->fetch_assoc();
        $res->free();
        if (!empty($row['Column_name'])) {
            return preg_replace('/[^a-zA-Z0-9_]/', '', $row['Column_name']);
        }
    }
    return 'id';
}

// --- 1. Analyze Columns & Relations ---
$pk = detectPrimaryKey($conn, $tableName);
$validCols = [];
$relations = [];
$fileColumns = [];

foreach ($columns as $field => $cfg) {
    $cleanField = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$field);
    if ($cleanField === '' || !isset($cfg['include'])) {
        continue;
    }

    if (($cfg['key'] ?? '') === 'PRI') {
        $pk = $cleanField;
    }

    $validCols[] = $cleanField;

    if (isset($cfg['is_relation']) && !empty($cfg['ref_table']) && !empty($cfg['ref_col'])) {
        $refTable = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$cfg['ref_table']);
        $refCol = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$cfg['ref_col']);
        if ($refTable !== '' && $refCol !== '') {
            $relations[$cleanField] = [
                'table' => $refTable,
                'pk' => detectPrimaryKey($conn, $refTable),
                'display' => $refCol,
            ];
        }
    }

    $inputType = $cfg['input_type'] ?? 'text';
    if ($inputType === 'file' || $inputType === 'file_dropzone') {
        $rawExts = array_filter(array_map('trim', explode(',', (string)($cfg['file_extensions'] ?? 'jpg,jpeg,png,gif,pdf'))));
        $safeExts = array_values(array_filter(array_map(function ($e) {
            return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $e));
        }, $rawExts)));
        if (empty($safeExts)) {
            $safeExts = ['jpg', 'jpeg', 'png', 'pdf'];
        }
        $fileColumns[$cleanField] = [
            'type' => $inputType,
            'extensions' => implode(',', $safeExts),
            'extensions_array' => $safeExts,
            'max_size' => max(1, (int)($cfg['file_max_size'] ?? 2)),
            'multiple' => isset($cfg['file_multiple']) && $cfg['file_multiple'] == '1',
        ];
    }
}

$hasFileUpload = !empty($fileColumns);
$safeTitle = htmlspecialchars($moduleTitle, ENT_QUOTES, 'UTF-8');

// Helper to get custom Display Label or humanized column name
function getColumnLabel($columnsData, $col) {
    $custom = trim((string)($columnsData[$col]['label'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }
    return ucwords(str_replace('_', ' ', $col));
}

// Helper for server-side validation code
function generateValidationCode($cols, $columnsData, $fileName, $pk = 'id') {
    $code = "    \$errors = [];\n";
    foreach ($cols as $field) {
        if ($field === $pk) continue;
        $rules = $columnsData[$field]['validations'] ?? [];
        if (empty($rules) || !is_array($rules)) continue;

        $label = addslashes(getColumnLabel($columnsData, $field));
        if (in_array('required', $rules, true)) {
            $code .= "    if (!isset(\$_POST['{$field}']) || trim((string)\$_POST['{$field}']) === '') {\n        \$errors[] = \"{$label} is required.\";\n    }\n";
        }
        if (in_array('numeric', $rules, true)) {
            $code .= "    if (isset(\$_POST['{$field}']) && \$_POST['{$field}'] !== '' && !is_numeric(\$_POST['{$field}'])) {\n        \$errors[] = \"{$label} must be a number.\";\n    }\n";
        }
        if (in_array('email', $rules, true)) {
            $code .= "    if (!empty(\$_POST['{$field}']) && !filter_var(\$_POST['{$field}'], FILTER_VALIDATE_EMAIL)) {\n        \$errors[] = \"Invalid email format for {$label}.\";\n    }\n";
        }
        if (in_array('rupiah', $rules, true)) {
            $code .= "    if (isset(\$_POST['{$field}'])) {\n        \$_POST['{$field}'] = preg_replace('/[^0-9]/', '', (string)\$_POST['{$field}']);\n    }\n";
            $code .= "    if (!empty(\$_POST['{$field}']) && !is_numeric(\$_POST['{$field}'])) {\n        \$errors[] = \"{$label} must be a valid Rupiah amount.\";\n    }\n";
        }
    }
    $code .= "    if (!empty(\$errors)) {\n";
    $code .= "        \$_SESSION['notification'] = implode(' | ', \$errors);\n";
    $code .= "        \$_SESSION['notification_type'] = 'error';\n";
    $code .= "        header('Location: ../../{$fileName}.php');\n";
    $code .= "        exit();\n";
    $code .= "    }\n";
    return $code;
}

// Reusable safe file upload helper block for generated create/update scripts
$uploadHelpersCode = '';
if ($hasFileUpload) {
    $uploadHelpersCode = <<<'PHP'
function moduleUploadSingleFile($file, array $allowedExts, $maxMb, $uploadDir = '../../uploads/') {
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $check = validateUploadedFile($file, $allowedExts, $maxMb * 1024 * 1024, false);
    if (!$check['valid']) {
        return ['error' => $check['error']];
    }
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $check['safe_name'])) {
        return ['success' => true, 'filename' => $check['safe_name']];
    }
    return ['error' => 'Failed to move uploaded file.'];
}

function moduleUploadMultipleFiles($files, array $allowedExts, $maxMb, $uploadDir = '../../uploads/') {
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $uploaded = [];
    $count = isset($files['name']) && is_array($files['name']) ? count($files['name']) : 0;
    for ($i = 0; $i < $count; $i++) {
        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $single = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i],
        ];
        $check = validateUploadedFile($single, $allowedExts, $maxMb * 1024 * 1024, false);
        if (!$check['valid']) {
            return ['error' => $check['error']];
        }
        if (move_uploaded_file($single['tmp_name'], $uploadDir . $check['safe_name'])) {
            $uploaded[] = $check['safe_name'];
        } else {
            return ['error' => 'Failed to save uploaded file.'];
        }
    }
    return ['success' => true, 'filenames' => json_encode($uploaded)];
}

function moduleDeletePhysicalFile($filename, $uploadDir = '../../uploads/') {
    if (empty($filename)) return;
    $safeBase = basename((string)$filename);
    $path = $uploadDir . $safeBase;
    if (is_file($path)) {
        @unlink($path);
    }
}

PHP;
}

// --- 2a. Generate CREATE Action ---
$createCode = "<?php\ninclude('../../connection/connection.php');\n\n";
$createCode .= "requirePermission(\$conn, '{$fileName}', 'create', '../../dashboard.php');\n\n";
$createCode .= "if (\$_SERVER['REQUEST_METHOD'] !== 'POST') {\n    header('Location: ../../{$fileName}.php');\n    exit();\n}\n\n";
$createCode .= "verifyCsrf(false, '../../{$fileName}.php', \$conn);\n\n";
$createCode .= $uploadHelpersCode;
$createCode .= generateValidationCode($validCols, $columns, $fileName, $pk);

$insertFields = [];
$paramTypes = '';
$postVars = [];

foreach ($validCols as $col) {
    if ($col === $pk && (($columns[$col]['key'] ?? '') === 'PRI')) {
        continue;
    }
    $insertFields[] = "`{$col}`";
    $paramTypes .= 's';

    if (isset($fileColumns[$col])) {
        $extExport = var_export($fileColumns[$col]['extensions_array'], true);
        $maxSize = $fileColumns[$col]['max_size'];
        $isMultiple = $fileColumns[$col]['multiple'];

        $postVars[] = "\${$col} = '';";
        if ($isMultiple) {
            $postVars[] = "if (isset(\$_FILES['{$col}']) && !empty(\$_FILES['{$col}']['name'][0])) {";
            $postVars[] = "    \$uploadResult = moduleUploadMultipleFiles(\$_FILES['{$col}'], {$extExport}, {$maxSize});";
            $postVars[] = "    if (isset(\$uploadResult['error'])) {";
            $postVars[] = "        \$_SESSION['notification'] = \$uploadResult['error'];";
            $postVars[] = "        \$_SESSION['notification_type'] = 'error';";
            $postVars[] = "        header('Location: ../../{$fileName}.php');";
            $postVars[] = "        exit();";
            $postVars[] = "    }";
            $postVars[] = "    \${$col} = \$uploadResult['filenames'];";
            $postVars[] = "}";
        } else {
            $postVars[] = "if (isset(\$_FILES['{$col}']) && \$_FILES['{$col}']['error'] !== UPLOAD_ERR_NO_FILE) {";
            $postVars[] = "    \$uploadResult = moduleUploadSingleFile(\$_FILES['{$col}'], {$extExport}, {$maxSize});";
            $postVars[] = "    if (isset(\$uploadResult['error'])) {";
            $postVars[] = "        \$_SESSION['notification'] = \$uploadResult['error'];";
            $postVars[] = "        \$_SESSION['notification_type'] = 'error';";
            $postVars[] = "        header('Location: ../../{$fileName}.php');";
            $postVars[] = "        exit();";
            $postVars[] = "    }";
            $postVars[] = "    \${$col} = \$uploadResult['filename'];";
            $postVars[] = "}";
        }
    } else {
        $postVars[] = "\${$col} = \$_POST['{$col}'] ?? '';";
    }
}

$createCode .= "\n    " . implode("\n    ", $postVars) . "\n\n";
$createCode .= "    \$query = \"INSERT INTO `{$tableName}` (" . implode(', ', $insertFields) . ') VALUES (' . implode(', ', array_fill(0, count($insertFields), '?')) . ")\";\n";
$createCode .= "    \$stmt = \$conn->prepare(\$query);\n";
$createCode .= "    \$stmt->bind_param('{$paramTypes}', " . implode(', ', array_map(function ($c) { return "\${$c}"; }, array_map(function ($f) { return trim($f, '`'); }, $insertFields))) . ");\n\n";
$createCode .= "    if (\$stmt->execute()) {\n";
$createCode .= "        \$_SESSION['notification'] = 'Data added successfully.';\n";
$createCode .= "        \$_SESSION['notification_type'] = 'success';\n";
$createCode .= "    } else {\n";
$createCode .= "        \$_SESSION['notification'] = 'Error saving data.';\n";
$createCode .= "        \$_SESSION['notification_type'] = 'error';\n";
$createCode .= "    }\n";
$createCode .= "    \$stmt->close();\n";
$createCode .= "    header('Location: ../../{$fileName}.php');\nexit();\n";

file_put_contents("{$coreDir}/create.php", $createCode);

// --- 2b. Generate UPDATE Action ---
$updateCode = "<?php\ninclude('../../connection/connection.php');\n\n";
$updateCode .= "requirePermission(\$conn, '{$fileName}', 'update', '../../dashboard.php');\n\n";
$updateCode .= "if (\$_SERVER['REQUEST_METHOD'] !== 'POST') {\n    header('Location: ../../{$fileName}.php');\n    exit();\n}\n\n";
$updateCode .= "verifyCsrf(false, '../../{$fileName}.php', \$conn);\n\n";
$updateCode .= $uploadHelpersCode;
$updateCode .= "    \$id = \$_POST['{$pk}'] ?? '';\n";
$updateCode .= "    if (\$id === '') {\n        \$_SESSION['notification'] = 'Invalid record ID.';\n        \$_SESSION['notification_type'] = 'error';\n        header('Location: ../../{$fileName}.php');\n        exit();\n    }\n";
$updateCode .= generateValidationCode($validCols, $columns, $fileName, $pk);

$updateSets = [];
$uParamTypes = '';
$uPostVars = [];
$uFields = [];

foreach ($validCols as $col) {
    if ($col === $pk) continue;
    $updateSets[] = "`{$col}` = ?";
    $uParamTypes .= 's';
    $uFields[] = "\${$col}";

    if (isset($fileColumns[$col])) {
        $extExport = var_export($fileColumns[$col]['extensions_array'], true);
        $maxSize = $fileColumns[$col]['max_size'];
        $isMultiple = $fileColumns[$col]['multiple'];

        $uPostVars[] = "\${$col} = \$_POST['{$col}_existing'] ?? '';";
        if ($isMultiple) {
            $uPostVars[] = "if (isset(\$_FILES['{$col}']) && !empty(\$_FILES['{$col}']['name'][0])) {";
            $uPostVars[] = "    \$uploadResult = moduleUploadMultipleFiles(\$_FILES['{$col}'], {$extExport}, {$maxSize});";
            $uPostVars[] = "    if (isset(\$uploadResult['error'])) {";
            $uPostVars[] = "        \$_SESSION['notification'] = \$uploadResult['error'];";
            $uPostVars[] = "        \$_SESSION['notification_type'] = 'error';";
            $uPostVars[] = "        header('Location: ../../{$fileName}.php');";
            $uPostVars[] = "        exit();";
            $uPostVars[] = "    }";
            $uPostVars[] = "    \$existingFiles = json_decode(\${$col}, true) ?: [];";
            $uPostVars[] = "    \$newFiles = json_decode(\$uploadResult['filenames'], true) ?: [];";
            $uPostVars[] = "    \${$col} = json_encode(array_merge(\$existingFiles, \$newFiles));";
            $uPostVars[] = "}";
        } else {
            $uPostVars[] = "if (isset(\$_FILES['{$col}']) && \$_FILES['{$col}']['error'] !== UPLOAD_ERR_NO_FILE) {";
            $uPostVars[] = "    \$uploadResult = moduleUploadSingleFile(\$_FILES['{$col}'], {$extExport}, {$maxSize});";
            $uPostVars[] = "    if (isset(\$uploadResult['error'])) {";
            $uPostVars[] = "        \$_SESSION['notification'] = \$uploadResult['error'];";
            $uPostVars[] = "        \$_SESSION['notification_type'] = 'error';";
            $uPostVars[] = "        header('Location: ../../{$fileName}.php');";
            $uPostVars[] = "        exit();";
            $uPostVars[] = "    }";
            $uPostVars[] = "    if (!empty(\${$col})) { moduleDeletePhysicalFile(\${$col}); }";
            $uPostVars[] = "    \${$col} = \$uploadResult['filename'];";
            $uPostVars[] = "}";
        }
    } else {
        $uPostVars[] = "\${$col} = \$_POST['{$col}'] ?? '';";
    }
}

$uParamTypes .= 's';
$uFields[] = '$id';

$updateCode .= "\n    " . implode("\n    ", $uPostVars) . "\n\n";
$updateCode .= "    \$query = \"UPDATE `{$tableName}` SET " . implode(', ', $updateSets) . " WHERE `{$pk}` = ?\";\n";
$updateCode .= "    \$stmt = \$conn->prepare(\$query);\n";
$updateCode .= "    \$stmt->bind_param('{$uParamTypes}', " . implode(', ', $uFields) . ");\n\n";
$updateCode .= "    if (\$stmt->execute()) {\n";
$updateCode .= "        \$_SESSION['notification'] = 'Data updated successfully.';\n";
$updateCode .= "        \$_SESSION['notification_type'] = 'success';\n";
$updateCode .= "    } else {\n";
$updateCode .= "        \$_SESSION['notification'] = 'Error updating data.';\n";
$updateCode .= "        \$_SESSION['notification_type'] = 'error';\n";
$updateCode .= "    }\n";
$updateCode .= "    \$stmt->close();\n";
$updateCode .= "    header('Location: ../../{$fileName}.php');\nexit();\n";

file_put_contents("{$coreDir}/update.php", $updateCode);

// --- 2c. Generate DELETE Action (POST + CSRF + Permission + File Cleanup) ---
$deleteCode = "<?php\ninclude('../../connection/connection.php');\n\n";
$deleteCode .= "requirePermission(\$conn, '{$fileName}', 'delete', '../../dashboard.php');\n\n";
$deleteCode .= "if (\$_SERVER['REQUEST_METHOD'] !== 'POST') {\n    \$_SESSION['notification'] = 'Invalid request method.';\n    \$_SESSION['notification_type'] = 'error';\n    header('Location: ../../{$fileName}.php');\n    exit();\n}\n\n";
$deleteCode .= "verifyCsrf(false, '../../{$fileName}.php', \$conn);\n\n";
$deleteCode .= "\$id = \$_POST['id'] ?? '';\n";
$deleteCode .= "if (\$id === '') {\n    header('Location: ../../{$fileName}.php');\n    exit();\n}\n\n";

if ($hasFileUpload) {
    $fileColSelect = implode(', ', array_map(function ($c) { return "`{$c}`"; }, array_keys($fileColumns)));
    $deleteCode .= "\$fileStmt = \$conn->prepare(\"SELECT {$fileColSelect} FROM `{$tableName}` WHERE `{$pk}` = ? LIMIT 1\");\n";
    $deleteCode .= "\$fileStmt->bind_param('s', \$id);\n";
    $deleteCode .= "\$fileStmt->execute();\n";
    $deleteCode .= "\$fileRow = \$fileStmt->get_result()->fetch_assoc();\n";
    $deleteCode .= "\$fileStmt->close();\n\n";
}

$deleteCode .= "\$stmt = \$conn->prepare(\"DELETE FROM `{$tableName}` WHERE `{$pk}` = ?\");\n";
$deleteCode .= "\$stmt->bind_param('s', \$id);\n";
$deleteCode .= "if (\$stmt->execute()) {\n";

if ($hasFileUpload) {
    $deleteCode .= "    if (\$fileRow) {\n";
    foreach ($fileColumns as $fCol => $fCfg) {
        if ($fCfg['multiple']) {
            $deleteCode .= "        \$files = json_decode(\$fileRow['{$fCol}'] ?? '', true);\n";
            $deleteCode .= "        if (is_array(\$files)) {\n";
            $deleteCode .= "            foreach (\$files as \$f) {\n";
            $deleteCode .= "                \$p = '../../uploads/' . basename((string)\$f);\n";
            $deleteCode .= "                if (is_file(\$p)) @unlink(\$p);\n";
            $deleteCode .= "            }\n";
            $deleteCode .= "        }\n";
        } else {
            $deleteCode .= "        if (!empty(\$fileRow['{$fCol}'])) {\n";
            $deleteCode .= "            \$p = '../../uploads/' . basename((string)\$fileRow['{$fCol}']);\n";
            $deleteCode .= "            if (is_file(\$p)) @unlink(\$p);\n";
            $deleteCode .= "        }\n";
        }
    }
    $deleteCode .= "    }\n";
}

$deleteCode .= "    \$_SESSION['notification'] = 'Data deleted successfully.';\n";
$deleteCode .= "    \$_SESSION['notification_type'] = 'success';\n";
$deleteCode .= "} else {\n";
$deleteCode .= "    \$_SESSION['notification'] = 'Error deleting data.';\n";
$deleteCode .= "    \$_SESSION['notification_type'] = 'error';\n";
$deleteCode .= "}\n";
$deleteCode .= "\$stmt->close();\n";
$deleteCode .= "header('Location: ../../{$fileName}.php');\nexit();\n";

file_put_contents("{$coreDir}/delete.php", $deleteCode);

// --- 3. Generate View File (RBAC + CSRF + XSS-Safe + data-row Edit) ---
$selectFields = ['t1.*'];
$joins = '';

foreach ($relations as $field => $rel) {
    $alias = $field . '_display';
    $refTable = $rel['table'];
    $refPk = $rel['pk'];
    $refCol = $rel['display'];
    $selectFields[] = "`{$refTable}`.`{$refCol}` AS `{$alias}`";
    $joins .= " LEFT JOIN `{$refTable}` ON t1.`{$field}` = `{$refTable}`.`{$refPk}` ";
}

$selectQuery = 'SELECT ' . implode(', ', $selectFields) . " FROM `{$tableName}` t1 {$joins} ORDER BY t1.`{$pk}` DESC";

$viewContent = "<?php\ninclude('connection/connection.php');\n";
$viewContent .= "requirePermission(\$conn, '{$fileName}', 'view', 'dashboard.php');\n";
$viewContent .= "\$perm = new Permission(\$conn, (int)(\$_SESSION['role_id'] ?? 0), \$_SESSION['level'] ?? null);\n";
$viewContent .= "\$canCreate = \$perm->can('{$fileName}', 'create');\n";
$viewContent .= "\$canUpdate = \$perm->can('{$fileName}', 'update');\n";
$viewContent .= "\$canDelete = \$perm->can('{$fileName}', 'delete');\n";

foreach ($relations as $field => $rel) {
    $varName = $field . '_options';
    $viewContent .= "\${$varName} = \$conn->query(\"SELECT `{$rel['pk']}` AS id, `{$rel['display']}` AS label FROM `{$rel['table']}`\");\n";
}

$viewContent .= "\$pageTitle = " . var_export($moduleTitle, true) . ";\n";
$viewContent .= "\$useDataTables = true;\n";

if ($hasFileUpload) {
    $viewContent .= "\$extraCss = '<style>
        .dropzone-wrapper { border: 2px dashed #ccc; border-radius: 8px; padding: 25px; text-align: center; cursor: pointer; position: relative; background: #fafafa; }
        .dropzone-wrapper:hover, .dropzone-wrapper.dragover { border-color: #1ab394; background: #f0fff0; }
        .dropzone-input { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .current-file { margin-bottom: 10px; padding: 8px; background: #f5f5f5; border-radius: 4px; }
        .file-preview { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 10px; }
        .file-preview-item { position: relative; width: 80px; height: 80px; border-radius: 8px; overflow: hidden; border: 2px solid #ddd; background: #f5f5f5; }
        .file-preview-item img { width: 100%; height: 100%; object-fit: cover; }
    </style>';\n";
}

$viewContent .= "?>\n<?php include 'template/head.php'; ?>\n<body>\n    <div id=\"wrapper\">\n";
$viewContent .= "        <?php include 'template/sidebar.php'; ?>\n";
$viewContent .= "        <div id=\"page-wrapper\" class=\"gray-bg\">\n";
$viewContent .= "            <?php include 'template/header.php'; ?>\n";
$viewContent .= "            <div class=\"row wrapper border-bottom white-bg page-heading\">\n";
$viewContent .= "                <div class=\"col-lg-10\">\n";
$viewContent .= "                    <h2>{$safeTitle}</h2>\n";
$viewContent .= "                    <ol class=\"breadcrumb\">\n";
$viewContent .= "                        <li class=\"breadcrumb-item\"><a href=\"dashboard.php\">Home</a></li>\n";
$viewContent .= "                        <li class=\"breadcrumb-item active\"><strong>{$safeTitle}</strong></li>\n";
$viewContent .= "                    </ol>\n";
$viewContent .= "                </div>\n";
$viewContent .= "            </div>\n";
$viewContent .= "            <div class=\"wrapper wrapper-content animated fadeInRight\">\n";
$viewContent .= "                <div class=\"row\">\n                    <div class=\"col-lg-12\">\n                        <div class=\"ibox\">\n";
$viewContent .= "                            <div class=\"ibox-title\">\n";
$viewContent .= "                                <h5>List of {$safeTitle}</h5>\n";
$viewContent .= "                                <div class=\"ibox-tools\">\n";
$viewContent .= "                                    <?php if (\$canCreate): ?>\n";
$viewContent .= "                                    <button class=\"btn btn-primary btn-xs\" data-toggle=\"modal\" data-target=\"#addModal\">\n";
$viewContent .= "                                        <i class=\"fa fa-plus\"></i> Add New\n";
$viewContent .= "                                    </button>\n";
$viewContent .= "                                    <?php endif; ?>\n";
$viewContent .= "                                </div>\n                            </div>\n";
$viewContent .= "                            <div class=\"ibox-content\">\n                                <div class=\"table-responsive\">\n";
$viewContent .= "                                    <table class=\"table table-striped table-bordered table-hover\" id=\"dataTables\">\n";
$viewContent .= "                                        <thead>\n                                            <tr>\n";
$viewContent .= "                                                <th width=\"5%\">No</th>\n";

foreach ($validCols as $col) {
    if ($col === $pk) continue;
    $colLabel = htmlspecialchars(getColumnLabel($columns, $col), ENT_QUOTES, 'UTF-8');
    $viewContent .= "                                                <th>{$colLabel}</th>\n";
}

$viewContent .= "                                                <th width=\"15%\">Action</th>\n";
$viewContent .= "                                            </tr>\n                                        </thead>\n                                        <tbody>\n";
$viewContent .= "                                            <?php\n";
$viewContent .= "                                            \$no = 1;\n";
$viewContent .= "                                            \$data = \$conn->query(\"{$selectQuery}\");\n";
$viewContent .= "                                            if (\$data):\n";
$viewContent .= "                                            while (\$row = \$data->fetch_assoc()):\n";
$viewContent .= "                                            ?>\n";
$viewContent .= "                                            <tr>\n";
$viewContent .= "                                                <td><?= \$no++ ?></td>\n";

foreach ($validCols as $col) {
    if ($col === $pk) continue;
    if (isset($relations[$col])) {
        $alias = $col . '_display';
        $viewContent .= "                                                <td><?= e(\$row['{$alias}'] ?? '') ?></td>\n";
    } elseif (isset($fileColumns[$col])) {
        $isMultiple = $fileColumns[$col]['multiple'];
        $viewContent .= "                                                <td>\n";
        $viewContent .= "                                                    <?php if (!empty(\$row['{$col}'])): ?>\n";
        if ($isMultiple) {
            $viewContent .= "                                                        <?php \$files = json_decode(\$row['{$col}'], true); if (is_array(\$files) && count(\$files) > 0): ?>\n";
            $viewContent .= "                                                            <div style=\"display:flex;gap:5px;flex-wrap:wrap;\">\n";
            $viewContent .= "                                                            <?php foreach (\$files as \$file): \$fileExt = strtolower(pathinfo(\$file, PATHINFO_EXTENSION)); \$safeFile = e(basename(\$file)); ?>\n";
            $viewContent .= "                                                                <?php if (in_array(\$fileExt, ['jpg','jpeg','png','gif','webp'], true)): ?>\n";
            $viewContent .= "                                                                    <a href=\"uploads/<?= \$safeFile ?>\" target=\"_blank\"><img src=\"uploads/<?= \$safeFile ?>\" style=\"max-width:40px;max-height:40px;border-radius:4px;\"></a>\n";
            $viewContent .= "                                                                <?php else: ?>\n";
            $viewContent .= "                                                                    <a href=\"uploads/<?= \$safeFile ?>\" target=\"_blank\" class=\"btn btn-xs btn-default\"><i class=\"fa fa-file\"></i></a>\n";
            $viewContent .= "                                                                <?php endif; ?>\n";
            $viewContent .= "                                                            <?php endforeach; ?>\n";
            $viewContent .= "                                                            </div>\n";
            $viewContent .= "                                                        <?php else: ?><span class=\"text-muted\">-</span><?php endif; ?>\n";
        } else {
            $viewContent .= "                                                        <?php \$fileExt = strtolower(pathinfo(\$row['{$col}'], PATHINFO_EXTENSION)); \$safeFile = e(basename(\$row['{$col}'])); ?>\n";
            $viewContent .= "                                                        <?php if (in_array(\$fileExt, ['jpg','jpeg','png','gif','webp'], true)): ?>\n";
            $viewContent .= "                                                            <a href=\"uploads/<?= \$safeFile ?>\" target=\"_blank\"><img src=\"uploads/<?= \$safeFile ?>\" style=\"max-width:50px;max-height:50px;border-radius:4px;\"></a>\n";
            $viewContent .= "                                                        <?php else: ?>\n";
            $viewContent .= "                                                            <a href=\"uploads/<?= \$safeFile ?>\" target=\"_blank\" class=\"btn btn-xs btn-default\"><i class=\"fa fa-file\"></i> <?= \$safeFile ?></a>\n";
            $viewContent .= "                                                        <?php endif; ?>\n";
        }
        $viewContent .= "                                                    <?php else: ?><span class=\"text-muted\">-</span><?php endif; ?>\n";
        $viewContent .= "                                                </td>\n";
    } else {
        $colRules = $columns[$col]['validations'] ?? [];
        $isRupiahCol = is_array($colRules) && in_array('rupiah', $colRules, true);
        if ($isRupiahCol) {
            $viewContent .= "                                                <td class=\"text-right text-nowrap\"><?= (\$row['{$col}'] !== null && \$row['{$col}'] !== '') ? 'Rp ' . number_format((float)\$row['{$col}'], 0, ',', '.') : '-' ?></td>\n";
        } else {
            $viewContent .= "                                                <td><?= e(\$row['{$col}'] ?? '') ?></td>\n";
        }
    }
}

$viewContent .= "                                                <td>\n";
$viewContent .= "                                                    <?php if (\$canUpdate): ?>\n";
$viewContent .= "                                                    <button class=\"btn btn-warning btn-xs\" data-row=\"<?= e(json_encode(\$row)) ?>\" onclick=\"editData(this)\"><i class=\"fa fa-edit\"></i> Edit</button>\n";
$viewContent .= "                                                    <?php endif; ?>\n";
$viewContent .= "                                                    <?php if (\$canDelete): ?>\n";
$viewContent .= "                                                    <button class=\"btn btn-danger btn-xs\" data-id=\"<?= e(\$row['{$pk}']) ?>\" onclick=\"confirmDelete(this.getAttribute('data-id'))\"><i class=\"fa fa-trash\"></i> Delete</button>\n";
$viewContent .= "                                                    <?php endif; ?>\n";
$viewContent .= "                                                </td>\n";
$viewContent .= "                                            </tr>\n";
$viewContent .= "                                            <?php endwhile; endif; ?>\n";
$viewContent .= "                                        </tbody>\n                                    </table>\n";
$viewContent .= "                                </div>\n                            </div>\n                        </div>\n                    </div>\n                </div>\n            </div>\n";
$viewContent .= "            <?php include 'template/footer.php'; ?>\n        </div>\n    </div>\n\n";

$formEnctype = $hasFileUpload ? ' enctype="multipart/form-data"' : '';

// Add Modal
$viewContent .= "    <?php if (\$canCreate): ?>\n";
$viewContent .= "    <div class=\"modal fade\" id=\"addModal\" tabindex=\"-1\" role=\"dialog\" aria-hidden=\"true\">\n";
$viewContent .= "        <div class=\"modal-dialog\"><div class=\"modal-content\">\n";
$viewContent .= "            <div class=\"modal-header\"><h4 class=\"modal-title\">Add {$safeTitle}</h4><button type=\"button\" class=\"close\" data-dismiss=\"modal\">&times;</button></div>\n";
$viewContent .= "            <div class=\"modal-body\">\n";
$viewContent .= "                <form action=\"core/{$fileName}/create.php\" method=\"POST\"{$formEnctype}>\n";
$viewContent .= "                    <?= csrfField(\$conn) ?>\n";

foreach ($validCols as $col) {
    if ($col === $pk) continue;
    $inputType = $columns[$col]['input_type'] ?? 'text';
    $rules = $columns[$col]['validations'] ?? [];
    $required = (is_array($rules) && in_array('required', $rules, true)) ? 'required' : '';
    $isRupiah = is_array($rules) && in_array('rupiah', $rules, true);
    $label = htmlspecialchars(getColumnLabel($columns, $col), ENT_QUOTES, 'UTF-8');

    $viewContent .= "                    <div class=\"form-group\">\n                        <label>{$label}</label>\n";
    if (isset($relations[$col])) {
        $viewContent .= "                        <select name=\"{$col}\" class=\"form-control\" {$required}>\n";
        $viewContent .= "                            <option value=\"\">-- Select --</option>\n";
        $viewContent .= "                            <?php if (\${$col}_options): mysqli_data_seek(\${$col}_options, 0); while(\$opt = \${$col}_options->fetch_assoc()): ?>\n";
        $viewContent .= "                                <option value=\"<?= e(\$opt['id']) ?>\"><?= e(\$opt['label']) ?></option>\n";
        $viewContent .= "                            <?php endwhile; endif; ?>\n";
        $viewContent .= "                        </select>\n";
    } elseif ($inputType === 'textarea') {
        $viewContent .= "                        <textarea name=\"{$col}\" class=\"form-control\" {$required}></textarea>\n";
    } elseif ($inputType === 'select') {
        $viewContent .= "                        <select name=\"{$col}\" class=\"form-control\" {$required}><option value=\"\">-- Select --</option><option value=\"Option 1\">Option 1</option><option value=\"Option 2\">Option 2</option></select>\n";
    } elseif ($inputType === 'radio') {
        $viewContent .= "                        <div><label><input type=\"radio\" name=\"{$col}\" value=\"1\" checked> Active</label> <label><input type=\"radio\" name=\"{$col}\" value=\"0\"> Inactive</label></div>\n";
    } elseif ($inputType === 'file' || $inputType === 'file_dropzone') {
        $ext = $fileColumns[$col]['extensions'];
        $maxSize = $fileColumns[$col]['max_size'];
        $multiAttr = $fileColumns[$col]['multiple'] ? ' multiple' : '';
        $inputName = $fileColumns[$col]['multiple'] ? "{$col}[]" : $col;
        $accept = '.' . str_replace(',', ',.', $ext);
        $viewContent .= "                        <div class=\"file-preview\" id=\"preview_{$col}\"></div>\n";
        if ($inputType === 'file_dropzone') {
            $viewContent .= "                        <div class=\"dropzone-wrapper\"><div class=\"dropzone-desc\"><i class=\"fa fa-cloud-upload fa-2x\"></i><p>Drag & drop or click</p><small>Allowed: {$ext} (Max: {$maxSize}MB)</small></div><input type=\"file\" name=\"{$inputName}\" class=\"dropzone-input file-input-preview\" data-preview=\"preview_{$col}\"{$multiAttr} accept=\"{$accept}\"></div>\n";
        } else {
            $viewContent .= "                        <input type=\"file\" name=\"{$inputName}\" class=\"form-control file-input-preview\" data-preview=\"preview_{$col}\"{$multiAttr} accept=\"{$accept}\">\n";
            $viewContent .= "                        <small class=\"text-muted\">Allowed: {$ext} (Max: {$maxSize}MB)</small>\n";
        }
    } elseif ($isRupiah) {
        $viewContent .= "                        <input type=\"text\" name=\"{$col}\" class=\"form-control rupiah-input\" placeholder=\"Rp 0\" {$required}>\n";
    } else {
        $safeInputType = preg_replace('/[^a-zA-Z\-]/', '', $inputType) ?: 'text';
        $viewContent .= "                        <input type=\"{$safeInputType}\" name=\"{$col}\" class=\"form-control\" {$required}>\n";
    }
    $viewContent .= "                    </div>\n";
}

$viewContent .= "                    <button type=\"submit\" class=\"btn btn-primary\">Save</button>\n";
$viewContent .= "                </form>\n            </div>\n        </div></div>\n    </div>\n    <?php endif; ?>\n\n";

// Edit Modal
$viewContent .= "    <?php if (\$canUpdate): ?>\n";
$viewContent .= "    <div class=\"modal fade\" id=\"editModal\" tabindex=\"-1\" role=\"dialog\" aria-hidden=\"true\">\n";
$viewContent .= "        <div class=\"modal-dialog\"><div class=\"modal-content\">\n";
$viewContent .= "            <div class=\"modal-header\"><h4 class=\"modal-title\">Edit {$safeTitle}</h4><button type=\"button\" class=\"close\" data-dismiss=\"modal\">&times;</button></div>\n";
$viewContent .= "            <div class=\"modal-body\">\n";
$viewContent .= "                <form action=\"core/{$fileName}/update.php\" method=\"POST\"{$formEnctype}>\n";
$viewContent .= "                    <?= csrfField(\$conn) ?>\n";
$viewContent .= "                    <input type=\"hidden\" name=\"{$pk}\" id=\"edit_{$pk}\">\n";

foreach ($validCols as $col) {
    if ($col === $pk) continue;
    $inputType = $columns[$col]['input_type'] ?? 'text';
    $rules = $columns[$col]['validations'] ?? [];
    $required = (is_array($rules) && in_array('required', $rules, true)) ? 'required' : '';
    $isRupiah = is_array($rules) && in_array('rupiah', $rules, true);
    $label = htmlspecialchars(getColumnLabel($columns, $col), ENT_QUOTES, 'UTF-8');

    $viewContent .= "                    <div class=\"form-group\">\n                        <label>{$label}</label>\n";
    if (isset($relations[$col])) {
        $viewContent .= "                        <select name=\"{$col}\" id=\"edit_{$col}\" class=\"form-control\" {$required}>\n";
        $viewContent .= "                            <option value=\"\">-- Select --</option>\n";
        $viewContent .= "                            <?php if (\${$col}_options): mysqli_data_seek(\${$col}_options, 0); while(\$opt = \${$col}_options->fetch_assoc()): ?>\n";
        $viewContent .= "                                <option value=\"<?= e(\$opt['id']) ?>\"><?= e(\$opt['label']) ?></option>\n";
        $viewContent .= "                            <?php endwhile; endif; ?>\n";
        $viewContent .= "                        </select>\n";
    } elseif ($inputType === 'textarea') {
        $viewContent .= "                        <textarea name=\"{$col}\" id=\"edit_{$col}\" class=\"form-control\" {$required}></textarea>\n";
    } elseif ($inputType === 'select') {
        $viewContent .= "                        <select name=\"{$col}\" id=\"edit_{$col}\" class=\"form-control\" {$required}><option value=\"\">-- Select --</option><option value=\"Option 1\">Option 1</option><option value=\"Option 2\">Option 2</option></select>\n";
    } elseif ($inputType === 'radio') {
        $viewContent .= "                        <div><label><input type=\"radio\" name=\"{$col}\" id=\"edit_{$col}_1\" value=\"1\"> Active</label> <label><input type=\"radio\" name=\"{$col}\" id=\"edit_{$col}_0\" value=\"0\"> Inactive</label></div>\n";
    } elseif ($inputType === 'file' || $inputType === 'file_dropzone') {
        $ext = $fileColumns[$col]['extensions'];
        $maxSize = $fileColumns[$col]['max_size'];
        $multiAttr = $fileColumns[$col]['multiple'] ? ' multiple' : '';
        $inputName = $fileColumns[$col]['multiple'] ? "{$col}[]" : $col;
        $accept = '.' . str_replace(',', ',.', $ext);
        $viewContent .= "                        <input type=\"hidden\" name=\"{$col}_existing\" id=\"edit_{$col}_existing\">\n";
        $viewContent .= "                        <div class=\"current-file\" id=\"current_{$col}\"></div>\n";
        $viewContent .= "                        <div class=\"file-preview\" id=\"edit_preview_{$col}\"></div>\n";
        if ($inputType === 'file_dropzone') {
            $viewContent .= "                        <div class=\"dropzone-wrapper\"><div class=\"dropzone-desc\"><i class=\"fa fa-cloud-upload fa-2x\"></i><p>Drag & drop or click</p><small>Leave empty to keep current. Allowed: {$ext} (Max: {$maxSize}MB)</small></div><input type=\"file\" name=\"{$inputName}\" id=\"edit_{$col}\" class=\"dropzone-input file-input-preview\" data-preview=\"edit_preview_{$col}\"{$multiAttr} accept=\"{$accept}\"></div>\n";
        } else {
            $viewContent .= "                        <input type=\"file\" name=\"{$inputName}\" id=\"edit_{$col}\" class=\"form-control file-input-preview\" data-preview=\"edit_preview_{$col}\"{$multiAttr} accept=\"{$accept}\">\n";
            $viewContent .= "                        <small class=\"text-muted\">Leave empty to keep current. Allowed: {$ext} (Max: {$maxSize}MB)</small>\n";
        }
    } elseif ($isRupiah) {
        $viewContent .= "                        <input type=\"text\" name=\"{$col}\" id=\"edit_{$col}\" class=\"form-control rupiah-input\" placeholder=\"Rp 0\" {$required}>\n";
    } else {
        $safeInputType = preg_replace('/[^a-zA-Z\-]/', '', $inputType) ?: 'text';
        $viewContent .= "                        <input type=\"{$safeInputType}\" name=\"{$col}\" id=\"edit_{$col}\" class=\"form-control\" {$required}>\n";
    }
    $viewContent .= "                    </div>\n";
}

$viewContent .= "                    <button type=\"submit\" class=\"btn btn-primary\">Update</button>\n";
$viewContent .= "                </form>\n            </div>\n        </div></div>\n    </div>\n    <?php endif; ?>\n\n";

// Scripts (100% local via shared partial)
$viewContent .= "    <?php include 'template/scripts.php'; ?>\n";
$viewContent .= "    <script>\n";
$viewContent .= "        \$(document).ready(function() { \$('#dataTables').DataTable(); });\n\n";
$viewContent .= "        function escapeHtml(str) {\n";
$viewContent .= "            return String(str).replace(/[&<>\"']/g, function(m) { return {'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',\"'\":'&#39;'}[m]; });\n";
$viewContent .= "        }\n\n";
$viewContent .= "        function editData(btn) {\n";
$viewContent .= "            var row = JSON.parse(btn.getAttribute('data-row') || '{}');\n";
$viewContent .= "            \$('#edit_{$pk}').val(row['{$pk}'] ?? '');\n";

foreach ($validCols as $col) {
    if ($col === $pk) continue;
    $inputType = $columns[$col]['input_type'] ?? 'text';
    if ($inputType === 'radio') {
        $viewContent .= "            if (row['{$col}'] == 1) \$('#edit_{$col}_1').prop('checked', true); else \$('#edit_{$col}_0').prop('checked', true);\n";
    } elseif (isset($fileColumns[$col])) {
        $viewContent .= "            var val_{$col} = row['{$col}'] || '';\n";
        $viewContent .= "            \$('#edit_{$col}_existing').val(val_{$col});\n";
        $viewContent .= "            \$('#edit_preview_{$col}').empty();\n";
        $viewContent .= "            \$('#current_{$col}').html(val_{$col} ? '<small>Current: ' + escapeHtml(val_{$col}) + '</small>' : '<small class=\"text-muted\">No file uploaded</small>');\n";
    } else {
        $colRules = $columns[$col]['validations'] ?? [];
        $isRupiahCol = is_array($colRules) && in_array('rupiah', $colRules, true);
        if ($isRupiahCol) {
            $viewContent .= "            \$('#edit_{$col}').val((row['{$col}'] !== null && row['{$col}'] !== undefined && row['{$col}'] !== '') ? formatRupiah(String(row['{$col}'])) : '');\n";
        } else {
            $viewContent .= "            \$('#edit_{$col}').val(row['{$col}'] ?? '');\n";
        }
    }
}

$viewContent .= "            \$('#editModal').modal('show');\n";
$viewContent .= "        }\n\n";
$viewContent .= "        function confirmDelete(id) {\n";
$viewContent .= "            Swal.fire({\n";
$viewContent .= "                title: 'Are you sure?',\n";
$viewContent .= "                text: \"You won't be able to revert this!\",\n";
$viewContent .= "                icon: 'warning',\n";
$viewContent .= "                showCancelButton: true,\n";
$viewContent .= "                confirmButtonColor: '#d33',\n";
$viewContent .= "                confirmButtonText: 'Yes, delete it!'\n";
$viewContent .= "            }).then(function(result) {\n";
$viewContent .= "                if (result.isConfirmed) {\n";
$viewContent .= "                    postAction('core/{$fileName}/delete.php', { id: id });\n";
$viewContent .= "                }\n";
$viewContent .= "            });\n";
$viewContent .= "        }\n\n";
$viewContent .= "        function formatRupiah(angka) {\n";
$viewContent .= "            var number_string = String(angka).replace(/[^,\\d]/g, '').toString();\n";
$viewContent .= "            var split = number_string.split(',');\n";
$viewContent .= "            var sisa = split[0].length % 3;\n";
$viewContent .= "            var rupiah = split[0].substr(0, sisa);\n";
$viewContent .= "            var ribuan = split[0].substr(sisa).match(/\\d{3}/gi);\n";
$viewContent .= "            if (ribuan) { rupiah += (sisa ? '.' : '') + ribuan.join('.'); }\n";
$viewContent .= "            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;\n";
$viewContent .= "            return rupiah ? 'Rp ' + rupiah : '';\n";
$viewContent .= "        }\n";
$viewContent .= "        \$(document).on('keyup', '.rupiah-input', function() { \$(this).val(formatRupiah(\$(this).val())); });\n";
$viewContent .= "    </script>\n</body>\n</html>\n";

file_put_contents(__DIR__ . "/../../{$fileName}.php", $viewContent);

// --- 4. Database Menu & RBAC Integration ---
try {
    if ($menuGroupId > 0) {
        $existingSub = $db->fetchRow(
            'SELECT id FROM user_sub_menu WHERE menu_id = ? AND LOWER(title) = LOWER(?) LIMIT 1',
            [$menuGroupId, $moduleTitle]
        );
        if (!$existingSub) {
            $db->insert('user_sub_menu', [
                'menu_id' => $menuGroupId,
                'title' => $moduleTitle,
                'is_active' => 1,
            ]);
        }
    } elseif ($menuGroupId === 0) {
        $existingMenu = $db->fetchRow(
            'SELECT id FROM user_menu WHERE LOWER(menu) = LOWER(?) LIMIT 1',
            [$moduleTitle]
        );
        if (!$existingMenu) {
            $db->insert('user_menu', [
                'menu' => $moduleTitle,
                'icon' => $menuIcon,
            ]);
        }
    }
} catch (Throwable $e) {
    error_log('CRUD Menu Integration Error: ' . $e->getMessage());
}

// --- 5. Save to CRUD History (Prepared Statements) ---
$columnsJson = json_encode($columns);
try {
    $existingHistory = $db->fetchRow('SELECT id FROM crud_history WHERE table_name = ? LIMIT 1', [$tableName]);
    if ($existingHistory) {
        $db->update('crud_history', [
            'module_title' => $moduleTitle,
            'file_name' => $fileName,
            'columns_config' => $columnsJson,
        ], 'table_name = ?', [$tableName]);
    } else {
        $db->insert('crud_history', [
            'table_name' => $tableName,
            'module_title' => $moduleTitle,
            'file_name' => $fileName,
            'columns_config' => $columnsJson,
        ]);
    }
} catch (Throwable $e) {
    error_log('CRUD History Error: ' . $e->getMessage());
}

$_SESSION['notification'] = "CRUD for {$moduleTitle} generated successfully!";
$_SESSION['notification_type'] = 'success';
header("Location: ../../{$fileName}.php");
exit();
