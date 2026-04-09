<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $pageTitle='Files';
$projectId=$_GET['project_id']??''; $page=max(1,(int)($_GET['page']??1)); $limit=20; $offset=($page-1)*$limit;
$where=$projectId?"WHERE f.project_id=:pid":''; $params=$projectId?[':pid'=>$projectId]:[];
$total=db()->prepare("SELECT COUNT(*) FROM files f $where"); $total->execute($params); $count=(int)$total->fetchColumn();
$stmt=db()->prepare("SELECT f.id,f.original_name,f.mime_type,f.size_bytes,f.category,f.is_client_visible,f.download_count,f.created_at,p.title AS project_title,p.id AS project_id,u.name AS client_name FROM files f LEFT JOIN projects p ON p.id=f.project_id LEFT JOIN users u ON u.id=p.client_id $where ORDER BY f.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $files=$stmt->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['delete_id'])){
    $s=db()->prepare("SELECT file_path FROM files WHERE id=?"); $s->execute([$_POST['delete_id']]); $f=$s->fetch();
    if($f){$fp=dirname(__DIR__,2).'/'.$f['file_path'];if(file_exists($fp))unlink($fp);db()->prepare("DELETE FROM files WHERE id=?")->execute([$_POST['delete_id']]);}
    setFlash('success','File deleted.'); header('Location: /admin/files.php'); exit;
}
$projects=db()->query("SELECT id,title FROM projects ORDER BY title")->fetchAll();
function fi2(string $m):string{if(str_contains($m,'pdf'))return'📄';if(str_contains($m,'image'))return'🖼️';if(str_contains($m,'zip'))return'🗜️';if(str_contains($m,'word')||str_contains($m,'document'))return'📝';if(str_contains($m,'excel')||str_contains($m,'sheet'))return'📊';return'📁';}
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">Files</div><div class="page-hdr-sub"><?=$count?> total</div></div></div>
<form method="GET" style="margin-bottom:18px;display:flex;gap:10px;align-items:center">
  <select name="project_id" onchange="this.form.submit()" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none">
    <option value="">All Projects</option>
    <?php foreach($projects as $p): ?><option value="<?=$p['id']?>" <?=$projectId===$p['id']?'selected':''?>><?=htmlspecialchars($p['title'])?></option><?php endforeach; ?>
  </select>
  <?php if($projectId): ?><a href="/admin/files.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
</form>
<div class="card">
<?php if($files): ?>
<div class="table-wrap"><table>
<thead><tr><th>File</th><th>Project</th><th>Client</th><th>Category</th><th>Size</th><th>Visible</th><th>Downloads</th><th>Uploaded</th><th></th></tr></thead>
<tbody>
<?php foreach($files as $f): ?>
<tr>
  <td><div style="display:flex;align-items:center;gap:8px"><span style="font-size:16px"><?=fi2($f['mime_type'])?></span><span class="bold"><?=htmlspecialchars($f['original_name'])?></span></div></td>
  <td style="color:var(--text2);font-size:12px"><?=htmlspecialchars($f['project_title']??'—')?></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($f['client_name']??'—')?></td>
  <td><?=ucfirst($f['category'])?></td>
  <td style="color:var(--text2)"><?=round($f['size_bytes']/1024,1)?> KB</td>
  <td><?=$f['is_client_visible']?'<span style="color:var(--green)">✓</span>':'<span style="color:var(--text3)">No</span>'?></td>
  <td style="color:var(--text2)"><?=$f['download_count']?></td>
  <td style="font-size:11px;color:var(--text3)"><?=timeAgo($f['created_at'])?></td>
  <td><form method="POST" onsubmit="return confirm('Delete?')" style="display:inline">
        <?=csrfField()?><input type="hidden" name="delete_id" value="<?=$f['id']?>"/><button type="submit" class="btn btn-danger btn-sm">Delete</button></form></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty-state"><p>No files yet</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
