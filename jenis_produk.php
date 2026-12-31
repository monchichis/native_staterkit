<?php
include('connection/connection.php');
requirePermission($conn, 'jenis_produk', 'view', 'dashboard.php');
$perm = new Permission($conn, (int)($_SESSION['role_id'] ?? 0), $_SESSION['level'] ?? null);
$canCreate = $perm->can('jenis_produk', 'create');
$canUpdate = $perm->can('jenis_produk', 'update');
$canDelete = $perm->can('jenis_produk', 'delete');
$pageTitle = 'Jenis Produk';
$useDataTables = true;
?>
<?php include 'template/head.php'; ?>
<body>
    <div id="wrapper">
        <?php include 'template/sidebar.php'; ?>
        <div id="page-wrapper" class="gray-bg">
            <?php include 'template/header.php'; ?>
            <div class="row wrapper border-bottom white-bg page-heading">
                <div class="col-lg-10">
                    <h2>Jenis Produk</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active"><strong>Jenis Produk</strong></li>
                    </ol>
                </div>
            </div>
            <div class="wrapper wrapper-content animated fadeInRight">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>List of Jenis Produk</h5>
                                <div class="ibox-tools">
                                    <?php if ($canCreate): ?>
                                    <button class="btn btn-primary btn-xs" data-toggle="modal" data-target="#addModal">
                                        <i class="fa fa-plus"></i> Add New
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="ibox-content">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover" id="dataTables">
                                        <thead>
                                            <tr>
                                                <th width="5%">No</th>
                                                <th>Nama jenis</th>
                                                <th width="15%">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $no = 1;
                                            $data = $conn->query("SELECT t1.* FROM `jenis_produk` t1  ORDER BY t1.`id` DESC");
                                            if ($data):
                                            while ($row = $data->fetch_assoc()):
                                            ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td><?= e($row['nama_jenis'] ?? '') ?></td>
                                                <td>
                                                    <?php if ($canUpdate): ?>
                                                    <button class="btn btn-warning btn-xs" data-row="<?= e(json_encode($row)) ?>" onclick="editData(this)"><i class="fa fa-edit"></i> Edit</button>
                                                    <?php endif; ?>
                                                    <?php if ($canDelete): ?>
                                                    <button class="btn btn-danger btn-xs" data-id="<?= e($row['id']) ?>" onclick="confirmDelete(this.getAttribute('data-id'))"><i class="fa fa-trash"></i> Delete</button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; endif; ?>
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

    <?php if ($canCreate): ?>
    <div class="modal fade" id="addModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Add Jenis Produk</h4><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <form action="core/jenis_produk/create.php" method="POST">
                    <?= csrfField($conn) ?>
                    <div class="form-group">
                        <label>Nama jenis</label>
                        <input type="text" name="nama_jenis" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                </form>
            </div>
        </div></div>
    </div>
    <?php endif; ?>

    <?php if ($canUpdate): ?>
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Edit Jenis Produk</h4><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <form action="core/jenis_produk/update.php" method="POST">
                    <?= csrfField($conn) ?>
                    <input type="hidden" name="id" id="edit_id">
                    <div class="form-group">
                        <label>Nama jenis</label>
                        <input type="text" name="nama_jenis" id="edit_nama_jenis" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Update</button>
                </form>
            </div>
        </div></div>
    </div>
    <?php endif; ?>

    <?php include 'template/scripts.php'; ?>
    <script>
        $(document).ready(function() { $('#dataTables').DataTable(); });

        function escapeHtml(str) {
            return String(str).replace(/[&<>"']/g, function(m) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; });
        }

        function editData(btn) {
            var row = JSON.parse(btn.getAttribute('data-row') || '{}');
            $('#edit_id').val(row['id'] ?? '');
            $('#edit_nama_jenis').val(row['nama_jenis'] ?? '');
            $('#editModal').modal('show');
        }

        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then(function(result) {
                if (result.isConfirmed) {
                    postAction('core/jenis_produk/delete.php', { id: id });
                }
            });
        }

        function formatRupiah(angka) {
            var number_string = String(angka).replace(/[^,\d]/g, '').toString();
            var split = number_string.split(',');
            var sisa = split[0].length % 3;
            var rupiah = split[0].substr(0, sisa);
            var ribuan = split[0].substr(sisa).match(/\d{3}/gi);
            if (ribuan) { rupiah += (sisa ? '.' : '') + ribuan.join('.'); }
            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            return rupiah ? 'Rp ' + rupiah : '';
        }
        $(document).on('keyup', '.rupiah-input', function() { $(this).val(formatRupiah($(this).val())); });
    </script>
</body>
</html>
