<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Train Search Results';
$active = 'search';
$source = trim($_GET['source'] ?? '');
$destination = trim($_GET['destination'] ?? '');
$journeyDate = trim($_GET['journey_date'] ?? '');
$errors = [];
$trains = [];

if ($source === '' || $destination === '' || $journeyDate === '') {
    $errors[] = 'Enter source, destination, and journey date.';
} elseif (strtotime($journeyDate) < strtotime(date('Y-m-d'))) {
    $errors[] = 'Journey date cannot be in the past.';
} else {
    try {
        $stmt = db()->prepare(
            'SELECT * FROM trains
             WHERE status = "active"
               AND source_station LIKE ?
               AND destination_station LIKE ?
             ORDER BY departure_time'
        );
        $stmt->execute(['%' . $source . '%', '%' . $destination . '%']);
        $trains = $stmt->fetchAll();
    } catch (Throwable $exception) {
        $errors[] = 'Database is not ready yet. Run setup.php first.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
    <div>
        <h1 class="h3 mb-1">Available Trains</h1>
        <p class="text-muted mb-0"><?= e($source) ?> to <?= e($destination) ?> on <?= e($journeyDate) ?></p>
    </div>
    <a href="<?= e(app_url('index.php')) ?>" class="btn btn-outline-secondary">New Search</a>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<?php if (!$errors && !$trains): ?>
    <div class="surface p-4 text-center">
        <h2 class="h5">No trains found</h2>
        <p class="text-muted mb-0">Try another route or ask an admin to add trains for this route.</p>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($trains as $train): ?>
        <?php $availableSeats = available_seat_count((int) $train['id'], $journeyDate, (int) $train['total_seats']); ?>
        <div class="col-lg-6">
            <div class="surface p-4 h-100">
                <div class="d-flex justify-content-between gap-3">
                    <div>
                        <h2 class="h5 mb-1"><?= e($train['name']) ?></h2>
                        <div class="text-muted small">Train No. <?= e($train['train_no']) ?> | Layout <?= e($train['seat_layout']) ?></div>
                    </div>
                    <span class="badge text-bg-<?= $availableSeats > 0 ? 'success' : 'secondary' ?> align-self-start">
                        <?= e($availableSeats) ?> seats
                    </span>
                </div>
                <hr>
                <div class="row g-3 small">
                    <div class="col-6">
                        <div class="text-muted">Departure</div>
                        <strong><?= e(format_time($train['departure_time'])) ?></strong>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Arrival</div>
                        <strong><?= e(format_time($train['arrival_time'])) ?></strong>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Fare</div>
                        <strong><?= e(format_money($train['fare'])) ?></strong>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Capacity</div>
                        <strong><?= e($train['total_seats']) ?> seats</strong>
                    </div>
                </div>
                <div class="mt-4">
                    <?php if ($availableSeats > 0): ?>
                        <a class="btn btn-primary" href="<?= e(app_url('train.php?id=' . $train['id'] . '&date=' . urlencode($journeyDate))) ?>">Select Seats</a>
                    <?php else: ?>
                        <button class="btn btn-secondary" disabled>Sold Out</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
