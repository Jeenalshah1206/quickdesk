<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
$pageTitle = 'Student services, simplified';
require ROOT_PATH . '/includes/header.php';
$services = [];
$dbUnavailable = false;
try {
    $services = db()->query("SELECT id, name, description, icon FROM services WHERE is_active = 1 ORDER BY sort_order, id LIMIT 6")->fetchAll();
} catch (Throwable $e) { $dbUnavailable = true; }
if (!$services) {
    $services = [
        ['id'=>0,'name'=>'Fees & Payments','description'=>'Fee receipts, payment questions and account support.','icon'=>'₹'],
        ['id'=>0,'name'=>'Student Documents','description'=>'Certificates, forms and student record requests.','icon'=>'▤'],
        ['id'=>0,'name'=>'General Enquiry','description'=>'Get help finding the right department or person.','icon'=>'?'],
    ];
}
?>
<section class="hero">
  <div class="hero-copy">
    <div class="eyebrow"><span class="live-dot"></span> ACROPOLIS INSTITUTE OF TECHNOLOGY AND RESEARCH</div>
    <h1>Student services, <em>without the long queue.</em></h1>
    <p class="hero-text">Book your visit to the Student Service Corner in a few clicks. Get a digital token, see your place in the queue, and get alerted when your token is called.</p>
    <div class="hero-actions">
      <a class="btn btn-dark" href="<?= e(url(current_user() ? '/book-service.php' : '/register.php')) ?>"><?= current_user() ? 'Book a service' : 'Create account' ?> <span aria-hidden="true">→</span></a>
      <a class="btn btn-glass" href="#services">View services</a>
    </div>
    <ul class="hero-proof">
      <li>Digital token</li>
      <li>Live queue position</li>
      <li>Call alert on your dashboard</li>
    </ul>
  </div>
  <div class="hero-visual" aria-label="Example service ticket">
    <div class="ticket-card">
      <div class="ticket-heading"><span class="ticket-icon" aria-hidden="true">Q</span><span><strong>Your service ticket</strong><small>STUDENT SERVICE CORNER</small></span><span class="status-pill">EXAMPLE</span></div>
      <div class="ticket-number"><small>YOUR TOKEN</small><strong>GEN-024</strong><span>General Enquiry</span></div>
      <div class="ticket-stats"><div><small>QUEUE AHEAD</small><strong>03 students</strong></div><div><small>EST. WAIT</small><strong>~ 15 min</strong></div></div>
      <div class="queue-line" aria-hidden="true"><span class="queue-done"></span><span></span><span></span><span></span></div>
      <div class="ticket-foot"><span>Example ticket</span><span>Your real token appears after booking</span></div>
    </div>
  </div>
</section>

<section class="section" id="services">
  <div class="section-heading">
    <div><div class="eyebrow">SERVICES</div><h2>What do you need help with?</h2><p class="muted">Choose a service to book a slot and receive your token.</p></div>
  </div>
  <div class="search-wrap">
    <label class="search-pill"><span aria-hidden="true">⌕</span><input type="search" data-service-search placeholder="Search services…" aria-label="Search services"></label>
    <button class="filter-btn" type="button" data-search-clear>Clear</button>
  </div>
  <?php if ($dbUnavailable): ?><div class="flash error">Live services could not be loaded right now, so example services are shown below. Booking may be unavailable until the database is connected.</div><?php endif; ?>
  <div class="service-grid">
  <?php foreach ($services as $service): ?>
    <article class="service-card" data-service-card data-name="<?= e(strtolower($service['name'] . ' ' . $service['description'])) ?>">
      <div class="service-icon" aria-hidden="true"><?= e($service['icon'] ?: '✦') ?></div>
      <h3><?= e($service['name']) ?></h3>
      <p><?= e($service['description']) ?></p>
      <div class="pick-foot"><span>Book in minutes</span><a class="pick-plus" href="<?= e(url('/book-service.php' . (!empty($service['id']) ? '?service_id=' . (int)$service['id'] : ''))) ?>">Book <span aria-hidden="true">→</span></a></div>
    </article>
  <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="section-heading"><div><div class="eyebrow">HOW IT WORKS</div><h2>Three simple steps</h2></div></div>
  <div class="how-grid">
    <article class="how-card"><span class="how-num">1</span><h3>Book a service</h3><p>Pick a service, date and time slot. Full, past and Sunday slots are blocked automatically.</p></article>
    <article class="how-card"><span class="how-num">2</span><h3>Get your token</h3><p>Your digital token (for example FEE-001) is generated instantly and saved in My Tokens.</p></article>
    <article class="how-card"><span class="how-num">3</span><h3>Track and visit</h3><p>See how many students are ahead, get a call alert, and report to the counter when called.</p></article>
  </div>
</section>

<section class="cta-band">
  <div><div class="eyebrow eyebrow-light">QUICK DESK</div><h2>Make your next campus visit easier.</h2><p>One account for fees, documents, scholarship, ID card and general enquiries.</p></div>
  <a class="btn btn-light" href="<?= e(url(current_user() ? '/book-service.php' : '/register.php')) ?>"><?= current_user() ? 'Book a service' : 'Get started' ?> <span aria-hidden="true">→</span></a>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
