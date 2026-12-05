<?php
require_once __DIR__.'/includes/auth.php'; require_login(); verify_csrf();$role=current_user()['role'];$error='';
if($_SERVER['REQUEST_METHOD']==='POST' && in_array($role,['admin','staff'],true)){
 try{
  $action=$_POST['action']??'';
  if($action==='checkin'){
   $mid=(int)$_POST['member_id'];$s=$pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id=? AND check_out IS NULL");$s->execute([$mid]);if($s->fetchColumn())throw new RuntimeException('This member already has an open check-in.');
   $s=$pdo->prepare("INSERT INTO attendance(member_id) VALUES(?)");$s->execute([$mid]);flash('Check-in recorded.');
  }elseif($action==='checkout'){
   $s=$pdo->prepare("UPDATE attendance SET check_out=NOW() WHERE attendance_id=? AND check_out IS NULL");$s->execute([(int)$_POST['attendance_id']]);flash('Check-out recorded.');
  }elseif($action==='delete'&&is_admin()){
   $s=$pdo->prepare("DELETE FROM attendance WHERE attendance_id=?");$s->execute([(int)$_POST['attendance_id']]);flash('Attendance deleted.');
  }
  header('Location: attendance.php');exit;
 }catch(Throwable $e){$error=$e instanceof RuntimeException?$e->getMessage():'Attendance operation failed.';}
}
$members=$pdo->query("SELECT m.member_id,u.name FROM members m JOIN users u ON m.user_id=u.user_id ORDER BY u.name")->fetchAll();
if($role==='member'){
 $s=$pdo->prepare("SELECT a.*,u.name FROM attendance a JOIN members m ON a.member_id=m.member_id JOIN users u ON m.user_id=u.user_id WHERE m.user_id=? ORDER BY a.check_in DESC LIMIT 100");$s->execute([current_user()['user_id']]);
}else{
 $q=trim($_GET['q']??'');$s=$pdo->prepare("SELECT a.*,u.name FROM attendance a JOIN members m ON a.member_id=m.member_id JOIN users u ON m.user_id=u.user_id WHERE u.name LIKE ? ORDER BY a.check_in DESC LIMIT 200");$s->execute(["%$q%"]);
}
$rows=$s->fetchAll();$pageTitle='Attendance';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">VISIT RECORDS</p><h1>Attendance</h1><p class="muted">Track member check-ins and check-outs.</p></div></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if(in_array($role,['admin','staff'],true)): ?><div class="two-col"><form class="panel" method="post"><h2>Check in member</h2><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="checkin"><label>Member<select name="member_id" required><option value="">Select member</option><?php foreach($members as $m): ?><option value="<?= $m['member_id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></label><button class="btn">Record check-in</button></form><form class="panel searchbar" method="get"><input name="q" value="<?= e($_GET['q']??'') ?>" placeholder="Search member"><button class="btn btn-outline">Search</button></form></div><?php endif; ?>
<div class="panel table-wrap"><table><thead><tr><th>Member</th><th>Check-in</th><th>Check-out</th><?php if(in_array($role,['admin','staff'],true)): ?><th>Actions</th><?php endif; ?></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['check_in']) ?></td><td><?= e($r['check_out']??'In gym') ?></td><?php if(in_array($role,['admin','staff'],true)): ?><td><?php if(!$r['check_out']): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="checkout"><input type="hidden" name="attendance_id" value="<?= $r['attendance_id'] ?>"><button class="btn btn-small">Check out</button></form><?php endif; ?><?php if(is_admin()): ?><form method="post" data-confirm="Delete attendance record?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="attendance_id" value="<?= $r['attendance_id'] ?>"><button class="btn btn-danger btn-small">Delete</button></form><?php endif; ?></td><?php endif; ?></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="4" class="empty">No attendance records.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__.'/includes/footer.php'; ?>
