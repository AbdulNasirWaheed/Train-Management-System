<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if (!is_post()) {
    redirect('admin/bookings.php');
}

require_csrf();

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$reason = trim($_POST['reason'] ?? 'Cancelled by admin');

try {
    cancel_booking($bookingId, 'admin', (int) $admin['id'], $reason);
    set_flash('success', 'Booking cancelled and seats released.');
} catch (Throwable $exception) {
    set_flash('danger', $exception->getMessage());
}

redirect('admin/bookings.php');
