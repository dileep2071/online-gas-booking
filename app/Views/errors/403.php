<?php $pageTitle = 'Access denied'; require APP_PATH . '/Views/layouts/header.php'; ?>
<section class="error-page container">
    <div class="error-code">403</div>
    <h1>This area is restricted</h1>
    <p>Your account does not have permission to open this page.</p>
    <a class="btn btn-primary" href="<?= e(url('home')) ?>">Return home</a>
</section>
<?php require APP_PATH . '/Views/layouts/footer.php'; ?>
