<?php
require_once __DIR__.'/includes/auth.php'; require_role(['admin','staff']); verify_csrf();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $action=$_POST['action']??'';
 try {
  if($action==='create') {
   $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $phone=trim($_POST['phone']??''); $plan=(int)($_POST['plan_id']??0); $pass=$_POST['password']??'';
   if(!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<8 || !$plan) throw new RuntimeException('Provide valid member details and a password of at least 8 characters.');
   $pdo->beginTransaction();
   $s=$pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'member')"); $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]); $uid=$pdo->lastInsertId();
   $s=$pdo->prepare("SELECT duration_months FROM plans WHERE plan_id=?"); $s->execute([$plan]); $duration=$s->fetchColumn(); if(!$duration) throw new RuntimeException('Select a valid plan.');
   $s=$pdo->prepare("INSERT INTO members(user_id,plan_id,phone,join_date,expiry_date) VALUES(?,?,?,?,DATE_ADD(CURDATE(),INTERVAL ? MONTH))");
   $s->execute([$uid,$plan,$phone?:null,date('Y-m-d'),(int)$duration]); $pdo->commit(); flash('Member created successfully.');
  } elseif($action==='update') {
   $id=(int)$_POST['member_id'];
   $plan=(int)$_POST['plan_id'];
   $status=$_POST['status']==='inactive'?'inactive':'active';
   $phone=trim($_POST['phone']??'');
   $resetExpiry=!empty($_POST['reset_expiry']);

   $curStmt=$pdo->prepare("SELECT plan_id, expiry_date FROM members WHERE member_id=?");
   $curStmt->execute([$id]);
   $currentMember=$curStmt->fetch();
   if(!$currentMember) throw new RuntimeException('Member not found.');

   $planChanged=((int)$currentMember['plan_id'] !== $plan);
   if($planChanged && !is_admin()) {
    throw new RuntimeException('Only an admin can change a member plan.');
   }

   if($planChanged || $resetExpiry) {
    $pStmt=$pdo->prepare("SELECT duration_months FROM plans WHERE plan_id=?");
    $pStmt->execute([$plan]);
    $duration=$pStmt->fetchColumn();
    if(!$duration) throw new RuntimeException('Select a valid plan.');

    $baseDate=(!$resetExpiry && !empty($currentMember['expiry_date']) && $currentMember['expiry_date'] >= date('Y-m-d'))
     ? $currentMember['expiry_date']
     : date('Y-m-d');

    $expStmt=$pdo->prepare("SELECT DATE_ADD(?, INTERVAL ? MONTH)");
    $expStmt->execute([$baseDate, (int)$duration]);
    $newExpiry=$expStmt->fetchColumn();

    $s=$pdo->prepare("UPDATE members SET plan_id=?,expiry_date=?,status=?,phone=? WHERE member_id=?");
    $s->execute([$plan,$newExpiry,$status,$phone?:null,$id]);
    flash($planChanged ? 'Member plan and expiry date updated.' : 'Member updated and expiry recalculated.');
   } else {
    $s=$pdo->prepare("UPDATE members SET status=?,phone=? WHERE member_id=?");
    $s->execute([$status,$phone?:null,$id]);
    flash('Member updated.');
   }
  } elseif($action==='delete' && is_admin()) {
   $id=(int)$_POST['member_id']; $s=$pdo->prepare("SELECT user_id FROM members WHERE member_id=?"); $s->execute([$id]); $uid=$s->fetchColumn();
   if($uid){$s=$pdo->prepare("DELETE FROM users WHERE user_id=?");$s->execute([$uid]);} flash('Member and login account deleted.');
  } elseif ($action === 'assign_trainer' && is_admin()) {
   $mid = (int)($_POST['member_id'] ?? 0);
   $tid = (int)($_POST['trainer_id'] ?? 0);
   if (!$mid || !$tid) throw new RuntimeException('Select both a member and a trainer.');

   $chkM = $pdo->prepare("SELECT member_id FROM members WHERE member_id=?");
   $chkM->execute([$mid]);
   if (!$chkM->fetchColumn()) throw new RuntimeException('Invalid member selected.');

   $chkT = $pdo->prepare("SELECT trainer_id FROM trainers WHERE trainer_id=?");
   $chkT->execute([$tid]);
   if (!$chkT->fetchColumn()) throw new RuntimeException('Invalid trainer selected.');

   $ins = $pdo->prepare("INSERT IGNORE INTO member_trainers(member_id, trainer_id, assigned_date) VALUES(?, ?, CURDATE())");
   $ins->execute([$mid, $tid]);
   flash('Trainer assigned to member.');
  } elseif ($action === 'unassign_trainer' && is_admin()) {
   $mtId = (int)($_POST['assignment_id'] ?? 0);
   $del = $pdo->prepare("DELETE FROM member_trainers WHERE id=?");
   $del->execute([$mtId]);
   flash('Trainer removed from member.');
  }
  header('Location: members.php'); exit;
 } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); $error=$e instanceof RuntimeException?$e->getMessage():'Could not save member. Check for duplicate email or related records.'; }
}
$q=trim($_GET['q']??''); $planFilter=(int)($_GET['plan']??0); $sort=$_GET['sort']??'newest';
$order=['name'=>'u.name ASC','oldest'=>'m.join_date ASC','newest'=>'m.join_date DESC','expiry'=>'m.expiry_date ASC'][$sort]??'m.join_date DESC';
$sql="SELECT m.*,u.name,u.email,p.plan_name FROM members m JOIN users u ON m.user_id=u.user_id JOIN plans p ON m.plan_id=p.plan_id WHERE (u.name LIKE ? OR u.email LIKE ? OR m.phone LIKE ?)";
$params=["%$q%","%$q%","%$q%"];
if($planFilter){$sql.=" AND m.plan_id=?";$params[]=$planFilter;}
$sql.=" ORDER BY $order";
$s=$pdo->prepare($sql);$s->execute($params);$rows=$s->fetchAll();$plans=$pdo->query("SELECT * FROM plans ORDER BY price")->fetchAll();
$trainers = $pdo->query("
 SELECT t.trainer_id, u.name, t.specialization
 FROM trainers t
 JOIN users u ON t.user_id = u.user_id
 ORDER BY u.name
")->fetchAll();

$assignmentsByMember = [];
if ($rows) {
 $memberIds = array_column($rows, 'member_id');
 $placeholders = implode(',', array_fill(0, count($memberIds), '?'));
 $aStmt = $pdo->prepare("
  SELECT mt.id AS assignment_id, mt.member_id, mt.trainer_id, mt.assigned_date,
         u.name AS trainer_name, t.specialization
  FROM member_trainers mt
  JOIN trainers t ON mt.trainer_id = t.trainer_id
  JOIN users u ON t.user_id = u.user_id
  WHERE mt.member_id IN ($placeholders)
  ORDER BY u.name
 ");
 $aStmt->execute($memberIds);
 foreach ($aStmt->fetchAll() as $a) {
  $assignmentsByMember[(int)$a['member_id']][] = $a;
 }
}
$pageTitle='Members'; require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">MEMBER MANAGEMENT</p><h1>Members</h1><p class="muted">Create, search, update and manage gym members.</p></div></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="two-col">
<form class="panel" method="post"><h2>Add member</h2><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create">
<label>Full name<input name="name" required></label><label>Email<input type="email" name="email" required></label><label>Phone<input name="phone"></label>
<label>Temporary password (8+ chars)<input type="password" name="password" minlength="8" required></label>
<label>Plan<select name="plan_id" required><option value="">Choose plan</option><?php foreach($plans as $p): ?><option value="<?= $p['plan_id'] ?>"><?= e($p['plan_name']) ?> — ৳<?= e($p['price']) ?></option><?php endforeach; ?></select></label>
<button class="btn">Add member</button></form>
<div class="panel"><h2>Search & filter</h2><form method="get" class="form-stack"><label>Name, email or phone<input name="q" value="<?= e($q) ?>" placeholder="Search members..."></label><label>Plan<select name="plan"><option value="0">All plans</option><?php foreach($plans as $p): ?><option value="<?= $p['plan_id'] ?>" <?= $planFilter===$p['plan_id']?'selected':'' ?>><?= e($p['plan_name']) ?></option><?php endforeach; ?></select></label><label>Sort by<select name="sort"><?php foreach(['newest'=>'Newest joined','oldest'=>'Oldest joined','name'=>'Name A-Z','expiry'=>'Expiry date'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $sort===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label><button class="btn btn-outline">Apply filters</button></form></div>
</div>
<?php if (is_admin()): ?>
<form class="panel form-grid" method="post">
 <h2 class="span-all">Assign trainer to member</h2>
 <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
 <input type="hidden" name="action" value="assign_trainer">
 <label>Member
  <select name="member_id" required>
   <option value="">Choose member</option>
   <?php foreach ($rows as $m): ?>
    <option value="<?= (int)$m['member_id'] ?>"><?= e($m['name']) ?> (<?= e($m['email']) ?>)</option>
   <?php endforeach; ?>
  </select>
 </label>
 <label>Trainer
  <select name="trainer_id" required>
   <option value="">Choose trainer</option>
   <?php foreach ($trainers as $t): ?>
    <option value="<?= (int)$t['trainer_id'] ?>">
     <?= e($t['name']) ?><?= $t['specialization'] ? ' — ' . e($t['specialization']) : '' ?>
    </option>
   <?php endforeach; ?>
  </select>
 </label>
 <div class="span-all"><button class="btn">Assign trainer</button></div>
</form>
<?php endif; ?>
<div class="panel"><div class="panel-heading"><h2>Member directory <span class="count"><?= count($rows) ?></span></h2></div><div class="table-wrap"><table><thead><tr><th>Member</th><th>Plan</th><th>Phone</th><th>Expiry</th><th>Status</th><th>Trainers</th><th>Update</th><?php if(is_admin()): ?><th>Delete</th><?php endif; ?></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><strong><?= e($r['name']) ?></strong><small><?= e($r['email']) ?></small></td><td><?= e($r['plan_name']) ?></td><td><?= e($r['phone']??'—') ?></td><td><?= e($r['expiry_date']) ?></td><td><span class="pill <?= $r['status']==='active'?'success':'muted-pill' ?>"><?= e($r['status']) ?></span></td>
<td>
 <?php $mTrainers = $assignmentsByMember[(int)$r['member_id']] ?? []; ?>
 <?php if (!$mTrainers): ?>
  <span class="muted">None</span>
 <?php else: ?>
  <?php foreach ($mTrainers as $mt): ?>
   <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">
    <span class="pill"><?= e($mt['trainer_name']) ?></span>
    <?php if (is_admin()): ?>
     <form method="post" style="display:inline;" data-confirm="Remove this trainer from the member?">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="unassign_trainer">
      <input type="hidden" name="assignment_id" value="<?= (int)$mt['assignment_id'] ?>">
      <button class="btn btn-danger btn-small" title="Remove">×</button>
     </form>
    <?php endif; ?>
   </div>
  <?php endforeach; ?>
 <?php endif; ?>
</td>
<td><form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="member_id" value="<?= $r['member_id'] ?>"><select name="plan_id" <?= is_admin()?'':'disabled' ?>><?php foreach($plans as $p): ?><option value="<?= $p['plan_id'] ?>" <?= $p['plan_id']==$r['plan_id']?'selected':'' ?>><?= e($p['plan_name']) ?></option><?php endforeach; ?></select><?php if(!is_admin()): ?><input type="hidden" name="plan_id" value="<?= $r['plan_id'] ?>"><?php endif; ?><select name="status"><option value="active" <?= $r['status']==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $r['status']==='inactive'?'selected':'' ?>>Inactive</option></select><input name="phone" value="<?= e($r['phone']) ?>" placeholder="Phone"><?php if(is_admin()): ?><label style="flex-direction:row;align-items:center;gap:4px;margin:0;font-weight:500;font-size:.75rem;" title="Start new plan duration from today instead of stacking on current expiry"><input type="checkbox" name="reset_expiry" value="1" style="width:auto;">From today</label><?php endif; ?><button class="btn btn-small">Save</button></form></td>
<?php if(is_admin()): ?><td><form method="post" data-confirm="Delete this member and their user account?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="member_id" value="<?= $r['member_id'] ?>"><button class="btn btn-danger btn-small">Delete</button></form></td><?php endif; ?></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="8" class="empty">No members found.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>