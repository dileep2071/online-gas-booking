<?php
$currentUser = Auth::user();
$currentRoute = (string) ($_GET['r'] ?? 'home');
$pageTitle = $pageTitle ?? 'Online Gas Booking';
$siteName = setting('site_name', APP_NAME);
$unreadCount = 0;
if ($currentUser) {
    $unreadCount = (int) (Database::fetchOne('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0', [$currentUser['id']])['total'] ?? 0);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="GasConnect academic online gas booking management system - book, track and manage LPG cylinder deliveries.">
    <meta name="theme-color" content="#0f766e">
    <title><?= e($pageTitle) ?> · <?= e($siteName) ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header">
    <div class="topbar">
        <div class="container topbar-inner">
            <span><span class="status-dot"></span> Local demo server · Secure booking portal</span>
            <span class="topbar-contact"><?= e(setting('support_phone', '+91 90000 00000')) ?> &nbsp;·&nbsp; <?= e(setting('support_email', 'support@gasconnect.local')) ?></span>
        </div>
    </div>
    <div class="navbar container">
        <a class="brand" href="<?= e(url('home')) ?>" aria-label="<?= e($siteName) ?> home">
            <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="42" height="42">
            <span><strong><?= e($siteName) ?></strong><small>GAS BOOKING PORTAL</small></span>
        </a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">
            <span></span><span></span><span></span><span class="sr-only">Toggle navigation</span>
        </button>
        <nav class="main-nav" id="primary-nav" data-nav aria-label="Primary navigation">
            <a class="<?= $currentRoute === 'home' ? 'active' : '' ?>" href="<?= e(url('home')) ?>">Home</a>
            <a class="<?= $currentRoute === 'services' ? 'active' : '' ?>" href="<?= e(url('services')) ?>">Cylinders</a>
            <a class="<?= $currentRoute === 'about' ? 'active' : '' ?>" href="<?= e(url('about')) ?>">About</a>
            <a class="<?= $currentRoute === 'track' ? 'active' : '' ?>" href="<?= e(url('track')) ?>">Track order</a>
            <a class="<?= $currentRoute === 'contact' ? 'active' : '' ?>" href="<?= e(url('contact')) ?>">Contact</a>
            <?php if ($currentUser): ?>
                <a class="nav-dashboard <?= in_array($currentRoute, ['dashboard', 'admin-dashboard'], true) ? 'active' : '' ?>" href="<?= e(url($currentUser['role'] === 'admin' ? 'admin-dashboard' : 'dashboard')) ?>">Dashboard</a>
                <a class="nav-icon-link" href="<?= e(url('notifications')) ?>" aria-label="Notifications">Alerts<?php if ($unreadCount): ?><span class="nav-count"><?= $unreadCount ?></span><?php endif; ?></a>
                <div class="nav-user">
                    <a href="<?= e(url('profile')) ?>" class="nav-profile"><span class="avatar avatar-small"><?= e(initials($currentUser['name'])) ?></span><span><?= e(explode(' ', $currentUser['name'])[0]) ?></span></a>
                    <form method="post" action="<?= e(url('logout')) ?>" class="logout-form">
                        <?= csrfField() ?>
                        <button class="btn btn-sm btn-ghost" type="submit">Sign out</button>
                    </form>
                </div>
            <?php else: ?>
                <a class="btn btn-sm btn-ghost nav-login" href="<?= e(url('login')) ?>">Sign in</a>
                <a class="btn btn-sm btn-primary" href="<?= e(url('register')) ?>">Create account</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php $flashItems = flashes(); ?>
<?php if ($flashItems): ?>
    <div class="flash-stack container" aria-live="polite">
        <?php foreach ($flashItems as $flashItem): ?>
            <div class="alert alert-<?= e($flashItem['type']) ?>" data-flash>
                <span><?= e($flashItem['message']) ?></span>
                <button type="button" data-dismiss aria-label="Dismiss message">×</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
