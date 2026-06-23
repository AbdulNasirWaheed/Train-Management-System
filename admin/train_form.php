<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
$pageTitle = 'Train Form';
$active = 'trains';
$isAdminArea = true;
$id = (int) ($_GET['id'] ?? 0);
$errors = [];
$train = [
    'train_no' => '',
    'name' => '',
    'source_station' => '',
    'destination_station' => '',
    'departure_time' => '',
    'arrival_time' => '',
    'fare' => '',
    'total_seats' => 60,
    'seat_layout' => '2x2',
    'status' => 'active',
];

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM trains WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();

    if (!$existing) {
        set_flash('danger', 'Train was not found.');
        redirect('admin/trains.php');
    }

    $train = $existing;
}

if (is_post()) {
    require_csrf();

    $train = [
        'train_no' => strtoupper(trim($_POST['train_no'] ?? '')),
        'name' => trim($_POST['name'] ?? ''),
        'source_station' => trim($_POST['source_station'] ?? ''),
        'destination_station' => trim($_POST['destination_station'] ?? ''),
        'departure_time' => trim($_POST['departure_time'] ?? ''),
        'arrival_time' => trim($_POST['arrival_time'] ?? ''),
        'fare' => (float) ($_POST['fare'] ?? 0),
        'total_seats' => (int) ($_POST['total_seats'] ?? 0),
        'seat_layout' => trim($_POST['seat_layout'] ?? '2x2'),
        'status' => in_array($_POST['status'] ?? 'active', ['active', 'inactive'], true) ? $_POST['status'] : 'active',
    ];

    if ($train['train_no'] === '') {
        $errors[] = 'Train number is required.';
    }
    if ($train['name'] === '') {
        $errors[] = 'Train name is required.';
    }
    if ($train['source_station'] === '' || $train['destination_station'] === '') {
        $errors[] = 'Source and destination are required.';
    }
    if (strcasecmp($train['source_station'], $train['destination_station']) === 0) {
        $errors[] = 'Source and destination cannot be the same.';
    }
    if ($train['departure_time'] === '' || $train['arrival_time'] === '') {
        $errors[] = 'Departure and arrival time are required.';
    }
    if ($train['fare'] <= 0) {
        $errors[] = 'Fare must be greater than zero.';
    }
    if ($train['total_seats'] < 1 || $train['total_seats'] > 500) {
        $errors[] = 'Total seats must be between 1 and 500.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM trains WHERE train_no = ? AND id <> ?');
        $stmt->execute([$train['train_no'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Train number is already in use.';
        }
    }

    if (!$errors && $id > 0) {
        $stmt = db()->prepare('SELECT COALESCE(MAX(seat_number), 0) FROM booking_seats WHERE train_id = ?');
        $stmt->execute([$id]);
        $highestBookedSeat = (int) $stmt->fetchColumn();

        if ($train['total_seats'] < $highestBookedSeat) {
            $errors[] = 'Seat capacity cannot be lower than currently booked seat number ' . $highestBookedSeat . '.';
        }
    }

    if (!$errors) {
        if ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE trains
                 SET train_no = ?, name = ?, source_station = ?, destination_station = ?, departure_time = ?,
                     arrival_time = ?, fare = ?, total_seats = ?, seat_layout = ?, status = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $train['train_no'],
                $train['name'],
                $train['source_station'],
                $train['destination_station'],
                $train['departure_time'],
                $train['arrival_time'],
                $train['fare'],
                $train['total_seats'],
                $train['seat_layout'],
                $train['status'],
                $id,
            ]);
            log_activity('admin', (int) $admin['id'], 'Train updated', $train['train_no']);
            set_flash('success', 'Train updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO trains (train_no, name, source_station, destination_station, departure_time, arrival_time, fare, total_seats, seat_layout, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $train['train_no'],
                $train['name'],
                $train['source_station'],
                $train['destination_station'],
                $train['departure_time'],
                $train['arrival_time'],
                $train['fare'],
                $train['total_seats'],
                $train['seat_layout'],
                $train['status'],
            ]);
            log_activity('admin', (int) $admin['id'], 'Train added', $train['train_no']);
            set_flash('success', 'Train added.');
        }

        redirect('admin/trains.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
    <div>
        <h1 class="h3 mb-1"><?= $id > 0 ? 'Edit Train' : 'Add Train' ?></h1>
        <p class="text-muted mb-0">Manage route, schedule, fare, seat count, and status.</p>
    </div>
    <a href="<?= e(app_url('admin/trains.php')) ?>" class="btn btn-outline-secondary">Back to Trains</a>
</div>

<div class="surface p-4">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-md-3">
            <label class="form-label" for="train_no">Train No.</label>
            <input type="text" class="form-control" id="train_no" name="train_no" value="<?= e($train['train_no']) ?>" required>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="name">Train Name</label>
            <input type="text" class="form-control" id="name" name="name" value="<?= e($train['name']) ?>" required>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="seat_layout">Seat Layout</label>
            <input type="text" class="form-control" id="seat_layout" name="seat_layout" value="<?= e($train['seat_layout']) ?>" required>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="active" <?= $train['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $train['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="source_station">Source Station</label>
            <input type="text" class="form-control" id="source_station" name="source_station" value="<?= e($train['source_station']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="destination_station">Destination Station</label>
            <input type="text" class="form-control" id="destination_station" name="destination_station" value="<?= e($train['destination_station']) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="departure_time">Departure Time</label>
            <input type="time" class="form-control" id="departure_time" name="departure_time" value="<?= e(substr($train['departure_time'], 0, 5)) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="arrival_time">Arrival Time</label>
            <input type="time" class="form-control" id="arrival_time" name="arrival_time" value="<?= e(substr($train['arrival_time'], 0, 5)) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="fare">Fare</label>
            <input type="number" step="0.01" min="1" class="form-control" id="fare" name="fare" value="<?= e($train['fare']) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="total_seats">Total Seats</label>
            <input type="number" min="1" max="500" class="form-control" id="total_seats" name="total_seats" value="<?= e($train['total_seats']) ?>" required>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary"><?= $id > 0 ? 'Save Changes' : 'Add Train' ?></button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
