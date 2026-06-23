<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
$pageTitle = 'Manage Trains';
$active = 'trains';
$isAdminArea = true;

$trains = db()->query(
    'SELECT t.*,
            (SELECT COUNT(*) FROM booking_seats bs WHERE bs.train_id = t.id) AS booked_seats
     FROM trains t
     ORDER BY t.created_at DESC'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
    <div>
        <h1 class="h3 mb-1">Trains</h1>
        <p class="text-muted mb-0">Add, update, deactivate, or delete train records and seat configuration.</p>
    </div>
    <a href="<?= e(app_url('admin/train_form.php')) ?>" class="btn btn-primary">Add Train</a>
</div>

<div class="surface p-4">
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Train</th>
                <th>Route</th>
                <th>Schedule</th>
                <th>Fare</th>
                <th>Seats</th>
                <th>Status</th>
                <th class="text-end">Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($trains as $train): ?>
                <tr>
                    <td>
                        <strong><?= e($train['name']) ?></strong>
                        <div class="small text-muted"><?= e($train['train_no']) ?></div>
                    </td>
                    <td><?= e($train['source_station']) ?> to <?= e($train['destination_station']) ?></td>
                    <td><?= e(format_time($train['departure_time'])) ?> - <?= e(format_time($train['arrival_time'])) ?></td>
                    <td><?= e(format_money($train['fare'])) ?></td>
                    <td>
                        <?= e($train['total_seats']) ?> total
                        <div class="small text-muted"><?= e($train['booked_seats']) ?> currently booked</div>
                    </td>
                    <td><span class="badge text-bg-<?= $train['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($train['status'])) ?></span></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('admin/train_form.php?id=' . $train['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(app_url('admin/delete_train.php')) ?>" class="d-inline" onsubmit="return confirm('Delete this train? Trains with bookings will be marked inactive instead.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($train['id']) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$trains): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No trains added yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
