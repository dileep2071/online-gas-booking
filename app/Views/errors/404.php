<?php $pageTitle = 'Page not found'; require APP_PATH . '/Views/layouts/header.php'; ?>
<section class="error-page container">
    <div class="error-code">404</div>
    <h1>We cannot find that page</h1>
    <p>The link may be old or the page may have moved.</p>
    <a class="btn btn-primary" href="<?= e(url('home')) ?>">Return home</a>
</section>
<?php require APP_PATH . '/Views/layouts/footer.php'; ?>
