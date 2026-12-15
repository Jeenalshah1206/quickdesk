<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$user = require_login();
$pageTitle = 'Your dashboard';
$bookings = [];
$active = 0;
try {
    $pdo = db();
    // Live queue position: active bookings for the same service+date that are
    // ahead in queue order (earlier slot first, then lower token in the slot),
    // plus anyone already called / in service.
    $stmt = $pdo->prepare(
        "SELECT b.id,b.service_id,b.booking_date,b.time_slot,b.token_number,b.token_code,b.status,s.name AS service_name,s.average_minutes,
                (SELECT COUNT(*) FROM bookings a
                  WHERE a.service_id=b.service_id AND a.booking_date=b.booking_date AND a.id<>b.id
                    AND a.status IN ('waiting','called','in_service')
                    AND (a.status IN ('called','in_service')
                         OR a.time_slot < b.time_slot
                         OR (a.time_slot = b.time_slot AND a.token_number < b.token_number))
                ) AS ahead
         FROM bookings b JOIN services s ON s.id=b.service_id
         WHERE b.user_id=? ORDER BY b.created_at DESC LIMIT 8"
    );
    $stmt->execute([$user['id']]);
    $bookings = $stmt->fetchAll();
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id=? AND status IN ('waiting','called','in_service')");
    $countStmt->execute([$user['id']]);
    $active = (int)$countStmt->fetchColumn();
} catch (Throwable $e) {
    error_log('QuickDesk dashboard error: ' . $e->getMessage());
    flash('error', 'Your bookings could not be loaded right now. Please refresh in a moment.');
}
$isAdmin = (($user['role'] ?? '') === 'admin');
require ROOT_PATH . '/includes/header.php';
?>
<section class="page-intro"><div><div class="eyebrow">MY TOKENS</div><h1>Good to see you, <em><?= e(explode(' ', $user['name'])[0]) ?>.</em></h1><p>Here’s your service corner at a glance.</p></div>
<?php if ($isAdmin): ?><a class="btn btn-dark" href="<?= e(url('/admin/index.php')) ?>">Open admin queue</a><?php else: ?><a class="btn btn-dark" href="<?= e(url('/book-service.php')) ?>">+ Book a service</a><?php endif; ?></section>

<div class="metric-grid">
<article class="metric-card"><span class="metric-icon">▤</span><small>RECENT BOOKINGS</small><strong><?= count($bookings) ?></strong><span class="metric-caption">Latest 8 shown below</span></article>
<article class="metric-card"><span class="metric-icon">◷</span><small>ACTIVE BOOKINGS</small><strong><?= $active ?></strong><span class="metric-caption">Waiting, called or in service</span></article>
<article class="metric-card"><span class="metric-icon">↗</span><small>YOUR ACCOUNT</small><strong class="account-word"><?= e(ucfirst($user['role'] ?? 'student')) ?></strong><span class="metric-caption"><?= e($user['email']) ?></span></article>
</div>

<?php if ($active > 0 && !$isAdmin): ?>
<section class="panel" data-live-queue>
  <div class="panel-heading"><div><div class="eyebrow">LIVE QUEUE</div><h2>Stay on this page</h2></div>
  <button class="mini-btn" type="button" data-enable-alerts>Enable call alerts</button></div>
  <p class="muted">This page checks your token status every 20 seconds. When staff call your token, you will see an alert here. Keep this tab open on the day of your visit.</p>
  <div class="flash success" data-call-alert hidden></div>
</section>
<?php endif; ?>

<section class="panel"><div class="panel-heading"><div><div class="eyebrow">YOUR ACTIVITY</div><h2>Recent bookings</h2></div>
<?php if (!$isAdmin): ?><a class="text-link" href="<?= e(url('/book-service.php')) ?>">New booking ↗</a><?php endif; ?></div>
<?php if (!$bookings): ?>
<div class="empty-state"><div class="empty-icon">✦</div><h3>Your next visit starts here</h3><p>You don't have any bookings yet. Choose a service to receive your first token.</p><a class="btn btn-dark" href="<?= e(url('/book-service.php')) ?>">Book your first service</a></div>
<?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Token</th><th>Service</th><th>Date &amp; slot</th><th>Status</th><th>Queue</th><th>Action</th></tr></thead><tbody>
<?php foreach ($bookings as $b): ?>
<tr>
<td><strong class="token-cell"><?= e($b['token_code']) ?></strong></td>
<td><?= e($b['service_name']) ?><small class="table-sub"><?= e(service_guidance($b['service_name'])) ?></small></td>
<td><?= e(date('d M Y', strtotime($b['booking_date']))) ?><small class="table-sub"><?= e($b['time_slot']) ?></small></td>
<td><span class="status status-<?= e($b['status']) ?>"><?= e(status_label($b['status'])) ?></span></td>
<td><?php if ($b['status'] === 'called'): ?><strong>Please report to the counter now</strong>
<?php elseif ($b['status'] === 'in_service'): ?>Being served
<?php elseif ($b['status'] === 'waiting'): ?><?= (int)$b['ahead'] ?> ahead<?php if ($b['booking_date'] === date('Y-m-d')): ?><small class="table-sub">~<?= min(240, (int)$b['ahead'] * (int)$b['average_minutes']) ?> min estimated wait</small><?php endif; ?>
<?php else: ?>—<?php endif; ?></td>
<td><?php if (in_array($b['status'], ['waiting','called'], true)): ?>
<form method="post" action="<?= e(url('/cancel-booking.php')) ?>" data-confirm="Cancel this booking? Your seat will be given to another student.">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
<button class="mini-btn mini-muted" type="submit">Cancel</button></form>
<a class="text-link" href="<?= e(url('/book-service.php?service_id=' . (int)$b['service_id'])) ?>">Rebook</a>
<?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?></section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
