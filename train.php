<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user();
$pageTitle = 'Select Seats';
$active = 'search';
$trainId = (int) ($_GET['id'] ?? 0);
$journeyDate = trim($_GET['date'] ?? '');
$errors = [];
$train = null;
$bookedSeats = [];

if ($trainId <= 0 || $journeyDate === '') {
    $errors[] = 'Choose a train and journey date first.';
} elseif (strtotime($journeyDate) < strtotime(date('Y-m-d'))) {
    $errors[] = 'Journey date cannot be in the past.';
} else {
    $stmt = db()->prepare('SELECT * FROM trains WHERE id = ? AND status = "active"');
    $stmt->execute([$trainId]);
    $train = $stmt->fetch();

    if (!$train) {
        $errors[] = 'Train was not found or is inactive.';
    } else {
        $bookedSeats = booked_seats($trainId, $journeyDate);
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<?php if ($errors): ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
    <a class="btn btn-outline-secondary" href="<?= e(app_url('index.php')) ?>">Back to Search</a>
<?php else: ?>
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-4">
        <div>
            <h1 class="h3 mb-1"><?= e($train['name']) ?></h1>
            <p class="text-muted mb-0">
                <?= e($train['source_station']) ?> to <?= e($train['destination_station']) ?> |
                <?= e($journeyDate) ?> |
                <?= e(format_time($train['departure_time'])) ?> departure
            </p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= e(app_url('search.php?source=' . urlencode($train['source_station']) . '&destination=' . urlencode($train['destination_station']) . '&journey_date=' . urlencode($journeyDate))) ?>">Back to Results</a>
    </div>

    <form action="<?= e(app_url('book.php')) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="train_id" value="<?= e($train['id']) ?>">
        <input type="hidden" name="journey_date" value="<?= e($journeyDate) ?>">

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="surface p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="section-title mb-1">Choose Seats</h2>
                            <div class="small text-muted">
                                <span class="status-dot available"></span>Available
                                <span class="status-dot booked ms-3"></span>Booked
                            </div>
                        </div>
                        <div class="small text-muted">Fare per seat: <strong><?= e(format_money($train['fare'])) ?></strong></div>
                    </div>

                    <div class="seat-map" data-seat-map data-fare="<?= e($train['fare']) ?>">
                        <?php for ($seat = 1; $seat <= (int) $train['total_seats']; $seat++): ?>
                            <?php $isBooked = in_array($seat, $bookedSeats, true); ?>
                            <div class="seat-tile">
                                <input type="checkbox" id="seat_<?= e($seat) ?>" name="seats[]" value="<?= e($seat) ?>" <?= $isBooked ? 'disabled' : '' ?>>
                                <label class="seat-label" for="seat_<?= e($seat) ?>"><?= e($seat) ?></label>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="surface p-4 mb-4">
                    <h2 class="section-title">Booking Summary</h2>
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span>Selected Seats</span>
                        <strong data-selected-count>0</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span>Total Amount</span>
                        <strong data-total-amount>Rs 0.00</strong>
                    </div>
                </div>
                <div data-passenger-container></div>
                <button type="submit" class="btn btn-success w-100">Confirm Booking</button>
            </div>
        </div>
    </form>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
