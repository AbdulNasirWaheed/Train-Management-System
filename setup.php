<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Setup';
$active = '';
$installed = false;
$installError = '';

try {
    db()->query('SELECT 1 FROM users LIMIT 1');
    $installed = true;
} catch (Throwable $exception) {
    $installed = false;
}

if (is_post()) {
    if (!verify_csrf()) {
        $installError = 'Your setup session expired. Please refresh and try again.';
    } else {
        $adminName = trim($_POST['admin_name'] ?? 'System Admin');
        $adminEmail = strtolower(trim($_POST['admin_email'] ?? 'admin@railbook.local'));
        $adminPassword = $_POST['admin_password'] ?? 'admin123';

        if ($adminName === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPassword) < 6) {
            $installError = 'Enter a valid admin name, email, and a password of at least 6 characters.';
        } else {
            try {
                $server = db(false);
                $schema = file_get_contents(__DIR__ . '/database/schema.sql');

                foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
                    $server->exec($statement);
                }

                $pdo = db();

                $stmt = $pdo->query('SELECT COUNT(*) FROM admins');
                if ((int) $stmt->fetchColumn() === 0) {
                    $stmt = $pdo->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)');
                    $stmt->execute([$adminName, $adminEmail, password_hash($adminPassword, PASSWORD_DEFAULT)]);
                }

                $stmt = $pdo->query('SELECT COUNT(*) FROM trains');
                if ((int) $stmt->fetchColumn() === 0) {
                    $sampleTrains = [
                        ['1001', 'Green Line Express', 'Karachi', 'Lahore', '08:00:00', '22:30:00', 4500, 80, '2x2'],
                        ['1002', 'Karakoram Express', 'Lahore', 'Karachi', '07:30:00', '21:50:00', 4300, 72, '2x2'],
                        ['1003', 'Tezgam Express', 'Rawalpindi', 'Karachi', '06:15:00', '23:40:00', 5200, 88, '3x2'],
                        ['1004', 'Business Express', 'Lahore', 'Rawalpindi', '09:45:00', '14:30:00', 2200, 64, '2x2'],
                        ['1005', 'Shalimar Express', 'Karachi', 'Multan', '10:20:00', '20:10:00', 3600, 76, '2x2'],
                    ];

                    $stmt = $pdo->prepare(
                        'INSERT INTO trains (train_no, name, source_station, destination_station, departure_time, arrival_time, fare, total_seats, seat_layout)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );

                    foreach ($sampleTrains as $train) {
                        $stmt->execute($train);
                    }
                }

                log_activity('system', null, 'Application setup completed', 'Database and seed data are ready.');
                set_flash('success', 'Setup completed. You can now sign in as admin.');
                redirect('admin/login.php');
            } catch (Throwable $exception) {
                $installError = $exception->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="brand-panel mb-4">
            <h1 class="h3 mb-2">Online Train Booking System Setup</h1>
            <p class="mb-0">Create the MySQL database, starter admin account, and sample train schedule for local development.</p>
        </div>

        <?php if ($installError): ?>
            <div class="alert alert-danger"><?= e($installError) ?></div>
        <?php endif; ?>

        <div class="surface p-4">
            <?php if ($installed): ?>
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
                    <div>
                        <h2 class="h5 mb-1">Database connection is ready</h2>
                        <p class="text-muted mb-0">Run setup again only if you need to create the first admin or seed data.</p>
                    </div>
                    <a href="<?= e(app_url('index.php')) ?>" class="btn btn-primary">Open Application</a>
                </div>
                <hr>
            <?php endif; ?>

            <form method="post" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-6">
                    <label class="form-label" for="admin_name">Admin Name</label>
                    <input type="text" class="form-control" id="admin_name" name="admin_name" value="System Admin" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="admin_email">Admin Email</label>
                    <input type="email" class="form-control" id="admin_email" name="admin_email" value="admin@railbook.local" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="admin_password">Admin Password</label>
                    <input type="password" class="form-control" id="admin_password" name="admin_password" value="admin123" minlength="6" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">Run Setup</button>
                    <a class="btn btn-outline-secondary" href="<?= e(app_url('database/schema.sql')) ?>">View Schema</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
