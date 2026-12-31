<!--
*
*  INSPINIA - Responsive Admin Theme
*  version 2.9.2
*
-->
<?php
    include_once('connection/connection.php');
    requireLogin('index.php');
?>
<?php
$pageTitle = 'Profile';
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
            <?php
            $id_user = (int)$_SESSION['user_id'];
            $lu = $db->fetchRow('SELECT id_user, nama, email, level, image FROM mst_user WHERE id_user = ? LIMIT 1', [$id_user]);
            if ($lu):
            ?>
            <!-- body content -->
            <div class="row  border-bottom white-bg dashboard-header">
                <div class="wrapper wrapper-content animated fadeInRight">
                    <div class="row m-b-lg m-t-lg">
                        <div class="col-md-6">

                            <div class="profile-image">
                                <img src="core/<?= e($lu['image']) ?>" class="rounded-circle circle-border m-b-md" alt="profile">
                            </div>
                            <div class="profile-info">
                                <div class="">
                                    <div>
                                        <h2 class="no-margins">
                                            <?= e($lu['nama']) ?>
                                        </h2>
                                        <h4><?= e($lu['level']) ?></h4>
                                        <small><?= e($lu['email']) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">

                        <div class="col-lg-4">

                            <div class="ibox">
                                <div class="ibox-content">
                                        <h3>About <?= e($lu['nama']) ?></h3>
                                    <p class="small">
                                        Role: <strong><?= e($lu['level']) ?></strong><br>
                                        Email: <strong><?= e($lu['email']) ?></strong>
                                    </p>
                                    <p class="small font-bold">
                                        <span><i class="fa fa-circle text-navy"></i> Online status</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                             <div class="ibox">
                                <div class="ibox-content">
                                    <form method="POST" action="core/update_profile.php" enctype="multipart/form-data">
                                        <?= csrfField($conn) ?>
                                        <h3>Data Pribadi</h3>
                                        <div class="form-group">
                                            <label>Nama</label>
                                            <input type="text" class="form-control" name="nama" value="<?= e($lu['nama']) ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Foto (JPG/PNG/GIF/WEBP, max 2MB)</label>
                                            <input type="file" class="form-control" name="foto" accept=".jpg,.jpeg,.png,.gif,.webp">
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-block">Simpan Profil</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                             <div class="ibox">
                                <div class="ibox-content">
                                    <form method="POST" action="core/update_password.php">
                                        <?= csrfField($conn) ?>
                                        <h3>Security</h3>
                                        <div class="form-group">
                                            <label>Password Lama</label>
                                            <input type="password" class="form-control" name="old_password" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Password Baru</label>
                                            <input type="password" class="form-control" name="new_password" minlength="6" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Confirm Password Baru</label>
                                            <input type="password" class="form-control" name="confirm_new_password" minlength="6" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-block">Ubah Password</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- end body content -->
            <?php endif; ?>
            <!-- footer -->
                <?php include 'template/footer.php'; ?>
            <!-- end footer -->
        </div> 
        
        
        
        
    </div>

    <?php include 'template/scripts.php'; ?>


    
</body>
</html>


