<?php
require_once __DIR__.'/includes/auth.php';
if (current_user()) { header('Location: dashboard.php'); exit; }
$plans=$pdo->query("SELECT plan_id,plan_name FROM plans ORDER BY price")->fetchAll();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??''));
 $phone=trim($_POST['phone']??''); $password=$_POST['password']??'';
 $plan=(int)($_POST['plan_id']??0);
 if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8 || !$plan) {
   $error='Complete all fields. Password must contain at least 8 characters.';
 } else {
  try {
   $pdo->beginTransaction();
   $stmt=$pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'member')");
   $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
   $uid=(int)$pdo->lastInsertId();
   $p=$pdo->prepare("SELECT duration_months FROM plans WHERE plan_id=?"); $p->execute([$plan]); $duration=$p->fetchColumn();
   if (!$duration) throw new RuntimeException('Invalid plan.');
   $stmt=$pdo->prepare("INSERT INTO members(user_id,plan_id,phone,join_date,expiry_date) VALUES(?,?,?,?,DATE_ADD(CURDATE(), INTERVAL ? MONTH))");
   $stmt->execute([$uid,$plan,$phone ?: null,date('Y-m-d'),(int)$duration]);
   $pdo->commit(); flash('Registration successful. You can now log in.');
   header('Location: login.php'); exit;
  } catch (Throwable $e) {
   if ($pdo->inTransaction()) $pdo->rollBack();
   $error='Registration failed. This email may already be registered.';
  }
 }
}
$pageTitle='Member Registration'; require __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><form class="panel auth-card" method="post">
<h1>Become a member</h1><p class="muted">Create your member account.</p>
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Full name<input name="name" required maxlength="100" value="<?= e($_POST['name']??'') ?>"></label>
<label>Email<input type="email" name="email" required maxlength="150" value="<?= e($_POST['email']??'') ?>"></label>
<label>Phone<input name="phone" maxlength="25" value="<?= e($_POST['phone']??'') ?>"></label>
<label>Membership plan<select name="plan_id" required><option value="">Select a plan</option><?php foreach($plans as $p): ?><option value="<?= $p['plan_id'] ?>" <?= (($_POST['plan_id']??'')==$p['plan_id'])?'selected':'' ?>><?= e($p['plan_name']) ?></option><?php endforeach; ?></select></label>
<label>Password (minimum 8 characters)<input type="password" name="password" minlength="8" required></label>
<?php if($error): ?><p class="error-text"><?= e($error) ?></p><?php endif; ?>
<button class="btn full">Register</button><p class="muted center">Already registered? <a href="login.php">Login</a></p>
</form></div>
<?php require __DIR__.'/includes/footer.php'; ?>
