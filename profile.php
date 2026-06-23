<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user();
$pageTitle = 'Profile';
$active = 'profile';
$errors = [];

if (is_post()) {
    require_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mobile = trim($_POST['mobile'] ?? '');

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }
    if ($mobile === '') {
        $errors[] = 'Mobile number is required.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $user['id']]);

        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Another user already has this email.';
        } else {
            $stmt = db()->prepare('UPDATE users SET name = ?, email = ?, mobile = ? WHERE id = ?');
            $stmt->execute([$name, $email, $mobile, $user['id']]);
            log_activity('user', (int) $user['id'], 'Profile updated', $email);
            set_flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    }
}

$user = current_user();
require_once __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="surface p-4">
            <h1 class="h4 mb-3">Profile Information</h1>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endforeach; ?>
            <form method="post" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-6">
                    <label class="form-label" for="name">Name</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= e($_POST['name'] ?? $user['name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($_POST['email'] ?? $user['email']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="mobile">Mobile</label>
                    <input type="text" class="form-control" id="mobile" name="mobile" value="<?= e($_POST['mobile'] ?? $user['mobile']) ?>" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Save Profile</button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="surface p-4">
            <h2 class="h5 mb-2">Password</h2>
            <p class="text-muted">Change your password regularly to keep your account secure.</p>
            <a href="<?= e(app_url('change_password.php')) ?>" class="btn btn-outline-primary">Change Password</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
