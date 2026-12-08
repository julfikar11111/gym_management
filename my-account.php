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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_plan') {
 try {
  $newPlanId = (int)($_POST['plan_id'] ?? 0);
  $startFromToday = !empty($_POST['from_today']);
  if ($newPlanId <= 0) throw new RuntimeException('Please select a valid membership plan.');

  $pStmt = $pdo->prepare("SELECT plan_id, duration_months FROM plans WHERE plan_id = ?");
  $pStmt->execute([$newPlanId]);
  $selectedPlan = $pStmt->fetch();
  if (!$selectedPlan) throw new RuntimeException('Selected plan does not exist.');

  $duration = (int)$selectedPlan['duration_months'];
  $today = date('Y-m-d');
  $baseDate = (!$startFromToday && !empty($m['expiry_date']) && $m['expiry_date'] >= $today)
   ? $m['expiry_date']
   : $today;

  $pdo->beginTransaction();
  $expStmt = $pdo->prepare("SELECT DATE_ADD(?, INTERVAL ? MONTH)");
  $expStmt->execute([$baseDate, $duration]);
  $newExpiry = $expStmt->fetchColumn();

  $upd = $pdo->prepare("UPDATE members SET plan_id = ?, expiry_date = ?, status = 'active' WHERE member_id = ?");
  $upd->execute([$newPlanId, $newExpiry, $m['member_id']]);
  $pdo->commit();

  flash('Your membership plan has been updated.');
  header('Location: my-account.php');
  exit;
 } catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $error = $e instanceof RuntimeException ? $e->getMessage() : 'Could not update your membership plan.';
 }
}

$s = $pdo->prepare("CALL GetMemberPayments(?)");
$s->execute([$m['member_id']]);
$payments = $s->fetchAll();
$s->closeCursor();

$tStmt = $pdo->prepare("
 SELECT u.name, t.specialization, t.phone, mt.assigned_date
 FROM member_trainers mt
 JOIN trainers t ON mt.trainer_id = t.trainer_id
 JOIN users u ON t.user_id = u.user_id
 WHERE mt.member_id = ?
 ORDER BY mt.assigned_date DESC, u.name ASC
");
$tStmt->execute([$m['member_id']]);
$myTrainers = $tStmt->fetchAll();

$pageTitle = 'My Account';
require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">YOUR MEMBERSHIP</p><h1>My account</h1></div><span class="pill <?= $m['status']==='active'?'success':'muted-pill' ?>"><?= e(ucfirst($m['status'])) ?></span></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="panel profile-card"><div class="avatar"><?= e(strtoupper(substr($m['name'],0,1))) ?></div><div><h2><?= e($m['name']) ?></h2><p class="muted"><?= e($m['email']) ?></p><span class="pill"><?= e($m['plan_name']) ?></span></div><div class="profile-meta"><small>Member since</small><strong><?= e($m['join_date']) ?></strong><small>Expires</small><strong><?= e($m['expiry_date']) ?></strong></div></div>

<div class="panel">
 <h2>Change or renew membership plan</h2>
 <form method="post" class="form-grid">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="change_plan">
  <label>Select plan
   <select name="plan_id" required>
    <?php foreach ($plans as $plan): ?>
     <option value="<?= (int)$plan['plan_id'] ?>" <?= (int)$plan['plan_id'] === (int)$m['plan_id'] ? 'selected' : '' ?>>
      <?= e($plan['plan_name']) ?> (<?= (int)$plan['duration_months'] ?> mo) — ৳<?= number_format((float)$plan['price'], 2) ?>
     </option>
    <?php endforeach; ?>
   </select>
  </label>
  <label style="justify-content:flex-end;">
   <span style="display:flex;align-items:center;gap:8px;font-weight:500;">
    <input type="checkbox" name="from_today" value="1" style="width:auto;">
    Start duration from today instead of stacking on current expiry date
   </span>
  </label>
  <div class="span-all"><button class="btn">Update plan</button></div>
 </form>
</div>

<div class="panel"><h2>My trainers</h2><div class="table-wrap"><table><thead><tr><th>Trainer</th><th>Specialization</th><th>Phone</th><th>Assigned</th></tr></thead><tbody><?php foreach($myTrainers as $mt): ?><tr><td><?= e($mt['name']) ?></td><td><?= e($mt['specialization'] ?? '—') ?></td><td><?= e($mt['phone'] ?? '—') ?></td><td><?= e($mt['assigned_date']) ?></td></tr><?php endforeach; ?><?php if(!$myTrainers): ?><tr><td colspan="4" class="empty">No trainers assigned yet.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="panel"><h2>My payment history</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Note</th></tr></thead><tbody><?php foreach($payments as $p): ?><tr><td><?= e($p['payment_date']) ?></td><td>৳<?= number_format($p['amount'],2) ?></td><td><?= e($p['method']) ?></td><td><?= e($p['note']) ?></td></tr><?php endforeach; ?><?php if(!$payments): ?><tr><td colspan="4" class="empty">No payment history.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>
```[cite: 4, 9, 14]

