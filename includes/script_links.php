<?php
// Helper to return file mtime for cache-busting
function _js_ver($relPath) {
    $full = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . $relPath;
    return (file_exists($full)) ? filemtime($full) : time();
}
?>
<!-- scripts -->
<script src="assets/js/vendor/jquery-2.2.4.min.js"></script>
<script src="assets/js/popper.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/owl.carousel.min.js"></script>
<script src="assets/js/metisMenu.min.js"></script>
<script src="assets/js/jquery.slimscroll.min.js"></script>
<script src="assets/js/jquery.slicknav.min.js"></script>
<script src="assets/js/plugins.js"></script>
<script src="assets/js/scripts.js"></script>
<script src="assets/js/fullscreen-handler.js?v=<?php echo _js_ver('assets/js/fullscreen-handler.js'); ?>"></script>