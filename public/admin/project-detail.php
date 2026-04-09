<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $id=$_GET['id']??'';
if(!$id){header('Location: /admin/projects.php');exit;}
$stmt=db()->prepare("SELECT p.*,u.name AS client_name,u.email AS client_email,u.phone AS client_phone,u.company AS client_company FROM projects p JOIN users u ON u.id=p.client_id WHERE p.id=?");
$stmt->execute([$id]); $project=$stmt->fetch();
if(!$project){setFlash('error','Project not found');header('Location: /admin/projects.php');exit;}
$updates=db()->prepare("SELECT pu.*,u.name AS author_name FROM project_updates pu JOIN users u ON u.id=pu.author_id WHERE pu.project_id=? ORDER BY pu.created_at DESC");
$updates->execute([$id]); $updates=$updates->fetchAll();
$files=db()->prepare("SELECT f.* FROM files f WHERE f.project_id=? ORDER BY f.created_at DESC");
$files->execute([$id]); $files=$files->fetchAll();
$invoices=db()->prepare("SELECT * FROM invoices WHERE project_id=? ORDER BY created_at DESC");
$invoices->execute([$id]); $invoices=$invoices->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['action'])){
    if($_POST['action']==='update_project'){
        $fields=[]; $params=[];
        foreach(['status','priority','progress','admin_notes','due_date','budget_kes'] as $f){
            if(array_key_exists($f,$_POST)){$fields[]="$f=:$f";$params[":$f"]=$_POST[$f]===''?null:$_POST[$f];}
        }
        $cv=isset($_POST['client_visible'])?'TRUE':'FALSE';
        $fields[]="client_visible=$cv"; $fields[]='updated_at=NOW()'; $params[':id']=$id;
        db()->prepare("UPDATE projects SET ".implode(',',$fields)." WHERE id=:id")->execute($params);
        setFlash('success','Project updated.');
    } elseif($_POST['action']==='add_update'){
        $msg=trim($_POST['message']??'');
        if($msg){
            $progress=$_POST['progress']??null;
            db()->prepare("INSERT INTO project_updates (project_id,author_id,message,progress,is_client_visible) VALUES (?,?,?,?,?)")->execute([$id,$admin['id'],$msg,$progress?:null,isset($_POST['client_visible'])?true:false]);
            if($progress) db()->prepare("UPDATE projects SET progress=?,updated_at=NOW() WHERE id=?")->execute([$progress,$id]);
            setFlash('success','Update added.');
        }
    }
    header("Location: /admin/project-detail.php?id=$id"); exit;
}
$pageTitle=$project['title'];
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div style="margin-bottom:20px"><a href="/admin/projects.php" style="color:var(--text3);font-size:13px">← Back to Projects</a></div>
<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:20px">
  <div>
    <div class="card" style="margin-bottom:16px">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px">
        <div><div style="font-size:20px;font-weight:800;color:#fff;margin-bottom:5px"><?=htmlspecialchars($project['title'])?></div><div style="font-size:13px;color:var(--text2)"><?=htmlspecialchars($project['service_type'])?></div></div>
        <div style="display:flex;gap:8px"><?=badge($project['status'])?> <?=badge($project['priority'])?></div>
      </div>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:16px">
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Client</div><div style="color:#fff;font-weight:600"><?=htmlspecialchars($project['client_name'])?></div><div style="font-size:11px;color:var(--text3)"><?=htmlspecialchars($project['client_email'])?></div></div>
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Budget</div><div style="color:#fff;font-weight:600"><?=$project['budget_kes']?kes((float)$project['budget_kes']):'—'?></div></div>
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Due Date</div><div style="color:<?=$project['due_date']&&strtotime($project['due_date'])<time()&&$project['status']!=='completed'?'var(--red)':'#fff'?>;font-weight:600"><?=$project['due_date']?date('d M Y',strtotime($project['due_date'])):'—'?></div></div>
      </div>
      <div><div style="display:flex;justify-content:space-between;margin-bottom:6px"><span style="font-size:11px;font-weight:600;color:var(--text3);text-transform:uppercase;letter-spacing:1px">Progress</span><span style="font-size:13px;font-weight:700;color:var(--accent)"><?=$project['progress']?>%</span></div><div class="progress-bar"><div class="progress-fill" style="width:<?=$project['progress']?>%"></div></div></div>
    </div>
    <div class="card" style="margin-bottom:16px">
      <div class="card-title">Add Update</div>
      <form method="POST">
        <?=csrfField()?>
        <input type="hidden" name="action" value="add_update"/>
        <div class="fg"><label>Message</label><textarea name="message" rows="3" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%" required></textarea></div>
        <div style="display:flex;align-items:center;gap:14px">
          <div class="fg" style="flex:1;margin-bottom:0"><label>Progress %</label><input type="number" name="progress" min="0" max="100" value="<?=$project['progress']?>" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;width:100%"/></div>
          <div style="display:flex;align-items:center;gap:8px;padding-top:16px"><input type="checkbox" name="client_visible" id="cv" checked style="width:auto"/><label for="cv" style="font-size:13px;color:var(--text2);white-space:nowrap">Client visible</label></div>
          <button type="submit" class="btn btn-primary" style="margin-top:16px;white-space:nowrap">Add</button>
        </div>
      </form>
    </div>
    <?php if($updates): ?>
    <div class="card" style="margin-bottom:16px">
      <div class="card-title">Updates</div>
      <?php foreach($updates as $u): ?>
      <div style="padding:12px 0;border-bottom:1px solid var(--border)">
        <div style="display:flex;justify-content:space-between;margin-bottom:5px"><span style="font-size:12px;font-weight:600;color:#fff"><?=htmlspecialchars($u['author_name'])?></span><div style="display:flex;align-items:center;gap:8px"><?php if($u['progress']): ?><span style="font-size:11px;color:var(--accent);font-weight:600"><?=$u['progress']?>%</span><?php endif; ?><span style="font-size:11px;color:var(--text3)"><?=timeAgo($u['created_at'])?></span></div></div>
        <div style="font-size:13px;color:var(--text2);line-height:1.6"><?=nl2br(htmlspecialchars($u['message']))?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div>
    <div class="card" style="margin-bottom:14px">
      <div class="card-title">Edit Project</div>
      <form method="POST">
        <?=csrfField()?>
        <input type="hidden" name="action" value="update_project"/>
        <div class="fg"><label>Status</label><select name="status"><?php foreach(['scoping'=>'Scoping','proposed'=>'Proposed','active'=>'Active','review'=>'In Review','on_hold'=>'On Hold','completed'=>'Completed','cancelled'=>'Cancelled'] as $v=>$l): ?><option value="<?=$v?>" <?=$project['status']===$v?'selected':''?>><?=$l?></option><?php endforeach; ?></select></div>
        <div class="fg"><label>Priority</label><select name="priority"><?php foreach(['low'=>'Low','normal'=>'Normal','high'=>'High','urgent'=>'Urgent'] as $v=>$l): ?><option value="<?=$v?>" <?=$project['priority']===$v?'selected':''?>><?=$l?></option><?php endforeach; ?></select></div>
        <div class="fg"><label>Due Date</label><input type="date" name="due_date" value="<?=$project['due_date']?>"/></div>
        <div class="fg"><label>Budget (KES)</label><input type="number" name="budget_kes" value="<?=$project['budget_kes']?>"/></div>
        <div class="fg"><label>Admin Notes</label><textarea name="admin_notes" rows="3" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%"><?=htmlspecialchars($project['admin_notes']??'')?></textarea></div>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px"><input type="checkbox" name="client_visible" id="cv2" value="1" <?=$project['client_visible']?'checked':''?> style="width:auto"/><label for="cv2" style="font-size:13px;color:var(--text2);text-transform:none;letter-spacing:0">Visible in portal</label></div>
        <button type="submit" class="btn btn-primary" style="width:100%">Save Changes</button>
      </form>
    </div>
    <?php if($invoices): ?>
    <div class="card">
      <div class="card-title">Invoices</div>
      <?php foreach($invoices as $inv): ?>
      <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
        <div><a href="/admin/invoice-detail.php?id=<?=$inv['id']?>" style="font-size:13px;font-weight:600;color:#fff"><?=$inv['invoice_number']?></a><div style="font-size:11px;color:var(--text3)"><?=$inv['due_date']?'Due '.date('d M Y',strtotime($inv['due_date'])):''?></div></div>
        <div style="text-align:right"><div style="font-size:13px;font-weight:600;color:#fff"><?=kes((float)$inv['total_kes'])?></div><?=badge($inv['status'])?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
