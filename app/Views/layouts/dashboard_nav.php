<?php
$dashboardUser = $user ?? Auth::requireLogin();
$isAdminArea = $dashboardUser['role'] === 'admin';
$avatar = avatarUrl($dashboardUser['avatar'] ?? null);
$links = $isAdminArea ? [
    'admin-dashboard' => ['Overview', '▦'],
    'admin-bookings' => ['Bookings', '▤'],
    'admin-users' => ['Customers', '♙'],
    'admin-inventory' => ['Inventory', '▣'],
    'admin-messages' => ['Messages', '✉'],
    'admin-reports' => ['Reports', '↗'],
    'admin-settings' => ['Settings', '⚙'],
] : [
    'dashboard' => ['Overview', '▦'],
    'bookings' => ['My bookings', '▤'],
    'create-booking' => ['Book a cylinder', '+'],
    'track' => ['Track order', '⌖'],
    'notifications' => ['Notifications', '♢'],
    'profile' => ['My profile', '♙'],
];
?>
<div class="dashboard-layout container">
    <aside class="dashboard-sidebar">
        <div class="sidebar-user">
            <?php if ($avatar): ?><img class="avatar avatar-large" src="<?= e($avatar) ?>" alt="Profile photo"><?php else: ?><span class="avatar avatar-large"><?= e(initials($dashboardUser['name'])) ?></span><?php endif; ?>
            <div><strong><?= e($dashboardUser['name']) ?></strong><span><?= e(ucfirst($dashboardUser['role'])) ?> account</span></div>
        </div>
        <nav class="sidebar-nav" aria-label="Dashboard navigation">
            <?php foreach ($links as $route => [$label, $icon]): ?>
                <a class="<?= $currentRoute === $route ? 'active' : '' ?>" href="<?= e(url($route)) ?>"><span class="sidebar-icon" aria-hidden="true"><?= $icon ?></span><?= e($label) ?><?php if ($route === 'notifications' && $unreadCount): ?><span class="nav-count"><?= $unreadCount ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-help"><span class="eyebrow">NEED HELP?</span><p>Contact the distributor from the support page.</p><a href="<?= e(url('contact')) ?>">Open support →</a></div>
    </aside>
    <main class="dashboard-main" id="main-content">
