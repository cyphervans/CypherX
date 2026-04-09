<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $pageTitle='Projects';
$status=$_GET['status']??''; $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
$where=$status?"WHERE p.status=:status":''; $params=$status?[':status'=>$status]:[];
$total=db()->prepare("SELECT COUNT(*) FROM projects p $where"); $total->execute($params); $count=(int)$total->fetchColumn();
$stmt=db()->prepare("SELECT p.id,p.title,p.service_type,p.status,p.priority,p.budget_kes,p.progress,p.due_date,p.created_at,u.name AS client_name FROM projects p JOIN users u ON u.id=p.client_id $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $projects=$stmt->fetchAll();
$clients=db()->query("SELECT id,name,email FROM users WHERE role='client' ORDER BY name")->fetchAll();
$showForm=isset($_GET['new']);
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">Projects</div><div class="page-hdr-sub"><?=$count?> total</div></div><a href="?new=1" class="btn btn-primary">+ New Project</a></div>
<?php if($showForm): ?>
<div class="card" style="margin-bottom:20px">
  <div class="card-title">Create New Project</div>
  <form method="POST" action="/admin/project-save.php">
        <?=csrfField()?>
    <div class="form-grid">
      <div class="fg"><label>Client</label><select name="client_id" required><option value="">Select client</option><?php foreach($clients as $c): ?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?> — <?=$c['email']?></option><?php endforeach; ?></select></div>
      <div class="fg"><label>Title</label><input type="text" name="title" required/></div>
      <div class="fg"><label>Service Type</label><select name="service_type" required><option value="">Select</option><option>IT Projects &amp; Solutions</option><option>Web Development</option><option>Crypto &amp; P2P Trading</option><option>Data &amp; Computer Forensics</option><option>AI &amp; New Technologies</option><option>Database Management</option></select></div>
      <div class="fg"><label>Status</label><select name="status"><option value="scoping">Scoping</option><option value="proposed">Proposed</option><option value="active">Active</option></select></div>
      <div class="fg"><label>Budget (KES)</label><input type="number" name="budget_kes"/></div>
      <div class="fg"><label>Priority</label><select name="priority"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option><option value="low">Low</option></select></div>
      <div class="fg"><label>Start Date</label><input type="date" name="start_date" value="<?=date('Y-m-d')?>"/></div>
      <div class="fg"><label>Due Date</label><input type="date" name="due_date"/></div>
      <div class="fg fg-full"><label>Description</label><textarea name="description" rows="3"></textarea></div>
    </div>
    <div style="display:flex;gap:10px;margin-top:16px"><button type="submit" class="btn btn-primary">Create Project</button><a href="/admin/projects.php" class="btn btn-outline">Cancel</a></div>
  </form>
</div>
<?php endif; ?>
<div style="display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap">
<?php foreach([''=>'All','scoping'=>'Scoping','proposed'=>'Proposed','active'=>'Active','review'=>'Review','on_hold'=>'On Hold','completed'=>'Completed','cancelled'=>'Cancelled'] as $v=>$l): ?>
  <a href="?status=<?=$v?>" class="btn <?=$status===$v?'btn-primary':'btn-outline'?> btn-sm"><?=$l?></a>
<?php endforeach; ?>
</div>
<div class="card">
<?php if($projects): ?>
<div class="table-wrap"><table>
<thead><tr><th>Project</th><th>Client</th><th>Service</th><th>Budget</th><th>Progress</th><th>Status</th><th>Due</th><th></th></tr></thead>
<tbody>
<?php foreach($projects as $p): ?>
<tr>
  <td class="bold"><a href="/admin/project-detail.php?id=<?=$p['id']?>" style="color:#fff"><?=htmlspecialchars($p['title'])?></a></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($p['client_name'])?></td>
  <td style="color:var(--text2);font-size:12px"><?=htmlspecialchars($p['service_type'])?></td>
  <td><?=$p['budget_kes']?kes((float)$p['budget_kes']):'—'?></td>
  <td style="min-width:100px"><div style="display:flex;align-items:center;gap:8px"><div class="progress-bar" style="flex:1"><div class="progress-fill" style="width:<?=$p['progress']?>%"></div></div><span style="font-size:11px;color:var(--text3)"><?=$p['progress']?>%</span></div></td>
  <td><?=badge($p['status'])?> <?=badge($p['priority'])?></td>
  <td style="font-size:12px;color:<?=$p['due_date']&&strtotime($p['due_date'])<time()?'var(--red)':'var(--text3)'?>"><?=$p['due_date']?date('d M Y',strtotime($p['due_date'])):'—'?></td>
  <td><a href="/admin/project-detail.php?id=<?=$p['id']?>" class="btn btn-outline btn-sm">View</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty-state"><p>No projects found</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
