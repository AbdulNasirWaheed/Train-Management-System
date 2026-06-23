<?php

function db(bool $withDatabase = true): PDO
{
    static $pdo = null;
    static $serverPdo = null;

    $dsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
    if ($withDatabase) {
        $dsn .= ';dbname=' . DB_NAME;
    }

    if ($withDatabase && $pdo instanceof PDO) {
        return $pdo;
    }

    if (!$withDatabase && $serverPdo instanceof PDO) {
        return $serverPdo;
    }

    $connection = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    if ($withDatabase) {
        $pdo = $connection;
    } else {
        $serverPdo = $connection;
    }

    return $connection;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function app_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }

    if (substr($dir, -6) === '/admin') {
        $dir = rtrim(str_replace('\\', '/', dirname($dir)), '/');
    }

    return $dir;
}

function app_url(string $path = ''): string
{
    $base = app_base_path();
    $url = ($base === '' ? '/' : $base . '/') . ltrim($path, '/');

    return str_replace(' ', '%20', $url);
}

function redirect(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        set_flash('danger', 'Your session expired. Please try again.');
        redirect('index.php');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    return $messages;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email, mobile, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email, created_at FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    return $admin ?: null;
}

function require_user(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }

    return $user;
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        set_flash('warning', 'Please sign in as an administrator.');
        redirect('admin/login.php');
    }

    return $admin;
}

function generate_pnr(): string
{
    do {
        $pnr = strtoupper(bin2hex(random_bytes(5)));
        $stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE pnr = ?');
        $stmt->execute([$pnr]);
    } while ((int) $stmt->fetchColumn() > 0);

    return $pnr;
}

function booked_seats(int $trainId, string $journeyDate): array
{
    $stmt = db()->prepare('SELECT seat_number FROM booking_seats WHERE train_id = ? AND journey_date = ? ORDER BY seat_number');
    $stmt->execute([$trainId, $journeyDate]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function available_seat_count(int $trainId, string $journeyDate, int $totalSeats): int
{
    return max(0, $totalSeats - count(booked_seats($trainId, $journeyDate)));
}

function stations(): array
{
    try {
        $stmt = db()->query(
            'SELECT source_station AS station FROM trains
             UNION
             SELECT destination_station AS station FROM trains
             ORDER BY station'
        );

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $exception) {
        return [];
    }
}

function get_booking(int $bookingId): ?array
{
    $stmt = db()->prepare(
        'SELECT b.*, t.train_no, t.name AS train_name, t.source_station, t.destination_station,
                t.departure_time, t.arrival_time, u.name AS user_name, u.email AS user_email, u.mobile AS user_mobile
         FROM bookings b
         JOIN trains t ON t.id = b.train_id
         JOIN users u ON u.id = b.user_id
         WHERE b.id = ?'
    );
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    return $booking ?: null;
}

function get_booking_by_pnr(string $pnr): ?array
{
    $stmt = db()->prepare(
        'SELECT b.*, t.train_no, t.name AS train_name, t.source_station, t.destination_station,
                t.departure_time, t.arrival_time, u.name AS user_name, u.email AS user_email, u.mobile AS user_mobile
         FROM bookings b
         JOIN trains t ON t.id = b.train_id
         JOIN users u ON u.id = b.user_id
         WHERE b.pnr = ?'
    );
    $stmt->execute([$pnr]);
    $booking = $stmt->fetch();

    return $booking ?: null;
}

function booking_passengers(int $bookingId): array
{
    $stmt = db()->prepare('SELECT * FROM booking_passengers WHERE booking_id = ? ORDER BY seat_number');
    $stmt->execute([$bookingId]);

    return $stmt->fetchAll();
}

function cancel_booking(int $bookingId, string $actorType, int $actorId, string $reason = ''): void
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if (!$booking || $booking['status'] !== 'confirmed') {
            throw new RuntimeException('This booking cannot be cancelled.');
        }

        $stmt = $pdo->prepare(
            'UPDATE bookings
             SET status = "cancelled", cancelled_at = NOW(), cancelled_by_type = ?, cancelled_by_id = ?, cancellation_reason = ?
             WHERE id = ?'
        );
        $stmt->execute([$actorType, $actorId, $reason, $bookingId]);

        // Active seat rows are removed so those seats immediately become bookable again.
        $stmt = $pdo->prepare('DELETE FROM booking_seats WHERE booking_id = ?');
        $stmt->execute([$bookingId]);

        log_activity($actorType, $actorId, 'Booking cancelled', 'PNR ' . $booking['pnr']);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function log_activity(string $actorType, ?int $actorId, string $action, string $details = ''): void
{
    try {
        $stmt = db()->prepare('INSERT INTO activities (actor_type, actor_id, action, details) VALUES (?, ?, ?, ?)');
        $stmt->execute([$actorType, $actorId, $action, $details]);
    } catch (Throwable $exception) {
        // Activity logging must never break the user's main action.
    }
}

function format_money($amount): string
{
    return 'Rs ' . number_format((float) $amount, 2);
}

function format_time(?string $time): string
{
    return $time ? date('h:i A', strtotime($time)) : '-';
}

function badge_class(string $status): string
{
    return $status === 'confirmed' ? 'success' : 'secondary';
}
