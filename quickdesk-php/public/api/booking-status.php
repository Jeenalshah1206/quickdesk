<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
header('Content-Type: application/json');
$user = current_user();
if (!$user) { http_response_code(401); echo json_encode(['error' => 'login required']); exit; }
try {
    $stmt = db()->prepare("SELECT b.id,b.token_code,b.status,b.booking_date,b.time_slot,s.name AS service_name FROM bookings b JOIN services s ON s.id=b.service_id WHERE b.user_id=? AND b.status IN ('waiting','called','in_service') ORDER BY b.booking_date,b.time_slot");
    $stmt->execute([$user['id']]);
    echo json_encode(['bookings' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'status unavailable']);
}
