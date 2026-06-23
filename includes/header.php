<?php
$pageTitle = $pageTitle ?? APP_NAME;
$active = $active ?? '';
$isAdminArea = $isAdminArea ?? false;
$signedInUser = null;
$signedInAdmin = null;

try {
    $signedInUser = current_user();
    $signedInAdmin = current_admin();
} catch (Throwable $exception) {
    $signedInUser = null;
    $signedInAdmin = null;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="<?= $isAdminArea ? 'admin-shell' : 'user-shell' ?>">
<nav class="navbar navbar-expand-lg navbar-dark bg-rail sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(app_url('index.php')) ?>"><?= e(APP_NAME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($isAdminArea): ?>
                    <li class="nav-item"><a class="nav-link <?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= e(app_url('admin/index.php')) ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'trains' ? 'active' : '' ?>" href="<?= e(app_url('admin/trains.php')) ?>">Trains</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'bookings' ? 'active' : '' ?>" href="<?= e(app_url('admin/bookings.php')) ?>">Bookings</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'users' ? 'active' : '' ?>" href="<?= e(app_url('admin/users.php')) ?>">Users</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'reports' ? 'active' : '' ?>" href="<?= e(app_url('admin/reports.php')) ?>">Reports</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link <?= $active === 'search' ? 'active' : '' ?>" href="<?= e(app_url('index.php')) ?>">Search Trains</a></li>
                    <?php if ($signedInUser): ?>
                        <li class="nav-item"><a class="nav-link <?= $active === 'bookings' ? 'active' : '' ?>" href="<?= e(app_url('bookings.php')) ?>">My Bookings</a></li>
                        <li class="nav-item"><a class="nav-link <?= $active === 'profile' ? 'active' : '' ?>" href="<?= e(app_url('profile.php')) ?>">Profile</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(app_url('admin/login.php')) ?>">Admin</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isAdminArea && $signedInAdmin): ?>
                    <span class="navbar-text small">Admin: <?= e($signedInAdmin['name']) ?></span>
                    <a class="btn btn-sm btn-outline-light" href="<?= e(app_url('admin/logout.php')) ?>">Logout</a>
                <?php elseif ($signedInUser): ?>
                    <span class="navbar-text small">Hi, <?= e($signedInUser['name']) ?></span>
                    <a class="btn btn-sm btn-outline-light" href="<?= e(app_url('logout.php')) ?>">Logout</a>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-light" href="<?= e(app_url('login.php')) ?>">Login</a>
                    <a class="btn btn-sm btn-light" href="<?= e(app_url('register.php')) ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="py-4">
    <div class="container">
        <?php foreach (flashes() as $message): ?>
            <div class="alert alert-<?= e($message['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($message['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
