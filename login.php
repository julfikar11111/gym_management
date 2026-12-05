<?php
require_once __DIR__.'/includes/auth.php';
if (current_user()) { header('Location: dashboard.php'); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
 $stmt=$pdo->prepare("SELECT user_id,name,email,password,role FROM users WHERE email=?");
 $stmt->execute([$email]); $user=$stmt->fetch();
 if ($user && password_verify($password,$user['password'])) {
   session_regenerate_id(true);
   unset($user['password']); $_SESSION['user']=$user;
   header('Location: dashboard.php'); exit;
 }
 $error='Invalid email or password.';
}
$pageTitle='Login'; require __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><form class="panel auth-card" method="post">
<h1>Welcome back</h1><p class="muted">Sign in to your GymPro account.</p>
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Email<input type="email" name="email" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<?php if($error): ?><p class="error-text"><?= e($error) ?></p><?php endif; ?>
<button class="btn full">Sign in</button><p class="muted center">New here? <a href="register.php">Create an account</a></p>
</form></div>
<?php require __DIR__.'/includes/footer.php'; ?>
