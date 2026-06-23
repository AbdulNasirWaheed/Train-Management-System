<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
$pageTitle = 'Users';
$active = 'users';
$isAdminArea = true;

$users = db()->query(
    'SELECT u.*,
            COUNT(b.id) AS total_bookings,
            SUM(CASE WHEN b.status = "confirmed" THEN 1 ELSE 0 END) AS confirmed_bookings,
            COALESCE(SUM(CASE WHEN b.status = "confirmed" THEN b.total_amount ELSE 0 END), 0) AS total_spent
     FROM users u
     LEFT JOIN bookings b ON b.user_id = u.id
     GROUP BY u.id
     ORDER BY u.created_at DESC'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-4">
    <h1 class="h3 mb-1">Users</h1>
    <p class="text-muted mb-0">View registered users and booking activity.</p>
</div>

<div class="surface p-4">
    <div class="table-responsive">
        <table class="table">
            <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>Joined</th>
                <th>Bookings</th>
                <th>Confirmed</th>
                <th>Total Spent</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= e($user['name']) ?></td>
                    <td><?= e($user['email']) ?></td>
                    <td><?= e($user['mobile']) ?></td>
                    <td><?= e($user['created_at']) ?></td>
                    <td><?= e($user['total_bookings']) ?></td>
                    <td><?= e($user['confirmed_bookings']) ?></td>
                    <td><?= e(format_money($user['total_spent'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No users registered yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
