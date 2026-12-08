<?php
/**
 * Shared farmer form.
 * Expects: $farmer, $centers, $form_action, $is_edit, $errors
 */
$is_edit = $is_edit ?? false;
$errors = $errors ?? [];
?>
<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($form_action) ?>" data-once>
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-header"><i class="fa-solid fa-user-pen me-2 text-success"></i>Farmer details</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="farmer_code">Farmer code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="farmer_code" name="farmer_code" maxlength="30" required
                           value="<?= e($farmer['farmer_code'] ?? '') ?>">
                    <div class="form-text">Unique identifier, e.g. F0001.</div>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="full_name">Full name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" maxlength="120" required
                           value="<?= e($farmer['full_name'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="national_id">National ID</label>
                    <input type="text" class="form-control" id="national_id" name="national_id" maxlength="30"
                           value="<?= e($farmer['national_id'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="phone">Phone number</label>
                    <input type="text" class="form-control" id="phone" name="phone" maxlength="20" placeholder="+254 7xx xxx xxx"
                           value="<?= e($farmer['phone'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="gender">Gender</label>
                    <select class="form-select" id="gender" name="gender">
                        <option value="">Select…</option>
                        <?php foreach (gender_options() as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($farmer['gender'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="village">Village / location</label>
                    <input type="text" class="form-control" id="village" name="village" maxlength="150"
                           value="<?= e($farmer['village'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="collection_center_id">Collection centre</label>
                    <select class="form-select" id="collection_center_id" name="collection_center_id">
                        <option value="">Unassigned</option>
                        <?php foreach ($centers as $center): ?>
                            <option value="<?= (int) $center['id'] ?>" <?= (int) ($farmer['collection_center_id'] ?? 0) === (int) $center['id'] ? 'selected' : '' ?>>
                                <?= e($center['center_name']) ?> (<?= e($center['center_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="date_registered">Date registered <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="date_registered" name="date_registered" required
                           value="<?= e($farmer['date_registered'] ?? date('Y-m-d')) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?= ($farmer['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($farmer['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a class="btn btn-light border" href="<?= e(url($is_edit ? 'farmers/view.php?id=' . (int) ($farmer['id'] ?? 0) : 'farmers/index.php')) ?>">Cancel</a>
            <button class="btn btn-success" type="submit">
                <i class="fa-solid fa-floppy-disk me-1"></i><?= $is_edit ? 'Save changes' : 'Register farmer' ?>
            </button>
        </div>
    </div>
</form>
