<?php
$pageTitle = $pageTitle ?? 'Quick Desk';
$user = current_user();
$notice = get_flash();
$qdPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$qdAdmin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
$isAdmin = (($user['role'] ?? '') === 'admin');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0a2540">
  <meta name="description" content="Quick Desk — Digital Student Service Corner for Acropolis Institute of Technology and Research. Book a service, get a digital token and track your queue.">
  <title><?= e($pageTitle) ?> · Quick Desk</title>
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <a class="brand" href="<?= e(url('/index.php')) ?>" aria-label="Quick Desk home">
    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a3 3 0 0 0 0 6v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a3 3 0 0 0 0-6Z"/><path d="M13 5v2M13 11v2M13 17v2"/></svg></span>
    <span class="brand-text">Quick <span class="brand-light">Desk</span><small>STUDENT SERVICE CORNER · AITR</small></span>
  </a>
  <nav class="nav" aria-label="Main">
    <a class="<?= $qdPage === 'index.php' && !$qdAdmin ? 'active' : '' ?>" href="<?= e(url('/index.php')) ?>">Home</a>
    <a href="<?= e(url('/index.php#services')) ?>">Services</a>
    <?php if ($user): ?>
      <?php if ($isAdmin): ?>
        <a class="<?= $qdAdmin ? 'active' : '' ?>" href="<?= e(url('/admin/index.php')) ?>">Admin queue</a>
      <?php else: ?>
        <a class="<?= $qdPage === 'book-service.php' ? 'active' : '' ?>" href="<?= e(url('/book-service.php')) ?>">Book a service</a>
        <a class="<?= $qdPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(url('/dashboard.php')) ?>">My Tokens</a>
      <?php endif; ?>
      <a class="<?= $qdPage === 'profile.php' ? 'active' : '' ?>" href="<?= e(url('/profile.php')) ?>">Profile</a>
      <form class="nav-form" method="post" action="<?= e(url('/logout.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="nav-logout" type="submit">Log out</button>
      </form>
    <?php else: ?>
      <a class="<?= $qdPage === 'login.php' ? 'active' : '' ?>" href="<?= e(url('/login.php')) ?>">Log in</a>
      <a class="nav-cta" href="<?= e(url('/register.php')) ?>">Create account</a>
    <?php endif; ?>
  </nav>
</header>
<main class="main-shell" id="main">
<?php if ($user): ?>
<div class="app-shell">
  <aside class="sidebar" aria-label="Account">
    <div class="sidebar-user">
      <span class="profile-avatar" aria-hidden="true"><?= e(strtoupper(substr($user['name'] ?? 'Q', 0, 1))) ?></span>
      <span><strong><?= e($user['name'] ?? '') ?></strong><small><?= e(ucfirst($user['role'] ?? 'student')) ?> account</small></span>
    </div>
    <nav class="sidebar-nav">
      <a class="<?= $qdPage === 'index.php' && !$qdAdmin ? 'active' : '' ?>" href="<?= e(url('/index.php')) ?>">Home</a>
      <?php if ($isAdmin): ?>
        <a class="<?= $qdAdmin ? 'active' : '' ?>" href="<?= e(url('/admin/index.php')) ?>">Admin queue</a>
        <a class="<?= $qdPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(url('/dashboard.php')) ?>">Dashboard</a>
      <?php else: ?>
        <a class="<?= $qdPage === 'book-service.php' ? 'active' : '' ?>" href="<?= e(url('/book-service.php')) ?>">Book a service</a>
        <a class="<?= $qdPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(url('/dashboard.php')) ?>">My Tokens</a>
      <?php endif; ?>
      <a class="<?= $qdPage === 'profile.php' ? 'active' : '' ?>" href="<?= e(url('/profile.php')) ?>">Profile</a>
    </nav>
    <div class="sidebar-note">
      <strong>Student Service Corner</strong>
      <p>Please report to the counter a few minutes before your slot. Closed on Sundays.</p>
    </div>
  </aside>
  <div class="app-content">
<?php endif; ?>
<?php if ($notice): ?><div class="flash <?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div><?php endif; ?>
