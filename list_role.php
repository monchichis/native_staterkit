<!--
*
*  INSPINIA - Responsive Admin Theme
*  version 2.9.2
*
-->
<?php
    include_once('connection/connection.php');
    requirePermission($conn, 'list_role', 'view', 'dashboard.php');
    $perm = new Permission($conn, (int)($_SESSION['role_id'] ?? 0), $_SESSION['level'] ?? null);
    $canCreate = $perm->can('list_role', 'create');
    $canUpdate = $perm->can('list_role', 'update');
    $canDelete = $perm->can('list_role', 'delete');
    $isSuperAdmin = (($_SESSION['level'] ?? '') === 'SuperAdmin');
?>
<?php
$pageTitle = 'Roles';
$useDataTables = true;
include 'template/head.php';
?>
<body>
    <div id="wrapper">
        <!-- sidebar --> 
            <?php include 'template/sidebar.php'; ?>
        <!-- end sidebar --> 

        
        <div id="page-wrapper" class="gray-bg dashboard-1">
            <!-- header -->
             <?php include 'template/header.php'; ?>
            <!-- end header --> 

            <!-- body content -->
            <div class="row wrapper border-bottom white-bg page-heading">
                <div class="col-lg-10">
                    <h2>Roles</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="dashboard.php">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a>Tables</a>
                        </li>
                        <li class="breadcrumb-item active">
                            <strong>Roles</strong>
                        </li>
                    </ol>
                </div>
                <div class="col-lg-2">
                    
                        
                </div>
                
            </div>
            <div class="wrapper wrapper-content animated fadeInRight">
            <div class="row">
                <div class="col-lg-12">
                <div class="ibox ">
                    <div class="ibox-title">
                        <?php if ($canCreate): ?>
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#myModal5">
								Tambah Role
						</button>
                        <?php endif; ?>
                        
                        <div class="ibox-tools">
                            
                            <a class="collapse-link">
                                <i class="fa fa-chevron-up"></i>
                            </a>
                            <a class="dropdown-toggle" data-toggle="dropdown" href="#">
                                <i class="fa fa-wrench"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-user">
                                <li><a href="#" class="dropdown-item">Config option 1</a>
                                </li>
                                <li><a href="#" class="dropdown-item">Config option 2</a>
                                </li>
                            </ul>
                            <a class="close-link">
                                <i class="fa fa-times"></i>
                            </a>
                            
                        </div>
                    </div>
                    <div class="ibox-content">
                        <div class="table-responsive">
							<table class="table table-striped table-bordered table-hover" id="mydatatables">
                                <thead>
                                    <th>No</th>
                                    <th>Role</th>
                                    
                                    <th>Action</th>
                                    
                                </thead>
                                <tbody>
                                    <?php $role = mysqli_query($conn, "SELECT * FROM user_role ");?>
                                    <?php $no = 1; foreach($role as $r):?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= e($r['role']) ?></td>
                                        
                                        <td>
                                            
                                            <?php if($r['id'] == 1):?>
                                                <div class="alert alert-danger text-center">
                                                    Restricted.
                                                </div>
                                            <?php else :?>
                                                <?php if ($isSuperAdmin): ?>
                                                <a href="role_permissions.php?role_id=<?= (int)$r['id'] ?>" class="btn btn-success btn-sm"><i class="fa fa-shield"></i> Permissions</a>
                                                <?php endif; ?>
                                                <?php if ($canUpdate): ?>
                                                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#EditmyModal5" data-id="<?= (int)$r['id'] ?>" data-role="<?= e($r['role']) ?>">Edit</button>
                                                <?php endif; ?>
                                                <?php if ($canDelete): ?>
                                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= (int)$r['id'] ?>)">Delete</button>
                                                <?php endif; ?>
                                            <?php endif;?>
                                        </td>
                                    </tr>
                                    <?php endforeach;?>
                                </tbody>
                            </table>

						</div>
                        
                    </div>
                </div>
            </div>
            </div>
        </div>
            <!-- end body content -->
            <!-- footer -->
                <?php include 'template/footer.php'; ?>
            <!-- end footer -->
        </div> 
        
      <!-- Modal -->
    <div class="modal inmodal fade" id="myModal5" tabindex="-1" role="dialog" aria-hidden="true" style="display: none;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span><span class="sr-only">Close</span></button>
                    <h4 class="modal-title">Tambah Role</h4>
                    <small class="font-bold"></small>
                </div>
                <div class="modal-body">
                <form method="post" action="core/role/add_role.php">
                        <?= csrfField($conn) ?>
                        
                        <div class="form-group row"><label class="col-lg-2 col-form-label">Nama Role</label>

                            <div class="col-lg-10"><input type="text" placeholder="nama" class="form-control" name="role"> 
                            </div>
                        </div>
                </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-white" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal inmodal fade" id="EditmyModal5" tabindex="-1" role="dialog" aria-hidden="true" style="display: none;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span><span class="sr-only">Close</span></button>
                    <h4 class="modal-title">Edit Role</h4>
                    <small class="font-bold">Lorem Ipsum is simply dummy text of the printing and typesetting industry.</small>
                </div>
                <div class="modal-body">
                    <form method="post" action="core/role/edit_role.php">
                        <?= csrfField($conn) ?>
                        <div class="form-group row">
                            <label class="col-lg-2 col-form-label">Nama Role</label>
                            <div class="col-lg-10">
                                <input type="hidden" name="id" id="editRoleId" value="">
                                <input type="text" placeholder="nama" class="form-control" name="role" id="namaRole"> 
                            </div>
                        </div>
                </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-white" data-dismiss="modal">Close</button>
                        
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                    </form>
            </div>
        </div>
    </div>
  
        
    </div>

    <?php include 'template/scripts.php'; ?>
    
    <script>
        $(document).ready(function(){
            $('#mydatatables').DataTable({
                // Konfigurasi DataTables
            });

            // Tangkap ID saat tombol "Edit" diklik
            $('#mydatatables').on('click', 'button[data-target="#EditmyModal5"]', function() {
                var id = $(this).data('id');
                var role = $(this).data('role');
                $('#editRoleId').val(id);
                $('#namaRole').val(role);
            });
        });
    </script>
    <script>
        function confirmDelete(roleId) {
            Swal.fire({
                title: 'Are you sure?',
                text: 'You won\'t be able to revert this!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // If user clicks "Yes," proceed with AJAX request to delete
                    $.ajax({
                        url: 'core/role/delete_role.php',
                        type: 'POST',
                        data: { id: roleId },
                        success: function(response) {
                            // Handle success
                            // Swal.fire('Deleted!', 'Role has been deleted.', 'success');
                            // Optionally, you can reload the page or update the table here
                            location.reload(); // Reload the page
                            // OR
                            // $('#mydatatables').DataTable().ajax.reload(); // Update DataTable
                        },
                        error: function(xhr, status, error) {
                            // Handle error
                            Swal.fire('Error!', 'Failed to delete role.', 'error');
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        }
    </script>

    
</body>
</html>
