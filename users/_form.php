<?php
/**
 * Shared user form.
 * Expects: $editUser, $form_action, $is_edit, $errors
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
        <div class="card-header"><i class="fa-solid fa-user-gear me-2 text-success"></i>Account details</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="username">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="username" name="username" maxlength="50" required
                           value="<?= e($editUser['username'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="full_name">Full name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" maxlength="120" required
                           value="<?= e($editUser['full_name'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="120"
                           value="<?= e($editUser['email'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="phone">Phone</label>
                    <input type="text" class="form-control" id="phone" name="phone" maxlength="20"
                           value="<?= e($editUser['phone'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="role">Role <span class="text-danger">*</span></label>
                    <select class="form-select" id="role" name="role" required>
                        <?php foreach (['admin' => 'Administrator', 'clerk' => 'Clerk / Collector', 'accountant' => 'Accountant'] as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($editUser['role'] ?? 'clerk') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?= ($editUser['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editUser['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <?php if (!$is_edit): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password">
                        <div class="form-text">At least 8 characters, including a letter and a number.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirm">Confirm password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a class="btn btn-light border" href="<?= e(url('users/index.php')) ?>">Cancel</a>
            <button class="btn btn-success" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i><?= $is_edit ? 'Save changes' : 'Create user' ?></button>
        </div>
    </div>
</form>
