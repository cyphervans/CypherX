<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client=requireClient(); $pageTitle='Files & Documents'; $cid=$client['id'];
$files=db()->prepare("SELECT f.id,f.original_name,f.mime_type,f.size_bytes,f.category,f.download_count,f.created_at,p.title AS project_title FROM files f JOIN projects p ON p.id=f.project_id WHERE p.client_id=? AND f.is_client_visible=TRUE ORDER BY f.created_at DESC");
$files->execute([$cid]); $files=$files->fetchAll();
require __DIR__ . '/../../views/portal/_layout.php';
function fi(string $m):string{if(str_contains($m,'pdf'))return'📄';if(str_contains($m,'image'))return'🖼️';if(str_contains($m,'zip'))return'🗜️';if(str_contains($m,'word')||str_contains($m,'document'))return'📝';if(str_contains($m,'excel')||str_contains($m,'sheet'))return'📊';return'📁';}
?>
<div class="page-hdr"><div><div class="page-hdr-title">Files &amp; Documents</div><div class="page-hdr-sub"><?=count($files)?> file(s)</div></div></div>
<?php if($files): ?>
<div class="card"><div class="table-wrap"><table>
<thead><tr><th>File</th><th>Project</th><th>Type</th><th>Size</th><th>Downloads</th><th>Added</th><th></th></tr></thead>
<tbody><?php foreach($files as $f): ?>
<tr>
  <td><div style="display:flex;align-items:center;gap:9px"><span style="font-size:18px"><?=fi($f['mime_type'])?></span><span class="bold"><?=htmlspecialchars($f['original_name'])?></span></div></td>
  <td style="color:var(--text2)"><?=htmlspecialchars($f['project_title'])?></td>
  <td><?=ucfirst($f['category'])?></td>
  <td style="color:var(--text2)"><?=round($f['size_bytes']/1024,1)?> KB</td>
  <td style="color:var(--text2)"><?=$f['download_count']?></td>
  <td style="font-size:11px;color:var(--text3)"><?=date('d M Y',strtotime($f['created_at']))?></td>
  <td><a href="/portal/download.php?id=<?=$f['id']?>" class="btn btn-outline btn-sm">⬇ Download</a></td>
</tr>
<?php endforeach; ?></tbody></table></div></div>
<?php else: ?><div class="empty-state"><p>No files shared yet.</p></div><?php endif; ?>
<?php require __DIR__ . '/../../views/portal/_footer.php'; ?>
