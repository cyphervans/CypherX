<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client=requireClient(); $pageTitle='Overview'; $cid=$client['id'];
$s=db()->prepare("SELECT COUNT(*) FROM projects WHERE client_id=? AND client_visible=TRUE AND status NOT IN ('completed','cancelled')"); $s->execute([$cid]); $activeProjects=(int)$s->fetchColumn();
$s=db()->prepare("SELECT COALESCE(SUM(total_kes-paid_kes),0) FROM invoices WHERE client_id=? AND status IN ('sent','overdue')"); $s->execute([$cid]); $amountDue=(float)$s->fetchColumn();
$s=db()->prepare("SELECT COUNT(*) FROM invoices WHERE client_id=? AND status IN ('sent','overdue')"); $s->execute([$cid]); $invoicesDue=(int)$s->fetchColumn();
$s=db()->prepare("SELECT COUNT(*) FROM files f JOIN projects p ON p.id=f.project_id WHERE p.client_id=? AND f.is_client_visible=TRUE"); $s->execute([$cid]); $filesCount=(int)$s->fetchColumn();
$projects=db()->prepare("SELECT id,title,service_type,status,progress,due_date FROM projects WHERE client_id=? AND client_visible=TRUE AND status NOT IN ('completed','cancelled') ORDER BY due_date ASC LIMIT 3"); $projects->execute([$cid]); $projects=$projects->fetchAll();
$invoices=db()->prepare("SELECT i.id,i.invoice_number,i.status,i.total_kes,i.due_date,p.title AS project_title FROM invoices i JOIN projects p ON p.id=i.project_id WHERE i.client_id=? ORDER BY i.created_at DESC LIMIT 4"); $invoices->execute([$cid]); $invoices=$invoices->fetchAll();
$files=db()->prepare("SELECT f.id,f.original_name,f.size_bytes,f.created_at,p.title AS project_title FROM files f JOIN projects p ON p.id=f.project_id WHERE p.client_id=? AND f.is_client_visible=TRUE ORDER BY f.created_at DESC LIMIT 4"); $files->execute([$cid]); $files=$files->fetchAll();
require __DIR__ . '/../../views/portal/_layout.php';
?>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Active Projects</div><div class="stat-value"><?=$activeProjects?></div><div class="stat-sub">In progress</div></div>
  <div class="stat-card"><div class="stat-label">Amount Due</div><div class="stat-value" style="font-size:18px;color:<?=$amountDue>0?'var(--amber)':'var(--green)'?>"><?=kes($amountDue)?></div><div class="stat-sub"><?=$invoicesDue?> unpaid</div></div>
  <div class="stat-card"><div class="stat-label">Files</div><div class="stat-value" style="color:var(--accent)"><?=$filesCount?></div><div class="stat-sub">Available to download</div></div>
</div>
<div style="display:grid;grid-template-columns:1.3fr 1fr;gap:18px;margin-bottom:18px">
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px"><div class="card-title" style="margin:0">My Projects</div><a href="/portal/projects.php" class="btn btn-outline btn-sm">View All</a></div>
    <?php if($projects): foreach($projects as $p): ?>
    <div style="padding:14px;background:rgba(0,0,0,.25);border:1px solid var(--border);border-radius:8px;margin-bottom:10px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px"><a href="/portal/projects.php" style="font-size:14px;font-weight:600;color:#fff"><?=htmlspecialchars($p['title'])?></a><?=badge($p['status'])?></div>
      <div style="font-size:11px;color:var(--text3);margin-bottom:7px"><?=htmlspecialchars($p['service_type'])?><?=$p['due_date']?' · Due '.date('d M Y',strtotime($p['due_date'])):''?></div>
      <div style="display:flex;align-items:center;gap:10px"><div class="progress-bar" style="flex:1"><div class="progress-fill" style="width:<?=$p['progress']?>%"></div></div><span style="font-size:11px;color:var(--text3);white-space:nowrap"><?=$p['progress']?>%</span></div>
    </div>
    <?php endforeach; else: ?><div class="empty-state"><p>No active projects</p></div><?php endif; ?>
  </div>
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px"><div class="card-title" style="margin:0">Invoices</div><a href="/portal/invoices.php" class="btn btn-outline btn-sm">View All</a></div>
    <?php if($invoices): foreach($invoices as $inv): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
      <div><div style="font-size:13px;font-weight:600;color:#fff"><?=$inv['invoice_number']?></div><div style="font-size:11px;color:var(--text3)"><?=htmlspecialchars($inv['project_title'])?></div></div>
      <div style="text-align:right"><div style="font-size:13px;font-weight:600;color:#fff"><?=kes((float)$inv['total_kes'])?></div><?=badge($inv['status'])?></div>
    </div>
    <?php endforeach; else: ?><div class="empty-state" style="padding:30px 0"><p>No invoices yet</p></div><?php endif; ?>
    <?php if($invoicesDue>0): ?><a href="/portal/invoices.php" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:14px">Pay Now via M-Pesa</a><?php endif; ?>
  </div>
</div>
<?php if($files): ?>
<div class="card">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px"><div class="card-title" style="margin:0">Recent Files</div><a href="/portal/files.php" class="btn btn-outline btn-sm">View All</a></div>
  <div class="table-wrap"><table><thead><tr><th>File</th><th>Project</th><th>Size</th><th>Added</th><th></th></tr></thead><tbody>
  <?php foreach($files as $f): ?>
  <tr><td class="bold"><?=htmlspecialchars($f['original_name'])?></td><td style="color:var(--text2)"><?=htmlspecialchars($f['project_title'])?></td><td style="color:var(--text2)"><?=round($f['size_bytes']/1024,1)?> KB</td><td style="font-size:11px;color:var(--text3)"><?=timeAgo($f['created_at'])?></td><td><a href="/portal/download.php?id=<?=$f['id']?>" class="btn btn-outline btn-sm">⬇</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../views/portal/_footer.php'; ?>
