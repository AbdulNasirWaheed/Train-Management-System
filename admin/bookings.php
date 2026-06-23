<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
$pageTitle = 'Manage Bookings';
$active = 'bookings';
$isAdminArea = true;

$status = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$where = [];
$params = [];

if (in_array($status, ['confirmed', 'cancelled'], true)) {
    $where[] = 'b.status = ?';
    $params[] = $status;
}
if ($dateFrom !== '') {
    $where[] = 'b.journey_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'b.journey_date <= ?';
    $params[] = $dateTo;
}

$sql = 'SELECT b.*, t.train_no, t.name AS train_name, t.source_station, t.destination_station, u.name AS user_name, u.email AS user_email
        FROM bookings b
        JOIN trains t ON t.id = b.train_id
        JOIN users u ON u.id = b.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY b.booked_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
    <div>
        <h1 class="h3 mb-1">Bookings</h1>
        <p class="text-muted mb-0">View all tickets, filter records, and cancel confirmed bookings when required.</p>
    </div>
</div>

<div class="surface p-4 mb-4">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All</option>
                <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="date_from">From Date</label>
            <input type="date" class="form-control" id="date_from" name="date_from" value="<?= e($dateFrom) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="date_to">To Date</label>
            <input type="date" class="form-control" id="date_to" name="date_to" value="<?= e($dateTo) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= e(app_url('admin/bookings.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="surface p-4">
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>PNR</th>
                <th>User</th>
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
                    <td><?= e($booking['user_name']) ?><div class="small text-muted"><?= e($booking['user_email']) ?></div></td>
                    <td><?= e($booking['train_name']) ?><div class="small text-muted"><?= e($booking['train_no']) ?></div></td>
                    <td><?= e($booking['source_station']) ?> to <?= e($booking['destination_station']) ?></td>
                    <td><?= e($booking['journey_date']) ?></td>
                    <td><?= e($booking['passenger_count']) ?></td>
                    <td><?= e(format_money($booking['total_amount'])) ?></td>
                    <td><span class="badge text-bg-<?= e(badge_class($booking['status'])) ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('ticket.php?pnr=' . urlencode($booking['pnr']))) ?>">View</a>
                        <?php if ($booking['status'] === 'confirmed'): ?>
                            <form method="post" action="<?= e(app_url('admin/cancel_booking.php')) ?>" class="d-inline" onsubmit="return confirm('Cancel this booking and release seats?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
                                <input type="hidden" name="reason" value="Cancelled by admin">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No bookings match this filter.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
