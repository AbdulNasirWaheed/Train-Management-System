<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Search Trains';
$active = 'search';
$stationList = stations();
$today = date('Y-m-d');

require_once __DIR__ . '/includes/header.php';
?>
<div class="brand-panel mb-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-7">
            <h1 class="display-6 fw-bold mb-3">Book train tickets online</h1>
            <p class="lead mb-0">Search routes, choose seats, add passenger details, and get a confirmed PNR instantly.</p>
        </div>
        <div class="col-lg-5">
            <div class="surface p-4 text-dark">
                <form action="<?= e(app_url('search.php')) ?>" method="get" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="source">From</label>
                        <input list="stations" type="text" class="form-control" id="source" name="source" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="destination">To</label>
                        <input list="stations" type="text" class="form-control" id="destination" name="destination" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="journey_date">Journey Date</label>
                        <input type="date" class="form-control" id="journey_date" name="journey_date" min="<?= e($today) ?>" value="<?= e($today) ?>" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success w-100">Search Trains</button>
                    </div>
                </form>
                <datalist id="stations">
                    <?php foreach ($stationList as $station): ?>
                        <option value="<?= e($station) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="surface p-4 h-100">
            <h2 class="section-title">Live Seat Availability</h2>
            <p class="text-muted mb-0">Seats are released automatically when a confirmed ticket is cancelled.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="surface p-4 h-100">
            <h2 class="section-title">Secure Accounts</h2>
            <p class="text-muted mb-0">Passwords are stored with PHP password hashing and every booking action uses a session token.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="surface p-4 h-100">
            <h2 class="section-title">Admin Control</h2>
            <p class="text-muted mb-0">Admins can manage trains, seat capacity, bookings, users, and date-wise reports.</p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
