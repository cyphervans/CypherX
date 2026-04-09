<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $pageTitle='Enquiries';
$status=$_GET['status']??''; $page=max(1,(int)($_GET['page']??1)); $limit=20; $offset=($page-1)*$limit;
$where=$status?"WHERE status=:status":''; $params=$status?[':status'=>$status]:[];
$total=db()->prepare("SELECT COUNT(*) FROM enquiries $where"); $total->execute($params); $count=(int)$total->fetchColumn();
$stmt=db()->prepare("SELECT id,name,email,phone,company,service,budget,status,created_at FROM enquiries $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $enquiries=$stmt->fetchAll();
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">Enquiries</div><div class="page-hdr-sub"><?=$count?> total</div></div></div>
<div style="display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap">
<?php foreach([''=>'All','new'=>'New','read'=>'Read','replied'=>'Replied','converted'=>'Converted','archived'=>'Archived'] as $v=>$l): ?>
  <a href="?status=<?=$v?>" class="btn <?=$status===$v?'btn-primary':'btn-outline'?> btn-sm"><?=$l?></a>
<?php endforeach; ?>
</div>
<div class="card">
<?php if($enquiries): ?>
<div class="table-wrap"><table>
<thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Service</th><th>Budget</th><th>Status</th><th>Received</th><th></th></tr></thead>
<tbody>
<?php foreach($enquiries as $e): ?>
<tr>
  <td class="bold"><?=htmlspecialchars($e['name'])?></td>
  <td><?=htmlspecialchars($e['email'])?></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($e['phone']??'—')?></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($e['service']??'—')?></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($e['budget']??'—')?></td>
  <td><?=badge($e['status'])?></td>
  <td style="font-size:11px;color:var(--text3)"><?=timeAgo($e['created_at'])?></td>
  <td><a href="/admin/enquiry-detail.php?id=<?=$e['id']?>" class="btn btn-outline btn-sm">View</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if($count>$limit): ?>
<div class="pagination"><?php for($i=1;$i<=ceil($count/$limit);$i++): ?><a href="?status=<?=$status?>&page=<?=$i?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a><?php endfor; ?></div>
<?php endif; ?>
<?php else: ?><div class="empty-state"><p>No enquiries found</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
