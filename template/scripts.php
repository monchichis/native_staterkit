<?php
/**
 * Shared JS <script> partial (100% local offline-ready assets)
 *
 * Optional variables before include:
 *   $useDataTables      (bool) Include local DataTables JS (+ Bootstrap 4 adapter)
 *   $useSelect2         (bool) Include local Select2 JS
 *   $useChartJs         (bool) Include local Chart.js only (lightweight)
 *   $useDashboardCharts (bool) Include local Flot, Peity, jQuery UI, Gritter, Sparkline, ChartJS
 */
$scriptCsrfEnabled = function_exists('isCsrfEnabled') ? isCsrfEnabled($conn ?? null) : true;
$scriptCsrfToken = $scriptCsrfEnabled && function_exists('csrfToken') ? csrfToken() : '';
?>
    <!-- Mainly Local Scripts -->
    <script src="assets/js/jquery-3.1.1.min.js"></script>
    <script src="assets/js/popper.min.js"></script>
    <script src="assets/js/bootstrap.js"></script>
    <script src="assets/js/plugins/metisMenu/jquery.metisMenu.js"></script>
    <script src="assets/js/plugins/slimscroll/jquery.slimscroll.min.js"></script>

    <?php if (!empty($useDashboardCharts)): ?>
    <!-- Flot -->
    <script src="assets/js/plugins/flot/jquery.flot.js"></script>
    <script src="assets/js/plugins/flot/jquery.flot.tooltip.min.js"></script>
    <script src="assets/js/plugins/flot/jquery.flot.spline.js"></script>
    <script src="assets/js/plugins/flot/jquery.flot.resize.js"></script>
    <script src="assets/js/plugins/flot/jquery.flot.pie.js"></script>

    <!-- Peity -->
    <script src="assets/js/plugins/peity/jquery.peity.min.js"></script>
    <script src="assets/js/demo/peity-demo.js"></script>

    <!-- jQuery UI -->
    <script src="assets/js/plugins/jquery-ui/jquery-ui.min.js"></script>

    <!-- GITTER -->
    <script src="assets/js/plugins/gritter/jquery.gritter.min.js"></script>

    <!-- Sparkline -->
    <script src="assets/js/plugins/sparkline/jquery.sparkline.min.js"></script>
    <script src="assets/js/demo/sparkline-demo.js"></script>
    <?php endif; ?>

    <?php if (!empty($useChartJs) || !empty($useDashboardCharts)): ?>
    <!-- ChartJS (Local) -->
    <script src="assets/js/plugins/chartJs/Chart.min.js"></script>
    <?php endif; ?>

    <!-- Custom and plugin javascript -->
    <script src="assets/js/inspinia.js"></script>
    <script src="assets/js/plugins/pace/pace.min.js"></script>

    <!-- Toastr & SweetAlert2 (Local) -->
    <script src="assets/js/plugins/toastr/toastr.min.js"></script>
    <script src="assets/js/plugins/sweetalert2/sweetalert2.all.min.js"></script>

    <?php if (!empty($useDataTables)): ?>
    <!-- DataTables (Local) -->
    <script src="assets/js/plugins/dataTables/datatables.min.js"></script>
    <script src="assets/js/plugins/dataTables/dataTables.bootstrap4.min.js"></script>
    <?php endif; ?>

    <?php if (!empty($useSelect2)): ?>
    <!-- Select2 (Local) -->
    <script src="assets/js/plugins/select2/select2.full.min.js"></script>
    <?php endif; ?>

    <!-- Dynamic CSRF & Global Helpers -->
    <script>
        window.CSRF_ENABLED = <?= $scriptCsrfEnabled ? 'true' : 'false' ?>;
        window.CSRF_TOKEN = <?= json_encode($scriptCsrfToken) ?>;
    </script>
    <script src="assets/js/global.js"></script>
    <?php if (function_exists('renderNotificationScript')) { renderNotificationScript(); } ?>
