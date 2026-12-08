<?php
/**
 * Application header and top navigation.
 * Expects: $page_title, $active_menu (optional), $use_charts (optional).
 */
if (!defined('APP_ROOT')) {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/functions.php';
    require_once __DIR__ . '/../config/auth.php';
}

$page_title = $page_title ?? 'Dashboard';
$active_menu = $active_menu ?? '';
$use_charts = $use_charts ?? false;
$currentUser = current_user();
$flashes = get_flashes();
$systemName = setting('system_name', 'Tea Collection Management System');
$logoPath = setting('logo', '');
$logoUrl = $logoPath !== '' ? url($logoPath) : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($systemName) ?>">
    <title><?= e($page_title) ?> &middot; <?= e($systemName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="app-main">
        <header class="topbar">
            <button class="btn btn-light border d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <h1><?= e($page_title) ?></h1>
                <span><i class="fa-regular fa-calendar me-1"></i><?= e(date('l, d F Y')) ?></span>
            </div>

            <div class="ms-auto d-flex align-items-center gap-2">
                <?php if (has_role(['admin', 'clerk'])): ?>
                    <a class="btn btn-success btn-sm d-none d-md-inline-flex" href="<?= e(url('collections/create.php')) ?>">
                        <i class="fa-solid fa-plus me-1"></i> Record delivery
                    </a>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="user-chip dropdown-toggle border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e(strtoupper(substr($currentUser['full_name'] ?? 'U', 0, 1))) ?></span>
                        <span class="user-meta d-none d-sm-block">
                            <strong><?= e($currentUser['full_name'] ?? 'User') ?></strong>
                            <small><?= e(role_label($currentUser['role'] ?? '')) ?></small>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                        <li class="px-2 pb-2 mb-1 border-bottom">
                            <div class="fw-semibold small"><?= e($currentUser['username'] ?? '') ?></div>
                            <div class="text-muted" style="font-size:.72rem"><?= e(role_label($currentUser['role'] ?? '')) ?></div>
                        </li>
                        <li><a class="dropdown-item" href="<?= e(url('settings/password.php')) ?>"><i class="fa-solid fa-key me-2 text-muted"></i>Change password</a></li>
                        <?php if (has_role('admin')): ?>
                            <li><a class="dropdown-item" href="<?= e(url('settings/index.php')) ?>"><i class="fa-solid fa-gear me-2 text-muted"></i>Settings</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                                <?= csrf_field() ?>
                                <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Sign out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert" data-auto-dismiss="1">
                    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : ($flash['type'] === 'danger' ? 'fa-circle-exclamation' : 'fa-circle-info') ?> me-2"></i>
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
