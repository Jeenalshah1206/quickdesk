<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$user = require_login();
$pageTitle = 'Profile';
$profile = null;
$active = 0;
try {
    $stmt = db()->prepare('SELECT id,name,email,student_id,role,created_at FROM users WHERE id=? LIMIT 1');
    $stmt->execute([$user['id']]);
    $profile = $stmt->fetch() ?: null;
    $c = db()->prepare("SELECT COUNT(*) FROM bookings WHERE user_id=? AND status IN ('waiting','called','in_service')");
    $c->execute([$user['id']]);
    $active = (int)$c->fetchColumn();
} catch (Throwable $e) {
    error_log('QuickDesk profile error: ' . $e->getMessage());
}
$name = $profile['name'] ?? $user['name'];
$email = $profile['email'] ?? $user['email'];
$studentId = $profile['student_id'] ?? null;
$role = $profile['role'] ?? ($user['role'] ?? 'student');
$isAdmin = ($role === 'admin');
require ROOT_PATH . '/includes/header.php';
?>
<section class="page-intro"><div><div class="eyebrow">YOUR ACCOUNT</div><h1>Your <em>profile.</em></h1><p>Your Quick Desk account details.</p></div></section>
<section class="panel profile-panel">
  <div class="profile-head"><span class="profile-avatar"><?= e(strtoupper(substr($name, 0, 1))) ?></span>
  <div><h2><?= e($name) ?></h2><p class="muted"><?= e($email) ?></p></div></div>
  <div class="profile-rows">
    <div><small>STUDENT ID</small><strong><?= $studentId ? e($studentId) : 'Not added' ?></strong></div>
    <div><small>ACCOUNT TYPE</small><strong><?= e(ucfirst($role)) ?></strong></div>
    <div><small>ACTIVE BOOKINGS</small><strong><?= $active ?></strong></div>
  </div>
  <div class="profile-actions">
    <?php if ($isAdmin): ?>
      <a class="btn btn-dark" href="<?= e(url('/admin/index.php')) ?>">Open admin queue</a>
    <?php else: ?>
      <a class="btn btn-dark" href="<?= e(url('/dashboard.php')) ?>">My Tokens</a>
      <a class="btn btn-glass" href="<?= e(url('/book-service.php')) ?>">Book a service</a>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/logout.php')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <button class="btn btn-glass" type="submit">Log out</button>
    </form>
  </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
