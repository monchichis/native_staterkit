<?php
$connectionFile = __DIR__ . '/connection/connection.php';
$hasConnectionFile = is_file($connectionFile);

if ($hasConnectionFile) {
    include_once $connectionFile;
    include_once __DIR__ . '/core/count_table.php';
} else {
    include_once __DIR__ . '/core/Security.php';
    startSecureSession();
    $conn = false;
    $database_name = '';
}

include_once __DIR__ . '/core/software_info.php';

// Redirect authenticated users straight to dashboard
if (
    !empty($_SESSION['user_id']) &&
    !empty($_SESSION['username']) &&
    ($_SESSION['status'] ?? '') === 'login'
) {
    header('Location: dashboard.php');
    exit();
}

$isOnline = function_exists('checkInternetConnection') ? checkInternetConnection() : false;
$csrfIsOn = function_exists('isCsrfEnabled') ? isCsrfEnabled($conn ?: null) : true;
$num_rows = 0;
$list_aplikasi = [];

if ($conn instanceof mysqli) {
    try {
        $result = @$conn->query("SELECT * FROM tbl_aplikasi ORDER BY id DESC LIMIT 1");
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $list_aplikasi[] = $row;
            }
            $num_rows = count($list_aplikasi);
            $result->free();
        }
    } catch (Throwable $e) {
        $num_rows = 0;
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $num_rows > 0 ? e($list_aplikasi[0]['nama_aplikasi']) . ' | Login' : 'Setup | Native Starterkit' ?></title>
    <?php include 'assets/php_mode/css.php'; ?>
    <style>
        .loginColumns {
            padding: 15px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .loginColumns .row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            min-height: 100vh;
        }
        .login-logo-section {
            text-align: center;
            padding: 20px;
        }
        .login-logo-section h2 {
            color: #1ab394;
            margin-bottom: 20px;
            font-size: 1.8rem;
        }
        .login-logo-section .img-fluid {
            max-width: 280px;
            width: 100%;
            height: auto;
            margin: 0 auto;
            display: block;
        }
        .login-form-section {
            padding: 20px;
        }
        .login-form-section .ibox-content {
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        .login-form-section .form-control {
            height: 45px;
            font-size: 16px;
        }
        .login-form-section .btn {
            height: 45px;
            font-size: 16px;
        }
        @media (max-width: 992px) {
            .loginColumns .row { min-height: auto; padding: 20px 0; }
            .login-logo-section h2 { font-size: 1.5rem; }
            .login-logo-section .img-fluid { max-width: 200px; }
        }
        @media (max-width: 768px) {
            .loginColumns { padding: 10px; }
            .loginColumns .row { flex-direction: column; min-height: auto; }
            .login-logo-section { padding: 15px 10px; order: 1; }
            .login-logo-section h2 { font-size: 1.3rem; margin-bottom: 15px; }
            .login-logo-section .img-fluid { max-width: 150px; }
            .login-form-section { padding: 10px; order: 2; width: 100%; }
            .login-form-section .ibox-content { padding: 20px; }
            .col-md-6 { flex: 0 0 100%; max-width: 100%; }
        }
    </style>
</head>

<body class="gray-bg">
    <div class="loginColumns animated fadeInDown">
        <div class="row">
            <?php if ($num_rows > 0 && ($conn instanceof mysqli)): ?>
                <?php $identitas = $list_aplikasi[0]; ?>
                <div class="col-md-6 login-logo-section">
                    <h2 class="font-bold">Welcome to <?= e($identitas['nama_aplikasi']) ?></h2>
                    <p>
                        <img class="img-fluid" src="core/logo_aplikasi/<?= e($identitas['logo']) ?>" alt="Logo">
                    </p>
                    <p class="m-t-sm">
                        <?php if ($isOnline): ?>
                            <span class="badge badge-primary"><i class="fa fa-wifi"></i> Online</span>
                        <?php else: ?>
                            <span class="badge badge-warning"><i class="fa fa-laptop"></i> Offline / Local Mode</span>
                        <?php endif; ?>
                        <span class="badge <?= $csrfIsOn ? 'badge-info' : 'badge-secondary' ?>">
                            <i class="fa fa-shield"></i> CSRF: <?= $csrfIsOn ? 'ON' : 'OFF' ?>
                        </span>
                    </p>
                </div>

                <div class="col-md-6 login-form-section">
                    <div class="ibox-content">
                        <form class="m-t" method="post" action="core/login.php">
                            <?= csrfField($conn) ?>
                            <div class="form-group">
                                <label>Email / Username</label>
                                <input type="text" name="username" class="form-control" placeholder="superadmin@app.com" required autofocus>
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Application Password" required>
                            </div>
                            <button type="submit" class="btn btn-primary block full-width m-b">Login</button>
                        </form>
                    </div>
                </div>
            <?php elseif ($hasConnectionFile && ($conn instanceof mysqli)): ?>
                <?php
                $jumlahTabel = 0;
                try {
                    $jumlahTabel = countTables($conn, $database_name);
                } catch (Throwable $e) {
                    $jumlahTabel = 0;
                }
                ?>
                <?php if ($jumlahTabel > 0): ?>
                    <!-- STEP 3: Application Setup -->
                    <div class="col-md-6">
                        <div class="ibox-content">
                            <h2 class="font-bold">Welcome to Setup (Step 3/3)</h2>
                            <small>Machine & Environment Info</small>
                            <ul class="todo-list m-t ui-sortable">
                                <li>
                                    <span class="m-l-xs">Webserver</span>
                                    <small class="label label-primary"><?= e($infoWebServer) ?></small>
                                </li>
                                <li>
                                    <span class="m-l-xs">PHP Version</span>
                                    <small class="label label-info"><?= e($phpVersion) ?></small>
                                </li>
                                <li>
                                    <span class="m-l-xs">Public IP</span>
                                    <small class="label label-warning"><?= e($publicIP) ?></small>
                                </li>
                                <li>
                                    <span class="m-l-xs">Database</span>
                                    <small class="label label-success"><?= e($database_name) ?> (<?= e($conn->server_info) ?>)</small>
                                </li>
                                <li>
                                    <span class="m-l-xs">Default Login</span>
                                    <small class="label label-danger">superadmin@app.com / superadmin</small>
                                </li>
                                <li>
                                    <span class="m-l-xs">Internet</span>
                                    <small class="label <?= $isOnline ? 'label-success' : 'label-warning' ?>">
                                        <?= $isOnline ? 'Online' : 'Offline (Local Ready)' ?>
                                    </small>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="ibox-content">
                            <form class="m-t" method="post" action="core/setup_aplikasi.php" enctype="multipart/form-data">
                                <?= csrfField($conn) ?>
                                <div class="form-group">
                                    <label>Nama Aplikasi</label>
                                    <input type="text" name="nama_aplikasi" class="form-control" placeholder="Application Name" required>
                                </div>
                                <div class="form-group">
                                    <label>Alamat</label>
                                    <textarea name="alamat" class="form-control"></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Telp</label>
                                    <input type="text" name="telp" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label>Nama Developer</label>
                                    <input type="text" name="nama_developer" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label>CSRF Protection</label>
                                    <select name="csrf_enabled" class="form-control">
                                        <option value="1" <?= $csrfIsOn ? 'selected' : '' ?>>ON (Recommended - Secure)</option>
                                        <option value="0" <?= !$csrfIsOn ? 'selected' : '' ?>>OFF (Disabled)</option>
                                    </select>
                                    <small class="text-muted">Can be changed later by SuperAdmin from the Dashboard.</small>
                                </div>
                                <div class="form-group">
                                    <label>Logo (JPG/PNG, max 1MB)</label>
                                    <input type="file" name="logo" class="form-control" accept=".jpg,.jpeg,.png" required>
                                </div>
                                <button type="submit" class="btn btn-primary block full-width m-b">Complete Setup</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- STEP 2: Import SQL -->
                    <div class="col-md-6">
                        <div class="ibox-content">
                            <h3 class="font-bold">Step 2/3: Import Database Schema</h3>
                            <p class="text-muted">
                                Database <strong><?= e($database_name) ?></strong> is connected and currently empty.
                                Upload <code>database/core.sql</code> to create the required core tables.
                            </p>
                            <ul class="list-unstyled m-t-md">
                                <li><i class="fa fa-check text-navy"></i> Step 1: Database connection configured</li>
                                <li><i class="fa fa-arrow-right text-warning"></i> Step 2: Import <code>database/core.sql</code></li>
                                <li><i class="fa fa-circle-o text-muted"></i> Step 3: Setup application identity</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="ibox-content">
                            <form class="m-t" method="post" action="core/import_table.php" enctype="multipart/form-data">
                                <?= csrfField($conn) ?>
                                <div class="form-group">
                                    <label>Target Database</label>
                                    <input type="text" class="form-control" value="<?= e($database_name) ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>Upload SQL File (.sql)</label>
                                    <input type="file" name="sql_file" class="form-control" accept=".sql" required>
                                </div>
                                <button type="submit" class="btn btn-primary block full-width m-b"><i class="fa fa-upload"></i> Upload &amp; Import</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- STEP 1: Create Connection & Database -->
                <div class="col-md-6">
                    <div class="ibox-content">
                        <h2 class="font-bold">Native PHP Starterkit Installer</h2>
                        <h4 class="text-muted">Step 1/3: Database &amp; Security Configuration</h4>
                        <p>Configure your MySQL connection and choose whether <strong>CSRF Protection</strong> should be enabled by default.</p>
                        <ul class="list-unstyled m-t-md">
                            <li><i class="fa fa-shield text-navy"></i> Default-deny RBAC &amp; Prepared Statements</li>
                            <li><i class="fa fa-lock text-navy"></i> Dynamic CSRF Protection (ON / OFF)</li>
                            <li><i class="fa fa-wifi text-navy"></i> Works fully Offline &amp; Online</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="ibox-title">
                        <h5>Create Database &amp; Connection</h5>
                    </div>
                    <div class="ibox-content">
                        <form class="m-t" method="post" action="core/create_connection.php">
                            <div class="form-group">
                                <label>Database Host</label>
                                <input type="text" name="db_host" class="form-control" value="localhost" placeholder="localhost" required>
                            </div>
                            <div class="form-group">
                                <label>Database Username</label>
                                <input type="text" name="db_user" class="form-control" value="root" placeholder="root" required>
                            </div>
                            <div class="form-group">
                                <label>Database Password</label>
                                <input type="password" name="db_pass" class="form-control" placeholder="Leave empty if none">
                            </div>
                            <div class="form-group">
                                <label>Database Name</label>
                                <input type="text" name="database_name" class="form-control" placeholder="e.g. native_db" pattern="[a-zA-Z0-9_]+" required>
                            </div>
                            <div class="form-group">
                                <label>CSRF Protection</label>
                                <select name="csrf_enabled" class="form-control">
                                    <option value="1" selected>ON (Recommended)</option>
                                    <option value="0">OFF (Disabled)</option>
                                </select>
                                <small class="text-muted">You can switch this anytime after installation from the Dashboard.</small>
                            </div>
                            <button type="submit" class="btn btn-primary block full-width m-b">Create Connection</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <hr />
    </div>

    <?php include 'assets/php_mode/js.php'; ?>
    <?php renderNotificationScript(); ?>
</body>

</html>
