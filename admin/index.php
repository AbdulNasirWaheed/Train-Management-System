<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
$pageTitle = 'Admin Dashboard';
$active = 'dashboard';
$isAdminArea = true;

$stats = [
    'users' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'trains' => (int) db()->query('SELECT COUNT(*) FROM trains')->fetchColumn(),
    'confirmed' => (int) db()->query('SELECT COUNT(*) FROM bookings WHERE status = "confirmed"')->fetchColumn(),
    'cancelled' => (int) db()->query('SELECT COUNT(*) FROM bookings WHERE status = "cancelled"')->fetchColumn(),
    'revenue' => (float) db()->query('SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status = "confirmed"')->fetchColumn(),
    'today' => (int) db()->query('SELECT COUNT(*) FROM bookings WHERE DATE(booked_at) = CURDATE()')->fetchColumn(),
];

$recentBookings = db()->query(
    'SELECT b.pnr, b.journey_date, b.status, b.total_amount, t.name AS train_name, u.name AS user_name
     FROM bookings b
     JOIN trains t ON t.id = b.train_id
     JOIN users u ON u.id = b.user_id
     ORDER BY b.booked_at DESC
     LIMIT 8'
)->fetchAll();

$activities = db()->query('SELECT * FROM activities ORDER BY created_at DESC LIMIT 8')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
    <div>
        <h1 class="h3 mb-1">Dashboard</h1>
        <p class="text-muted mb-0">Monitor bookings, users, trains, and recent system activity.</p>
    </div>
    <a href="<?= e(app_url('admin/train_form.php')) ?>" class="btn btn-primary">Add Train</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="surface p-4 metric">
            <div class="text-muted">Users</div>
            <div class="value"><?= e($stats['users']) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="surface p-4 metric">
            <div class="text-muted">Trains</div>
            <div class="value"><?= e($stats['trains']) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="surface p-4 metric">
            <div class="text-muted">Confirmed Bookings</div>
            <div class="value"><?= e($stats['confirmed']) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="surface p-4 metric">
            <div class="text-muted">Revenue</div>
            <div class="value"><?= e(format_money($stats['revenue'])) ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="surface p-4">
            <h2 class="section-title mb-3">Recent Bookings</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>PNR</th>
                        <th>User</th>
                        <th>Train</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                        <tr>
                            <td><?= e($booking['pnr']) ?></td>
                            <td><?= e($booking['user_name']) ?></td>
                            <td><?= e($booking['train_name']) ?></td>
                            <td><?= e($booking['journey_date']) ?></td>
                            <td><span class="badge text-bg-<?= e(badge_class($booking['status'])) ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
                            <td><?= e(format_money($booking['total_amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentBookings): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No bookings yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="surface p-4">
            <h2 class="section-title mb-3">Activity</h2>
            <?php foreach ($activities as $activity): ?>
                <div class="border-bottom pb-2 mb-2">
                    <div class="fw-semibold"><?= e($activity['action']) ?></div>
                    <div class="small text-muted"><?= e($activity['details']) ?></div>
                    <div class="small text-muted"><?= e($activity['created_at']) ?></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$activities): ?>
                <p class="text-muted mb-0">No activity recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
