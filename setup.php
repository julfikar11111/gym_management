<?php
require_once __DIR__.'/includes/auth.php';
$count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$message = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if ($count > 0) {
        $message = 'Setup is locked because users already exist.';
    } else {
        $name=trim($_POST['name']??'');
        $email=trim(strtolower($_POST['email']??''));
        $password=$_POST['password']??'';
        if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) {
            $message='Enter a name, valid email and password with at least 8 characters.';
        } else {
            $stmt=$pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'admin')");
            $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            flash('Admin account created. Please log in.');
            header('Location: login.php'); exit;
        }
    }
}
$pageTitle='Initial Admin Setup'; require __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><form class="panel auth-card" method="post">
<h1>Initial admin setup</h1><p class="muted">Run this once after importing database.sql. It creates the first administrator securely.</p>
<?php if ($count>0): ?><div class="alert warning">An account already exists. Setup is disabled.</div>
<?php else: ?>
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Admin name<input name="name" required maxlength="100"></label>
<label>Admin email<input type="email" name="email" required maxlength="150"></label>
<label>Password (8+ characters)<input type="password" name="password" minlength="8" required></label>
<button class="btn full">Create administrator</button>
<?php endif; ?>
<?php if($message): ?><p class="error-text"><?= e($message) ?></p><?php endif; ?>
</form></div>
<?php require __DIR__.'/includes/footer.php'; ?>
