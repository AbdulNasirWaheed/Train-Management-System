<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pnr = strtoupper(trim($_GET['pnr'] ?? ''));
$booking = $pnr ? get_booking_by_pnr($pnr) : null;
$user = current_user();
$admin = current_admin();

if (!$booking) {
    set_flash('danger', 'Ticket was not found.');
    redirect('index.php');
}

if (!$admin && (!$user || (int) $booking['user_id'] !== (int) $user['id'])) {
    set_flash('warning', 'Please sign in to view this ticket.');
    redirect('login.php');
}

$pageTitle = 'Ticket ' . $booking['pnr'];
$active = 'bookings';
$isAdminArea = (bool) $admin;
$passengers = booking_passengers((int) $booking['id']);

require_once __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4 no-print">
    <div>
        <h1 class="h3 mb-1">Ticket Details</h1>
        <p class="text-muted mb-0">PNR <?= e($booking['pnr']) ?></p>
    </div>
    <button type="button" class="btn btn-outline-primary" onclick="window.print()">Print Ticket</button>
</div>

<div class="surface p-4 ticket-box">
    <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
        <div>
            <h2 class="h4 mb-1"><?= e($booking['train_name']) ?></h2>
            <div class="text-muted">Train No. <?= e($booking['train_no']) ?></div>
        </div>
        <div class="text-md-end">
            <div class="small text-muted">PNR</div>
            <div class="h4 mb-0"><?= e($booking['pnr']) ?></div>
            <span class="badge text-bg-<?= e(badge_class($booking['status'])) ?>"><?= e(ucfirst($booking['status'])) ?></span>
        </div>
    </div>
    <hr>
    <div class="row g-3">
        <div class="col-md-3">
            <div class="text-muted small">From</div>
            <strong><?= e($booking['source_station']) ?></strong>
        </div>
        <div class="col-md-3">
            <div class="text-muted small">To</div>
            <strong><?= e($booking['destination_station']) ?></strong>
        </div>
        <div class="col-md-3">
            <div class="text-muted small">Journey Date</div>
            <strong><?= e($booking['journey_date']) ?></strong>
        </div>
        <div class="col-md-3">
            <div class="text-muted small">Departure</div>
            <strong><?= e(format_time($booking['departure_time'])) ?></strong>
        </div>
        <div class="col-md-3">
            <div class="text-muted small">Passenger Count</div>
            <strong><?= e($booking['passenger_count']) ?></strong>
        </div>
        <div class="col-md-3">
            <div class="text-muted small">Total Fare</div>
            <strong><?= e(format_money($booking['total_amount'])) ?></strong>
        </div>
        <div class="col-md-3">
            <div class="text-muted small">Booked By</div>
            <strong><?= e($booking['user_name']) ?></strong>
        </div>
        <div class="col-md-3">
            <div class="text-muted small">Booked At</div>
            <strong><?= e($booking['booked_at']) ?></strong>
        </div>
    </div>

    <hr>
    <h3 class="h5 mb-3">Passengers</h3>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
            <tr>
                <th>Seat</th>
                <th>Name</th>
                <th>Age</th>
                <th>Gender</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($passengers as $passenger): ?>
                <tr>
                    <td><?= e($passenger['seat_number']) ?></td>
                    <td><?= e($passenger['passenger_name']) ?></td>
                    <td><?= e($passenger['age']) ?></td>
                    <td><?= e($passenger['gender']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($booking['status'] === 'cancelled'): ?>
        <div class="alert alert-secondary mb-0">
            Cancelled at <?= e($booking['cancelled_at']) ?>.
            <?= $booking['cancellation_reason'] ? 'Reason: ' . e($booking['cancellation_reason']) : '' ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($user && (int) $booking['user_id'] === (int) $user['id'] && $booking['status'] === 'confirmed'): ?>
    <form method="post" action="<?= e(app_url('cancel_booking.php')) ?>" class="mt-3 no-print" onsubmit="return confirm('Cancel this ticket and release the seats?');">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
        <button type="submit" class="btn btn-outline-danger">Cancel Ticket</button>
    </form>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
