<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');

$page_title = 'System Settings';
$active_menu = 'settings';
$errors = [];

$fields = [
    'system_name' => 'Tea Collection Management System',
    'cooperative_name' => 'Green Leaf Tea Cooperative',
    'address' => '',
    'phone' => '',
    'email' => '',
    'currency' => 'KES',
    'default_rate' => '25.00',
    'receipt_footer' => 'Thank you for your continued service to the cooperative.',
];

$settings = [];
foreach ($fields as $key => $default) {
    $settings[$key] = setting($key, $default);
}
$settings['logo'] = setting('logo', '');

if (is_post()) {
    verify_csrf();

    foreach ($fields as $key => $default) {
        $settings[$key] = (string) post($key);
    }

    if ($settings['system_name'] === '') {
        $errors[] = 'System name is required.';
    }
    if ($settings['cooperative_name'] === '') {
        $errors[] = 'Cooperative name is required.';
    }
    if ($settings['currency'] === '' || strlen($settings['currency']) > 10) {
        $errors[] = 'Enter a short currency code (for example KES).';
    }
    if (!is_numeric($settings['default_rate']) || (float) $settings['default_rate'] < 0) {
        $errors[] = 'Default rate per kg must be zero or greater.';
    }
    if ($settings['email'] !== '' && !filter_var($settings['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid contact email address.';
    }

    // Optional logo upload (stored under assets/uploads when writable).
    if (!empty($_FILES['logo']['name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
        $file = $_FILES['logo'];
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The logo could not be uploaded. Please try again.';
        } elseif ((int) $file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The logo must be smaller than 2 MB.';
        } else {
            $info = @getimagesize($file['tmp_name']);
            $allowed = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
            if (!$info || !isset($allowed[$info[2]])) {
                $errors[] = 'The logo must be a PNG, JPG, GIF or WebP image.';
            } else {
                $extension = $allowed[$info[2]];
                $dir = APP_ROOT . '/assets/uploads';
                if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                    $errors[] = 'The uploads folder is not writable on this server.';
                } else {
                    $name = 'logo-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
                    $target = $dir . '/' . $name;
                    if (@move_uploaded_file($file['tmp_name'], $target)) {
                        $old = $settings['logo'];
                        if ($old !== '' && str_starts_with($old, 'assets/uploads/') && is_file(APP_ROOT . '/' . $old)) {
                            @unlink(APP_ROOT . '/' . $old);
                        }
                        $settings['logo'] = 'assets/uploads/' . $name;
                    } else {
                        $errors[] = 'The logo could not be saved on this server.';
                    }
                }
            }
        }
    }

    if (isset($_POST['remove_logo']) && $settings['logo'] !== '') {
        if (str_starts_with($settings['logo'], 'assets/uploads/') && is_file(APP_ROOT . '/' . $settings['logo'])) {
            @unlink(APP_ROOT . '/' . $settings['logo']);
        }
        $settings['logo'] = '';
    }

    if (!$errors) {
        foreach ($fields as $key => $default) {
            save_setting($key, $settings[$key]);
        }
        save_setting('logo', $settings['logo']);
        log_activity('update', 'settings', 'Updated system settings');
        set_flash('success', 'Settings saved successfully.');
        redirect('settings/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>System settings</h2><p>Organisation identity, default rates and receipt details.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('dashboard.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Dashboard</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following:</strong>
        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" data-once>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><i class="fa-solid fa-building me-2 text-success"></i>Organisation details</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="system_name">System name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="system_name" name="system_name" maxlength="120" required value="<?= e($settings['system_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cooperative_name">Cooperative name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="cooperative_name" name="cooperative_name" maxlength="150" required value="<?= e($settings['cooperative_name']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="address">Address</label>
                            <input type="text" class="form-control" id="address" name="address" maxlength="200" value="<?= e($settings['address']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone" maxlength="40" value="<?= e($settings['phone']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="120" value="<?= e($settings['email']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="currency">Currency code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="currency" name="currency" maxlength="10" required value="<?= e($settings['currency']) ?>">
                            <div class="form-text">Appears before every monetary amount.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="default_rate">Default rate per kg <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="default_rate" name="default_rate" min="0" step="0.01" required value="<?= e($settings['default_rate']) ?>">
                            <div class="form-text">Pre-filled when recording a collection.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="receipt_footer">Receipt footer</label>
                            <textarea class="form-control" id="receipt_footer" name="receipt_footer" rows="2" maxlength="255"><?= e($settings['receipt_footer']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><i class="fa-solid fa-image me-2 text-success"></i>Logo</div>
                <div class="card-body text-center">
                    <?php if ($settings['logo'] !== '' && is_file(APP_ROOT . '/' . ltrim($settings['logo'], '/'))): ?>
                        <img src="<?= e(url($settings['logo'])) ?>" alt="Current logo" class="mb-3" style="max-width:120px;max-height:120px;border-radius:12px;object-fit:contain">
                    <?php else: ?>
                        <div class="mb-3 mx-auto" style="width:96px;height:96px;border-radius:16px;background:#e8f6ec;display:grid;place-items:center;color:#15803d;font-size:2.2rem">
                            <i class="fa-solid fa-leaf"></i>
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control mb-2" id="logo" name="logo" accept="image/png,image/jpeg,image/gif,image/webp">
                    <div class="form-text text-start">PNG, JPG, GIF or WebP. Maximum 2 MB.</div>
                    <?php if ($settings['logo'] !== ''): ?>
                        <div class="form-check text-start mt-2">
                            <input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1">
                            <label class="form-check-label" for="remove_logo">Remove current logo</label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="alert alert-info">
                <strong><i class="fa-solid fa-shield-halved me-1"></i>Admin only</strong>
                <p class="mb-0 mt-2" style="font-size:.82rem">Rate changes apply to new collections only. Existing records keep the rate captured at the time of delivery.</p>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a class="btn btn-light border" href="<?= e(url('dashboard.php')) ?>">Cancel</a>
        <button class="btn btn-success" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Save settings</button>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
