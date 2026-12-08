<?php
require_once __DIR__.'/includes/auth.php';
require_role(['admin']);
verify_csrf();

$error = '';
$allowedMethods = ['Cash', 'Card', 'Online', 'Bank'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = (int)($_POST['request_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';

    try {
        if ($requestId <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
            throw new RuntimeException('Invalid validation action.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT pr.*, m.expiry_date, p.duration_months, p.price AS plan_price
            FROM payment_requests pr
            JOIN members m ON pr.member_id = m.member_id
            JOIN plans p ON pr.plan_id = p.plan_id
            WHERE pr.request_id = ? AND pr.status = 'pending'
            FOR UPDATE
        ");
        $stmt->execute([$requestId]);
        $req = $stmt->fetch();
        if (!$req) {
            throw new RuntimeException('Request is no longer pending or does not exist.');
        }

        $adminId = (int)current_user()['user_id'];

        if ($decision === 'approve') {
            $duration = (int)$req['duration_months'];
            $amount = (float)$req['amount'];
            if ($amount <= 0 && isset($req['plan_price'])) {
                $amount = (float)$req['plan_price'];
            }

            $method = trim((string)($req['method'] ?? 'Cash'));
            if (!in_array($method, $allowedMethods, true)) {
                $method = 'Cash';
            }

            $today = date('Y-m-d');
            $baseDate = (empty($req['start_from_today']) && !empty($req['expiry_date']) && $req['expiry_date'] >= $today)
                ? $req['expiry_date']
                : $today;

            $expStmt = $pdo->prepare("SELECT DATE_ADD(?, INTERVAL ? MONTH)");
            $expStmt->execute([$baseDate, $duration]);
            $newExpiry = $expStmt->fetchColumn();

            $updMember = $pdo->prepare("UPDATE members SET plan_id = ?, expiry_date = ?, status = 'active' WHERE member_id = ?");
            $updMember->execute([(int)$req['plan_id'], $newExpiry, (int)$req['member_id']]);

            if ($amount > 0) {
                try {
                    $payStmt = $pdo->prepare("CALL AddPayment(?, ?, ?)");
                    $payStmt->execute([(int)$req['member_id'], $amount, $method]);
                    while ($payStmt->nextRowset()) {
                        // Drain any result sets from stored procedure
                    }
                    $payStmt->closeCursor();
                } catch (PDOException $procErr) {
                    $insPay = $pdo->prepare("INSERT INTO payments(member_id, amount, payment_date, method) VALUES(?, ?, CURDATE(), ?)");
                    $insPay->execute([(int)$req['member_id'], $amount, $method]);
                }
            }

            $updReq = $pdo->prepare("
                UPDATE payment_requests
                SET status = 'approved', reviewed_at = NOW(), reviewed_by = ?
                WHERE request_id = ?
            ");
            $updReq->execute([$adminId, $requestId]);

            $pdo->commit();
            flash('Payment validated. Member plan and payment history have been updated.');
            header('Location: /gym-management/dashboard.php');
            exit;
        } else {
            $updReq = $pdo->prepare("
                UPDATE payment_requests
                SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ?
                WHERE request_id = ?
            ");
            $updReq->execute([$adminId, $requestId]);

            $pdo->commit();
            flash('Payment request marked as rejected.');
            header('Location: /gym-management/validate-payment.php');
            exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage() ?: 'Could not process validation.';
    }
}

$pendingStmt = $pdo->query("
    SELECT pr.*, u.name AS member_name, u.email, p.plan_name, p.duration_months
    FROM payment_requests pr
    JOIN members m ON pr.member_id = m.member_id
    JOIN users u ON m.user_id = u.user_id
    JOIN plans p ON pr.plan_id = p.plan_id
    WHERE pr.status = 'pending'
    ORDER BY pr.requested_at ASC
");
$pending = $pendingStmt->fetchAll();

$historyStmt = $pdo->query("
    SELECT pr.*, u.name AS member_name, p.plan_name, rev.name AS reviewer_name
    FROM payment_requests pr
    JOIN members m ON pr.member_id = m.member_id
    JOIN users u ON m.user_id = u.user_id
    JOIN plans p ON pr.plan_id = p.plan_id
    LEFT JOIN users rev ON pr.reviewed_by = rev.user_id
    WHERE pr.status <> 'pending'
    ORDER BY pr.reviewed_at DESC
    LIMIT 25
");
$history = $historyStmt->fetchAll();

$pageTitle = 'Validate Payment';
require __DIR__.'/includes/header.php';
?>
<div class="page-heading">
  <div>
    <p class="eyebrow">ADMIN APPROVAL</p>
    <h1>Validate member payments</h1>
    <p class="muted">Approve requests to record the payment and activate or renew the member's plan.</p>
  </div>
  <a class="btn btn-outline" href="/gym-management/dashboard.php">Back to Dashboard</a>
</div>

<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<div class="panel">
  <h2>Pending payment requests</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Submitted</th>
          <th>Member</th>
          <th>Plan</th>
          <th>Amount</th>
          <th>Method</th>
          <th>Start Rule</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pending as $row): ?>
          <tr>
            <td><?= e($row['requested_at']) ?></td>
            <td><strong><?= e($row['member_name']) ?></strong><br><span class="muted"><?= e($row['email']) ?></span></td>
            <td><?= e($row['plan_name']) ?> (<?= (int)$row['duration_months'] ?> mo)</td>
            <td>৳<?= number_format((float)$row['amount'], 2) ?></td>
            <td><?= e($row['method']) ?></td>
            <td><?= !empty($row['start_from_today']) ? 'From today' : 'Stack on expiry' ?></td>
            <td>
              <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="request_id" value="<?= (int)$row['request_id'] ?>">
                <input type="hidden" name="decision" value="approve">
                <button class="btn btn-small">Approve &amp; record</button>
              </form>
              <form method="post" style="display:inline;" data-confirm="Reject this payment request?">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="request_id" value="<?= (int)$row['request_id'] ?>">
                <input type="hidden" name="decision" value="reject">
                <button class="btn btn-danger btn-small">Reject</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$pending): ?>
          <tr><td colspan="7" class="empty">No pending payment requests to validate.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <h2>Recent reviewed requests</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Reviewed</th>
          <th>Member</th>
          <th>Plan</th>
          <th>Amount</th>
          <th>Method</th>
          <th>Status</th>
          <th>By</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><?= e($h['reviewed_at'] ?? '—') ?></td>
            <td><?= e($h['member_name']) ?></td>
            <td><?= e($h['plan_name']) ?></td>
            <td>৳<?= number_format((float)$h['amount'], 2) ?></td>
            <td><?= e($h['method']) ?></td>
            <td><span class="pill <?= $h['status']==='approved'?'success':'danger' ?>"><?= e(ucfirst($h['status'])) ?></span></td>
            <td><?= e($h['reviewer_name'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$history): ?>
          <tr><td colspan="7" class="empty">No reviewed requests yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>