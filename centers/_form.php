<?php
/**
 * Shared collection centre form.
 * Expects: $center, $form_action, $is_edit, $errors
 */
$is_edit = $is_edit ?? false;
$errors = $errors ?? [];
?>
<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following:</strong>
        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($form_action) ?>" data-once>
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-header"><i class="fa-solid fa-house-chimney me-2 text-success"></i>Collection centre details</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="center_code">Centre code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="center_code" name="center_code" maxlength="30" required
                           value="<?= e($center['center_code'] ?? '') ?>">
                    <div class="form-text">Unique code, e.g. C0001.</div>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="center_name">Centre name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="center_name" name="center_name" maxlength="120" required
                           value="<?= e($center['center_name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="location">Location</label>
                    <input type="text" class="form-control" id="location" name="location" maxlength="150"
                           value="<?= e($center['location'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="clerk_in_charge">Clerk in charge</label>
                    <input type="text" class="form-control" id="clerk_in_charge" name="clerk_in_charge" maxlength="120"
                           value="<?= e($center['clerk_in_charge'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?= ($center['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($center['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a class="btn btn-light border" href="<?= e(url('centers/index.php')) ?>">Cancel</a>
            <button class="btn btn-success" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i><?= $is_edit ? 'Save changes' : 'Create centre' ?></button>
        </div>
    </div>
</form>
