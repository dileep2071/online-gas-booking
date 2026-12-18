<?php
// Shared customer booking table. Expects $bookings and optionally $adminView.
$adminView = $adminView ?? false;
$compactView = $compactView ?? false;
?>
<?php if (!$bookings): ?>
    <div class="empty-state"><div class="empty-icon">▤</div><h3>No bookings found</h3><p>Try another filter or create a new cylinder booking.</p><?php if (!$adminView): ?><a class="btn btn-primary" href="<?= e(url('create-booking')) ?>">Book a cylinder</a><?php endif; ?></div>
<?php else: ?>
<div class="table-responsive">
<table class="data-table<?= $compactView ? ' compact-table' : '' ?>">
    <thead><tr><th>Reference</th><?php if ($adminView): ?><th>Customer</th><?php endif; ?><th>Cylinder</th><?php if (!$compactView): ?><th>Delivery</th><?php endif; ?><th>Total</th><th>Status</th><?php if (!$compactView): ?><th>Payment</th><?php endif; ?><th></th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $booking): ?>
        <tr>
            <td><strong class="mono"><?= e($booking['booking_ref']) ?></strong><small class="cell-subtitle"><?= e(formatDate($booking['created_at'], 'd M Y, h:i A')) ?></small></td>
            <?php if ($adminView): ?><td><strong><?= e($booking['customer_name']) ?></strong><small class="cell-subtitle"><?= e($booking['customer_email'] ?? '') ?></small></td><?php endif; ?>
            <td><?= e($booking['cylinder_type']) ?><small class="cell-subtitle">Qty: <?= e($booking['quantity']) ?></small></td>
            <?php if (!$compactView): ?><td><?= e(formatDate($booking['preferred_date'])) ?><small class="cell-subtitle"><?= e($booking['delivery_slot']) ?></small></td><?php endif; ?>
            <td><strong><?= e(money($booking['total_amount'])) ?></strong></td>
            <td><span class="badge badge-<?= e(statusClass($booking['status'])) ?>"><?= e(statusLabel($booking['status'])) ?></span></td>
            <?php if (!$compactView): ?><td><span class="badge badge-<?= e(statusClass($booking['payment_status'])) ?>"><?= e(statusLabel($booking['payment_status'])) ?></span></td><?php endif; ?>
            <td><a class="table-link" href="<?= e(url($adminView ? 'admin-booking-details' : 'booking-details', ['id' => $booking['id']])) ?>">View <span aria-hidden="true">→</span></a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
