<?php
include_once('connection/connection.php');
requireLogin('index.php');

if (!function_exists('dashFormatBytes')) {
    function dashFormatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max(0, (float)$bytes);
        $pow = $bytes > 0 ? floor(log($bytes) / log(1024)) : 0;
        $pow = min($pow, count($units) - 1);
        return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
    }
}

$isSuperAdmin = (($_SESSION['level'] ?? '') === 'SuperAdmin');
$csrfIsOn = isCsrfEnabled($conn);

// SuperAdmin metrics (pure SQL & PHP — zero shell_exec, zero external polling)
$totalUsers = 0;
$activeUsers = 0;
$inactiveUsers = 0;
$totalRoles = 0;
$totalPermissions = 0;
$totalMenus = 0;
$totalSubmenus = 0;
$totalCrudModules = 0;
$roleChartLabels = [];
$roleChartCounts = [];
$recentCrud = [];
$recentUsers = [];
$dbTables = [];
$totalDbSize = 0;
$totalDbOverhead = 0;
$securityChecks = [];
$envInfo = [];

// Non-SuperAdmin accessible modules
$userAllowedModules = [];

if ($isSuperAdmin && ($conn instanceof mysqli)) {
    // 1. KPI: Users
    $row = @$db->fetchRow('SELECT COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_cnt FROM mst_user');
    if ($row) {
        $totalUsers = (int)$row['total'];
        $activeUsers = (int)($row['active_cnt'] ?? 0);
        $inactiveUsers = max(0, $totalUsers - $activeUsers);
    }

    // 2. KPI: Roles & Permissions
    $rRole = @$db->fetchRow('SELECT COUNT(*) AS total FROM user_role');
    $totalRoles = (int)($rRole['total'] ?? 0);
    try {
        $rPerm = $db->fetchRow('SELECT COUNT(*) AS total FROM role_permissions');
        $totalPermissions = (int)($rPerm['total'] ?? 0);
    } catch (Throwable $e) {
        $totalPermissions = 0;
    }

    // 3. KPI: Menu & Submenu
    $rMenu = @$db->fetchRow('SELECT COUNT(*) AS total FROM user_menu');
    $totalMenus = (int)($rMenu['total'] ?? 0);
    $rSub = @$db->fetchRow('SELECT COUNT(*) AS total FROM user_sub_menu WHERE is_active = 1');
    $totalSubmenus = (int)($rSub['total'] ?? 0);

    // 4. Role distribution for Chart.js Doughnut
    $roleRows = $db->fetchAll(
        'SELECT ur.role, COUNT(mu.id_user) AS total
         FROM user_role ur
         LEFT JOIN mst_user mu ON mu.role_id = ur.id
         GROUP BY ur.id, ur.role
         ORDER BY total DESC, ur.role ASC'
    );
    foreach ($roleRows as $rr) {
        $roleChartLabels[] = $rr['role'];
        $roleChartCounts[] = (int)$rr['total'];
    }

    // 5. Recent CRUD modules
    try {
        $tblCheck = $conn->query("SHOW TABLES LIKE 'crud_history'");
        if ($tblCheck instanceof mysqli_result && $tblCheck->num_rows > 0) {
            $tblCheck->free();
            $cntCrud = $db->fetchRow('SELECT COUNT(*) AS total FROM crud_history');
            $totalCrudModules = (int)($cntCrud['total'] ?? 0);
            $recentCrud = $db->fetchAll('SELECT id, module_title, table_name, file_name, created_at FROM crud_history ORDER BY created_at DESC LIMIT 5');
        }
    } catch (Throwable $e) {
        $totalCrudModules = 0;
        $recentCrud = [];
    }

    // 6. Database table stats (information_schema — instant)
    if (!empty($database_name)) {
        $stmtTables = $conn->prepare(
            "SELECT
                TABLE_NAME AS name,
                COALESCE(ENGINE, 'Unknown') AS engine,
                COALESCE(TABLE_ROWS, 0) AS row_count,
                COALESCE(DATA_LENGTH, 0) AS data_bytes,
                COALESCE(INDEX_LENGTH, 0) AS index_bytes,
                COALESCE(DATA_FREE, 0) AS overhead_bytes
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY (COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0)) DESC, TABLE_NAME ASC"
        );
        if ($stmtTables) {
            $stmtTables->bind_param('s', $database_name);
            $stmtTables->execute();
            $resTables = $stmtTables->get_result();
            if ($resTables) {
                while ($t = $resTables->fetch_assoc()) {
                    $sizeBytes = (int)$t['data_bytes'] + (int)$t['index_bytes'];
                    $overheadBytes = (int)$t['overhead_bytes'];
                    $totalDbSize += $sizeBytes;
                    $totalDbOverhead += $overheadBytes;
                    $dbTables[] = [
                        'name' => $t['name'],
                        'engine' => $t['engine'],
                        'rows' => (int)$t['row_count'],
                        'size_bytes' => $sizeBytes,
                        'overhead_bytes' => $overheadBytes,
                    ];
                }
                $resTables->free();
            }
            $stmtTables->close();
        }
    }

    // 7. Recent users
    $recentUsers = $db->fetchAll(
        'SELECT id_user, nama, email, level, is_active, date_created, image
         FROM mst_user
         ORDER BY id_user DESC
         LIMIT 5'
    );

    // 8. Security Health & Environment Checklist (pure PHP)
    $htaccessFiles = [
        'connection/.htaccess',
        'database/.htaccess',
        'uploads/.htaccess',
        'core/logo_aplikasi/.htaccess',
        'core/foto_profile/.htaccess',
    ];
    $htaccessProtected = 0;
    foreach ($htaccessFiles as $hf) {
        if (is_file(__DIR__ . '/' . $hf)) {
            $htaccessProtected++;
        }
    }

    $diskFree = @disk_free_space(__DIR__);
    $diskTotal = @disk_total_space(__DIR__);

    $securityChecks = [
        'csrf' => $csrfIsOn,
        'rbac' => class_exists('Permission'),
        'htaccess_ok' => $htaccessProtected,
        'htaccess_total' => count($htaccessFiles),
        'session_httponly' => (bool)ini_get('session.cookie_httponly') || true,
    ];

    $envInfo = [
        'php_version' => PHP_VERSION,
        'mysql_version' => $conn->server_info,
        'upload_max' => ini_get('upload_max_filesize'),
        'memory_limit' => ini_get('memory_limit'),
        'disk_free' => $diskFree !== false ? dashFormatBytes($diskFree) : 'N/A',
        'disk_total' => $diskTotal !== false ? dashFormatBytes($diskTotal) : 'N/A',
    ];
} elseif ($conn instanceof mysqli) {
    $roleId = (int)($_SESSION['role_id'] ?? 0);
    if ($roleId > 0) {
        $perm = class_exists('Permission') ? new Permission($conn, $roleId, $_SESSION['level'] ?? null) : null;
        $addedSlugs = [];

        if ($perm) {
            // 1. Delegated system modules
            $sysMods = [
                ['slug' => 'user', 'label' => 'User Management', 'group' => 'System', 'icon' => 'fa fa-user', 'url' => 'user.php'],
                ['slug' => 'list_role', 'label' => 'Role Management', 'group' => 'System', 'icon' => 'fa fa-users', 'url' => 'list_role.php'],
                ['slug' => 'menu_submenu', 'label' => 'Menu Management', 'group' => 'System', 'icon' => 'fa fa-bars', 'url' => 'menu-submenu.php'],
                ['slug' => 'access_menu', 'label' => 'Access Menu', 'group' => 'System', 'icon' => 'fa fa-lock', 'url' => 'access_menu.php'],
            ];
            foreach ($sysMods as $sm) {
                if ($perm->can($sm['slug'], 'view')) {
                    $addedSlugs[$sm['slug']] = true;
                    $userAllowedModules[] = $sm;
                }
            }

            // 2. Menus & Submenus granted via role_permissions
            $resMod = $conn->query(
                "SELECT um.menu, um.icon, usm.title AS submenu_title
                 FROM user_menu um
                 LEFT JOIN user_sub_menu usm ON usm.menu_id = um.id AND usm.is_active = 1
                 ORDER BY um.menu, usm.title"
            );
            if ($resMod) {
                while ($row = $resMod->fetch_assoc()) {
                    $label = $row['submenu_title'] ?: $row['menu'];
                    $slug = normalizeModuleName($label);
                    if ($slug !== '' && !isset($addedSlugs[$slug]) && $perm->can($slug, 'view')) {
                        $addedSlugs[$slug] = true;
                        $userAllowedModules[] = [
                            'label' => $label,
                            'group' => $row['submenu_title'] ? $row['menu'] : 'Standalone Menu',
                            'icon' => $row['icon'] ?: 'fa fa-folder',
                            'url' => $slug . '.php',
                        ];
                    }
                }
                $resMod->free();
            }

            // 3. CRUD Generator modules granted via role_permissions
            try {
                $chkCrud = @$conn->query("SHOW TABLES LIKE 'crud_history'");
                if ($chkCrud instanceof mysqli_result && $chkCrud->num_rows > 0) {
                    $chkCrud->free();
                    $resCrud = $conn->query('SELECT file_name, module_title FROM crud_history ORDER BY module_title');
                    if ($resCrud) {
                        while ($cm = $resCrud->fetch_assoc()) {
                            $slug = normalizeModuleName($cm['file_name']);
                            if ($slug !== '' && !isset($addedSlugs[$slug]) && $perm->can($slug, 'view')) {
                                $addedSlugs[$slug] = true;
                                $userAllowedModules[] = [
                                    'label' => $cm['module_title'],
                                    'group' => 'CRUD Module',
                                    'icon' => 'fa fa-table',
                                    'url' => $slug . '.php',
                                ];
                            }
                        }
                        $resCrud->free();
                    }
                }
            } catch (Throwable $e) {
                // Ignore if crud_history does not exist
            }
        }
    }
}

$pageTitle = 'Dashboard';
$useChartJs = $isSuperAdmin;
$extraCss = '<style>
    .kpi-card {
        border-radius: 6px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
    }
    .kpi-card .stat-icon {
        font-size: 36px;
        opacity: 0.85;
    }
    .db-stat-box {
        background: #f8f9fa;
        border: 1px solid #e7eaec;
        border-radius: 6px;
        padding: 10px 14px;
        margin-bottom: 12px;
    }
    .db-stat-box .label-muted {
        font-size: 11px;
        text-transform: uppercase;
        color: #888;
        letter-spacing: 0.4px;
    }
    .db-stat-box .stat-val {
        font-size: 18px;
        font-weight: 700;
        color: #2f4050;
    }
    .quick-action-btn {
        margin: 0 6px 8px 0;
    }
    .security-list li {
        padding: 8px 0;
        border-bottom: 1px solid #f1f1f1;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .security-list li:last-child {
        border-bottom: none;
    }
</style>';
include 'template/head.php';
?>
<body>
    <div id="wrapper">
        <?php include 'template/sidebar.php'; ?>

        <div id="page-wrapper" class="gray-bg">
            <?php include 'template/header.php'; ?>

            <!-- Header Bar -->
            <div class="row border-bottom white-bg dashboard-header">
                <div class="col-md-7">
                    <h2 class="no-margins"><?= e($_SESSION['level']) ?> Dashboard</h2>
                    <small class="text-muted">
                        Welcome back, <strong><?= e($_SESSION['username']) ?></strong>
                        <?php if ($isSuperAdmin && !empty($database_name)): ?>
                            &middot; Database: <code><?= e($database_name) ?></code>
                        <?php endif; ?>
                    </small>
                </div>
                <?php if ($isSuperAdmin): ?>
                <div class="col-md-5 text-md-right m-t-sm">
                    <button type="button" id="csrf-toggle-btn" class="btn btn-sm <?= $csrfIsOn ? 'btn-info' : 'btn-warning' ?>" onclick="toggleCsrfProtection()" title="Toggle Dynamic CSRF Protection">
                        <i class="fa fa-shield"></i> CSRF: <span id="csrf-status-text"><?= $csrfIsOn ? 'ON' : 'OFF' ?></span>
                    </button>
                    <button type="button" class="btn btn-danger btn-sm ml-1" onclick="confirmUninstall()" title="Uninstall Application">
                        <i class="fa fa-power-off"></i> Uninstall
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <div class="wrapper wrapper-content animated fadeInRight">
                <?php if ($isSuperAdmin): ?>
                <!-- Row 1: KPI Summary Cards -->
                <div class="row">
                    <div class="col-lg-3 col-md-6">
                        <a href="user.php" style="color: inherit;">
                            <div class="widget style1 navy-bg kpi-card">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <i class="fa fa-users stat-icon"></i>
                                    </div>
                                    <div class="col-8 text-right">
                                        <span>Total Users</span>
                                        <h2 class="font-bold no-margins"><?= $totalUsers ?></h2>
                                        <small><?= $activeUsers ?> active<?= $inactiveUsers > 0 ? " &middot; {$inactiveUsers} inactive" : '' ?></small>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="list_role.php" style="color: inherit;">
                            <div class="widget style1 lazur-bg kpi-card">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <i class="fa fa-shield stat-icon"></i>
                                    </div>
                                    <div class="col-8 text-right">
                                        <span>Roles &amp; Rules</span>
                                        <h2 class="font-bold no-margins"><?= $totalRoles ?></h2>
                                        <small><?= $totalPermissions ?> permission rules</small>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="menu-submenu.php" style="color: inherit;">
                            <div class="widget style1 blue-bg kpi-card">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <i class="fa fa-bars stat-icon"></i>
                                    </div>
                                    <div class="col-8 text-right">
                                        <span>Menu Structure</span>
                                        <h2 class="font-bold no-margins"><?= $totalMenus ?></h2>
                                        <small><?= $totalSubmenus ?> active submenus</small>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="generator_crud.php" style="color: inherit;">
                            <div class="widget style1 yellow-bg kpi-card">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <i class="fa fa-database stat-icon"></i>
                                    </div>
                                    <div class="col-8 text-right">
                                        <span>Tables &amp; CRUD</span>
                                        <h2 class="font-bold no-margins" id="kpi-total-tables"><?= count($dbTables) ?></h2>
                                        <small><?= $totalCrudModules ?> generated modules</small>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Row 2: Chart + Quick Actions & Recent CRUD -->
                <div class="row">
                    <div class="col-lg-5">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5><i class="fa fa-pie-chart text-navy"></i> User Distribution by Role</h5>
                            </div>
                            <div class="ibox-content">
                                <?php if (!empty($roleChartLabels)): ?>
                                    <div style="position: relative; height: 240px;">
                                        <canvas id="roleDistributionChart"></canvas>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center m-t-lg m-b-lg">No role data available.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5><i class="fa fa-bolt text-warning"></i> Quick Actions &amp; Recent CRUD Modules</h5>
                            </div>
                            <div class="ibox-content">
                                <div class="m-b-md">
                                    <a href="user.php" class="btn btn-primary btn-sm quick-action-btn"><i class="fa fa-user-plus"></i> Manage Users</a>
                                    <a href="role_permissions.php" class="btn btn-info btn-sm quick-action-btn"><i class="fa fa-lock"></i> Role Permissions</a>
                                    <a href="generator_table_create.php" class="btn btn-success btn-sm quick-action-btn"><i class="fa fa-plus-square"></i> Create Table</a>
                                    <a href="generator_crud.php" class="btn btn-warning btn-sm quick-action-btn"><i class="fa fa-code"></i> Generate CRUD</a>
                                    <a href="migrate_crud_history.php" class="btn btn-white btn-sm quick-action-btn"><i class="fa fa-wrench"></i> Run Migration</a>
                                </div>

                                <h5 class="m-b-sm">Recent Generated Modules</h5>
                                <?php if (!empty($recentCrud)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped m-b-none">
                                            <thead>
                                                <tr>
                                                    <th>Module</th>
                                                    <th>Table</th>
                                                    <th>Created</th>
                                                    <th class="text-right">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentCrud as $cm): ?>
                                                <tr>
                                                    <td><strong><?= e($cm['module_title']) ?></strong></td>
                                                    <td><code><?= e($cm['table_name']) ?></code></td>
                                                    <td><small class="text-muted"><?= e(date('d M Y H:i', strtotime($cm['created_at']))) ?></small></td>
                                                    <td class="text-right">
                                                        <a href="<?= e($cm['file_name']) ?>.php" class="btn btn-xs btn-primary"><i class="fa fa-external-link"></i> Open</a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-light m-b-none text-muted">
                                        <i class="fa fa-info-circle"></i> Belum ada modul CRUD yang di-generate. Klik <strong>Generate CRUD</strong> untuk mulai membuat modul.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Database Storage & Optimizer + Security Health -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5><i class="fa fa-database text-navy"></i> Database Storage &amp; Optimizer</h5>
                                <div class="ibox-tools">
                                    <button type="button" class="btn btn-primary btn-xs db-action-btn" onclick="runDbAction('optimize_all')">
                                        <i class="fa fa-magic"></i> Optimize All
                                    </button>
                                    <button type="button" class="btn btn-info btn-xs db-action-btn" onclick="runDbAction('analyze_all')">
                                        <i class="fa fa-bar-chart"></i> Analyze All
                                    </button>
                                    <button type="button" class="btn btn-white btn-xs db-action-btn" onclick="runDbAction('check_all')">
                                        <i class="fa fa-check-circle"></i> Check Integrity
                                    </button>
                                </div>
                            </div>
                            <div class="ibox-content">
                                <div class="row">
                                    <div class="col-sm-4">
                                        <div class="db-stat-box">
                                            <div class="label-muted">Total Tables</div>
                                            <div class="stat-val" id="db-total-tables"><?= count($dbTables) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="db-stat-box">
                                            <div class="label-muted">Total DB Size</div>
                                            <div class="stat-val" id="db-total-size"><?= e(dashFormatBytes($totalDbSize)) ?></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="db-stat-box">
                                            <div class="label-muted">Total Overhead</div>
                                            <div class="stat-val <?= $totalDbOverhead > 0 ? 'text-warning' : 'text-navy' ?>" id="db-total-overhead"><?= e(dashFormatBytes($totalDbOverhead)) ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover m-b-none" id="dbTablesOverview">
                                        <thead>
                                            <tr>
                                                <th>Table Name</th>
                                                <th>Engine</th>
                                                <th class="text-right">Rows</th>
                                                <th class="text-right">Size</th>
                                                <th class="text-right">Overhead</th>
                                                <th class="text-center" width="130">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="db-tables-body">
                                            <?php if (!empty($dbTables)): ?>
                                                <?php foreach ($dbTables as $t): ?>
                                                <tr>
                                                    <td>
                                                        <a href="generator_table_structure.php?table=<?= urlencode($t['name']) ?>">
                                                            <code><?= e($t['name']) ?></code>
                                                        </a>
                                                    </td>
                                                    <td><span class="badge badge-light"><?= e($t['engine']) ?></span></td>
                                                    <td class="text-right"><?= number_format($t['rows']) ?></td>
                                                    <td class="text-right"><?= e(dashFormatBytes($t['size_bytes'])) ?></td>
                                                    <td class="text-right">
                                                        <?php if ($t['overhead_bytes'] > 0): ?>
                                                            <span class="badge badge-warning"><?= e(dashFormatBytes($t['overhead_bytes'])) ?></span>
                                                        <?php else: ?>
                                                            <span class="text-muted">0 B</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-xs btn-primary db-action-btn" data-table="<?= e($t['name']) ?>" onclick="runDbAction('optimize_table', this.getAttribute('data-table'))">
                                                            <i class="fa fa-magic"></i> Optimize
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted">No tables found in database.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <small class="text-muted d-block m-t-sm">
                                    <i class="fa fa-info-circle"></i>
                                    <strong>Optimize</strong> merapikan fragmentasi ruang kosong (overhead), <strong>Analyze</strong> memperbarui statistik indeks query planner, dan <strong>Check</strong> memverifikasi integritas tabel.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5><i class="fa fa-shield text-navy"></i> Security Health &amp; Environment</h5>
                            </div>
                            <div class="ibox-content">
                                <ul class="list-unstyled security-list m-b-md">
                                    <li>
                                        <span>CSRF Protection</span>
                                        <span id="health-csrf-badge" class="badge <?= $securityChecks['csrf'] ? 'badge-primary' : 'badge-warning' ?>">
                                            <?= $securityChecks['csrf'] ? 'ON' : 'OFF' ?>
                                        </span>
                                    </li>
                                    <li>
                                        <span>RBAC Permission Engine</span>
                                        <span class="badge <?= $securityChecks['rbac'] ? 'badge-primary' : 'badge-danger' ?>">
                                            <?= $securityChecks['rbac'] ? 'Default-Deny' : 'Missing' ?>
                                        </span>
                                    </li>
                                    <li>
                                        <span>Directory .htaccess</span>
                                        <span class="badge <?= $securityChecks['htaccess_ok'] === $securityChecks['htaccess_total'] ? 'badge-primary' : 'badge-warning' ?>">
                                            <?= $securityChecks['htaccess_ok'] ?>/<?= $securityChecks['htaccess_total'] ?> Protected
                                        </span>
                                    </li>
                                    <li>
                                        <span>PHP Version</span>
                                        <span class="badge badge-info"><?= e($envInfo['php_version']) ?></span>
                                    </li>
                                    <li>
                                        <span>MySQL / MariaDB</span>
                                        <span class="badge badge-info"><?= e($envInfo['mysql_version']) ?></span>
                                    </li>
                                    <li>
                                        <span>Upload / Memory Limit</span>
                                        <span class="text-muted"><small><?= e($envInfo['upload_max']) ?> / <?= e($envInfo['memory_limit']) ?></small></span>
                                    </li>
                                    <li>
                                        <span>Disk Space (Free)</span>
                                        <span class="text-muted"><small><?= e($envInfo['disk_free']) ?> / <?= e($envInfo['disk_total']) ?></small></span>
                                    </li>
                                </ul>
                                <a href="profile.php" class="btn btn-white btn-block btn-sm"><i class="fa fa-key"></i> Manage Account Security</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 4: Recent Users -->
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5><i class="fa fa-user text-navy"></i> Recent Users</h5>
                                <div class="ibox-tools">
                                    <a href="user.php" class="btn btn-xs btn-white">View All Users</a>
                                </div>
                            </div>
                            <div class="ibox-content">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover m-b-none">
                                        <thead>
                                            <tr>
                                                <th width="60">Avatar</th>
                                                <th>Name</th>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Status</th>
                                                <th>Created</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentUsers as $ru): ?>
                                            <tr>
                                                <td><img src="core/<?= e($ru['image']) ?>" alt="avatar" class="rounded-circle" width="34" height="34"></td>
                                                <td><strong><?= e($ru['nama']) ?></strong></td>
                                                <td><?= e($ru['email']) ?></td>
                                                <td><span class="badge badge-info"><?= e($ru['level']) ?></span></td>
                                                <td>
                                                    <?php if ((int)$ru['is_active'] === 1): ?>
                                                        <span class="badge badge-primary">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><small class="text-muted"><?= e($ru['date_created']) ?></small></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php else: ?>
                <!-- Non-SuperAdmin Dashboard -->
                <div class="row">
                    <div class="col-lg-5">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5><i class="fa fa-user text-navy"></i> Account Summary</h5>
                            </div>
                            <div class="ibox-content">
                                <p><strong>Name:</strong> <?= e($_SESSION['username']) ?></p>
                                <p><strong>Email:</strong> <?= e($_SESSION['email'] ?? '-') ?></p>
                                <p><strong>Role:</strong> <span class="badge badge-info"><?= e($_SESSION['level']) ?></span></p>
                                <a href="profile.php" class="btn btn-primary btn-sm"><i class="fa fa-edit"></i> Edit Profile &amp; Password</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5><i class="fa fa-th-large text-navy"></i> Your Accessible Modules</h5>
                            </div>
                            <div class="ibox-content">
                                <?php if (!empty($userAllowedModules)): ?>
                                    <div class="row">
                                        <?php foreach ($userAllowedModules as $mod): ?>
                                        <div class="col-sm-6 m-b-sm">
                                            <a href="<?= e($mod['url']) ?>" class="btn btn-white btn-block text-left">
                                                <i class="<?= e($mod['icon']) ?> text-navy"></i>
                                                <strong><?= e($mod['label']) ?></strong>
                                                <small class="text-muted d-block"><?= e($mod['group']) ?></small>
                                            </a>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted m-b-none">No modules assigned to your role yet. Please contact the administrator.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php include 'template/footer.php'; ?>
        </div>
    </div>

    <?php include 'template/scripts.php'; ?>

    <?php if ($isSuperAdmin): ?>
    <script>
        function escapeHtmlDash(str) {
            return String(str).replace(/[&<>"']/g, function (m) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[m];
            });
        }

        function formatBytesJs(bytes) {
            var units = ['B', 'KB', 'MB', 'GB', 'TB'];
            var val = Math.max(0, Number(bytes) || 0);
            if (val === 0) return '0 B';
            var pow = Math.min(Math.floor(Math.log(val) / Math.log(1024)), units.length - 1);
            return (val / Math.pow(1024, pow)).toFixed(2) + ' ' + units[pow];
        }

        function toggleCsrfProtection() {
            var nextState = window.CSRF_ENABLED ? 0 : 1;
            var label = nextState ? 'ON (Recommended)' : 'OFF';
            Swal.fire({
                title: 'Change CSRF Protection?',
                text: 'Switch CSRF Protection to ' + label + '?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, update',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: 'core/toggle_csrf.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { enabled: nextState },
                    success: function (res) {
                        if (res.status === 'success') {
                            window.CSRF_ENABLED = !!res.csrf_enabled;
                            window.CSRF_TOKEN = res.csrf_token || '';
                            $('#csrf-toggle-btn')
                                .toggleClass('btn-info', window.CSRF_ENABLED)
                                .toggleClass('btn-warning', !window.CSRF_ENABLED);
                            $('#csrf-status-text').text(window.CSRF_ENABLED ? 'ON' : 'OFF');
                            $('#health-csrf-badge')
                                .toggleClass('badge-primary', window.CSRF_ENABLED)
                                .toggleClass('badge-warning', !window.CSRF_ENABLED)
                                .text(window.CSRF_ENABLED ? 'ON' : 'OFF');
                            toastr.success(res.message);
                        } else {
                            toastr.error(res.message || 'Failed to update CSRF setting.');
                        }
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to update CSRF setting.';
                        toastr.error(msg);
                    }
                });
            });
        }

        function confirmUninstall() {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This action will uninstall the application and drop the database!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, uninstall it!'
            }).then(function (result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'core/uninstall/uninstall.php',
                        type: 'POST',
                        dataType: 'json',
                        data: {},
                        success: function (response) {
                            Swal.fire('Uninstalled', response.message || 'Application uninstalled.', response.status === 'success' ? 'success' : 'warning')
                                .then(function () {
                                    window.location.href = 'index.php';
                                });
                        },
                        error: function (xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to uninstall application.';
                            Swal.fire('Error!', msg, 'error');
                        }
                    });
                }
            });
        }

        function renderDbTables(tables) {
            var tbody = $('#db-tables-body');
            if (!Array.isArray(tables) || tables.length === 0) {
                tbody.html('<tr><td colspan="6" class="text-center text-muted">No tables found in database.</td></tr>');
                return;
            }
            var html = '';
            tables.forEach(function (t) {
                var safeName = escapeHtmlDash(t.name);
                var safeUrl = 'generator_table_structure.php?table=' + encodeURIComponent(t.name);
                var overheadHtml = Number(t.overhead_bytes) > 0
                    ? '<span class="badge badge-warning">' + formatBytesJs(t.overhead_bytes) + '</span>'
                    : '<span class="text-muted">0 B</span>';
                html += '<tr>' +
                    '<td><a href="' + safeUrl + '"><code>' + safeName + '</code></a></td>' +
                    '<td><span class="badge badge-light">' + escapeHtmlDash(t.engine) + '</span></td>' +
                    '<td class="text-right">' + Number(t.rows).toLocaleString() + '</td>' +
                    '<td class="text-right">' + formatBytesJs(t.size_bytes) + '</td>' +
                    '<td class="text-right">' + overheadHtml + '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="btn btn-xs btn-primary db-action-btn" data-table="' + safeName + '" onclick="runDbAction(\'optimize_table\', this.getAttribute(\'data-table\'))">' +
                            '<i class="fa fa-magic"></i> Optimize' +
                        '</button>' +
                    '</td>' +
                '</tr>';
            });
            tbody.html(html);
        }

        function runDbAction(action, tableName) {
            var titles = {
                optimize_all: 'Optimize All Tables?',
                optimize_table: 'Optimize Table "' + (tableName || '') + '"?',
                analyze_all: 'Analyze All Tables?',
                check_all: 'Check Database Integrity?'
            };
            var texts = {
                optimize_all: 'Runs OPTIMIZE TABLE & ANALYZE TABLE on every table in the database.',
                optimize_table: 'Reclaims unused space and refreshes index statistics for this table.',
                analyze_all: 'Updates index cardinality statistics for better query performance.',
                check_all: 'Verifies table structure integrity for all tables.'
            };

            Swal.fire({
                title: titles[action] || 'Run Database Action?',
                text: texts[action] || '',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, run now',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (!result.isConfirmed) return;

                $('.db-action-btn').prop('disabled', true);
                Swal.fire({
                    title: 'Processing...',
                    text: 'Running database maintenance, please wait.',
                    allowOutsideClick: false,
                    didOpen: function () { Swal.showLoading(); }
                });

                var payload = { action: action };
                if (tableName) {
                    payload.table = tableName;
                }

                $.ajax({
                    url: 'core/database/optimize_db.php',
                    type: 'POST',
                    dataType: 'json',
                    data: payload,
                    success: function (res) {
                        if (res.tables) {
                            renderDbTables(res.tables);
                        }
                        if (res.summary) {
                            var totalTables = Array.isArray(res.tables) ? res.tables.length : 0;
                            $('#db-total-tables').text(totalTables);
                            $('#kpi-total-tables').text(totalTables);
                            $('#db-total-size').text(formatBytesJs(res.summary.total_size_after));
                            $('#db-total-overhead')
                                .text(formatBytesJs(res.summary.overhead_after))
                                .toggleClass('text-warning', res.summary.overhead_after > 0)
                                .toggleClass('text-navy', res.summary.overhead_after === 0);

                            var html = '<div style="text-align:left; font-size:13px;">' +
                                '<p>' + escapeHtmlDash(res.message) + '</p>' +
                                '<ul style="padding-left:18px; margin-bottom:0;">' +
                                    '<li><strong>Tables processed:</strong> ' + res.summary.tables_processed + '</li>' +
                                    '<li><strong>Size:</strong> ' + formatBytesJs(res.summary.total_size_before) + ' &rarr; ' + formatBytesJs(res.summary.total_size_after) + '</li>' +
                                    '<li><strong>Overhead reclaimed:</strong> ' + formatBytesJs(res.summary.reclaimed_bytes) + '</li>' +
                                    '<li><strong>Duration:</strong> ' + res.summary.duration_ms + ' ms</li>' +
                                '</ul></div>';

                            Swal.fire({
                                title: res.status === 'success' ? 'Done!' : 'Completed with Warnings',
                                html: html,
                                icon: res.status === 'success' ? 'success' : 'warning'
                            });
                        } else {
                            Swal.fire('Done!', res.message || 'Operation completed.', 'success');
                        }
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Database maintenance failed.';
                        Swal.fire('Error!', msg, 'error');
                    },
                    complete: function () {
                        $('.db-action-btn').prop('disabled', false);
                    }
                });
            });
        }

        // Chart.js v2.1.6 Doughnut: User Distribution by Role
        <?php if (!empty($roleChartLabels)): ?>
        (function () {
            var canvas = document.getElementById('roleDistributionChart');
            if (!canvas || typeof Chart === 'undefined') return;
            var palette = ['#1ab394', '#23c6c8', '#1c84c6', '#f8ac59', '#ed5565', '#6f42c1', '#676a6c'];
            var labels = <?= json_encode($roleChartLabels) ?>;
            var counts = <?= json_encode($roleChartCounts) ?>;
            var colors = labels.map(function (_, i) { return palette[i % palette.length]; });

            new Chart(canvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: counts,
                        backgroundColor: colors,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: {
                        position: 'bottom'
                    }
                }
            });
        })();
        <?php endif; ?>
    </script>
    <?php endif; ?>
</body>
</html>
