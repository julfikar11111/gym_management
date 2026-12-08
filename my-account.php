<?php
require_once __DIR__.'/includes/auth.php'; require_role(['admin','staff']); verify_csrf(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!is_admin()) throw new RuntimeException('Only an admin can manage plans.');
  $action=$_POST['action']??'';
  if($action==='create'){
   $name=trim($_POST['plan_name']??'');
   $price=(float)($_POST['price']??-1);
   $duration=(int)($_POST['duration_months']??0);
   $desc=trim($_POST['description']??'')?:null;
   if(!$name || $price<0 || $duration<1) throw new RuntimeException('Enter a plan name, non-negative price, and duration of at least 1 month.');
   $s=$pdo->prepare("INSERT INTO plans(plan_name,price,duration_months,description) VALUES(?,?,?,?)");
   $s->execute([$name,$price,$duration,$desc]); flash('Plan added.');
  } elseif($action==='update'){
   $id=(int)($_POST['plan_id']??0);
   $name=trim($_POST['plan_name']??'');
   $price=(float)($_POST['price']??-1);
   $duration=(int)($_POST['duration_months']??0);
   $desc=trim($_POST['description']??'')?:null;
   if(!$id || !$name || $price<0 || $duration<1) throw new RuntimeException('Enter a valid plan name, non-negative price, and duration of at least 1 month.');
   $s=$pdo->prepare("UPDATE plans SET plan_name=?,price=?,duration_months=?,description=? WHERE plan_id=?");
   $s->execute([$name,$price,$duration,$desc,$id]); flash('Plan updated.');
  } elseif($action==='delete'){
   $s=$pdo->prepare("DELETE FROM plans WHERE plan_id=?");
   $s->execute([(int)($_POST['plan_id']??0)]); flash('Plan deleted.');
  }
  header('Location: plans.php');exit;
 }catch(Throwable $e){
  $error=$e instanceof RuntimeException?$e->getMessage():'Unable to save plan. Ensure the name is unique and no members are using a plan being deleted.';
 }
}
$plans=$pdo->query("SELECT p.*,COUNT(m.member_id) AS member_count FROM plans p LEFT JOIN members m ON p.plan_id=m.plan_id GROUP BY p.plan_id ORDER BY p.price")->fetchAll();
$pageTitle='Plans';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">MEMBERSHIPS</p><h1>Plans & pricing</h1><p class="muted">Manage gym membership packages.</p></div></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if(is_admin()): ?><form class="panel form-grid" method="post"><h2 class="span-all">Create plan</h2><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create"><label>Plan name<input name="plan_name" maxlength="100" required></label><label>Price (৳)<input type="number" name="price" min="0" step=".01" required></label><label>Duration (months)<input type="number" name="duration_months" min="1" required></label><label>Description<input name="description" maxlength="255"></label><button class="btn">Add plan</button></form><?php endif; ?>
<div class="plan-grid"><?php foreach($plans as $p): ?><article class="panel plan-card"><span class="pill"><?= (int)$p['duration_months'] ?> month(s)</span><h2><?= e($p['plan_name']) ?></h2><div class="price">৳<?= number_format($p['price'],2) ?></div><p class="muted"><?= e($p['description']??'Gym membership access') ?></p><p class="muted"><?= (int)$p['member_count'] ?> members enrolled</p>
<?php if(is_admin()): ?><details><summary>Edit plan</summary><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="plan_id" value="<?= (int)$p['plan_id'] ?>"><label>Name<input name="plan_name" value="<?= e($p['plan_name']) ?>" maxlength="100" required></label><label>Price<input type="number" name="price" value="<?= e($p['price']) ?>" min="0" step=".01" required></label><label>Duration<input type="number" name="duration_months" value="<?= e($p['duration_months']) ?>" min="1" required></label><label>Description<input name="description" value="<?= e($p['description']) ?>" maxlength="255"></label><button class="btn btn-small">Save</button></form><form method="post" data-confirm="Delete this plan? It cannot be deleted while members use it."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="plan_id" value="<?= (int)$p['plan_id'] ?>"><button class="btn btn-danger btn-small">Delete plan</button></form></details><?php endif; ?></article><?php endforeach; ?></div>
<?php require __DIR__.'/includes/footer.php'; ?>