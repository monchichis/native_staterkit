<?php
/**
 * Shared HTML <head> partial (100% local offline-ready assets)
 *
 * Optional variables before include:
 *   $pageTitle     (string)  Page title prefix
 *   $useDataTables (bool)    Include local DataTables CSS
 *   $useSelect2    (bool)    Include local Select2 CSS
 *   $useC3         (bool)    Include local C3 chart CSS
 *   $useGritter    (bool)    Include local Gritter CSS
 *   $extraCss      (string)  Extra <style> or <link> HTML
 */
include_once 'connection/connection.php';

$appName = 'Native Starterkit';
if (isset($conn) && ($conn instanceof mysqli)) {
    $resAppTitle = @$conn->query('SELECT nama_aplikasi FROM tbl_aplikasi ORDER BY id DESC LIMIT 1');
    if ($resAppTitle instanceof mysqli_result) {
        $rowAppTitle = $resAppTitle->fetch_assoc();
        if (!empty($rowAppTitle['nama_aplikasi'])) {
            $appName = $rowAppTitle['nama_aplikasi'];
        }
        $resAppTitle->free();
    }
}

$resolvedPageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle : $appName;
$headCsrfEnabled = function_exists('isCsrfEnabled') ? isCsrfEnabled($conn ?? null) : true;
$headCsrfToken = $headCsrfEnabled && function_exists('csrfToken') ? csrfToken() : '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="<?= e($headCsrfToken) ?>">

    <title><?= e($resolvedPageTitle) ?> | <?= e($appName) ?></title>

    <!-- Core Local CSS -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet">
    <link href="assets/css/plugins/toastr/toastr.min.css" rel="stylesheet">
    <link href="assets/css/plugins/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <?php if (!empty($useGritter)): ?>
    <link href="assets/js/plugins/gritter/jquery.gritter.css" rel="stylesheet">
    <?php endif; ?>
    <link href="assets/css/animate.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">

    <!-- Optional Local Plugin CSS -->
    <?php if (!empty($useDataTables)): ?>
    <link href="assets/css/plugins/dataTables/datatables.min.css" rel="stylesheet">
    <link href="assets/css/datatables-custom.css" rel="stylesheet">
    <?php endif; ?>
    <?php if (!empty($useSelect2)): ?>
    <link href="assets/css/plugins/select2/select2.min.css" rel="stylesheet">
    <?php endif; ?>
    <?php if (!empty($useC3)): ?>
    <link href="assets/css/plugins/c3/c3.min.css" rel="stylesheet">
    <?php endif; ?>

    <?php if (!empty($extraCss)) { echo $extraCss . "\n"; } ?>
</head>
