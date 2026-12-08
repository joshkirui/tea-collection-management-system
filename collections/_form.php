<?php
/**
 * Shared collection form.
 * Expects: $collection, $farmers, $centers, $form_action, $is_edit, $errors
 */
$is_edit = $is_edit ?? false;
$errors = $errors ?? [];
$selectedFarmer = (int) ($collection['farmer_id'] ?? 0);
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
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-leaf me-2 text-success"></i>Delivery details</span>
            <?php if ($is_edit && !empty($collection['status'])): ?><?= status_badge($collection['status']) ?><?php endif; ?>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="farmer_id">Farmer <span class="text-danger">*</span></label>
                    <select class="form-select" id="farmer_id" name="farmer_id" required>
                        <option value="">Select a farmer…</option>
                        <?php foreach ($farmers as $farmer): ?>
                            <option value="<?= (int) $farmer['id'] ?>" data-center="<?= (int) ($farmer['collection_center_id'] ?? 0) ?>"
                                <?= $selectedFarmer === (int) $farmer['id'] ? 'selected' : '' ?>>
                                <?= e($farmer['farmer_code'] . ' — ' . $farmer['full_name']) ?><?= $farmer['status'] === 'inactive' ? ' (inactive)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$farmers): ?>
                        <div class="form-text text-danger">No farmers exist yet. Register a farmer first.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="collection_center_id">Collection centre</label>
                    <select class="form-select" id="collection_center_id" name="collection_center_id">
                        <option value="">Select centre…</option>
                        <?php foreach ($centers as $center): ?>
                            <option value="<?= (int) $center['id'] ?>" <?= (int) ($collection['collection_center_id'] ?? 0) === (int) $center['id'] ? 'selected' : '' ?>>
                                <?= e($center['center_name'] . ' (' . $center['center_code'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="collection_date">Collection date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="collection_date" name="collection_date" required
                           max="<?= e(date('Y-m-d')) ?>" value="<?= e($collection['collection_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="collection_time">Collection time</label>
                    <input type="time" class="form-control" id="collection_time" name="collection_time"
                           value="<?= e(substr((string) ($collection['collection_time'] ?? ''), 0, 5)) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="quality_grade">Initial grade</label>
                    <select class="form-select" id="quality_grade" name="quality_grade">
                        <option value="">Not graded yet</option>
                        <?php foreach (quality_grades() as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($collection['quality_grade'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="quantity_kg">Quantity (kg) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="quantity_kg" name="quantity_kg" min="0.01" step="0.01" required
                           value="<?= e($collection['quantity_kg'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="rate_per_kg">Rate per kg (<?= e(setting('currency', 'KES')) ?>) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="rate_per_kg" name="rate_per_kg" min="0" step="0.01" required
                           value="<?= e($collection['rate_per_kg'] ?? setting('default_rate', '25.00')) ?>">
                    <div class="form-text">Default rate: <?= money(setting('default_rate', '25.00')) ?> / kg</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="gross_preview">Gross amount (auto)</label>
                    <div class="input-group">
                        <span class="input-group-text"><?= e(setting('currency', 'KES')) ?></span>
                        <input type="text" class="form-control" id="gross_preview" value="<?= e(number_format((float) ($collection['gross_amount'] ?? 0), 2, '.', '')) ?>" readonly tabindex="-1">
                    </div>
                    <div class="form-text">Calculated as quantity × rate.</div>
                </div>

                <div class="col-12">
                    <label class="form-label" for="remarks">Remarks</label>
                    <textarea class="form-control" id="remarks" name="remarks" rows="2" maxlength="500" placeholder="Optional notes about this delivery…"><?= e($collection['remarks'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="role-note"><i class="fa-solid fa-circle-info me-1"></i>A quality record is created automatically for every delivery.</span>
            <div class="d-flex gap-2">
                <a class="btn btn-light border" href="<?= e(url($is_edit ? 'collections/view.php?id=' . (int) ($collection['id'] ?? 0) : 'collections/index.php')) ?>">Cancel</a>
                <button class="btn btn-success" type="submit" <?= !$farmers ? 'disabled' : '' ?>>
                    <i class="fa-solid fa-floppy-disk me-1"></i><?= $is_edit ? 'Save changes' : 'Record collection' ?>
                </button>
            </div>
        </div>
    </div>
</form>
