<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand-footer" href="<?= e(url('home')) ?>">
                <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="38" height="38">
                <span><strong><?= e(setting('site_name', APP_NAME)) ?></strong><small>BOOK. TRACK. RELAX.</small></span>
            </a>
            <p>A complete PHP + MySQL academic project for learning secure, real-world gas booking workflows.</p>
        </div>
        <div><h3>Quick links</h3><a href="<?= e(url('services')) ?>">Cylinder options</a><a href="<?= e(url('track')) ?>">Track an order</a><a href="<?= e(url('register')) ?>">Create account</a></div>
        <div><h3>Support</h3><a href="<?= e(url('contact')) ?>">Contact us</a><a href="<?= e(url('about')) ?>">Project information</a><span><?= e(setting('address', 'Tirupati, Andhra Pradesh')) ?></span></div>
        <div class="footer-note"><span class="eyebrow">ACADEMIC DEMO</span><p>No real payment is collected. Demo online payments and all data stay on your local server.</p></div>
    </div>
    <div class="container footer-bottom"><span>© <?= date('Y') ?> <?= e(setting('site_name', APP_NAME)) ?> · MCA project edition</span><span>PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> · MySQL · Vanilla JS</span></div>
</footer>
<button class="back-to-top" type="button" data-back-top aria-label="Back to top">↑</button>
</body>
</html>
