<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (current_user()) redirect('/dashboard.php');
$pageTitle = 'Forgot password';
$message = '';
$devResetLink = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    // Always show the same message so this form cannot reveal which emails exist.
    $message = 'If an account exists for that email, a password reset link has been sent. The link works for 1 hour.';
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT id,name,email FROM users WHERE email=? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$user['id']]);
                $ins = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
                $ins->execute([$user['id'], hash('sha256', $token)]);
                $base = rtrim(getenv('APP_URL') ?: '', '/');
                $link = ($base !== '' ? $base : '') . url('/reset-password.php?token=' . $token);
                $from = getenv('MAIL_FROM') ?: 'no-reply@example.com';
                $sent = false;
                if ($base !== '') {
                    $sent = @mail($user['email'], 'Quick Desk password reset',
                        "Hello {$user['name']},\n\nReset your Quick Desk password using this link (valid for 1 hour):\n{$link}\n\nIf you did not request this, ignore this email.",
                        'From: ' . $from);
                }
                // Local/demo setups usually have no mail server. Outside production,
                // show the link on screen so the flow can be tested end to end.
                if (!$sent && (getenv('APP_ENV') ?: 'local') !== 'production') {
                    $devResetLink = url('/reset-password.php?token=' . $token);
                }
            }
        } catch (Throwable $e) {
            error_log('QuickDesk forgot-password error: ' . $e->getMessage());
        }
    }
}
require ROOT_PATH . '/includes/header.php';
?>
<section class="auth-layout"><div class="auth-aside"><div class="eyebrow">ACCOUNT HELP</div><h1>Forgot your<br><em>password?</em></h1><p>Enter your account email and we will send a reset link.</p></div>
<div class="form-panel"><div class="eyebrow">RESET PASSWORD</div><h2>Send reset link</h2>
<?php if ($message): ?><div class="flash success"><?= e($message) ?></div><?php endif; ?>
<?php if ($devResetLink): ?><div class="flash error"><strong>Local demo mode:</strong> no mail server is configured, so your reset link is shown here. <a href="<?= e($devResetLink) ?>">Reset password now</a>. This link is never shown when APP_ENV=production.</div><?php endif; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Email address<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" placeholder="you@example.com"></label>
<button class="btn btn-dark btn-full" type="submit">Send reset link <span>↗</span></button></form>
<p class="form-bottom">Remembered it? <a href="<?= e(url('/login.php')) ?>">Log in</a></p></div></section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
