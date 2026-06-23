<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user();

if (!is_post()) {
    redirect('index.php');
}

require_csrf();

$trainId = (int) ($_POST['train_id'] ?? 0);
$journeyDate = trim($_POST['journey_date'] ?? '');
$rawSeats = $_POST['seats'] ?? [];
$passengers = $_POST['passengers'] ?? [];
$redirectPath = 'train.php?id=' . $trainId . '&date=' . urlencode($journeyDate);

if (!is_array($rawSeats)) {
    $rawSeats = [];
}

$seats = array_values(array_unique(array_map('intval', $rawSeats)));
sort($seats);

try {
    if ($trainId <= 0 || $journeyDate === '' || strtotime($journeyDate) < strtotime(date('Y-m-d'))) {
        throw new RuntimeException('Invalid train or journey date.');
    }

    if (!$seats) {
        throw new RuntimeException('Select at least one seat.');
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM trains WHERE id = ? AND status = "active"');
    $stmt->execute([$trainId]);
    $train = $stmt->fetch();

    if (!$train) {
        throw new RuntimeException('Train is not available.');
    }

    foreach ($seats as $seat) {
        if ($seat < 1 || $seat > (int) $train['total_seats']) {
            throw new RuntimeException('One or more selected seats are invalid.');
        }

        $passenger = $passengers[$seat] ?? [];
        $name = trim($passenger['name'] ?? '');
        $age = (int) ($passenger['age'] ?? 0);
        $gender = $passenger['gender'] ?? '';

        if ($name === '' || $age < 1 || $age > 120 || !in_array($gender, ['Male', 'Female', 'Other'], true)) {
            throw new RuntimeException('Enter valid passenger details for every selected seat.');
        }
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM trains WHERE id = ? AND status = "active" FOR UPDATE');
    $stmt->execute([$trainId]);
    $train = $stmt->fetch();

    if (!$train) {
        throw new RuntimeException('Train is not available.');
    }

    $placeholders = implode(',', array_fill(0, count($seats), '?'));
    $stmt = $pdo->prepare(
        'SELECT seat_number FROM booking_seats
         WHERE train_id = ? AND journey_date = ? AND seat_number IN (' . $placeholders . ')
         FOR UPDATE'
    );
    $stmt->execute(array_merge([$trainId, $journeyDate], $seats));
    $alreadyBooked = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if ($alreadyBooked) {
        throw new RuntimeException('Seat(s) already booked: ' . implode(', ', $alreadyBooked));
    }

    $pnr = generate_pnr();
    $totalAmount = (float) $train['fare'] * count($seats);

    $stmt = $pdo->prepare(
        'INSERT INTO bookings (pnr, user_id, train_id, journey_date, passenger_count, total_amount)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$pnr, $user['id'], $trainId, $journeyDate, count($seats), $totalAmount]);
    $bookingId = (int) $pdo->lastInsertId();

    $passengerStmt = $pdo->prepare(
        'INSERT INTO booking_passengers (booking_id, passenger_name, age, gender, seat_number)
         VALUES (?, ?, ?, ?, ?)'
    );
    $seatStmt = $pdo->prepare(
        'INSERT INTO booking_seats (booking_id, train_id, journey_date, seat_number)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($seats as $seat) {
        $passenger = $passengers[$seat];
        $passengerStmt->execute([
            $bookingId,
            trim($passenger['name']),
            (int) $passenger['age'],
            $passenger['gender'],
            $seat,
        ]);
        $seatStmt->execute([$bookingId, $trainId, $journeyDate, $seat]);
    }

    $pdo->commit();
    log_activity('user', (int) $user['id'], 'Ticket booked', 'PNR ' . $pnr);
    set_flash('success', 'Booking confirmed. Your PNR is ' . $pnr . '.');
    redirect('ticket.php?pnr=' . urlencode($pnr));
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', $exception->getMessage());
    redirect($redirectPath);
}
