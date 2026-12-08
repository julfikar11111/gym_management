<?php
require_once __DIR__.'/includes/auth.php';
if (current_user()) { header('Location: dashboard.php'); exit; }

$userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($userCount === 0) {
    header('Location: setup.php');
    exit;
}

$pageTitle='Welcome';
require __DIR__.'/includes/header.php';
?>
<section class="hero">
  <div class="hero-copy">
    <p class="eyebrow">TRAIN SMARTER · LIVE STRONGER</p>
    <h1>Your fitness journey,<br><span>managed simply.</span></h1>
    <p class="muted">Memberships, trainers, attendance and payments in one easy-to-use gym management system.</p>
    <div class="actions"><a class="btn" href="register.php">Create member account</a><a class="btn btn-outline" href="login.php">Sign in</a></div>
  </div>
  <div class="hero-card"><div class="hero-icon">✦</div><h3>GYMPRO</h3><p>Membership · Training · Progress</p><div class="hero-stats"><div><strong>24/7</strong><small>Access records</small></div><div><strong>100%</strong><small>Organized</small></div></div></div>
</section>
<section class="feature-grid">
  <article class="feature"><span>01</span><h3>Memberships</h3><p>Manage plans, member profiles and expiry dates.</p></article>
  <article class="feature"><span>02</span><h3>Attendance</h3><p>Record check-ins and check-outs with ease.</p></article>
  <article class="feature"><span>03</span><h3>Payments</h3><p>Track payments and review revenue summaries.</p></article>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>