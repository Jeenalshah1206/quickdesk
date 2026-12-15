<?php $user = current_user(); ?>
<?php if ($user): ?>
  </div><!-- /.app-content -->
</div><!-- /.app-shell -->
<?php endif; ?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div>
      <a class="brand footer-brand" href="<?= e(url('/index.php')) ?>"><span class="brand-mark" aria-hidden="true">Q</span><span class="brand-text">Quick <span class="brand-light">Desk</span></span></a>
      <p>Digital Student Service Corner — book a service, get a token, and track your queue.</p>
    </div>
    <nav class="footer-links" aria-label="Footer">
      <a href="<?= e(url('/index.php#services')) ?>">Services</a>
      <a href="<?= e(url('/book-service.php')) ?>">Book a service</a>
      <a href="<?= e(url('/dashboard.php')) ?>">My Tokens</a>
      <a href="<?= e(url('/profile.php')) ?>">Profile</a>
    </nav>
    <span class="footer-note">Acropolis Institute of Technology and Research · Closed on Sundays</span>
  </div>
</footer>

<?php $qdPage = basename($_SERVER['SCRIPT_NAME'] ?? ''); $qdAdmin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/'); ?>
<nav class="bottom-nav" aria-label="Main">
  <a class="<?= $qdPage === 'index.php' && !$qdAdmin ? 'active' : '' ?>" href="<?= e(url('/index.php')) ?>"><span class="bn-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg></span><small>Home</small></a>
  <a href="<?= e(url('/index.php#services')) ?>"><span class="bn-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></span><small>Services</small></a>
  <a class="bn-book <?= $qdPage === 'book-service.php' ? 'active' : '' ?>" href="<?= e(url('/book-service.php')) ?>"><span class="bn-book-circle" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span><small>Book</small></a>
  <a class="<?= $qdPage === 'dashboard.php' || $qdAdmin ? 'active' : '' ?>" href="<?= e(url(($user['role'] ?? '') === 'admin' ? '/admin/index.php' : '/dashboard.php')) ?>"><span class="bn-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a3 3 0 0 0 0 6v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a3 3 0 0 0 0-6Z"/></svg></span><small><?= ($user['role'] ?? '') === 'admin' ? 'Queue' : 'My Tokens' ?></small></a>
  <a class="<?= $qdPage === 'profile.php' ? 'active' : '' ?>" href="<?= e(url('/profile.php')) ?>"><span class="bn-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg></span><small>Profile</small></a>
</nav>
<script>window.QD_BASE = <?= json_encode(BASE_PATH) ?>;</script>
<script src="<?= e(url('/assets/js/app.js')) ?>"></script>
</body>
</html>
