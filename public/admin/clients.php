<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $pageTitle='Clients';
$page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
$search=trim($_GET['search']??'');
$where="WHERE role='client'"; $params=[];
if($search){$where.=" AND (name ILIKE :s OR email ILIKE :s OR company ILIKE :s)";$params[':s']="%$search%";}
$total=db()->prepare("SELECT COUNT(*) FROM users $where"); $total->execute($params); $count=(int)$total->fetchColumn();
$stmt=db()->prepare("SELECT u.id,u.name,u.email,u.phone,u.company,u.is_active,u.last_login_at,u.created_at,COUNT(DISTINCT p.id) AS project_count,COALESCE(SUM(i.total_kes) FILTER(WHERE i.status='paid'),0) AS total_paid FROM users u LEFT JOIN projects p ON p.client_id=u.id LEFT JOIN invoices i ON i.client_id=u.id $where GROUP BY u.id ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $clients=$stmt->fetchAll();
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">Clients</div><div class="page-hdr-sub"><?=$count?> registered</div></div></div>
<form method="GET" style="margin-bottom:18px;display:flex;gap:10px">
  <input type="text" name="search" value="<?=htmlspecialchars($search)?>" placeholder="Search name, email, company..." style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 14px;color:var(--text);font-family:inherit;font-size:13px;outline:none;width:100%;max-width:400px"/>
  <button type="submit" class="btn btn-outline">Search</button>
  <?php if($search): ?><a href="/admin/clients.php" class="btn btn-outline">Clear</a><?php endif; ?>
</form>
<div class="card">
<?php if($clients): ?>
<div class="table-wrap"><table>
<thead><tr><th>Name</th><th>Email</th><th>Company</th><th>Phone</th><th>Projects</th><th>Total Paid</th><th>Last Login</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach($clients as $c): ?>
<tr>
  <td class="bold"><?=htmlspecialchars($c['name'])?></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($c['email'])?></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($c['company']??'—')?></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($c['phone']??'—')?></td>
  <td style="color:var(--accent);font-weight:600"><?=$c['project_count']?></td>
  <td style="color:var(--green);font-weight:600"><?=$c['total_paid']>0?kes((float)$c['total_paid']):'—'?></td>
  <td style="font-size:11px;color:var(--text3)"><?=$c['last_login_at']?timeAgo($c['last_login_at']):'Never'?></td>
  <td><?=$c['is_active']?badge('active'):badge('inactive')?></td>
  <td><div style="display:flex;gap:6px"><a href="/admin/client-detail.php?id=<?=$c['id']?>" class="btn btn-outline btn-sm">View</a><a href="mailto:<?=htmlspecialchars($c['email'])?>" class="btn btn-outline btn-sm">✉</a></div></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty-state"><p>No clients found</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
