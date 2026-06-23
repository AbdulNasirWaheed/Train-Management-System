<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
$pageTitle = 'Reports';
$active = 'reports';
$isAdminArea = true;

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$selectedTrainId = (int) ($_GET['train_id'] ?? 0);
$availabilityDate = $_GET['availability_date'] ?? date('Y-m-d');

$stmt = db()->prepare(
    'SELECT journey_date, status, COUNT(*) AS booking_count, SUM(passenger_count) AS passenger_count, COALESCE(SUM(total_amount), 0) AS amount
     FROM bookings
     WHERE journey_date BETWEEN ? AND ?
     GROUP BY journey_date, status
     ORDER BY journey_date DESC, status'
);
$stmt->execute([$dateFrom, $dateTo]);
$dateWiseRows = $stmt->fetchAll();

$stmt = db()->prepare(
    'SELECT status, COUNT(*) AS booking_count, SUM(passenger_count) AS passenger_count, COALESCE(SUM(total_amount), 0) AS amount
     FROM bookings
     WHERE journey_date BETWEEN ? AND ?
     GROUP BY status'
);
$stmt->execute([$dateFrom, $dateTo]);
$statusRows = $stmt->fetchAll();

$trains = db()->query('SELECT id, train_no, name, source_station, destination_station, total_seats FROM trains ORDER BY name')->fetchAll();
$selectedTrain = null;
$seatRows = [];
$bookedSeatCount = 0;

if ($selectedTrainId > 0) {
    $stmt = db()->prepare('SELECT * FROM trains WHERE id = ?');
    $stmt->execute([$selectedTrainId]);
    $selectedTrain = $stmt->fetch();

    if ($selectedTrain) {
        $stmt = db()->prepare(
            'SELECT bs.seat_number, b.pnr, u.name AS user_name
             FROM booking_seats bs
             JOIN bookings b ON b.id = bs.booking_id
             JOIN users u ON u.id = b.user_id
             WHERE bs.train_id = ? AND bs.journey_date = ?
             ORDER BY bs.seat_number'
        );
        $stmt->execute([$selectedTrainId, $availabilityDate]);
        $seatRows = $stmt->fetchAll();
        $bookedSeatCount = count($seatRows);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-4">
    <h1 class="h3 mb-1">Reports</h1>
    <p class="text-muted mb-0">Generate date-wise, status-wise, and seat availability reports.</p>
</div>

<div class="surface p-4 mb-4">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label" for="date_from">From Date</label>
            <input type="date" class="form-control" id="date_from" name="date_from" value="<?= e($dateFrom) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="date_to">To Date</label>
            <input type="date" class="form-control" id="date_to" name="date_to" value="<?= e($dateTo) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="train_id">Availability Train</label>
            <select class="form-select" id="train_id" name="train_id">
                <option value="0">Select train</option>
                <?php foreach ($trains as $train): ?>
                    <option value="<?= e($train['id']) ?>" <?= (int) $train['id'] === $selectedTrainId ? 'selected' : '' ?>>
                        <?= e($train['name']) ?> (<?= e($train['train_no']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="availability_date">Seat Date</label>
            <input type="date" class="form-control" id="availability_date" name="availability_date" value="<?= e($availabilityDate) ?>">
        </div>
        <div class="col-md-1">
            <button type="submit" class="btn btn-primary w-100">Run</button>
        </div>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="surface p-4 h-100">
            <h2 class="section-title mb-3">Date-wise Report</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Bookings</th>
                        <th>Passengers</th>
                        <th>Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($dateWiseRows as $row): ?>
                        <tr>
                            <td><?= e($row['journey_date']) ?></td>
                            <td><span class="badge text-bg-<?= e(badge_class($row['status'])) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                            <td><?= e($row['booking_count']) ?></td>
                            <td><?= e($row['passenger_count']) ?></td>
                            <td><?= e(format_money($row['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$dateWiseRows): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No report data for this range.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="surface p-4 h-100">
            <h2 class="section-title mb-3">Status-wise Report</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Status</th>
                        <th>Bookings</th>
                        <th>Passengers</th>
                        <th>Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($statusRows as $row): ?>
                        <tr>
                            <td><span class="badge text-bg-<?= e(badge_class($row['status'])) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                            <td><?= e($row['booking_count']) ?></td>
                            <td><?= e($row['passenger_count']) ?></td>
                            <td><?= e(format_money($row['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$statusRows): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No status data for this range.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="surface p-4 mt-4">
    <h2 class="section-title mb-3">Seat Availability</h2>
    <?php if ($selectedTrain): ?>
        <?php $available = (int) $selectedTrain['total_seats'] - $bookedSeatCount; ?>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="border rounded p-3">
                    <div class="text-muted small">Train</div>
                    <strong><?= e($selectedTrain['name']) ?> (<?= e($selectedTrain['train_no']) ?>)</strong>
                </div>
            </div>
            <div class="col-md-2">
                <div class="border rounded p-3">
                    <div class="text-muted small">Total</div>
                    <strong><?= e($selectedTrain['total_seats']) ?></strong>
                </div>
            </div>
            <div class="col-md-2">
                <div class="border rounded p-3">
                    <div class="text-muted small">Booked</div>
                    <strong><?= e($bookedSeatCount) ?></strong>
                </div>
            </div>
            <div class="col-md-2">
                <div class="border rounded p-3">
                    <div class="text-muted small">Available</div>
                    <strong><?= e($available) ?></strong>
                </div>
            </div>
            <div class="col-md-2">
                <div class="border rounded p-3">
                    <div class="text-muted small">Date</div>
                    <strong><?= e($availabilityDate) ?></strong>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                <tr>
                    <th>Seat</th>
                    <th>PNR</th>
                    <th>User</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($seatRows as $row): ?>
                    <tr>
                        <td><?= e($row['seat_number']) ?></td>
                        <td><?= e($row['pnr']) ?></td>
                        <td><?= e($row['user_name']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$seatRows): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">No seats booked for this train and date.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="text-muted mb-0">Select a train above to view seat availability records.</p>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
