<?php
include_once('connection/connection.php');

// Security Check
requireSuperAdmin('dashboard.php');

// Fetch Tables
$tables = [];
$result = $conn->query("SHOW TABLES");
if ($result) {
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
}
?>
<?php
$pageTitle = 'Table Manager';
$useDataTables = true;
include 'template/head.php';
?>
<body>
    <div id="wrapper">
        <?php include 'template/sidebar.php'; ?>
        
        <div id="page-wrapper" class="gray-bg">
            <?php include 'template/header.php'; ?>
            
            <div class="row wrapper border-bottom white-bg page-heading">
                <div class="col-lg-10">
                    <h2>Table Manager</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item">Generators</li>
                        <li class="breadcrumb-item active"><strong>Table Manager</strong></li>
                    </ol>
                </div>
            </div>

            <div class="wrapper wrapper-content animated fadeInRight">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>List of Tables</h5>
                                <div class="ibox-tools">
                                    <a href="generator_table_create.php" class="btn btn-primary btn-xs">
                                        <i class="fa fa-plus"></i> Create New Table
                                    </a>
                                </div>
                            </div>
                            <div class="ibox-content">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered table-hover" id="tableList">
                                        <thead>
                                            <tr>
                                                <th width="50">No</th>
                                                <th>Table Name</th>
                                                <th width="200">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tables as $index => $table): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td><?= e($table) ?></td>
                                                <td>
                                                    <a href="generator_table_structure.php?table=<?= urlencode($table) ?>" class="btn btn-info btn-xs">
                                                        <i class="fa fa-list"></i> Structure
                                                    </a>
                                                    <button class="btn btn-danger btn-xs" data-table="<?= e($table) ?>" onclick="confirmDrop(this.getAttribute('data-table'))">
                                                        <i class="fa fa-trash"></i> Drop
                                                    </button>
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
            
            <?php include 'template/footer.php'; ?>
        </div>
    </div>

    <?php include 'template/scripts.php'; ?>

    <script>
        $(document).ready(function(){
            $('#tableList').DataTable();
        });

        function confirmDrop(tableName) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You are about to DROP table '" + tableName + "'. This cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, drop it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    postAction('core/generator/drop_table.php', { table: tableName });
                }
            })
        }
    </script>
</body>
</html>
