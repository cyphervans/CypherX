<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client = requireClient();

$id = $_GET['payment_id'] ?? '';
if (!$id) { header('Location: /portal/invoices.php'); exit; }

$stmt = db()->prepare("
    SELECT p.*, i.invoice_number, i.total_kes, i.project_id,
           pr.title AS project_title
    FROM payments p
    JOIN invoices i ON i.id = p.invoice_id
    JOIN projects pr ON pr.id = i.project_id
    WHERE p.id=? AND p.client_id=? AND p.status='completed'
");
$stmt->execute([$id, $client['id']]);
$payment = $stmt->fetch();
if (!$payment) { header('Location: /portal/invoices.php'); exit; }

$pageTitle = 'Payment Receipt';
require __DIR__ . '/../../views/portal/_layout.php';
?>

<div style="max-width:560px;margin:0 auto">
  <div style="text-align:center;margin-bottom:28px">
    <div style="width:64px;height:64px;background:rgba(76,175,125,.15);border:2px solid var(--green);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 14px">✓</div>
    <div style="font-size:22px;font-weight:800;color:var(--green);margin-bottom:6px">Payment Confirmed</div>
    <div style="font-size:14px;color:var(--text2)">Your payment has been received successfully</div>
  </div>

  <div class="card" style="margin-bottom:16px">
    <div style="text-align:center;padding:10px 0 20px;border-bottom:1px solid var(--border);margin-bottom:20px">
      <div style="font-size:11px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--text3);margin-bottom:8px">Amount Paid</div>
      <div style="font-size:36px;font-weight:800;color:#fff;letter-spacing:-1.5px"><?=kes((float)$payment['amount_kes'])?></div>
    </div>

    <div style="display:flex;flex-direction:column;gap:12px">
      <div style="display:flex;justify-content:space-between">
        <span style="color:var(--text3)">Receipt No.</span>
        <span style="color:#fff;font-weight:600;font-family:monospace"><?=htmlspecialchars($payment['mpesa_receipt']??'—')?></span>
      </div>
      <div style="display:flex;justify-content:space-between">
        <span style="color:var(--text3)">Invoice</span>
        <span style="color:#fff;font-weight:600"><?=htmlspecialchars($payment['invoice_number'])?></span>
      </div>
      <div style="display:flex;justify-content:space-between">
        <span style="color:var(--text3)">Project</span>
        <span style="color:#fff"><?=htmlspecialchars($payment['project_title'])?></span>
      </div>
      <div style="display:flex;justify-content:space-between">
        <span style="color:var(--text3)">Payment Method</span>
        <span style="color:var(--accent);font-weight:600;text-transform:uppercase"><?=htmlspecialchars($payment['method'])?></span>
      </div>
      <div style="display:flex;justify-content:space-between">
        <span style="color:var(--text3)">Phone</span>
        <span style="color:#fff"><?=htmlspecialchars($payment['mpesa_phone']??'—')?></span>
      </div>
      <div style="display:flex;justify-content:space-between">
        <span style="color:var(--text3)">Date & Time</span>
        <span style="color:#fff"><?=$payment['confirmed_at']?date('d M Y, H:i',strtotime($payment['confirmed_at'])):date('d M Y')?></span>
      </div>
    </div>

    <div style="margin-top:20px;padding:14px;background:rgba(76,175,125,.08);border:1px solid rgba(76,175,125,.2);border-radius:8px;text-align:center">
      <div style="font-size:12px;color:var(--green)">Keep this receipt for your records. A confirmation email has been sent to <strong><?=htmlspecialchars($client['email'])?></strong></div>
    </div>
  </div>

  <div style="display:flex;gap:10px">
    <a href="/portal/invoices.php" class="btn btn-outline" style="flex:1;justify-content:center">View Invoices</a>
    <a href="/portal/invoice-pdf.php?id=<?=$payment['invoice_id']?>&download=1" class="btn btn-primary" style="flex:1;justify-content:center">⬇ Download Invoice PDF</a>
  </div>
</div>

<?php require __DIR__ . '/../../views/portal/_footer.php'; ?>
