<?php
require_once __DIR__.'/includes/auth.php'; require_login();
$pageTitle='Dashboard'; require __DIR__.'/includes/header.php';
$role=current_user()['role'];
if (in_array($role,['admin','staff'],true)) {
 $stats=[
  ['Total members',(int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn(),'♧'],
  ['Active members',(int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='active' AND expiry_date>=CURDATE()")->fetchColumn(),'✓'],
  ['Revenue (all time)','৳'.number_format((float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn(),2),'৳'],
  ["Today's check-ins",(int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE DATE(check_in)=CURDATE()")->fetchColumn(),'↗']
 ];
 $recent=$pdo->query("SELECT u.name,p.amount,p.payment_date,p.method FROM payments p JOIN members m ON p.member_id=m.member_id JOIN users u ON m.user_id=u.user_id ORDER BY p.payment_id DESC LIMIT 6")->fetchAll();
?>
<div class="page-heading"><div><p class="eyebrow">OVERVIEW</p><h1>Dashboard</h1><p class="muted">Welcome, <?= e(current_user()['name']) ?>. Here's what's happening at your gym.</p></div><span class="pill"><?= e(ucfirst($role)) ?> access</span></div>
<div class="stats-grid"><?php foreach($stats as [$label,$value,$icon]): ?><div class="stat-card"><span class="stat-icon"><?= e($icon) ?></span><p><?= e($label) ?></p><h2><?= e($value) ?></h2></div><?php endforeach; ?></div>
<div class="panel"><div class="panel-heading"><h2>Recent payments</h2><a href="payments.php">View all →</a></div>
<div class="table-wrap"><table><thead><tr><th>Member</th><th>Amount</th><th>Date</th><th>Method</th></tr></thead><tbody>
<?php foreach($recent as $r): ?><tr><td><?= e($r['name']) ?></td><td>৳<?= number_format($r['amount'],2) ?></td><td><?= e($r['payment_date']) ?></td><td><span class="pill"><?= e($r['method']) ?></span></td></tr><?php endforeach; ?>
<?php if(!$recent): ?><tr><td colspan="4" class="empty">No payments yet.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php } else {
 $stmt=$pdo->prepare("SELECT m.*,p.plan_name,p.price FROM members m JOIN plans p ON m.plan_id=p.plan_id WHERE m.user_id=?"); $stmt->execute([current_user()['user_id']]); $member=$stmt->fetch();
 if($member) {
  $stmt=$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE member_id=?"); $stmt->execute([$member['member_id']]); $paid=$stmt->fetchColumn();
  $stmt=$pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id=?"); $stmt->execute([$member['member_id']]); $visits=$stmt->fetchColumn();
 ?>
 <div class="page-heading"><div><p class="eyebrow">MEMBER PORTAL</p><h1>Hello, <?= e(current_user()['name']) ?>!</h1><p class="muted">Here's your membership summary.</p></div><span class="pill success"><?= e(ucfirst($member['status'])) ?></span></div>
 <div class="stats-grid"><div class="stat-card"><p>Membership plan</p><h2><?= e($member['plan_name']) ?></h2></div><div class="stat-card"><p>Expires on</p><h2><?= e($member['expiry_date']) ?></h2></div><div class="stat-card"><p>Total paid</p><h2>৳<?= number_format($paid,2) ?></h2></div><div class="stat-card"><p>Total visits</p><h2><?= (int)$visits ?></h2></div></div>
 <div class="panel"><h2>Quick links</h2><div class="actions"><a class="btn" href="my-account.php">View account & payments</a><a class="btn btn-outline" href="attendance.php">My attendance</a></div></div>
 <?php } else { echo '<div class="panel">Member profile not found. Contact gym staff.</div>'; }
}
require __DIR__.'/includes/footer.php'; ?>
