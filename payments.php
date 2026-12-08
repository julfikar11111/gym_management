<?php
require_once __DIR__.'/includes/auth.php'; require_role(['admin','staff']); verify_csrf();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(($_POST['action']??'')==='create'){
   $mid=(int)$_POST['member_id'];$amount=(float)$_POST['amount'];$method=$_POST['method'];$note=trim($_POST['note']??'');
   if($amount<=0)throw new RuntimeException('Amount must be greater than zero.');
   if($note===''){
    $s=$pdo->prepare("CALL AddPayment(?,?,?)");
    $s->execute([$mid,$amount,$method]);
   }else{
    $s=$pdo->prepare("INSERT INTO payments(member_id,amount,payment_date,method,note) VALUES(?,?,CURDATE(),?,?)");
    $s->execute([$mid,$amount,$method,$note]);
   }
   flash('Payment recorded. Trigger log created automatically.');
  }elseif(($_POST['action']??'')==='delete'&&is_admin()){
   $s=$pdo->prepare("DELETE FROM payments WHERE payment_id=?");$s->execute([(int)$_POST['payment_id']]);flash('Payment deleted.');
  }
  header('Location: payments.php');exit;
 }catch(Throwable $e){$error=$e instanceof RuntimeException?$e->getMessage():'Payment could not be recorded.';}
}
$members=$pdo->query("SELECT m.member_id,u.name FROM members m JOIN users u ON m.user_id=u.user_id ORDER BY u.name")->fetchAll();
$q=trim($_GET['q']??'');$s=$pdo->prepare("SELECT p.*,u.name FROM payments p JOIN members m ON p.member_id=m.member_id JOIN users u ON m.user_id=u.user_id WHERE u.name LIKE ? ORDER BY p.payment_date DESC,p.payment_id DESC");$s->execute(["%$q%"]);$rows=$s->fetchAll();
$total=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
$pageTitle='Payments';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">FINANCE</p><h1>Payments</h1><p class="muted">Record and review membership payments.</p></div><div class="stat-chip">Total revenue <strong>৳<?= number_format($total,2) ?></strong></div></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="two-col"><form class="panel" method="post"><h2>Record payment</h2><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create"><label>Member<select name="member_id" required><option value="">Choose member</option><?php foreach($members as $m): ?><option value="<?= $m['member_id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></label><label>Amount (৳)<input type="number" name="amount" min=".01" step=".01" required></label><label>Method<select name="method"><option>Cash</option><option>Card</option><option>Online</option><option>Bank</option></select></label><label>Note<input name="note"></label><button class="btn">Save payment</button></form><div class="panel"><h2>Find payments</h2><form method="get" class="form-stack"><label>Member name<input name="q" value="<?= e($q) ?>" placeholder="Search by member"></label><button class="btn btn-outline">Search</button></form><p class="muted">Each new payment automatically creates a row in payment_logs using the database trigger.</p></div></div>
<div class="panel table-wrap"><table><thead><tr><th>Payment ID</th><th>Member</th><th>Amount</th><th>Date</th><th>Method</th><?php if(is_admin()): ?><th>Action</th><?php endif; ?></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td>#<?= $r['payment_id'] ?></td><td><?= e($r['name']) ?></td><td>৳<?= number_format($r['amount'],2) ?></td><td><?= e($r['payment_date']) ?></td><td><?= e($r['method']) ?></td><?php if(is_admin()): ?><td><form method="post" data-confirm="Delete this payment?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="payment_id" value="<?= $r['payment_id'] ?>"><button class="btn btn-danger btn-small">Delete</button></form></td><?php endif; ?></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="6" class="empty">No payments found.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__.'/includes/footer.php'; ?>