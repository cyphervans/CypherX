<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $id=$_GET['id']??'';
if(!$id){header('Location: /admin/invoices.php');exit;}
$stmt=db()->prepare("SELECT i.*,p.title AS project_title,p.id AS project_id,u.name AS client_name,u.email AS client_email,u.phone AS client_phone,u.company AS client_company FROM invoices i JOIN projects p ON p.id=i.project_id JOIN users u ON u.id=i.client_id WHERE i.id=?");
$stmt->execute([$id]); $invoice=$stmt->fetch();
if(!$invoice){setFlash('error','Invoice not found');header('Location: /admin/invoices.php');exit;}
$payments=db()->prepare("SELECT * FROM payments WHERE invoice_id=? ORDER BY created_at DESC"); $payments->execute([$id]); $payments=$payments->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $status=$_POST['status']??''; $notes=$_POST['notes']??'';
    $fields=['status=:status','notes=:notes','updated_at=NOW()']; $params=[':status'=>$status,':notes'=>$notes,':id'=>$id];
    if($status==='sent'&&!$invoice['sent_at']) $fields[]='sent_at=NOW()';
    if($status==='paid'&&!$invoice['paid_at']){$fields[]='paid_at=NOW()';$fields[]='paid_kes=total_kes';}
    db()->prepare("UPDATE invoices SET ".implode(',',$fields)." WHERE id=:id")->execute($params);
    setFlash('success','Invoice updated.');
    header("Location: /admin/invoice-detail.php?id=$id"); exit;
}
$lineItems=json_decode($invoice['line_items'],true)??[];
$pageTitle=$invoice['invoice_number'];
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div style="margin-bottom:20px;display:flex;align-items:center;justify-content:space-between">
  <a href="/admin/invoices.php" style="color:var(--text3);font-size:13px">← Back to Invoices</a>
  <div style="display:flex;gap:8px">
    <a href="/admin/invoice-pdf.php?id=<?=$id?>" target="_blank" class="btn btn-outline btn-sm">👁 View PDF</a>
    <a href="/admin/invoice-pdf.php?id=<?=$id?>&download=1" class="btn btn-outline btn-sm">⬇ Download PDF</a>
    <a href="mailto:<?=htmlspecialchars($invoice['client_email'])?>?subject=Invoice <?=$invoice['invoice_number']?> from CypherX" class="btn btn-outline btn-sm">✉ Email Client</a>
  </div>
</div>
<div style="display:grid;grid-template-columns:1.8fr 1fr;gap:20px">
  <div>
    <div class="card" style="margin-bottom:16px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--border)">
        <div><div style="font-size:18px;font-weight:800;color:#fff;margin-bottom:4px">CypherX</div><div style="font-size:12px;color:var(--text3)">cyphervans@gmail.com · +254115824300 · Nairobi, Kenya</div></div>
        <div style="text-align:right"><div style="font-size:22px;font-weight:800;color:#fff;letter-spacing:-.5px"><?=$invoice['invoice_number']?></div><div style="margin-top:6px"><?=badge($invoice['status'])?></div><?php if($invoice['due_date']): ?><div style="font-size:11px;color:<?=strtotime($invoice['due_date'])<time()&&$invoice['status']!=='paid'?'var(--red)':'var(--text3)'?>;margin-top:4px">Due: <?=date('d M Y',strtotime($invoice['due_date']))?></div><?php endif; ?></div>
      </div>
      <div style="margin-bottom:18px"><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:6px">Bill To</div><div style="font-size:15px;font-weight:700;color:#fff"><?=htmlspecialchars($invoice['client_name'])?></div><?php if($invoice['client_company']): ?><div style="font-size:13px;color:var(--text2)"><?=htmlspecialchars($invoice['client_company'])?></div><?php endif; ?><div style="font-size:13px;color:var(--text2)"><?=htmlspecialchars($invoice['client_email'])?></div></div>
      <div style="background:var(--accent-dim);border:1px solid var(--accent-border);border-radius:8px;padding:12px;margin-bottom:18px"><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Project</div><a href="/admin/project-detail.php?id=<?=$invoice['project_id']?>" style="font-size:14px;font-weight:600;color:var(--accent)"><?=htmlspecialchars($invoice['project_title'])?></a></div>
      <?php if($lineItems): ?>
      <table style="width:100%;border-collapse:collapse;margin-bottom:16px"><thead><tr><th style="text-align:left;padding:8px 12px;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text3);border-bottom:1px solid var(--border)">Description</th><th style="text-align:right;padding:8px 12px;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text3);border-bottom:1px solid var(--border)">Amount</th></tr></thead><tbody><?php foreach($lineItems as $item): ?><tr><td style="padding:10px 12px;font-size:13px;color:var(--text2);border-bottom:1px solid rgba(255,255,255,.04)"><?=htmlspecialchars($item['description'])?></td><td style="padding:10px 12px;font-size:13px;color:#fff;font-weight:600;text-align:right;border-bottom:1px solid rgba(255,255,255,.04)"><?=kes((float)$item['amount'])?></td></tr><?php endforeach; ?></tbody></table>
      <?php endif; ?>
      <div style="border-top:1px solid var(--border);padding-top:14px">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px"><span style="color:var(--text3)">Subtotal</span><span style="color:#fff;font-weight:600"><?=kes((float)$invoice['subtotal_kes'])?></span></div>
        <div style="display:flex;justify-content:space-between;margin-bottom:6px"><span style="color:var(--text3)">VAT (<?=$invoice['tax_rate']?>%)</span><span style="color:#fff;font-weight:600"><?=kes((float)$invoice['tax_kes'])?></span></div>
        <div style="display:flex;justify-content:space-between;padding-top:10px;border-top:1px solid var(--border)"><span style="font-size:16px;font-weight:700;color:#fff">Total</span><span style="font-size:20px;font-weight:800;color:#fff;letter-spacing:-.5px"><?=kes((float)$invoice['total_kes'])?></span></div>
        <?php if((float)$invoice['paid_kes']>0): ?><div style="display:flex;justify-content:space-between;margin-top:6px"><span style="color:var(--green)">Paid</span><span style="color:var(--green);font-weight:600"><?=kes((float)$invoice['paid_kes'])?></span></div><?php endif; ?>
      </div>
    </div>
    <?php if($payments): ?>
    <div class="card">
      <div class="card-title">Payment History</div>
      <div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></thead><tbody>
      <?php foreach($payments as $pay): ?><tr><td class="bold"><?=htmlspecialchars($pay['mpesa_receipt']??$pay['reference']??'—')?></td><td style="color:var(--green);font-weight:600"><?=kes((float)$pay['amount_kes'])?></td><td style="text-transform:uppercase;font-size:11px;color:var(--accent)"><?=$pay['method']?></td><td><?=badge($pay['status'])?></td><td style="font-size:11px;color:var(--text3)"><?=$pay['confirmed_at']?date('d M Y H:i',strtotime($pay['confirmed_at'])):timeAgo($pay['created_at'])?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
    <?php endif; ?>
  </div>
  <div>
    <div class="card" style="margin-bottom:14px">
      <div class="card-title">Update Invoice</div>
      <form method="POST">
        <?=csrfField()?>
        <div class="fg"><label>Status</label><select name="status"><?php foreach(['draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $v=>$l): ?><option value="<?=$v?>" <?=$invoice['status']===$v?'selected':''?>><?=$l?></option><?php endforeach; ?></select></div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="4" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%"><?=htmlspecialchars($invoice['notes']??'')?></textarea></div>
        <button type="submit" class="btn btn-primary" style="width:100%">Save Changes</button>
      </form>
    </div>
    <div class="card">
      <div class="card-title">Key Dates</div>
      <div style="display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Created</span><span style="color:#fff"><?=date('d M Y',strtotime($invoice['created_at']))?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Sent</span><span style="color:#fff"><?=$invoice['sent_at']?date('d M Y',strtotime($invoice['sent_at'])):'—'?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Due</span><span style="color:<?=$invoice['due_date']&&strtotime($invoice['due_date'])<time()&&$invoice['status']!=='paid'?'var(--red)':'#fff'?>"><?=$invoice['due_date']?date('d M Y',strtotime($invoice['due_date'])):'—'?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Paid</span><span style="color:var(--green)"><?=$invoice['paid_at']?date('d M Y',strtotime($invoice['paid_at'])):'—'?></span></div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
