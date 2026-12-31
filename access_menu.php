<?php
include_once('connection/connection.php');
requirePermission($conn, 'access_menu', 'view', 'dashboard.php');
$perm = new Permission($conn, (int)($_SESSION['role_id'] ?? 0), $_SESSION['level'] ?? null);
$canCreate = $perm->can('access_menu', 'create');
$canDelete = $perm->can('access_menu', 'delete');
$isSuperAdmin = (($_SESSION['level'] ?? '') === 'SuperAdmin');

$pageTitle = 'Access Menu';
$useDataTables = true;
$useSelect2 = true;
include 'template/head.php';
?>
<body>
    <div id="wrapper">
        <?php include 'template/sidebar.php'; ?>

        <div id="page-wrapper" class="gray-bg">
            <?php include 'template/header.php'; ?>

            <div class="row wrapper border-bottom white-bg page-heading">
                <div class="col-lg-10">
                    <h2>Management Access Menu</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active"><strong>Management Access Menu</strong></li>
                    </ol>
                </div>
            </div>

            <div class="wrapper wrapper-content animated fadeInRight">
                <?php if ($canCreate): ?>
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>Assign Menu Access to Role</h5>
                                <div class="ibox-tools">
                                    <a href="role_permissions.php" class="btn btn-info btn-xs">
                                        <i class="fa fa-shield"></i> Granular Role Permissions
                                    </a>
                                </div>
                            </div>
                            <div class="ibox-content">
                                <form action="core/access_menu/add_access_menu.php" method="POST" onsubmit="return validateForm()">
                                    <?= csrfField($conn) ?>
                                    <div class="form-group row">
                                        <label class="col-lg-2 col-form-label">Role</label>
                                        <div class="col-lg-6">
                                            <select class="form-control select2" name="role_id[]" id="role_id" multiple>
                                                <?php
                                                $list_role = mysqli_query($conn, "SELECT id, role FROM user_role WHERE role != 'SuperAdmin' ORDER BY role");
                                                if ($list_role):
                                                    foreach ($list_role as $lr):
                                                ?>
                                                    <option value="<?= (int)$lr['id'] ?>"><?= e($lr['role']) ?></option>
                                                <?php endforeach; endif; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-lg-2 col-form-label">Menu</label>
                                        <div class="col-lg-6">
                                            <select class="form-control select2" name="menu_id[]" id="menu_id" multiple>
                                                <?php
                                                $list_menu = mysqli_query($conn, "SELECT id, menu FROM user_menu ORDER BY menu");
                                                if ($list_menu):
                                                    foreach ($list_menu as $lm):
                                                ?>
                                                    <option value="<?= (int)$lm['id'] ?>"><?= e($lm['menu']) ?></option>
                                                <?php endforeach; endif; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-save"></i> Grant Access
                                            </button>
                                            <small class="text-muted ml-2">Automatically grants <code>View</code> permission for the selected menu/submenus.</small>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>Management Access List</h5>
                            </div>
                            <div class="ibox-content">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover" id="mydatatables">
                                        <thead>
                                            <tr>
                                                <th width="50">No</th>
                                                <th>Role</th>
                                                <th>Menu</th>
                                                <th>Submenu</th>
                                                <th width="220">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $sqlAccess = "SELECT
                                                            uam.id AS id_access,
                                                            ur.id AS role_id,
                                                            ur.role,
                                                            um.id AS menu_id,
                                                            um.menu,
                                                            GROUP_CONCAT(DISTINCT usm.title ORDER BY usm.title SEPARATOR '||') AS submenus
                                                          FROM user_access_menu uam
                                                          JOIN user_role ur ON ur.id = uam.role_id
                                                          JOIN user_menu um ON um.id = uam.menu_id
                                                          LEFT JOIN user_sub_menu usm ON usm.menu_id = uam.menu_id AND usm.is_active = 1
                                                          GROUP BY uam.id, ur.id, ur.role, um.id, um.menu
                                                          ORDER BY ur.role, um.menu";
                                            $list_access = mysqli_query($conn, $sqlAccess);
                                            $no = 1;
                                            if ($list_access):
                                                foreach ($list_access as $la):
                                            ?>
                                                <tr>
                                                    <td><?= $no++ ?></td>
                                                    <td><strong><?= e($la['role']) ?></strong></td>
                                                    <td><?= e($la['menu']) ?></td>
                                                    <td>
                                                        <?php if (empty($la['submenus'])): ?>
                                                            <span class="badge badge-secondary">Standalone Menu</span>
                                                        <?php else: ?>
                                                            <?php foreach (explode('||', $la['submenus']) as $subTitle): ?>
                                                                <span class="badge badge-info mr-1"><?= e($subTitle) ?></span>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($isSuperAdmin): ?>
                                                        <a href="role_permissions.php?role_id=<?= (int)$la['role_id'] ?>" class="btn btn-success btn-xs">
                                                            <i class="fa fa-shield"></i> Permissions
                                                        </a>
                                                        <?php endif; ?>
                                                        <?php if ($canDelete): ?>
                                                        <button type="button" class="btn btn-danger btn-xs" onclick="confirmDeleteAccess(<?= (int)$la['id_access'] ?>)">
                                                            <i class="fa fa-trash"></i> Revoke
                                                        </button>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include 'template/footer.php'; ?>
        </div>
    </div>

    <?php include 'template/scripts.php'; ?>

    <script>
        function validateForm() {
            var selectedRoles = document.getElementsByName('role_id[]')[0].selectedOptions.length;
            var selectedMenus = document.getElementsByName('menu_id[]')[0].selectedOptions.length;
            if (selectedRoles === 0 || selectedMenus === 0) {
                toastr.warning('Silakan pilih minimal satu Role dan satu Menu.');
                return false;
            }
            return true;
        }

        $(document).ready(function () {
            $('.select2').select2({
                placeholder: 'Silahkan Pilih',
                allowClear: true,
                width: '100%'
            });
            $('#mydatatables').DataTable();
        });

        function confirmDeleteAccess(idaccess) {
            Swal.fire({
                title: 'Revoke Access?',
                text: 'This will remove menu access and related permissions for this role.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, revoke it!'
            }).then(function (result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'core/access_menu/revoke_access.php',
                        type: 'POST',
                        data: { id_access: idaccess },
                        success: function () {
                            location.reload();
                        },
                        error: function (xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to revoke access.';
                            Swal.fire('Error!', msg, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
