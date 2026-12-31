<?php
include_once('connection/connection.php');

// Security Check
requireSuperAdmin('dashboard.php');
?>
<?php
$pageTitle = 'Create Table';
include 'template/head.php';
?>
<body>
    <div id="wrapper">
        <?php include 'template/sidebar.php'; ?>
        
        <div id="page-wrapper" class="gray-bg">
            <?php include 'template/header.php'; ?>
            
            <div class="row wrapper border-bottom white-bg page-heading">
                <div class="col-lg-10">
                    <h2>Create New Table</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item">Generators</li>
                        <li class="breadcrumb-item"><a href="generator_table.php">Table Manager</a></li>
                        <li class="breadcrumb-item active"><strong>Create Table</strong></li>
                    </ol>
                </div>
            </div>

            <div class="wrapper wrapper-content animated fadeInRight">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-title">
                                <h5>Create New Table</h5>
                            </div>
                            <div class="ibox-content">
                                <form action="core/generator/create_table.php" method="POST">
                                    <?= csrfField($conn) ?>
                                    <div class="form-group row">
                                        <label class="col-lg-2 col-form-label">Table Name</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="table_name" class="form-control" placeholder="e.g. tbl_products" required>
                                        </div>
                                    </div>
                                    
                                    <hr>
                                    <h4>Columns</h4>
                                    
                                    <table class="table table-bordered" id="columnsTable">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Type</th>
                                                <th>Length/Values</th>
                                                <th>Default</th>
                                                <th class="text-center" width="50">PK</th>
                                                <th class="text-center" width="50">AI</th>
                                                <th class="text-center" width="50">Null</th>
                                                <th width="50">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="columnsBody">
                                            <!-- Rows added via JS -->
                                        </tbody>
                                    </table>
                                    
                                    <button type="button" class="btn btn-info btn-sm" onclick="addColumnRow()">
                                        <i class="fa fa-plus"></i> Add Column
                                    </button>
                                    
                                    <div class="hr-line-dashed"></div>
                                    
                                    <div class="form-group row">
                                        <div class="col-lg-12">
                                            <button type="submit" class="btn btn-primary float-right">Create Table</button>
                                        </div>
                                    </div>
                                </form>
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
        let rowCount = 0;

        function addColumnRow() {
            rowCount++;
            const tbody = document.getElementById('columnsBody');
            const tr = document.createElement('tr');
            
            tr.innerHTML = `
                <td><input type="text" name="columns[${rowCount}][name]" class="form-control form-control-sm" required></td>
                <td>
                    <select name="columns[${rowCount}][type]" class="form-control form-control-sm">
                        <option value="INT">INT</option>
                        <option value="VARCHAR">VARCHAR</option>
                        <option value="TEXT">TEXT</option>
                        <option value="DATE">DATE</option>
                        <option value="DATETIME">DATETIME</option>
                        <option value="BOOLEAN">BOOLEAN</option>
                        <option value="DECIMAL">DECIMAL</option>
                    </select>
                </td>
                <td><input type="text" name="columns[${rowCount}][length]" class="form-control form-control-sm" placeholder="e.g. 255"></td>
                <td><input type="text" name="columns[${rowCount}][default_value]" class="form-control form-control-sm"></td>
                <td class="text-center"><input type="checkbox" name="columns[${rowCount}][is_pk]" value="1"></td>
                <td class="text-center"><input type="checkbox" name="columns[${rowCount}][is_ai]" value="1"></td>
                <td class="text-center"><input type="checkbox" name="columns[${rowCount}][is_null]" value="1"></td>
                <td><button type="button" class="btn btn-danger btn-xs" onclick="this.closest('tr').remove()"><i class="fa fa-trash"></i></button></td>
            `;
            
            tbody.appendChild(tr);
        }

        // Add initial row
        window.onload = function() {
            addColumnRow();
            // Pre-fill first row as ID standard
            const firstRowInputs = document.querySelectorAll('#columnsBody tr:first-child input');
            firstRowInputs[0].value = 'id'; // Name
            // AI and PK checked by default for first row usually, but let user decide or we can set it
            const checkboxes = document.querySelectorAll('#columnsBody tr:first-child input[type="checkbox"]');
            checkboxes[0].checked = true; // PK
            checkboxes[1].checked = true; // AI
        };
    </script>
</body>
</html>
