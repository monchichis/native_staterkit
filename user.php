<!--
*
*  INSPINIA - Responsive Admin Theme
*  version 2.9.2
*
-->
<?php
    include_once('connection/connection.php');
    requirePermission($conn, 'user', 'view', 'dashboard.php');
    $perm = new Permission($conn, (int)($_SESSION['role_id'] ?? 0), $_SESSION['level'] ?? null);
    $canCreate = $perm->can('user', 'create');
    $canUpdate = $perm->can('user', 'update');
    $canDelete = $perm->can('user', 'delete');
?>
<?php
$pageTitle = 'Data User';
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
                    <h2>Data User</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="dashboard.php">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a>User</a>
                        </li>
                        <li class="breadcrumb-item active">
                            <strong>Data User</strong>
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
								Tambah User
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
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Level</th>
                                    <th>Image</th>
                                    <th>Action</th>
                                </thead>
                                <tbody>
                                    <?php  
                                        $list_user = mysqli_query($conn, "SELECT * FROM mst_user ");
                                        $no = 1; 
                                        foreach($list_user as $lu):?>
                                                <tr>
                                                    <td><?= $no++?></td>
                                                    <td><?= e($lu['nama']) ?></td>
                                                    <td><?= e($lu['email']) ?></td>
                                                    <td><?= e($lu['level']) ?></td>
                                                    <td><img src="core/<?= e($lu['image']) ?>" width="80" height="80"></td>
                                                    <td>
                                                        <?php if($lu['role_id'] == 1):?>
                                                            <div class="alert alert-danger text-center">
                                                    Restricted.
                                                </div>
                                                            <?php else :?>
                                                        <?php if ($canUpdate): ?>
                                                        <button class="btn btn-warning btn-sm" onclick="resetPassword(<?= (int)$lu['id_user'] ?>)">Reset PW</button>
                                                        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#EditmyModal5" data-id_user="<?= (int)$lu['id_user'] ?>" data-nama="<?= e($lu['nama']) ?>" data-email="<?= e($lu['email']) ?>">Edit</button>
                                                        <?php endif; ?>
                                                        <?php if ($canDelete): ?>
                                                        <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= (int)$lu['id_user'] ?>)">Delete</button>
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
                    <h4 class="modal-title">Tambah Pengguna</h4>
                    <small class="font-bold"></small>
                </div>
                <div class="modal-body">
                    <form method="post" action="core/user/add_user.php">
                         <?= csrfField($conn) ?>
                         
                                <div class="form-group row"><label class="col-lg-2 col-form-label">Nama</label>

                                    <div class="col-lg-10"><input type="text" placeholder="nama" class="form-control" name="nama"> 
                                    </div>
                                </div>
                                <div class="form-group row"><label class="col-lg-2 col-form-label">Email</label>

                                    <div class="col-lg-10"><input type="email" placeholder="Email" class="form-control" name="email"> 
                                    </div>
                                </div>
                                <div class="form-group row"><label class="col-lg-2 col-form-label">Password</label>

                                    <div class="col-lg-10"><input type="password" placeholder="Password" class="form-control" name="password"></div>
                                </div>
                                <div class="form-group row"><label class="col-lg-2 col-form-label">Role</label>
                                    <div class="col-lg-10">
                                        <select class="form-control" name="role">
                                            <?php  $list_role = mysqli_query($conn, "SELECT * FROM user_role WHERE role != 'SuperAdmin'");
                                                   foreach($list_role as $role): 
                                            ?>
                                            <option value="<?= (int)$role['id'] ?>"><?= e($role['role']) ?></option>
                                            <?php endforeach;?>
                                        </select>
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
                    <h4 class="modal-title">Ubah Pengguna</h4>
                    <small class="font-bold"></small>
                </div>
                <div class="modal-body">
                    <form method="post" action="core/user/edit_user.php">
                          <?= csrfField($conn) ?>
                                <div class="form-group row"><label class="col-lg-2 col-form-label">Nama</label>
                                     <input type="hidden" name="id_user" value="" id="edituserid">               
                                    <div class="col-lg-10"><input type="text" placeholder="nama" class="form-control" name="nama" id="namaUser"> 
                                    </div>
                                </div>
                                <div class="form-group row"><label class="col-lg-2 col-form-label">Email</label>

                                    <div class="col-lg-10"><input type="email" placeholder="Email" class="form-control" name="email" id="emailUser"> 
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
                var id = $(this).data('id_user');
                var nama = $(this).data('nama');
                var email = $(this).data('email');
                $('#edituserid').val(id);
                $('#namaUser').val(nama);
                $('#emailUser').val(email);
            });
        });
    </script>
    <script>
        function confirmDelete(idUser) {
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
                        url: 'core/user/delete_user.php',
                        type: 'POST',
                        data: { id_user: idUser },
                        success: function(response) {
                            // Handle success
                            // Swal.fire('Deleted!', 'User has been deleted.', 'success');
                            // Optionally, you can reload the page or update the table here
                            location.reload(); // Reload the page
                            // OR
                            // $('#mydatatables').DataTable().ajax.reload(); // Update DataTable
                        },
                        error: function(xhr, status, error) {
                            // Handle error
                            Swal.fire('Error!', 'Failed to delete user.', 'error');
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        }
    </script>

    
    <!-- Script for Reset Password -->
    <script>
        function resetPassword(userId) {
            Swal.fire({
                title: 'Reset Password?',
                text: "Password will be reset to a random 8-character string.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f8ac59',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, reset it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    Swal.fire({
                        title: 'Processing...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // AJAX Request
                    $.ajax({
                        url: 'core/user/reset_password.php',
                        type: 'POST',
                        data: { id_user: userId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.status === 'success') {
                                Swal.fire({
                                    title: 'Password Reset Successful!',
                                    html: '<p>New Password:</p><h2 style="color: #1ab394; font-weight: bold; user-select: all;" id="new-password">' + response.new_password + '</h2><p class="text-muted"><small>(Click text to select)</small></p>',
                                    icon: 'success'
                                });
                            } else {
                                Swal.fire(
                                    'Error!',
                                    response.message,
                                    'error'
                                );
                            }
                        },
                        error: function(xhr, status, error) {
                            Swal.fire(
                                'Error!',
                                'Something went wrong: ' + error,
                                'error'
                            );
                        }
                    });
                }
            })
        }
    </script>
</body>
</html>
