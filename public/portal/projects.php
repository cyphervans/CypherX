<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client=requireClient(); $pageTitle='My Projects'; $cid=$client['id'];
$projects=db()->prepare("SELECT id,title,service_type,status,priority,budget_kes,progress,start_date,due_date FROM projects WHERE client_id=? AND client_visible=TRUE ORDER BY created_at DESC");
$projects->execute([$cid]); $projects=$projects->fetchAll();
require __DIR__ . '/../../views/portal/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">My Projects</div><div class="page-hdr-sub"><?=count($projects)?> total</div></div></div>
<?php if($projects): ?>
<div style="display:flex;flex-direction:column;gap:14px">
<?php foreach($projects as $p): ?>
<div class="card" style="<?=$p['status']==='active'?'border-color:var(--accent-border)':''?>">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px;gap:16px">
    <div><div style="display:flex;align-items:center;gap:10px;margin-bottom:5px"><span style="font-size:17px;font-weight:700;color:#fff"><?=htmlspecialchars($p['title'])?></span><?=badge($p['status'])?></div><div style="font-size:12px;color:var(--text2)"><?=htmlspecialchars($p['service_type'])?></div></div>
  </div>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:16px">
    <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Budget</div><div style="font-weight:600;color:#fff"><?=$p['budget_kes']?kes((float)$p['budget_kes']):'—'?></div></div>
    <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Start Date</div><div style="color:var(--text2)"><?=$p['start_date']?date('d M Y',strtotime($p['start_date'])):'—'?></div></div>
    <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Due Date</div><div style="color:<?=$p['due_date']&&strtotime($p['due_date'])<time()&&$p['status']!=='completed'?'var(--red)':'var(--text2)'?>"><?=$p['due_date']?date('d M Y',strtotime($p['due_date'])):'—'?></div></div>
  </div>
  <div><div style="display:flex;justify-content:space-between;margin-bottom:6px"><span style="font-size:11px;font-weight:600;color:var(--text3);text-transform:uppercase;letter-spacing:1px">Progress</span><span style="font-size:12px;font-weight:700;color:<?=$p['progress']>=100?'var(--green)':'var(--accent)'?>"><?=$p['progress']?>%</span></div><div class="progress-bar"><div class="progress-fill" style="width:<?=$p['progress']?>%"></div></div></div>
</div>
<?php endforeach; ?>
</div>
<?php else: ?><div class="empty-state"><p>No projects yet. <a href="/portal/message.php" style="color:var(--accent)">Request one →</a></p></div><?php endif; ?>
<?php require __DIR__ . '/../../views/portal/_footer.php'; ?>
