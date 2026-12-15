<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$user = require_login();
if (($user['role'] ?? '') === 'admin') {
    flash('error', 'Admin accounts manage the queue and cannot book student tokens.');
    redirect('/admin/index.php');
}
$pageTitle = 'Book a service';
try {
    $services = db()->query('SELECT id,name,description,icon,average_minutes FROM services WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
} catch (Throwable $e) {
    $services = [];
}
$errors = [];
if (!$services) $errors[] = 'Services are unavailable right now. Please try again later.';
$selected = (int)($_POST['service_id'] ?? $_GET['service_id'] ?? 0);
$date = (string)($_POST['booking_date'] ?? date('Y-m-d'));
$slot = (string)($_POST['time_slot'] ?? '');
$note = trim((string)($_POST['student_note'] ?? ''));
$allowedSlots = booking_slots();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $serviceExists = false;
    foreach ($services as $service) if ((int)$service['id'] === $selected) $serviceExists = true;
    if (!$serviceExists) $errors[] = 'Choose a valid service.';
    $windowError = booking_window_error($date, $slot);
    if ($windowError) $errors[] = $windowError;
    if (mb_strlen($note) > 500) $errors[] = 'Note must be 500 characters or fewer.';
    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            // Lock the student row first: serialises this student's bookings,
            // so a double-click / double-submit cannot create two tokens.
            $lockUser = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
            $lockUser->execute([$user['id']]);
            if (!$lockUser->fetch()) throw new RuntimeException('Your account could not be found. Please log in again.');

            $stmt = $pdo->prepare('SELECT id,name,average_minutes FROM services WHERE id=? AND is_active=1');
            $stmt->execute([$selected]);
            $service = $stmt->fetch();
            if (!$service) throw new RuntimeException('This service is no longer available.');

            // One active booking per student, per service, per day.
            $dup = $pdo->prepare("SELECT token_code FROM bookings WHERE user_id=? AND service_id=? AND booking_date=? AND status IN ('waiting','called','in_service') LIMIT 1");
            $dup->execute([$user['id'], $selected, $date]);
            if ($existing = $dup->fetch()) {
                throw new RuntimeException('You already have an active booking for this service on this date (token ' . $existing['token_code'] . '). Cancel it from your dashboard before booking again.');
            }

            // Serialize token allocation for the service/date pair to avoid duplicate tokens.
            $lock = $pdo->prepare('SELECT id FROM token_counters WHERE service_id=? AND booking_date=? FOR UPDATE');
            $lock->execute([$selected, $date]);
            if (!$lock->fetch()) {
                try {
                    $ins = $pdo->prepare('INSERT INTO token_counters (service_id,booking_date,last_number) VALUES (?,?,0)');
                    $ins->execute([$selected, $date]);
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                }
                $lock->execute([$selected, $date]);
                $lock->fetch();
            }

            // Slot capacity, counted under the counter lock so it cannot race.
            $capacity = slot_capacity((int)$service['average_minutes']);
            $capStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE service_id=? AND booking_date=? AND time_slot=? AND status IN ('waiting','called','in_service')");
            $capStmt->execute([$selected, $date, $slot]);
            if ((int)$capStmt->fetchColumn() >= $capacity) {
                throw new RuntimeException('That time slot is full for this service. Please choose another slot.');
            }

            $next = $pdo->prepare('UPDATE token_counters SET last_number=LAST_INSERT_ID(last_number+1) WHERE service_id=? AND booking_date=?');
            $next->execute([$selected, $date]);
            $tokenNo = (int)$pdo->lastInsertId();
            $tokenCode = token_prefix($service['name']) . '-' . str_pad((string)$tokenNo, 3, '0', STR_PAD_LEFT);

            // Students ahead in queue order: earlier slots first, then token order.
            $aheadStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE service_id=? AND booking_date=? AND status IN ('waiting','called','in_service') AND time_slot <= ?");
            $aheadStmt->execute([$selected, $date, $slot]);
            $ahead = (int)$aheadStmt->fetchColumn();
            $wait = min(240, $ahead * (int)$service['average_minutes']);

            $insert = $pdo->prepare('INSERT INTO bookings (user_id,service_id,booking_date,time_slot,token_number,token_code,status,estimated_wait_minutes,student_note) VALUES (?,?,?,?,?,?,?,?,?)');
            $insert->execute([$user['id'], $selected, $date, $slot, $tokenNo, $tokenCode, 'waiting', $wait, $note ?: null]);
            $pdo->commit();
            flash('success', "Booking confirmed. Your token is {$tokenCode} for {$date}, {$slot}. Please report to the Student Service Corner counter a few minutes before your slot. " . service_guidance($service['name']));
            redirect('/dashboard.php');
        } catch (RuntimeException $e) {
            if (db()->inTransaction()) db()->rollBack();
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('QuickDesk booking error: ' . $e->getMessage());
            $errors[] = 'We could not complete this booking. Please try again.';
        }
    }
}
require ROOT_PATH . '/includes/header.php';
?>
<section class="page-intro"><div><div class="eyebrow">MAKE IT A QUICK VISIT</div><h1>Book your <em>service.</em></h1><p>Choose what you need help with and reserve your place in the queue. Closed on Sundays.</p></div><a class="text-link" href="<?= e(url('/dashboard.php')) ?>">← Back to dashboard</a></section>
<?php if ($errors): ?><div class="flash error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="booking-layout"><section class="panel booking-panel"><div class="panel-heading"><div><div class="eyebrow">STEP 01</div><h2>Select a service</h2></div></div>
<form method="post" class="form-stack" data-booking-form><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="service-choice-grid"><?php foreach ($services as $service): ?><label class="service-choice"><input type="radio" name="service_id" value="<?= (int)$service['id'] ?>" data-capacity="<?= slot_capacity((int)$service['average_minutes']) ?>" <?= $selected === (int)$service['id'] ? 'checked' : '' ?> required><span class="choice-content"><span class="choice-icon"><?= e($service['icon']) ?></span><strong><?= e($service['name']) ?></strong><small><?= e($service['description']) ?></small><em>~ <?= (int)$service['average_minutes'] ?> min per student · <?= slot_capacity((int)$service['average_minutes']) ?> seats per slot</em><small><?= e(service_guidance($service['name'])) ?></small></span></label><?php endforeach; ?></div>
<div class="form-row"><label>Preferred date<input type="date" name="booking_date" value="<?= e($date) ?>" min="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d', strtotime('+30 days'))) ?>" required></label>
<label>Time slot<select name="time_slot" required><option value="">Choose a slot</option><?php foreach ($allowedSlots as $time): ?><option value="<?= e($time) ?>" <?= $slot === $time ? 'selected' : '' ?>><?= e($time) ?></option><?php endforeach; ?></select><small class="table-sub" data-slot-hint>Select a service and date to see seats left.</small></label></div>
<label>Anything we should know? <span class="optional">(optional, staff will see this)</span><textarea name="student_note" rows="3" maxlength="500" placeholder="Briefly describe your query — please don't include passwords or sensitive information."><?= e($note) ?></textarea></label>
<button class="btn btn-dark btn-full" type="submit">Confirm booking <span>↗</span></button>
<p class="fine-print">One active booking per service per day. Full and past slots cannot be booked. You can cancel from your dashboard.</p>
</form></section>
<aside class="booking-aside"><div class="eyebrow">HOW IT WORKS</div><h3>One small step<br>at a time.</h3>
<div class="step-item"><span>01</span><div><strong>Pick your service</strong><p>Choose the department that can help.</p></div></div>
<div class="step-item"><span>02</span><div><strong>Get your token</strong><p>Report to the Student Service Corner counter before your slot.</p></div></div>
<div class="step-item"><span>03</span><div><strong>Follow the queue</strong><p>Your dashboard shows students ahead and alerts you when your token is called.</p></div></div>
<div class="aside-tip"><strong>Good to know</strong><p>Please arrive around your selected slot and keep your token handy.</p></div></aside></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
