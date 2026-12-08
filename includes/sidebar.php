<?php
/**
 * Sidebar navigation (role aware).
 */
$active_menu = $active_menu ?? '';
$systemName = setting('system_name', 'Tea Collection Management System');
$logoPath = setting('logo', '');

$menu = [
    ['section' => 'Overview'],
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-gauge-high', 'href' => 'dashboard.php', 'roles' => ['admin', 'clerk', 'accountant']],
    ['section' => 'Field Operations', 'roles' => ['admin', 'clerk', 'accountant']],
    ['key' => 'farmers', 'label' => 'Farmers', 'icon' => 'fa-users', 'href' => 'farmers/index.php', 'roles' => ['admin', 'clerk', 'accountant']],
    ['key' => 'centers', 'label' => 'Collection Centres', 'icon' => 'fa-house-chimney', 'href' => 'centers/index.php', 'roles' => ['admin', 'clerk']],
    ['key' => 'collections', 'label' => 'Tea Collections', 'icon' => 'fa-leaf', 'href' => 'collections/index.php', 'roles' => ['admin', 'clerk', 'accountant']],
    ['key' => 'quality', 'label' => 'Quality & Grades', 'icon' => 'fa-ranking-star', 'href' => 'quality/index.php', 'roles' => ['admin', 'clerk']],
    ['section' => 'Finance', 'roles' => ['admin', 'accountant']],
    ['key' => 'deductions', 'label' => 'Deductions', 'icon' => 'fa-scissors', 'href' => 'deductions/index.php', 'roles' => ['admin', 'accountant']],
    ['key' => 'payments', 'label' => 'Payments', 'icon' => 'fa-money-bill-wave', 'href' => 'payments/index.php', 'roles' => ['admin', 'accountant']],
    ['section' => 'Insights & Admin'],
    ['key' => 'reports', 'label' => 'Reports', 'icon' => 'fa-chart-line', 'href' => 'reports/index.php', 'roles' => ['admin', 'clerk', 'accountant']],
    ['key' => 'users', 'label' => 'Users', 'icon' => 'fa-user-gear', 'href' => 'users/index.php', 'roles' => ['admin']],
    ['key' => 'logs', 'label' => 'Activity Logs', 'icon' => 'fa-clock-rotate-left', 'href' => 'logs/index.php', 'roles' => ['admin']],
    ['key' => 'settings', 'label' => 'Settings', 'icon' => 'fa-gear', 'href' => 'settings/index.php', 'roles' => ['admin']],
];
?>
<aside class="sidebar" id="appSidebar">
    <a class="sidebar-brand" href="<?= e(url('dashboard.php')) ?>">
        <span class="brand-icon">
            <?php if ($logoPath !== '' && is_file(APP_ROOT . '/' . ltrim($logoPath, '/'))): ?>
                <img src="<?= e(url($logoPath)) ?>" alt="Logo">
            <?php else: ?>
                <i class="fa-solid fa-leaf"></i>
            <?php endif; ?>
        </span>
        <span class="brand-text">
            <strong>Tea Collection</strong>
            <small>Management System</small>
        </span>
    </a>

    <nav class="sidebar-nav">
        <?php foreach ($menu as $item): ?>
            <?php if (isset($item['section'])): ?>
                <?php if (empty($item['roles']) || has_role($item['roles'])): ?>
                    <div class="nav-section"><?= e($item['section']) ?></div>
                <?php endif; ?>
            <?php elseif (has_role($item['roles'])): ?>
                <a class="nav-link <?= $active_menu === $item['key'] ? 'active' : '' ?>" href="<?= e(url($item['href'])) ?>">
                    <i class="fa-solid <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-shield-halved text-success"></i>
            <span>Secure session &middot; v<?= e(APP_VERSION) ?></span>
        </div>
    </div>
</aside>
