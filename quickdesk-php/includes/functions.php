<?php
declare(strict_types=1);

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $path): string {
    if (preg_match('#^https?://#', $path)) return $path;
    return BASE_PATH . '/' . ltrim($path, '/');
}
function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page, and try again.');
    }
}
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function require_login(): array {
    $user = current_user();
    if (!$user) {
        // Remember where the user was headed so login can return them there.
        $target = $_SERVER['REQUEST_URI'] ?? '';
        if (is_string($target) && str_starts_with($target, '/') && !str_starts_with($target, '//')) {
            $_SESSION['intended_url'] = $target;
        }
        redirect('/login.php');
    }
    return $user;
}
function intended_redirect(string $fallback): never {
    $target = $_SESSION['intended_url'] ?? null;
    unset($_SESSION['intended_url']);
    if (is_string($target) && str_starts_with($target, '/') && !str_starts_with($target, '//')
        && !str_contains($target, 'login.php') && !str_contains($target, 'register.php')) {
        header('Location: ' . $target);
        exit;
    }
    redirect($fallback);
}
function require_admin(): array {
    $user = require_login();
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Access denied.');
    }
    return $user;
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
function status_label(string $status): string {
    return match ($status) {
        'waiting' => 'Waiting',
        'called' => 'Called',
        'in_service' => 'In service',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

/* ---- Booking rules (single source of truth) ---- */
function booking_slots(): array {
    return ['09:00–09:30','09:30–10:00','10:00–10:30','10:30–11:00','11:00–11:30','11:30–12:00','12:00–12:30','13:00–13:30','13:30–14:00','14:00–14:30','14:30–15:00'];
}
function slot_capacity(int $averageMinutes): int {
    // A 30-minute slot fits floor(30 / minutes-per-student) students, at least 1.
    return max(1, intdiv(30, max(1, $averageMinutes)));
}
function valid_booking_date(string $date): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}
function closed_dates(): array {
    $raw = getenv('CLOSED_DATES') ?: '';
    return array_values(array_filter(array_map('trim', explode(',', $raw))));
}
/** Returns an error message, or null when the date+slot can be booked. */
function booking_window_error(string $date, string $slot): ?string {
    if (!valid_booking_date($date)) return 'Choose a valid date.';
    $today = date('Y-m-d');
    if ($date < $today || $date > date('Y-m-d', strtotime('+30 days'))) {
        return 'Choose a date from today through the next 30 days.';
    }
    if ((int)date('w', strtotime($date)) === 0) {
        return 'The Student Service Corner is closed on Sundays. Please choose another day.';
    }
    if (in_array($date, closed_dates(), true)) {
        return 'The Student Service Corner is closed on that date (holiday). Please choose another day.';
    }
    if (!in_array($slot, booking_slots(), true)) return 'Choose an available time slot.';
    if ($date === $today) {
        $slotStart = strtotime($date . ' ' . substr($slot, 0, 5));
        if ($slotStart !== false && $slotStart <= time()) {
            return 'That time slot has already started. Please choose a later slot.';
        }
    }
    return null;
}
function token_prefix(string $serviceName): string {
    $map = [
        'Fees & Payments' => 'FEE', 'Student Documents' => 'DOC',
        'General Enquiry' => 'GEN', 'Scholarship Support' => 'SCH',
        'ID Card Services' => 'IDC', 'Other Services' => 'OTH',
    ];
    if (isset($map[$serviceName])) return $map[$serviceName];
    $letters = preg_replace('/[^A-Za-z]/', '', $serviceName) ?: 'QDK';
    return strtoupper(substr(str_pad($letters, 3, 'X'), 0, 3));
}
function service_guidance(string $serviceName): string {
    $map = [
        'Fees & Payments' => 'Bring your fee receipt / payment screenshot and student ID.',
        'Student Documents' => 'Bring your student ID and the filled form, if any.',
        'General Enquiry' => 'Bring your student ID. Note your question in the booking note.',
        'Scholarship Support' => 'Bring your student ID, scholarship application ID and income/category documents.',
        'ID Card Services' => 'Bring your old ID card (if available), one passport photo and the replacement fee receipt.',
        'Other Services' => 'Bring your student ID and any related documents.',
    ];
    return $map[$serviceName] ?? 'Bring your student ID and any related documents.';
}
