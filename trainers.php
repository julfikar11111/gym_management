<?php
require_once __DIR__.'/includes/auth.php'; require_role(['admin','staff']); verify_csrf(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $action=$_POST['action']??'';
  if($action==='create' && is_admin()){
   $name=trim($_POST['name']);$email=strtolower(trim($_POST['email']));$pass=$_POST['password'];if(strlen($pass)<8||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException();
   $pdo->beginTransaction();$s=$pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'staff')");$s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);$uid=$pdo->lastInsertId();
   $s=$pdo->prepare("INSERT INTO trainers(user_id,specialization,salary,phone) VALUES(?,?,?,?)");$s->execute([$uid,trim($_POST['specialization']), (float)$_POST['salary'],trim($_POST['phone'])?:null]);$pdo->commit();flash('Trainer created.');
  }elseif($action==='update'&&is_admin()){
   $s=$pdo->prepare("UPDATE trainers SET specialization=?,salary=?,phone=? WHERE trainer_id=?");$s->execute([trim($_POST['specialization']),(float)$_POST['salary'],trim($_POST['phone'])?:null,(int)$_POST['trainer_id']]);flash('Trainer updated.');
  }elseif($action==='delete'&&is_admin()){
   $s=$pdo->prepare("SELECT user_id FROM trainers WHERE trainer_id=?");$s->execute([(int)$_POST['trainer_id']]);$uid=$s->fetchColumn();if($uid){$s=$pdo->prepare("DELETE FROM users WHERE user_id=?");$s->execute([$uid]);}flash('Trainer deleted.');
  }
  header('Location: trainers.php');exit;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error='Unable to save trainer. Check email uniqueness and trainer assignments.';}
}
$q=trim($_GET['q']??'');$s=$pdo->prepare("SELECT t.*,u.name,u.email FROM trainers t JOIN users u ON t.user_id=u.user_id WHERE u.name LIKE ? OR t.specialization LIKE ? ORDER BY u.name");$s->execute(["%$q%","%$q%"]);$rows=$s->fetchAll();
$membersByTrainer = [];
if ($rows) {
 $trainerIds = array_column($rows, 'trainer_id');
 $placeholders = implode(',', array_fill(0, count($trainerIds), '?'));
 $mStmt = $pdo->prepare("
  SELECT mt.trainer_id, u.name AS member_name, p.plan_name, mt.assigned_date
  FROM member_trainers mt
  JOIN members m ON mt.member_id = m.member_id
  JOIN users u ON m.user_id = u.user_id
  JOIN plans p ON m.plan_id = p.plan_id
  WHERE mt.trainer_id IN ($placeholders)
  ORDER BY u.name ASC
 ");
 $mStmt->execute($trainerIds);
 foreach ($mStmt->fetchAll() as $assigned) {
  $membersByTrainer[(int)$assigned['trainer_id']][] = $assigned;
 }
}
$pageTitle='Trainers';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">TEAM</p><h1>Trainers</h1><p class="muted">Manage trainers and their specializations.</p></div></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if(is_admin()): ?><form class="panel form-grid" method="post"><h2 class="span-all">Add trainer</h2><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create"><label>Name<input name="name" required></label><label>Email<input type="email" name="email" required></label><label>Password (8+ chars)<input type="password" name="password" minlength="8" required></label><label>Specialization<input name="specialization"></label><label>Salary<input type="number" name="salary" min="0" step=".01" value="0"></label><label>Phone<input name="phone"></label><button class="btn">Create trainer</button></form><?php endif; ?>
<form class="searchbar" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Search trainer or specialization"><button class="btn btn-outline">Search</button></form>
<div class="panel table-wrap"><table><thead><tr><th>Trainer</th><th>Specialization</th><th>Salary</th><th>Phone</th><th>Assigned Members</th><?php if(is_admin()): ?><th>Manage</th><?php endif; ?></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><strong><?= e($r['name']) ?></strong><small><?= e($r['email']) ?></small></td><td><?= e($r['specialization']) ?></td><td>৳<?= number_format($r['salary'],2) ?></td><td><?= e($r['phone']) ?></td>
<td>
 <?php $tMembers = $membersByTrainer[(int)$r['trainer_id']] ?? []; ?>
 <?php if (!$tMembers): ?>
  <span class="muted">None</span>
 <?php else: ?>
  <?php foreach ($tMembers as $tm): ?>
   <div style="margin-bottom:4px;">
    <span class="pill"><?= e($tm['member_name']) ?></span>
    <small><?= e($tm['plan_name']) ?> · since <?= e($tm['assigned_date']) ?></small>
   </div>
  <?php endforeach; ?>
 <?php endif; ?>
</td>
<?php if(is_admin()): ?><td><details><summary>Edit</summary><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="trainer_id" value="<?= $r['trainer_id'] ?>"><label>Specialization<input name="specialization" value="<?= e($r['specialization']) ?>"></label><label>Salary<input type="number" name="salary" min="0" step=".01" value="<?= e($r['salary']) ?>"></label><label>Phone<input name="phone" value="<?= e($r['phone']) ?>"></label><button class="btn btn-small">Save</button></form><form method="post" data-confirm="Delete this trainer?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="trainer_id" value="<?= $r['trainer_id'] ?>"><button class="btn btn-danger btn-small">Delete</button></form></details></td><?php endif; ?></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="6" class="empty">No trainers found.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require __DIR__.'/includes/footer.php'; ?>