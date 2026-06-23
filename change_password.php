<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user();
$pageTitle = 'Change Password';
$active = 'profile';
$errors = [];

if (is_post()) {
    require_csrf();

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($currentPassword, $hash)) {
        $errors[] = 'Current password is incorrect.';
    }
    if (strlen($newPassword) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }
    if ($newPassword !== $confirmPassword) {
        $errors[] = 'New password confirmation does not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);
        log_activity('user', (int) $user['id'], 'Password changed', $user['email']);
        set_flash('success', 'Password changed successfully.');
        redirect('profile.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-card surface p-4">
    <h1 class="h4 mb-3">Change Password</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-12">
            <label class="form-label" for="current_password">Current Password</label>
            <input type="password" class="form-control" id="current_password" name="current_password" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="new_password">New Password</label>
            <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="confirm_password">Confirm New Password</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Update Password</button>
            <a class="btn btn-outline-secondary" href="<?= e(app_url('profile.php')) ?>">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
