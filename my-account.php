<?php
require_once __DIR__.'/includes/auth.php';require_role(['member']);
$s=$pdo->prepare("SELECT m.*,p.plan_name,p.price,u.email,u.name FROM members m JOIN plans p ON m.plan_id=p.plan_id JOIN users u ON m.user_id=u.user_id WHERE m.user_id=?");$s->execute([current_user()['user_id']]);$m=$s->fetch();
if(!$m){flash('Member profile not found.','error');header('Location: dashboard.php');exit;}
$s=$pdo->prepare("CALL GetMemberPayments(?)");$s->execute([$m['member_id']]);$payments=$s->fetchAll();$s->closeCursor();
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
$pageTitle='My Account';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">YOUR MEMBERSHIP</p><h1>My account</h1></div></div>
<div class="panel profile-card"><div class="avatar"><?= e(strtoupper(substr($m['name'],0,1))) ?></div><div><h2><?= e($m['name']) ?></h2><p class="muted"><?= e($m['email']) ?></p><span class="pill"><?= e($m['plan_name']) ?></span></div><div class="profile-meta"><small>Member since</small><strong><?= e($m['join_date']) ?></strong><small>Expires</small><strong><?= e($m['expiry_date']) ?></strong></div></div>
<div class="panel"><h2>My trainers</h2><div class="table-wrap"><table><thead><tr><th>Trainer</th><th>Specialization</th><th>Phone</th><th>Assigned</th></tr></thead><tbody><?php foreach($myTrainers as $mt): ?><tr><td><?= e($mt['name']) ?></td><td><?= e($mt['specialization'] ?? '—') ?></td><td><?= e($mt['phone'] ?? '—') ?></td><td><?= e($mt['assigned_date']) ?></td></tr><?php endforeach; ?><?php if(!$myTrainers): ?><tr><td colspan="4" class="empty">No trainers assigned yet.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="panel"><h2>My payment history</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Note</th></tr></thead><tbody><?php foreach($payments as $p): ?><tr><td><?= e($p['payment_date']) ?></td><td>৳<?= number_format($p['amount'],2) ?></td><td><?= e($p['method']) ?></td><td><?= e($p['note']) ?></td></tr><?php endforeach; ?><?php if(!$payments): ?><tr><td colspan="4" class="empty">No payment history.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>