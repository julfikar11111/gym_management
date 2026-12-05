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
   $id=(int)$_POST['member_id']; $plan=(int)$_POST['plan_id']; $status=$_POST['status']==='inactive'?'inactive':'active'; $phone=trim($_POST['phone']??'');
   $s=$pdo->prepare("UPDATE members SET plan_id=?,status=?,phone=? WHERE member_id=?"); $s->execute([$plan,$status,$phone?:null,$id]); flash('Member updated.');
  } elseif($action==='delete' && is_admin()) {
   $id=(int)$_POST['member_id']; $s=$pdo->prepare("SELECT user_id FROM members WHERE member_id=?"); $s->execute([$id]); $uid=$s->fetchColumn();
   if($uid){$s=$pdo->prepare("DELETE FROM users WHERE user_id=?");$s->execute([$uid]);} flash('Member and login account deleted.');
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
<div class="panel"><div class="panel-heading"><h2>Member directory <span class="count"><?= count($rows) ?></span></h2></div><div class="table-wrap"><table><thead><tr><th>Member</th><th>Plan</th><th>Phone</th><th>Expiry</th><th>Status</th><th>Update</th><?php if(is_admin()): ?><th>Delete</th><?php endif; ?></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><strong><?= e($r['name']) ?></strong><small><?= e($r['email']) ?></small></td><td><?= e($r['plan_name']) ?></td><td><?= e($r['phone']??'—') ?></td><td><?= e($r['expiry_date']) ?></td><td><span class="pill <?= $r['status']==='active'?'success':'muted-pill' ?>"><?= e($r['status']) ?></span></td>
<td><form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="member_id" value="<?= $r['member_id'] ?>"><select name="plan_id"><?php foreach($plans as $p): ?><option value="<?= $p['plan_id'] ?>" <?= $p['plan_id']==$r['plan_id']?'selected':'' ?>><?= e($p['plan_name']) ?></option><?php endforeach; ?></select><select name="status"><option value="active" <?= $r['status']==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $r['status']==='inactive'?'selected':'' ?>>Inactive</option></select><input name="phone" value="<?= e($r['phone']) ?>" placeholder="Phone"><button class="btn btn-small">Save</button></form></td>
<?php if(is_admin()): ?><td><form method="post" data-confirm="Delete this member and their user account?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="member_id" value="<?= $r['member_id'] ?>"><button class="btn btn-danger btn-small">Delete</button></form></td><?php endif; ?></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="7" class="empty">No members found.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>
