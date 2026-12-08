<?php
require_once __DIR__.'/includes/auth.php';
$count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$isFirstSetup = ($count === 0);
$canUseSetup = $isFirstSetup || is_admin();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$canUseSetup) {
        http_response_code(403);
        exit('Access denied: only an administrator can create additional admin accounts.');
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $message = 'Enter a name, valid email and password with at least 8 characters.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'admin')");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

            if ($isFirstSetup) {
                session_regenerate_id(true);
                flash('Initial admin account created. Please log in.');
                header('Location: login.php');
            } else {
                flash('New admin account created.');
                header('Location: setup.php');
            }
            exit;
        } catch (PDOException $e) {
            $message = 'Could not create admin account. That email may already be in use.';
        }
    }
}

$pageTitle = 'Admin Setup';
require __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><form class="panel auth-card" method="post">
<h1><?= $isFirstSetup ? 'Initial admin setup' : 'Create new admin' ?></h1>
<p class="muted"><?= $isFirstSetup ? 'Run this once to create the first administrator account.' : 'Create another administrator account.' ?></p>
<?php if (!$canUseSetup): ?>
  <div class="alert warning">An account already exists. Only a signed-in administrator can create new admin accounts.</div>
<?php else: ?>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label>Admin name<input name="name" required maxlength="100" value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Admin email<input type="email" name="email" required maxlength="150" value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Password (8+ characters)<input type="password" name="password" minlength="8" required></label>
  <button class="btn full"><?= $isFirstSetup ? 'Create administrator' : 'Create new admin' ?></button>
<?php endif; ?>
<?php if ($message): ?><p class="error-text"><?= e($message) ?></p><?php endif; ?>
</form></div>
<?php require __DIR__.'/includes/footer.php'; ?>
```[cite: 3, 4, 9, 11, 19]

Want to add a **Create Admin** link in the top navigation bar that only shows up when `is_admin()` is true?