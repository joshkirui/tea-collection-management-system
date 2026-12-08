<?php
/**
 * Application footer: closes layout and loads scripts.
 */
$use_charts = $use_charts ?? false;
$inline_script = $inline_script ?? '';
?>
        </main>

        <footer class="px-4 py-3 border-top text-muted small d-flex flex-wrap justify-content-between gap-2 no-print">
            <span>&copy; <?= e(date('Y')) ?> <?= e(setting('cooperative_name', 'Green Leaf Tea Cooperative')) ?>. All rights reserved.</span>
            <span><?= e(setting('system_name', 'Tea Collection Management System')) ?> &middot; v<?= e(APP_VERSION) ?></span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($use_charts): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if ($inline_script !== ''): ?>
<script>
<?= $inline_script ?>
</script>
<?php endif; ?>
</body>
</html>
