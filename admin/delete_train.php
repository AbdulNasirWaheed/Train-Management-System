<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if (!is_post()) {
    redirect('admin/trains.php');
}

require_csrf();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    set_flash('danger', 'Invalid train selected.');
    redirect('admin/trains.php');
}

$stmt = db()->prepare('SELECT * FROM trains WHERE id = ?');
$stmt->execute([$id]);
$train = $stmt->fetch();

if (!$train) {
    set_flash('danger', 'Train was not found.');
    redirect('admin/trains.php');
}

$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE train_id = ?');
$stmt->execute([$id]);
$bookingCount = (int) $stmt->fetchColumn();

if ($bookingCount > 0) {
    $stmt = db()->prepare('UPDATE trains SET status = "inactive" WHERE id = ?');
    $stmt->execute([$id]);
    log_activity('admin', (int) $admin['id'], 'Train deactivated', $train['train_no']);
    set_flash('warning', 'This train has booking history, so it was marked inactive instead of deleted.');
} else {
    $stmt = db()->prepare('DELETE FROM trains WHERE id = ?');
    $stmt->execute([$id]);
    log_activity('admin', (int) $admin['id'], 'Train deleted', $train['train_no']);
    set_flash('success', 'Train deleted.');
}

redirect('admin/trains.php');
