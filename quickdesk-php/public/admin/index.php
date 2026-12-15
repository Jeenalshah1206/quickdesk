<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
$admin = require_admin();
$pageTitle = 'Admin queue';
$pdo = db();

$filterDate = (string)($_POST['date'] ?? $_GET['date'] ?? date('Y-m-d'));
if (!valid_booking_date($filterDate)) $filterDate = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');
    // Server-enforced state machine: each action is allowed from one state only
    // (cancel from waiting/called). The UI hiding a button is not the rule.
    $transitions = [
        'call'     => ['to' => 'called',     'from' => ['waiting']],
        'start'    => ['to' => 'in_service', 'from' => ['called']],
        'complete' => ['to' => 'completed',  'from' => ['in_service']],
        'cancel'   => ['to' => 'cancelled',  'from' => ['waiting', 'called']],
    ];
    if ($bookingId && isset($transitions[$action])) {
        $to = $transitions[$action]['to'];
        $from = $transitions[$action]['from'];
        $placeholders = implode(',', array_fill(0, count($from), '?'));
        $calledSql = ($action === 'call') ? ', called_at=NOW()' : '';
        try {
            $stmt = $pdo->prepare("UPDATE bookings SET status=?{$calledSql} WHERE id=? AND status IN ({$placeholders})");
            $stmt->execute(array_merge([$to, $bookingId], $from));
            flash($stmt->rowCount() ? 'success' : 'error',
                $stmt->rowCount() ? 'Booking status updated.' : 'Booking could not be updated. Its status may have already changed.');
        } catch (Throwable $e) {
            // Older databases without the called_at column: retry without it.
            if ($action === 'call') {
                $stmt = $pdo->prepare("UPDATE bookings SET status=? WHERE id=? AND status IN ({$placeholders})");
                $stmt->execute(array_merge([$to, $bookingId], $from));
                flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Booking status updated.' : 'Booking could not be updated.');
            } else {
                error_log('QuickDesk admin error: ' . $e->getMessage());
                flash('error', 'Booking could not be updated.');
            }
        }
    }
    // Keep the admin on the day they were managing.
    redirect('/admin/index.php?date=' . urlencode($filterDate));
}

$stmt = $pdo->prepare(
    'SELECT b.id,b.booking_date,b.time_slot,b.token_code,b.status,b.student_note,
            u.name AS student_name,u.email,u.student_id,s.name AS service_name
     FROM bookings b
     JOIN users u ON u.id=b.user_id
     JOIN services s ON s.id=b.service_id
     WHERE b.booking_date=?
     ORDER BY FIELD(b.status,"called","in_service","waiting","completed","cancelled"), b.time_slot, b.token_number'
);
$stmt->execute([$filterDate]);
$bookings = $stmt->fetchAll();
$waiting = count(array_filter($bookings, fn($b) => $b['status'] === 'waiting'));
$active = count(array_filter($bookings, fn($b) => in_array($b['status'], ['called','in_service'], true)));
$completed = count(array_filter($bookings, fn($b) => $b['status'] === 'completed'));
require ROOT_PATH . '/includes/header.php';
?>
<section class="page-intro"><div><div class="eyebrow">STAFF CONTROL CENTRE</div><h1>Queue <em>overview.</em></h1><p>Manage student service bookings and keep the desk moving. Queue order: called first, then by time slot and token.</p></div>
<form method="get" class="date-filter"><label>Booking date<input type="date" name="date" value="<?= e($filterDate) ?>" onchange="this.form.submit()"></label></form></section>

<div class="metric-grid">
<article class="metric-card"><small>BOOKINGS</small><strong><?= count($bookings) ?></strong><span class="metric-caption">Selected day</span></article>
<article class="metric-card"><small>WAITING</small><strong><?= $waiting ?></strong><span class="metric-caption">Awaiting a call</span></article>
<article class="metric-card"><small>IN PROGRESS</small><strong><?= $active ?></strong><span class="metric-caption">Called or in service · <?= $completed ?> completed</span></article>
</div>

<section class="panel"><div class="panel-heading"><div><div class="eyebrow">LIVE OPERATIONS</div><h2>Bookings for <?= e(date('d M Y', strtotime($filterDate))) ?></h2></div><span class="status status-called">ADMIN VIEW</span></div>
<?php if (!$bookings): ?>
<div class="empty-state"><h3>No bookings for this date</h3><p>When students book a service, they will appear here.</p></div>
<?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Token</th><th>Student</th><th>Service / slot</th><th>Student note</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($bookings as $b): ?>
<tr>
<td><strong class="token-cell"><?= e($b['token_code']) ?></strong></td>
<td><?= e($b['student_name']) ?><small class="table-sub"><?= e($b['email']) ?><?php if (!empty($b['student_id'])): ?> · ID: <?= e($b['student_id']) ?><?php endif; ?></small></td>
<td><?= e($b['service_name']) ?><small class="table-sub"><?= e($b['time_slot']) ?></small></td>
<td><?= $b['student_note'] ? e($b['student_note']) : '<span class="muted">—</span>' ?></td>
<td><span class="status status-<?= e($b['status']) ?>"><?= e(status_label($b['status'])) ?></span></td>
<td><div class="action-stack">
<?php
$actions = [];
if ($b['status'] === 'waiting') $actions[] = ['call', 'Call token', ''];
if ($b['status'] === 'called') $actions[] = ['start', 'Start service', ''];
if ($b['status'] === 'in_service') $actions[] = ['complete', 'Complete', 'Mark this booking completed?'];
if (in_array($b['status'], ['waiting','called'], true)) $actions[] = ['cancel', 'Cancel', 'Cancel this booking?'];
foreach ($actions as [$value, $label, $confirm]):
?>
<form method="post"<?= $confirm ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
<input type="hidden" name="date" value="<?= e($filterDate) ?>">
<button class="mini-btn<?= $value === 'cancel' ? ' mini-muted' : '' ?>" name="action" value="<?= e($value) ?>"><?= e($label) ?></button>
</form>
<?php endforeach; ?>
</div></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?></section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
