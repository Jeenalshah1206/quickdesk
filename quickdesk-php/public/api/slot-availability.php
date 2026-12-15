<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
header('Content-Type: application/json');
$user = current_user();
if (!$user) { http_response_code(401); echo json_encode(['error' => 'login required']); exit; }

$serviceId = (int)($_GET['service_id'] ?? 0);
$date = (string)($_GET['date'] ?? '');
if ($serviceId <= 0 || !valid_booking_date($date)) {
    http_response_code(422);
    echo json_encode(['error' => 'valid service_id and date required']);
    exit;
}
try {
    $stmt = db()->prepare('SELECT average_minutes FROM services WHERE id=? AND is_active=1');
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    if (!$service) { http_response_code(404); echo json_encode(['error' => 'service not found']); exit; }
    $capacity = slot_capacity((int)$service['average_minutes']);
    $counts = [];
    $q = db()->prepare("SELECT time_slot, COUNT(*) AS c FROM bookings WHERE service_id=? AND booking_date=? AND status IN ('waiting','called','in_service') GROUP BY time_slot");
    $q->execute([$serviceId, $date]);
    foreach ($q->fetchAll() as $row) $counts[$row['time_slot']] = (int)$row['c'];
    $slots = [];
    foreach (booking_slots() as $slot) {
        $booked = $counts[$slot] ?? 0;
        $slots[] = [
            'slot' => $slot,
            'booked' => $booked,
            'capacity' => $capacity,
            'seats_left' => max(0, $capacity - $booked),
            'closed' => booking_window_error($date, $slot) !== null,
        ];
    }
    echo json_encode(['date' => $date, 'capacity' => $capacity, 'slots' => $slots]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'availability unavailable']);
}
