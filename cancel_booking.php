<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user();

if (!is_post()) {
    redirect('bookings.php');
}

require_csrf();

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$booking = $bookingId > 0 ? get_booking($bookingId) : null;

if (!$booking || (int) $booking['user_id'] !== (int) $user['id']) {
    set_flash('danger', 'Booking was not found.');
    redirect('bookings.php');
}

try {
    cancel_booking($bookingId, 'user', (int) $user['id'], 'Cancelled by user');
    set_flash('success', 'Booking cancelled and seats released.');
} catch (Throwable $exception) {
    set_flash('danger', $exception->getMessage());
}

redirect('bookings.php');
