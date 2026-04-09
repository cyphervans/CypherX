<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $id=$_GET['id']??'';
if(!$id){header('Location: /admin/clients.php');exit;}
$stmt=db()->prepare("SELECT * FROM users WHERE id=? AND role='client'"); $stmt->execute([$id]); $client=$stmt->fetch();
if(!$client){setFlash('error','Client not found');header('Location: /admin/clients.php');exit;}
$projects=db()->prepare("SELECT id,title,status,progress,budget_kes,due_date FROM projects WHERE client_id=? ORDER BY created_at DESC"); $projects->execute([$id]); $projects=$projects->fetchAll();
$invoices=db()->prepare("SELECT id,invoice_number,status,total_kes,paid_kes,due_date FROM invoices WHERE client_id=? ORDER BY created_at DESC"); $invoices->execute([$id]); $invoices=$invoices->fetchAll();
$totalRevenue=array_sum(array_column(array_filter($invoices,fn($i)=>$i['status']==='paid'),'paid_kes'));
$outstanding=array_sum(array_map(fn($i)=>$i['total_kes']-$i['paid_kes'],array_filter($invoices,fn($i)=>in_array($i['status'],['sent','overdue']))));
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['toggle_active'])){
    $new=$client['is_active']?'FALSE':'TRUE';
    db()->prepare("UPDATE users SET is_active=$new,updated_at=NOW() WHERE id=?")->execute([$id]);
    setFlash('success','Client '.($new==='TRUE'?'activated':'deactivated').'.');
    header("Location: /admin/client-detail.php?id=$id"); exit;
}
$pageTitle=$client['name'];
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div style="margin-bottom:20px"><a href="/admin/clients.php" style="color:var(--text3);font-size:13px">← Back to Clients</a></div>
<div style="display:grid;grid-template-columns:1fr 1.8fr;gap:20px">
  <div>
    <div class="card" style="margin-bottom:14px">
      <div style="text-align:center;padding:10px 0 20px">
        <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#1a4a8a,var(--accent));display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;color:#fff;margin:0 auto 14px"><?=strtoupper(substr($client['name'],0,2))?></div>
        <div style="font-size:18px;font-weight:800;color:#fff;margin-bottom:4px"><?=htmlspecialchars($client['name'])?></div>
        <div style="font-size:13px;color:var(--text2);margin-bottom:6px"><?=htmlspecialchars($client['company']??'Individual')?></div>
        <?=$client['is_active']?badge('active'):badge('inactive')?>
      </div>
      <div style="border-top:1px solid var(--border);padding-top:14px;display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Email</span><a href="mailto:<?=htmlspecialchars($client['email'])?>" style="color:var(--accent)"><?=htmlspecialchars($client['email'])?></a></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Phone</span><span style="color:#fff"><?=htmlspecialchars($client['phone']??'—')?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Joined</span><span style="color:#fff"><?=date('d M Y',strtotime($client['created_at']))?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Last Login</span><span style="color:#fff"><?=$client['last_login_at']?timeAgo($client['last_login_at']):'Never'?></span></div>
      </div>
    </div>
    <div class="card" style="margin-bottom:14px">
      <div class="card-title">Summary</div>
      <div style="display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Projects</span><span style="color:var(--accent);font-weight:700"><?=count($projects)?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Invoices</span><span style="color:#fff;font-weight:600"><?=count($invoices)?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Revenue</span><span style="color:var(--green);font-weight:700"><?=kes($totalRevenue)?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Outstanding</span><span style="color:<?=$outstanding>0?'var(--amber)':'var(--text2)'?>;font-weight:600"><?=kes($outstanding)?></span></div>
      </div>
    </div>
    <div class="card">
      <div class="card-title">Actions</div>
      <div style="display:flex;flex-direction:column;gap:8px">
        <a href="mailto:<?=htmlspecialchars($client['email'])?>" class="btn btn-outline" style="justify-content:center">✉ Email</a>
        <?php if($client['phone']): ?><a href="https://wa.me/<?=preg_replace('/\D/','',$client['phone'])?>" target="_blank" class="btn btn-success" style="justify-content:center">💬 WhatsApp</a><?php endif; ?>
        <a href="/admin/projects.php?new=1" class="btn btn-primary" style="justify-content:center">+ New Project</a>
        <form method="POST">
        <?=csrfField()?><input type="hidden" name="toggle_active" value="1"/><button type="submit" class="btn <?=$client['is_active']?'btn-danger':'btn-success'?>" style="width:100%;justify-content:center" onclick="return confirm('<?=$client['is_active']?'Deactivate':'Activate'?> this client?')"><?=$client['is_active']?'⊘ Deactivate':'✓ Activate'?></button></form>
      </div>
    </div>
  </div>
  <div>
    <div class="card" style="margin-bottom:14px">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px"><div class="card-title" style="margin:0">Projects</div><a href="/admin/projects.php?new=1" class="btn btn-outline btn-sm">+ New</a></div>
      <?php if($projects): ?>
      <div class="table-wrap"><table><thead><tr><th>Title</th><th>Status</th><th>Progress</th><th>Due</th><th></th></tr></thead><tbody>
      <?php foreach($projects as $p): ?><tr><td class="bold"><a href="/admin/project-detail.php?id=<?=$p['id']?>" style="color:#fff"><?=htmlspecialchars($p['title'])?></a></td><td><?=badge($p['status'])?></td><td style="min-width:100px"><div style="display:flex;align-items:center;gap:8px"><div class="progress-bar" style="flex:1"><div class="progress-fill" style="width:<?=$p['progress']?>%"></div></div><span style="font-size:11px;color:var(--text3)"><?=$p['progress']?>%</span></div></td><td style="font-size:11px;color:var(--text3)"><?=$p['due_date']?date('d M Y',strtotime($p['due_date'])):'—'?></td><td><a href="/admin/project-detail.php?id=<?=$p['id']?>" class="btn btn-outline btn-sm">View</a></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php else: ?><div class="empty-state"><p>No projects</p></div><?php endif; ?>
    </div>
    <div class="card">
      <div class="card-title">Invoices</div>
      <?php if($invoices): ?>
      <div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Total</th><th>Paid</th><th>Status</th><th>Due</th><th></th></tr></thead><tbody>
      <?php foreach($invoices as $inv): ?><tr><td class="bold"><a href="/admin/invoice-detail.php?id=<?=$inv['id']?>" style="color:#fff"><?=$inv['invoice_number']?></a></td><td><?=kes((float)$inv['total_kes'])?></td><td style="color:var(--green)"><?=$inv['paid_kes']>0?kes((float)$inv['paid_kes']):'—'?></td><td><?=badge($inv['status'])?></td><td style="font-size:11px;color:var(--text3)"><?=$inv['due_date']?date('d M Y',strtotime($inv['due_date'])):'—'?></td><td><a href="/admin/invoice-detail.php?id=<?=$inv['id']?>" class="btn btn-outline btn-sm">View</a></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php else: ?><div class="empty-state"><p>No invoices</p></div><?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
