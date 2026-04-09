<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $pageTitle='Invoices';
$status=$_GET['status']??''; $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
$where=$status?"WHERE i.status=:status":''; $params=$status?[':status'=>$status]:[];
$total=db()->prepare("SELECT COUNT(*) FROM invoices i $where"); $total->execute($params); $count=(int)$total->fetchColumn();
$stmt=db()->prepare("SELECT i.id,i.invoice_number,i.status,i.subtotal_kes,i.tax_kes,i.total_kes,i.paid_kes,i.due_date,i.created_at,p.title AS project_title,u.name AS client_name FROM invoices i JOIN projects p ON p.id=i.project_id JOIN users u ON u.id=i.client_id $where ORDER BY i.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $invoices=$stmt->fetchAll();
$summary=db()->query("SELECT COUNT(*) FILTER(WHERE status='sent') AS sent_count,COUNT(*) FILTER(WHERE status='overdue') AS overdue_count,COALESCE(SUM(total_kes) FILTER(WHERE status='paid'),0) AS total_paid,COALESCE(SUM(total_kes-paid_kes) FILTER(WHERE status IN ('sent','overdue')),0) AS outstanding FROM invoices")->fetch();
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">Invoices</div><div class="page-hdr-sub"><?=$count?> total</div></div><a href="/admin/invoice-new.php" class="btn btn-primary">+ New Invoice</a></div>
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px">
  <div class="stat-card"><div class="stat-label">Outstanding</div><div class="stat-value" style="font-size:18px;color:var(--amber)"><?=kes((float)$summary['outstanding'])?></div></div>
  <div class="stat-card"><div class="stat-label">Collected</div><div class="stat-value" style="font-size:18px;color:var(--green)"><?=kes((float)$summary['total_paid'])?></div></div>
  <div class="stat-card"><div class="stat-label">Awaiting</div><div class="stat-value" style="color:var(--accent)"><?=$summary['sent_count']?></div></div>
  <div class="stat-card"><div class="stat-label">Overdue</div><div class="stat-value" style="color:var(--red)"><?=$summary['overdue_count']?></div></div>
</div>
<div style="display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap">
<?php foreach([''=>'All','draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $v=>$l): ?>
  <a href="?status=<?=$v?>" class="btn <?=$status===$v?'btn-primary':'btn-outline'?> btn-sm"><?=$l?></a>
<?php endforeach; ?>
</div>
<div class="card">
<?php if($invoices): ?>
<div class="table-wrap"><table>
<thead><tr><th>Invoice #</th><th>Client</th><th>Project</th><th>Total</th><th>Status</th><th>Due</th><th></th></tr></thead>
<tbody>
<?php foreach($invoices as $inv): ?>
<tr>
  <td class="bold"><a href="/admin/invoice-detail.php?id=<?=$inv['id']?>" style="color:#fff"><?=$inv['invoice_number']?></a></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($inv['client_name'])?></td>
  <td style="color:var(--text2);font-size:12px"><?=htmlspecialchars($inv['project_title'])?></td>
  <td class="bold"><?=kes((float)$inv['total_kes'])?></td>
  <td><?=badge($inv['status'])?></td>
  <td style="font-size:12px;color:<?=$inv['due_date']&&strtotime($inv['due_date'])<time()&&$inv['status']==='sent'?'var(--red)':'var(--text3)'?>"><?=$inv['due_date']?date('d M Y',strtotime($inv['due_date'])):'—'?></td>
  <td><a href="/admin/invoice-detail.php?id=<?=$inv['id']?>" class="btn btn-outline btn-sm">View</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty-state"><p>No invoices found</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
