<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Register';
$errors = [];

if (current_user()) {
    redirect('index.php');
}

if (is_post()) {
    require_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mobile = trim($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }
    if ($mobile === '') {
        $errors[] = 'Mobile number is required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $stmt->execute([$email]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'An account already exists with this email.';
            } else {
                $stmt = db()->prepare('INSERT INTO users (name, email, mobile, password_hash) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, $mobile, password_hash($password, PASSWORD_DEFAULT)]);
                log_activity('user', (int) db()->lastInsertId(), 'User registered', $email);
                set_flash('success', 'Registration complete. Please sign in.');
                redirect('login.php');
            }
        } catch (Throwable $exception) {
            $errors[] = 'Database is not ready. Run setup.php first.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-card surface p-4">
    <h1 class="h4 mb-3">Create Account</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-12">
            <label class="form-label" for="name">Full Name</label>
            <input type="text" class="form-control" id="name" name="name" value="<?= e($_POST['name'] ?? '') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="mobile">Mobile</label>
            <input type="text" class="form-control" id="mobile" name="mobile" value="<?= e($_POST['mobile'] ?? '') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" minlength="6" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="confirm_password">Confirm Password</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary w-100">Register</button>
        </div>
        <div class="col-12 text-center small">
            Already registered? <a href="<?= e(app_url('login.php')) ?>">Login</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
