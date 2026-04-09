<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $pageTitle='Blog';
if ($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['delete_id'])) {
    db()->prepare("DELETE FROM blog_posts WHERE id=?")->execute([$_POST['delete_id']]);
    setFlash('success','Post deleted.'); header('Location: /admin/blog.php'); exit;
}
$status=$_GET['status']??''; $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
$where=$status?"WHERE status=:status":''; $params=$status?[':status'=>$status]:[];
$total=db()->prepare("SELECT COUNT(*) FROM blog_posts $where"); $total->execute($params); $count=(int)$total->fetchColumn();
$stmt=db()->prepare("SELECT id,title,slug,category,tags,status,is_featured,views,read_time_mins,published_at,created_at FROM blog_posts $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $posts=$stmt->fetchAll();
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">Blog</div><div class="page-hdr-sub"><?=$count?> posts</div></div><a href="/admin/blog-new.php" class="btn btn-primary">+ New Post</a></div>
<div style="display:flex;gap:6px;margin-bottom:20px">
<?php foreach([''=>'All','published'=>'Published','draft'=>'Drafts','archived'=>'Archived'] as $v=>$l): ?>
  <a href="?status=<?=$v?>" class="btn <?=$status===$v?'btn-primary':'btn-outline'?> btn-sm"><?=$l?></a>
<?php endforeach; ?>
</div>
<div class="card">
<?php if($posts): ?>
<div class="table-wrap"><table>
<thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Views</th><th>Published</th><th></th></tr></thead>
<tbody>
<?php foreach($posts as $p): ?>
<tr>
  <td><div style="font-weight:600;color:#fff"><?=$p['is_featured']?'⭐ ':''?><?=htmlspecialchars($p['title'])?></div><div style="font-size:11px;color:var(--text3)">/<?=htmlspecialchars($p['slug'])?></div></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($p['category']??'—')?></td>
  <td><?=badge($p['status'])?></td>
  <td style="color:var(--text2)"><?=number_format($p['views'])?></td>
  <td style="font-size:12px;color:var(--text3)"><?=$p['published_at']?date('d M Y',strtotime($p['published_at'])):'—'?></td>
  <td><div style="display:flex;gap:6px">
    <a href="/admin/blog-edit.php?id=<?=$p['id']?>" class="btn btn-outline btn-sm">Edit</a>
    <form method="POST" onsubmit="return confirm('Delete?')">
        <?=csrfField()?><input type="hidden" name="delete_id" value="<?=$p['id']?>"/><button type="submit" class="btn btn-danger btn-sm">Del</button></form>
  </div></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty-state"><p>No posts yet. <a href="/admin/blog-new.php" style="color:var(--accent)">Write your first post →</a></p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
