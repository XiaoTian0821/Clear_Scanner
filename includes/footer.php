</main>
<footer class="bg-white border-top py-3 mt-5">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center text-muted small">
        <div>&copy; <?= date('Y') ?> <?= e(get_setting('site_name', 'Clear Scanner')) ?>. All rights reserved.</div>
        <div>Online Document Scanning &amp; PDF Converter System</div>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Custom JS -->
<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>

<?php
$flash = get_flash();
if ($flash):
    $icon = match ($flash['type']) {
        'success' => 'success',
        'error'   => 'error',
        'warning' => 'warning',
        default   => 'info',
    };
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon: <?= json_encode($icon) ?>,
        title: <?= json_encode(ucfirst($icon)) ?>,
        text: <?= json_encode($flash['message']) ?>,
        confirmButtonColor: '#0d6efd'
    });
});
</script>
<?php endif; ?>

<?php if (!empty($extraJs)): ?>
    <?= $extraJs ?>
<?php endif; ?>
</body>
</html>
