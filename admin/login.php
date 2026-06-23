<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Admin Login';
$errors = [];

if (current_admin()) {
    redirect('admin/index.php');
}

if (is_post()) {
    require_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    try {
        $stmt = db()->prepare('SELECT * FROM admins WHERE email = ?');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            log_activity('admin', (int) $admin['id'], 'Admin logged in', $email);
            redirect('admin/index.php');
        }

        $errors[] = 'Invalid admin email or password.';
    } catch (Throwable $exception) {
        $errors[] = 'Database is not ready. Run setup.php first.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-card surface p-4">
    <h1 class="h4 mb-3">Admin Login</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-12">
            <label class="form-label" for="email">Admin Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($_POST['email'] ?? 'admin@railbook.local') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary w-100">Login</button>
        </div>
        <div class="col-12 text-center small">
            First run? <a href="<?= e(app_url('setup.php')) ?>">Open setup</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
