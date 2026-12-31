<!--
*
*  INSPINIA - Responsive Admin Theme
*  version 2.9.2
*
-->
<?php
include_once('connection/connection.php');
requirePermission($conn, 'menu_submenu', 'view', 'dashboard.php');
$perm = new Permission($conn, (int)($_SESSION['role_id'] ?? 0), $_SESSION['level'] ?? null);
$canCreate = $perm->can('menu_submenu', 'create');
$canUpdate = $perm->can('menu_submenu', 'update');
$canDelete = $perm->can('menu_submenu', 'delete');
?>

<?php
$pageTitle = 'Menu & Submenu';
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
                    <h2>Menu Submenu</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="dashboard.php">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a>Tables</a>
                        </li>
                        <li class="breadcrumb-item active">
                            <strong>Menu Submenu</strong>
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
                                
                                Menu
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
                                <form action="core/menu/add_menu.php" method="POST">
                                    <?= csrfField($conn) ?>
                                    <div class="form-group row"><label class="col-lg-2 col-form-label">Menu</label>

                                        <div class="col-lg-6"><input type="text" placeholder="Nama Menu" class="form-control" name="menu">
                                        </div>
                                        
                                        <div class="col-lg-4">
                                            
                                        </div>
                                    </div>
                                    <div class="form-group row"><label class="col-lg-2 col-form-label">Icon</label>

                                        <div class="col-lg-6"><input type="text" placeholder="font awesome library (fa fa-user)" class="form-control" name="icon"> 
                                        </div>
                                        
                                        
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <button type="submit" class="btn btn-primary">Save changes</button>
                                            
                                        </div>
                                        
                                    </div>
                                </form>
                                
                            </div>
                        </div>
                    </div>
                    <!-- submenu default hide -->
                    <div class="col-lg-12">
                        <div class="ibox" id="submenuFormContainer" style="display: none;">
                            <div class="ibox-title">
                                Submenu
                                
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
                                <form action="core/menu/add_submenu.php" method="POST">
                                    <?= csrfField($conn) ?>
                                    
                                    <div class="form-group row"><label class="col-lg-2 col-form-label">Pilih Menu</label>

                                        <div class="col-lg-6">
                                            <select class="form-control" name="menu_id">
                                                <option value="">Pilih Menu</option>
                                                <?php  
                                                    $list_menu = mysqli_query($conn, "SELECT * FROM user_menu ");
                                                    foreach($list_menu as $lm):?>
                                                        <option value="<?= (int)$lm['id'] ?>"><?= e($lm['menu']) ?></option>
                                                <?php endforeach;?>
                                            </select>
                                        </div>
                                        
                                        <div class="col-lg-4">
                                            
                                        </div>
                                    </div>
                                    <div class="form-group row"><label class="col-lg-2 col-form-label">Nama Sub Menu</label>

                                        <div class="col-lg-6"><input type="text" placeholder="Nama Submenu" class="form-control" name="submenu"> 
                                        </div>
                                        
                                        
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <button type="submit" class="btn btn-primary">Save changes</button>
                                            
                                        </div>
                                        
                                    </div>
                                </form>
                                
                            </div>
                        </div>
                    </div>
                    <!-- end submenu default hide -->
                    <div class="col-lg-12">
                        <div class="ibox ">
                            <div class="ibox-title">
                               
                                <button class="btn btn-info btn-sm" id="toggleSubmenuForm">Tambahkan Submenu ?</button>                               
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
                                            <th>Icon / Menu</th>
                                            <th>Sub Menu</th>
                                        
                                            <th>Action</th>
                                        </thead>
                                        <tbody>
                                            <?php  
                                                $list_menu = mysqli_query($conn, "SELECT * FROM user_menu ");
                                                $no = 1; 
                                                foreach($list_menu as $lm):
                                            ?>
                                                <tr>
                                                    <td><?= $no++?></td>
                                                    <td><i class="<?= e($lm['icon']) ?>"></i> <?= e($lm['menu']) ?></td>
                                                    <td>
                                                        <?php  
                                                            $list_submenu = mysqli_query($conn, "SELECT * FROM user_sub_menu WHERE menu_id = '".(int)$lm['id']."' ");
                                                            if(mysqli_num_rows($list_submenu) > 0): // Periksa apakah ada submenu
                                                                foreach($list_submenu as $lsm):
                                                        ?>
                                                                    <li>
                                                                        <?= e($lsm['title']) ?> 
                                                                        <?php if ($canUpdate): ?>
                                                                        <a href="#" class="btn btn-info btn-xs" data-toggle="modal" data-target="#ExampleModal" 
                                                                            data-id_submenu="<?= (int)$lsm['id'] ?>" data-menu-id="<?= (int)$lm['id'] ?>" data-title="<?= e($lsm['title']) ?>">
                                                                            Edit Submenu
                                                                        </a>
                                                                        <?php endif; ?>
                                                                        <?php if ($canDelete): ?>
                                                                        <a href="#" class="btn btn-danger btn-xs" onclick="confirmDelete(<?= (int)$lsm['id'] ?>)">Delete Submenu</a>
                                                                        <?php endif; ?>
                                                                    </li>
                                                                    
                                                                    <hr>
                                                        <?php endforeach;
                                                            else:
                                                        ?>
                                                                    <span class="badge badge-warning">Tidak ada submenu</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($canUpdate): ?>
                                                        <a href="#" class="btn btn-info btn-xs" data-toggle="modal" data-target="#ExampleModalMenu" 
                                                            data-id_menu="<?= (int)$lm['id'] ?>" data-menu="<?= e($lm['menu']) ?>" data-icon="<?= e($lm['icon']) ?>">
                                                            Edit Menu
                                                        </a>
                                                        <?php endif; ?>
                                                        <?php  
                                                            $submenu_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM user_sub_menu WHERE menu_id = '".(int)$lm['id']."' ");
                                                            $count_row = mysqli_fetch_assoc($submenu_count);
                                                            // Only show delete button if menu has no submenus
                                                            if($canDelete && $count_row['count'] == 0):
                                                        ?>
                                                            <a href="#" class="btn btn-danger btn-xs" onclick="confirmDeleteMenu(<?= (int)$lm['id'] ?>)">Delete Menu</a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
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
         <!-- modal submenu -->
        <div class="modal inmodal fade" id="ExampleModal" tabindex="-1" role="dialog" aria-hidden="true" style="display: none;">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span><span class="sr-only">Close</span></button>
                        <h4 class="modal-title">Edit Submenu</h4>
                        <small class="font-bold"></small>
                    </div>
                    <div class="modal-body">
                        <form method="post" action="core/menu/edit_submenu.php">
                            <?= csrfField($conn) ?>
                            
                                    <div class="form-group row"><label class="col-lg-2 col-form-label">Judul Submenu</label>
                                        <input type="hidden" name="id" value="" id="id_submenu">
                                        <input type="hidden" name="menu_id" value="" id="id_menu">               
                                        <div class="col-lg-10"><input type="text" placeholder="" class="form-control" name="title" id="title_submenu"> 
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
        <!-- end modal submenu -->                                                       
        
        <!-- modal menu -->
        <div class="modal inmodal fade" id="ExampleModalMenu" tabindex="-1" role="dialog" aria-hidden="true" style="display: none;">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span><span class="sr-only">Close</span></button>
                        <h4 class="modal-title">Edit Menu</h4>
                        <small class="font-bold"></small>
                    </div>
                    <div class="modal-body">
                        <form method="post" action="core/menu/edit_menu.php">
                            <?= csrfField($conn) ?>
                            
                                    <div class="form-group row"><label class="col-lg-2 col-form-label">Menu</label>
                                        
                                        <input type="hidden" name="id_menu" value="" id="edit_menu_id">               
                                        <div class="col-lg-10"><input type="text" placeholder="" class="form-control" name="menu" id="edit_menu_name"> 
                                        </div>
                                    </div>
                                    <div class="form-group row"><label class="col-lg-2 col-form-label">Icon</label>
                                        
                                                  
                                        <div class="col-lg-10"><input type="text" placeholder="" class="form-control" name="icon" id="edit_menu_icon"> 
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
        <!-- end modal menu -->
        
    </div>

    <?php include 'template/scripts.php'; ?>
    <script>
        $(document).ready(function(){
            // Tangkap ID dan nilai Menu saat tombol "Edit Menu" diklik
            $('body').on('click', '.btn-info[data-target="#ExampleModalMenu"]', function() {
                var id_menu = $(this).data('id_menu');
                var menu_name = $(this).data('menu');
                var menu_icon = $(this).data('icon');

                // Isi nilai input di modal form dengan data yang sesuai
                $('#edit_menu_id').val(id_menu);
                $('#edit_menu_name').val(menu_name);
                $('#edit_menu_icon').val(menu_icon);
            });
        });
    </script>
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
        function confirmDelete(idSubmenu) {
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
                    // If user clicks "Yes," proceed with AJAX request to delete submenu
                    $.ajax({
                        url: 'core/menu/delete_submenu.php',
                        type: 'POST',
                        data: { id_submenu: idSubmenu },
                        success: function(response) {
                            // Handle success
                            location.reload(); // Reload the page
                        },
                        error: function(xhr, status, error) {
                            // Handle error
                            Swal.fire('Error!', 'Failed to delete submenu.', 'error');
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        }
        function confirmDeleteMenu(idmenu) {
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
                    // If user clicks "Yes," proceed with AJAX request to delete submenu
                    $.ajax({
                        url: 'core/menu/delete_menu.php',
                        type: 'POST',
                        data: { id_menu: idmenu },
                        success: function(response) {
                            // Handle success
                            location.reload(); // Reload the page
                        },
                        error: function(xhr, status, error) {
                            // Handle error
                            Swal.fire('Error!', 'Failed to delete submenu.', 'error');
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        }
    </script>

    <script>
        $(document).ready(function () {
            // Tangkap elemen formulir dan tombol
            var submenuFormContainer = $('#submenuFormContainer');
            var toggleSubmenuFormButton = $('#toggleSubmenuForm');

            // Sembunyikan formulir secara default
            submenuFormContainer.hide();

            // Tambahkan event listener pada tombol
            toggleSubmenuFormButton.on('click', function () {
                // Toggle (sembunyikan/tampilkan) formulir saat tombol ditekan
                submenuFormContainer.toggle();
            });
        });
    </script>
    <script>
        $(document).ready(function(){
            $('#ExampleModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget); // Tombol yang men-trigger modal
                var id_submenu = button.data('id_submenu'); // Mengambil data ID submenu
                var menu_id = button.data('menu-id'); // Mengambil data ID menu
                var title = button.data('title'); // Mengambil data judul submenu

                // Mengisi nilai ke dalam form modal
                $('#id_submenu').val(id_submenu);
                $('#id_menu').val(menu_id);
                $('#title_submenu').val(title);
            });
        });
    </script>

</body>
</html>
