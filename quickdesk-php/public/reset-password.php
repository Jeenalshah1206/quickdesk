<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$pageTitle = 'Reset password';
$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$error = '';
$valid = false;
$userId = null;
if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $stmt = db()->prepare('SELECT user_id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        if ($row) { $valid = true; $userId = (int)$row['user_id']; }
    } catch (Throwable $e) {
        error_log('QuickDesk reset-password error: ' . $e->getMessage());
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');
    if (!$valid) {
        $error = 'This reset link is invalid or has expired. Please request a new one.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $upd = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
            $upd->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([$userId]);
            $pdo->commit();
            $_SESSION = [];
            session_regenerate_id(true);
            flash('success', 'Your password has been reset. Please log in with the new password.');
            redirect('/login.php');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('QuickDesk reset-password error: ' . $e->getMessage());
            $error = 'Password reset failed. Please try again.';
        }
    }
}
require ROOT_PATH . '/includes/header.php';
?>
<section class="auth-layout"><div class="auth-aside"><div class="eyebrow">ACCOUNT HELP</div><h1>Choose a new<br><em>password.</em></h1><p>Use at least 8 characters. This reset link can be used only once.</p></div>
<div class="form-panel"><div class="eyebrow">RESET PASSWORD</div><h2>Set new password</h2>
<?php if (!$valid): ?><div class="flash error">This reset link is invalid or has expired.</div>
<p class="form-bottom"><a href="<?= e(url('/forgot-password.php')) ?>">Request a new reset link</a></p>
<?php else: ?>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="token" value="<?= e($token) ?>">
<label>New password<input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters"></label>
<label>Confirm new password<input type="password" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="Type the same password again"></label>
<button class="btn btn-dark btn-full" type="submit">Reset password <span>↗</span></button></form>
<?php endif; ?>
</div></section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
