<?php
include_once 'connection/connection.php';
$headerApp = null;
if ($conn instanceof mysqli) {
    $resHeader = @$conn->query('SELECT nama_aplikasi FROM tbl_aplikasi ORDER BY id DESC LIMIT 1');
    if ($resHeader instanceof mysqli_result) {
        $headerApp = $resHeader->fetch_assoc();
        $resHeader->free();
    }
}
?>
<div class="row border-bottom">
    <nav class="navbar navbar-static-top" role="navigation" style="margin-bottom: 0">
        <div class="navbar-header">
            <a class="navbar-minimalize minimalize-styl-2 btn btn-primary" href="#"><i class="fa fa-bars"></i></a>
        </div>

        <ul class="nav navbar-top-links navbar-right">
            <?php if ($headerApp): ?>
                <li style="padding: 20px">
                    <span class="m-r-sm text-muted welcome-message">Welcome to <?= e($headerApp['nama_aplikasi']) ?></span>
                </li>
            <?php endif; ?>

            <li>
                <a href="javascript:void(0)" onclick="confirmLogout()">
                    <i class="fa fa-sign-out"></i> Log out
                </a>
            </li>
        </ul>
    </nav>
</div>
