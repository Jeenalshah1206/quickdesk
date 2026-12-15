<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/dashboard.php');
verify_csrf();
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
if ($bookingId) {
    try {
        // Only the owner can cancel, and only while waiting or called.
        $stmt = db()->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=? AND status IN ('waiting','called')");
        $stmt->execute([$bookingId, $user['id']]);
        flash($stmt->rowCount() ? 'success' : 'error',
            $stmt->rowCount() ? 'Your booking has been cancelled. The seat is now free for another student.'
                              : 'This booking could not be cancelled. It may already be in service or completed.');
    } catch (Throwable $e) {
        error_log('QuickDesk cancel error: ' . $e->getMessage());
        flash('error', 'Cancellation failed. Please try again.');
    }
}
redirect('/dashboard.php');
