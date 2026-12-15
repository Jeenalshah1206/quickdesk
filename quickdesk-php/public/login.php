<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (current_user()) redirect('/dashboard.php');
$pageTitle = 'Log in';
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    try {
        $stmt = db()->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('QuickDesk login error: ' . $e->getMessage());
        $user = null;
        $error = 'Login is unavailable right now. Please try again later.';
    }
    if (!$error && $user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']); // rotate CSRF token after login
        $_SESSION['user'] = ['id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
        flash('success','Welcome back, ' . $user['name'] . '.');
        intended_redirect($user['role'] === 'admin' ? '/admin/index.php' : '/dashboard.php');
    }
    if (!$error) $error = 'Email or password was incorrect.';
}
require ROOT_PATH . '/includes/header.php';
?>
<section class="auth-layout"><div class="auth-aside"><div class="eyebrow">YOUR STUDENT SERVICE CORNER</div><h1>Less waiting.<br><em>More doing.</em></h1><p>Everything you need for your next service desk visit, in one simple place.</p><div class="aside-quote">“A little less time in line. A little more time for what matters.”</div></div><div class="form-panel"><div class="eyebrow">WELCOME BACK</div><h2>Log in to Quick Desk</h2><p class="muted">Enter the email and password linked to your account.</p>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Email address<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" placeholder="you@example.com"></label><label>Password<input type="password" name="password" required autocomplete="current-password" placeholder="Your password"></label><button class="btn btn-dark btn-full" type="submit">Log in <span>↗</span></button></form><p class="form-bottom"><a href="<?= e(url('/forgot-password.php')) ?>">Forgot your password?</a></p><p class="form-bottom">New to Quick Desk? <a href="<?= e(url('/register.php')) ?>">Create an account</a></p></div></section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
