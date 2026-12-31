<?php
include_once 'connection/connection.php';
$footerApp = null;
if (isset($conn) && ($conn instanceof mysqli)) {
    $resFooter = @$conn->query('SELECT nama_developer FROM tbl_aplikasi ORDER BY id DESC LIMIT 1');
    if ($resFooter instanceof mysqli_result) {
        $footerApp = $resFooter->fetch_assoc();
        $resFooter->free();
    }
}
?>
<?php if ($footerApp): ?>
<div class="footer">
    <div>
        <strong>Copyright :</strong> <span class="badge badge-info"><?= e($footerApp['nama_developer']) ?></span>
    </div>
</div>
<?php endif; ?>
