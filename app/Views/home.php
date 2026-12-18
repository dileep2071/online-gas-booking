<?php $pageTitle = 'Gas booking without the queue'; $bodyClass = 'public-page'; require APP_PATH . '/Views/layouts/header.php'; ?>
<main id="main-content">
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-copy">
                <span class="eyebrow eyebrow-light"><span class="status-dot"></span> YOUR LOCAL LPG PARTNER</span>
                <h1>Gas refills,<br><em>without the runaround.</em></h1>
                <p class="hero-lead">Book a cylinder, choose a delivery slot, and follow every update from one simple dashboard. Built for homes and businesses.</p>
                <div class="hero-actions">
                    <a class="btn btn-accent btn-lg" href="<?= e(url($currentUser ? ($currentUser['role'] === 'admin' ? 'admin-dashboard' : 'create-booking') : 'register')) ?>"><?= $currentUser ? 'Open your dashboard' : 'Book your first cylinder' ?> <span>→</span></a>
                    <a class="btn btn-outline-light btn-lg" href="<?= e(url('track')) ?>">Track an order</a>
                </div>
                <div class="hero-assurances"><span>✓ Secure login</span><span>✓ Live status updates</span><span>✓ Digital invoices</span></div>
            </div>
            <div class="hero-art" aria-label="Illustration of a gas cylinder and booking confirmation">
                <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
                <svg class="cylinder-illustration" viewBox="0 0 360 430" role="img" aria-label="Gas cylinder illustration">
                    <defs><linearGradient id="cylinderBody" x1="0" x2="1"><stop offset="0" stop-color="#0f766e"/><stop offset=".5" stop-color="#2dd4bf"/><stop offset="1" stop-color="#0f766e"/></linearGradient><linearGradient id="cylinderTop" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#99f6e4"/><stop offset="1" stop-color="#14b8a6"/></linearGradient></defs>
                    <ellipse cx="180" cy="394" rx="112" ry="18" fill="#082f49" opacity=".25"/>
                    <path d="M130 76V46c0-14 11-25 25-25h50c14 0 25 11 25 25v30" fill="none" stroke="#fbbf24" stroke-width="16" stroke-linecap="round"/>
                    <path d="M114 103c0-25 20-45 45-45h42c25 0 45 20 45 45v230c0 31-25 56-56 56h-20c-31 0-56-25-56-56V103z" fill="url(#cylinderBody)"/>
                    <ellipse cx="165" cy="103" rx="51" ry="18" fill="url(#cylinderTop)"/>
                    <path d="M114 160h102M114 294h102" stroke="#99f6e4" stroke-opacity=".35" stroke-width="3"/>
                    <rect x="128" y="182" width="74" height="82" rx="14" fill="#ecfeff" opacity=".95"/>
                    <path d="M165 194c4 12-10 15-10 27 0 6 4 10 10 10s10-4 10-10c0-5-2-8-5-12 11 6 18 15 18 25 0 12-9 20-23 20s-23-8-23-20c0-17 13-26 23-40z" fill="#f59e0b"/>
                    <text x="165" y="342" text-anchor="middle" fill="#ecfeff" font-family="Arial,sans-serif" font-size="16" font-weight="700" letter-spacing="2">GASCONNECT</text>
                </svg>
                <div class="floating-card floating-card-top"><span class="floating-icon">✓</span><div><strong>Booking confirmed</strong><small>Reference GC240518A1</small></div></div>
                <div class="floating-card floating-card-bottom"><span class="floating-icon floating-icon-amber">⌖</span><div><strong>Out for delivery</strong><small>Live status · just now</small></div><span class="live-pulse"></span></div>
            </div>
        </div>
        <div class="container hero-bottom"><span>One portal for the complete delivery journey</span><div><span>01 &nbsp; Book</span><i></i><span>02 &nbsp; Confirm</span><i></i><span>03 &nbsp; Track</span><i></i><span>04 &nbsp; Receive</span></div></div>
    </section>

    <section class="section container" id="services">
        <div class="section-heading split-heading"><div><span class="eyebrow">EVERYDAY ESSENTIALS</span><h2>The right cylinder.<br>Right at your door.</h2></div><p>Choose from household and commercial options. Prices shown are sample data for this academic project.</p></div>
        <div class="product-grid">
            <?php foreach ($inventory as $index => $item): ?>
                <article class="product-card">
                    <div class="product-card-top"><span class="product-number">0<?= $index + 1 ?></span><span class="badge badge-<?= (int) $item['stock_quantity'] > 0 ? 'success' : 'danger' ?>"><?= (int) $item['stock_quantity'] > 0 ? 'In stock' : 'Unavailable' ?></span></div>
                    <div class="product-visual product-visual-<?= ($index % 4) + 1 ?>"><span class="mini-cylinder"></span></div>
                    <h3><?= e($item['cylinder_type']) ?></h3><p><?= e($item['description']) ?></p>
                    <div class="product-price"><strong><?= e(money($item['price'])) ?></strong><span>per cylinder</span></div>
                    <a class="text-link" href="<?= e(url($currentUser && $currentUser['role'] === 'customer' ? 'create-booking' : 'register')) ?>">Choose this cylinder <span>→</span></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section section-tinted">
        <div class="container">
            <div class="section-heading centered"><span class="eyebrow">SIMPLE BY DESIGN</span><h2>From booking to doorstep<br>in four clear steps.</h2></div>
            <div class="steps-grid">
                <article class="step-card"><span class="step-number">01</span><div class="step-icon">♙</div><h3>Create your account</h3><p>Register with your delivery details and sign in through the secure customer portal.</p></article>
                <article class="step-card"><span class="step-number">02</span><div class="step-icon">▣</div><h3>Book your refill</h3><p>Select a cylinder, quantity, address, preferred date, and a convenient delivery slot.</p></article>
                <article class="step-card"><span class="step-number">03</span><div class="step-icon">↗</div><h3>Follow it live</h3><p>See confirmation, packing, dispatch, and delivery updates from your dashboard.</p></article>
                <article class="step-card"><span class="step-number">04</span><div class="step-icon">✓</div><h3>Receive & download</h3><p>Get a digital invoice and a complete status history for every booking.</p></article>
            </div>
        </div>
    </section>

    <section class="section container">
        <div class="feature-panel">
            <div class="feature-panel-copy"><span class="eyebrow eyebrow-light">BUILT FOR LEARNING. DESIGNED LIKE A PRODUCT.</span><h2>A real workflow,<br>not just a login page.</h2><p>This MCA-ready project demonstrates database transactions, role-based access, AJAX updates, secure uploads, reporting, and responsive design.</p><a class="btn btn-light" href="<?= e(url('about')) ?>">Explore the project →</a></div>
            <div class="feature-metrics"><div><strong><?= e(number_format((int) ($stats['total_bookings'] ?? 0))) ?></strong><span>total demo bookings</span></div><div><strong><?= e(number_format((int) ($stats['delivered'] ?? 0))) ?></strong><span>successfully delivered</span></div><div><strong>24/7</strong><span>local portal access</span></div><div><strong>100%</strong><span>local data storage</span></div></div>
        </div>
    </section>

    <section class="section container closing-section"><div><span class="eyebrow">READY WHEN YOU ARE</span><h2>Your next refill is a few clicks away.</h2></div><a class="btn btn-primary btn-lg" href="<?= e(url($currentUser ? ($currentUser['role'] === 'admin' ? 'admin-dashboard' : 'dashboard') : 'login')) ?>">Open the portal <span>→</span></a></section>
</main>
<?php require APP_PATH . '/Views/layouts/footer.php'; ?>
