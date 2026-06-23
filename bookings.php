<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user();
$pageTitle = 'My Bookings';
$active = 'bookings';

$stmt = db()->prepare(
    'SELECT b.*, t.train_no, t.name AS train_name, t.source_station, t.destination_station
     FROM bookings b
     JOIN trains t ON t.id = b.train_id
     WHERE b.user_id = ?
     ORDER BY b.booked_at DESC'
);
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
    <div>
        <h1 class="h3 mb-1">My Bookings</h1>
        <p class="text-muted mb-0">View tickets, booking history, and cancellations.</p>
    </div>
    <a href="<?= e(app_url('index.php')) ?>" class="btn btn-primary">Book Another Ticket</a>
</div>

<div class="surface p-4">
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>PNR</th>
                <th>Train</th>
                <th>Route</th>
                <th>Date</th>
                <th>Passengers</th>
                <th>Amount</th>
                <th>Status</th>
                <th class="text-end">Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td><?= e($booking['pnr']) ?></td>
                    <td><?= e($booking['train_name']) ?><div class="small text-muted"><?= e($booking['train_no']) ?></div></td>
                    <td><?= e($booking['source_station']) ?> to <?= e($booking['destination_station']) ?></td>
                    <td><?= e($booking['journey_date']) ?></td>
                    <td><?= e($booking['passenger_count']) ?></td>
                    <td><?= e(format_money($booking['total_amount'])) ?></td>
                    <td><span class="badge text-bg-<?= e(badge_class($booking['status'])) ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('ticket.php?pnr=' . urlencode($booking['pnr']))) ?>">View</a>
                        <?php if ($booking['status'] === 'confirmed'): ?>
                            <form method="post" action="<?= e(app_url('cancel_booking.php')) ?>" class="d-inline" onsubmit="return confirm('Cancel this booking?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No bookings yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
