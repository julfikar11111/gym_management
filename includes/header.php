<?php require_once __DIR__.'/auth.php'; $pageTitle = $pageTitle ?? 'Gym Management'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Gym Management</title>
<link rel="stylesheet" href="/gym-management/assets/style.css">
<script defer src="/gym-management/assets/app.js"></script>
</head>
<body>
<header class="topbar">
  <a class="brand" href="/gym-management/index.php">GYM<span>PRO</span></a>
  <nav>
    <?php if (current_user()): ?>
      <a href="/gym-management/dashboard.php">Dashboard</a>
      <?php if (in_array(current_user()['role'], ['admin','staff'], true)): ?>
        <a href="/gym-management/members.php">Members</a>
        <a href="/gym-management/trainers.php">Trainers</a>
        <a href="/gym-management/plans.php">Plans</a>
        <a href="/gym-management/payments.php">Payments</a>
        <a href="/gym-management/attendance.php">Attendance</a>
        <?php if (is_admin()): ?>
          <a href="/gym-management/validate-payment.php">Validate Payment</a>
          <a href="/gym-management/setup.php">Create Admin</a>
        <?php endif; ?>
      <?php else: ?>
        <a href="/gym-management/my-account.php">My Account</a>
      <?php endif; ?>
      <span class="nav-user"><?= e(current_user()['name']) ?> · <?= e(ucfirst(current_user()['role'])) ?></span>
      <a class="nav-logout" href="/gym-management/logout.php">Logout</a>
    <?php else: ?>
      <a href="/gym-management/login.php">Login</a>
      <a class="btn btn-small" href="/gym-management/register.php">Join now</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php if (!empty($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert <?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endif; ?>
