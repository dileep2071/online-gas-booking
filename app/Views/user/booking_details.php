<?php
$pageTitle = 'Booking ' . $booking['booking_ref'];
$bodyClass = 'dashboard-page';
require APP_PATH . '/Views/layouts/header.php';
require APP_PATH . '/Views/layouts/dashboard_nav.php';
?>
<div class="dashboard-topbar">
    <div><a class="back-link" href="<?= e(url('bookings')) ?>">← Back to my bookings</a><span class="eyebrow">BOOKING DETAILS</span><h1 class="mono"><?= e($booking['booking_ref']) ?></h1><p>Placed on <?= e(formatDate($booking['created_at'], 'd M Y, h:i A')) ?></p></div>
    <div class="button-row"><a class="btn btn-outline" href="<?= e(url('invoice', ['id' => $booking['id']])) ?>">Download / print invoice</a>
    <?php if (in_array($booking['status'], ['pending', 'confirmed'], true)): ?><form method="post" action="<?= e(url('cancel-booking')) ?>" data-confirm="Cancel this booking? Reserved stock will be returned."><?= csrfField() ?><input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>"><button class="btn btn-danger-ghost" type="submit">Cancel booking</button></form><?php endif; ?></div>
</div>
<div class="card booking-detail-hero" data-live-booking data-api-url="<?= e(url('booking-status-api', ['id' => $booking['id']])) ?>">
    <div><span class="eyebrow">CURRENT STATUS</span><h2 data-booking-status-text><?= e(statusLabel($booking['status'])) ?></h2><p>Payment: <strong data-booking-payment><?= e(statusLabel($booking['payment_status'])) ?></strong> · Last updated <span data-booking-updated><?= e(formatDate($booking['updated_at'], 'd M Y, h:i A')) ?></span></p></div>
    <span class="badge badge-lg badge-<?= e(statusClass($booking['status'])) ?>" data-booking-status><?= e(statusLabel($booking['status'])) ?></span><span class="live-indicator"><span class="live-pulse"></span> Live updates on</span>
</div>
<div class="detail-layout">
    <div class="detail-main-stack">
        <section class="card detail-card"><div class="card-heading"><div><span class="eyebrow">ORDER INFORMATION</span><h2>Cylinder & delivery</h2></div></div>
            <div class="detail-grid detail-grid-large"><div><small>CYLINDER</small><strong><?= e($booking['cylinder_type']) ?></strong><span><?= e($booking['cylinder_description']) ?></span></div><div><small>QUANTITY</small><strong><?= e($booking['quantity']) ?> cylinder(s)</strong><span><?= e(money($booking['unit_price'])) ?> each</span></div><div><small>PREFERRED DATE</small><strong><?= e(formatDate($booking['preferred_date'], 'l, d M Y')) ?></strong><span><?= e($booking['delivery_slot']) ?></span></div><div><small>PAYMENT METHOD</small><strong><?= $booking['payment_method'] === 'demo_online' ? 'Simulated online' : 'Cash on delivery' ?></strong><span><?= e(statusLabel($booking['payment_status'])) ?></span></div></div>
            <div class="address-block"><small>DELIVERY ADDRESS</small><strong><?= e($booking['customer_name']) ?></strong><p><?= nl2br(e($booking['delivery_address'])) ?><br><?= e($booking['city']) ?>, <?= e($booking['state']) ?> – <?= e($booking['pincode']) ?></p><span><?= e($booking['customer_phone']) ?> · <?= e($booking['customer_email']) ?></span></div>
            <?php if ($booking['admin_note']): ?><div class="notice"><strong>Distributor note:</strong> <?= e($booking['admin_note']) ?></div><?php endif; ?>
        </section>
        <section class="card detail-card"><div class="card-heading"><div><span class="eyebrow">AUDIT TRAIL</span><h2>Status history</h2></div><span class="live-indicator"><span class="live-pulse"></span> Auto-refresh</span></div><div class="timeline" data-booking-timeline><?php foreach ($history as $event): ?><div class="timeline-item"><span class="timeline-dot"></span><div><strong><?= e(statusLabel($event['status'])) ?></strong><p><?= e($event['note'] ?? 'Status updated') ?></p><small><?= e(formatDate($event['created_at'], 'd M Y, h:i A')) ?><?= $event['changed_by_name'] ? ' · ' . e($event['changed_by_name']) : '' ?></small></div></div><?php endforeach; ?></div></section>
    </div>
    <aside class="detail-side-stack">
        <section class="card price-card"><span class="eyebrow">PAYMENT SUMMARY</span><h2>Order total</h2><div class="summary-lines"><div><span>Cylinder subtotal</span><strong><?= e(money((float) $booking['unit_price'] * (int) $booking['quantity'])) ?></strong></div><div><span>Delivery fee</span><strong><?= e(money($booking['delivery_fee'])) ?></strong></div><div class="summary-total"><span>Total</span><strong><?= e(money($booking['total_amount'])) ?></strong></div></div><div class="payment-status-box"><span>Payment status</span><span class="badge badge-<?= e(statusClass($booking['payment_status'])) ?>" data-booking-payment-badge><?= e(statusLabel($booking['payment_status'])) ?></span></div><a class="btn btn-outline btn-full" href="<?= e(url('invoice', ['id' => $booking['id']])) ?>">View printable invoice →</a></section>
        <section class="card help-card"><span class="help-card-icon">?</span><h3>Need help with this order?</h3><p>Send the support team your booking reference and question.</p><a class="text-link" href="<?= e(url('contact')) ?>">Contact support →</a></section>
    </aside>
</div>
<?php require APP_PATH . '/Views/layouts/dashboard_end.php'; require APP_PATH . '/Views/layouts/footer.php'; ?>
