<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Login';
$errors = [];

if (current_user()) {
    redirect('index.php');
}

if (is_post()) {
    require_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    try {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            log_activity('user', (int) $user['id'], 'User logged in', $email);
            redirect('index.php');
        }

        $errors[] = 'Invalid email or password.';
    } catch (Throwable $exception) {
        $errors[] = 'Database is not ready. Run setup.php first.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-card surface p-4">
    <h1 class="h4 mb-3">User Login</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-12">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary w-100">Login</button>
        </div>
        <div class="col-12 text-center small">
            New user? <a href="<?= e(app_url('register.php')) ?>">Create an account</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
