    </main>

    <!-- Admin Footer Bottom -->
    <footer class="bg-white border-top py-3 px-4 text-center text-muted small mt-auto">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center">
            <span>&copy; <?= date('Y') ?> <strong><?= e(get_setting('nama_rental')) ?></strong> - Admin Dashboard System</span>
            <span class="text-secondary">v2.0 Full Stack PHP Native</span>
        </div>
    </footer>
</div>

<!-- Bootstrap 5.3.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Global Main JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>

<!-- Admin Dashboard JS -->
<script src="<?= BASE_URL ?>/assets/js/admin.js"></script>

<?php if (!empty($_SESSION['login_alert'])): ?>
<script>
    (function() {
        function tampilkanLoginAlert() {
            setTimeout(function() {
                alert(<?= json_encode($_SESSION['login_alert']) ?>);
            }, 120);
        }
        if (document.readyState === 'complete') {
            tampilkanLoginAlert();
        } else {
            window.addEventListener('load', tampilkanLoginAlert);
        }
    })();
</script>
<?php unset($_SESSION['login_alert']); ?>
<?php endif; ?>

</body>
</html>
