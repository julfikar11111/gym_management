<?php
require_once __DIR__.'/includes/auth.php'; require_role(['member']); verify_csrf();
$error = '';

$mStmt = $pdo->prepare("
 SELECT m.*, p.plan_name, p.price, p.duration_months, u.email, u.name
 FROM members m
 JOIN plans p ON m.plan_id = p.plan_id
 JOIN users u ON m.user_id = u.user_id
 WHERE m.user_id = ?
");
$mStmt->execute([current_user()['user_id']]);
$m = $mStmt->fetch();
if (!$m) { flash('Member profile not found.', 'error'); header('Location: dashboard.php'); exit; }

$plans = $pdo->query("SELECT * FROM plans ORDER BY price")->fetchAll();
$allowedMethods = ['Cash', 'Card', 'Online', 'Bank'];
$selectedPlanId = (int)($_GET['plan_id'] ?? $_POST['plan_id'] ?? $m['plan_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_request') {
 try {
  $newPlanId = (int)($_POST['plan_id'] ?? 0);
  $method = $_POST['method'] ?? 'Online';
  $startFromToday = !empty($_POST['from_today']) ? 1 : 0;

  if ($newPlanId <= 0) throw new RuntimeException('Please select a valid membership plan.');
  if (!in_array($method, $allowedMethods, true)) throw new RuntimeException('Please select a valid payment method.');

  $pStmt = $pdo->prepare("SELECT plan_id, plan_name, price, duration_months FROM plans WHERE plan_id = ?");
  $pStmt->execute([$newPlanId]);
  $selectedPlan = $pStmt->fetch();
  if (!$selectedPlan) throw new RuntimeException('Selected plan does not exist.');

  $ins = $pdo->prepare("
   INSERT INTO payment_requests (member_id, plan_id, amount, method, start_from_today, status)
   VALUES (?, ?, ?, ?, ?, 'pending')
  ");
  $ins->execute([
   (int)$m['member_id'],
   (int)$selectedPlan['plan_id'],
   (float)$selectedPlan['price'],
   $method,
   $startFromToday
  ]);

  flash('Payment request submitted. Your plan will update once an admin validates your payment.');
  header('Location: make-payment.php');
  exit;
 } catch (Throwable $e) {
  $error = $e instanceof RuntimeException ? $e->getMessage() : 'Could not submit payment request.';
 }
}

$reqStmt = $pdo->prepare("
 SELECT pr.*, p.plan_name, p.duration_months
 FROM payment_requests pr
 JOIN plans p ON pr.plan_id = p.plan_id
 WHERE pr.member_id = ?
 ORDER BY pr.requested_at DESC
");
$reqStmt->execute([$m['member_id']]);
$requests = $reqStmt->fetchAll();

$pageTitle = 'Make Payment';
require __DIR__.'/includes/header.php';
?>
<div class="page-heading">
 <div><p class="eyebrow">PAYMENT REQUEST</p><h1>Submit plan &amp; payment</h1><p class="muted">An admin will validate your payment before activating or renewing your plan.</p></div>
 <a class="btn btn-outline" href="my-account.php">Back to My Account</a>
</div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<div class="two-col">
 <form class="panel" method="post">
  <h2>Request plan &amp; payment</h2>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="submit_request">
  <label>Membership plan
   <select name="plan_id" required>
    <?php foreach ($plans as $plan): ?>
     <option value="<?= (int)$plan['plan_id'] ?>" <?= (int)$plan['plan_id'] === $selectedPlanId ? 'selected' : '' ?>>
      <?= e($plan['plan_name']) ?> (<?= (int)$plan['duration_months'] ?> mo) — ৳<?= number_format((float)$plan['price'], 2) ?>
     </option>
    <?php endforeach; ?>
   </select>
  </label>
  <label>Payment method
   <select name="method" required>
    <?php foreach ($allowedMethods as $payMethod): ?>
     <option value="<?= e($payMethod) ?>"><?= e($payMethod) ?></option>
    <?php endforeach; ?>
   </select>
  </label>
  <label style="flex-direction:row;align-items:center;gap:8px;font-weight:500;">
   <input type="checkbox" name="from_today" value="1" style="width:auto;">
   Start duration from today instead of stacking on current expiry date
  </label>
  <button class="btn full">Submit for admin validation</button>
 </form>

 <div class="panel">
  <h2>Current membership summary</h2>
  <p><strong>Member:</strong> <?= e($m['name']) ?></p>
  <p><strong>Current plan:</strong> <?= e($m['plan_name']) ?></p>
  <p><strong>Current status:</strong> <?= e(ucfirst($m['status'])) ?></p>
  <p><strong>Current expiry:</strong> <?= e($m['expiry_date']) ?></p>
 </div>
</div>

<div class="panel">
 <h2>My payment requests</h2>
 <div class="table-wrap">
  <table>
   <thead><tr><th>Submitted</th><th>Plan</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
   <tbody>
    <?php foreach ($requests as $r): ?>
     <tr>
      <td><?= e($r['requested_at']) ?></td>
      <td><?= e($r['plan_name']) ?> (<?= (int)$r['duration_months'] ?> mo)</td>
      <td>৳<?= number_format((float)$r['amount'], 2) ?></td>
      <td><?= e($r['method']) ?></td>
      <td><span class="pill <?= $r['status']==='approved'?'success':($r['status']==='rejected'?'danger':'muted-pill') ?>"><?= e(ucfirst($r['status'])) ?></span></td>
     </tr>
    <?php endforeach; ?>
    <?php if (!$requests): ?>
     <tr><td colspan="5" class="empty">No payment requests yet.</td></tr>
    <?php endif; ?>
   </tbody>
  </table>
 </div>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>