<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin = requireAdmin();
$id = $_GET['id'] ?? '';
if (!$id) { header('Location: /admin/enquiries.php'); exit; }

$stmt = db()->prepare("SELECT * FROM enquiries WHERE id=?");
$stmt->execute([$id]); $enquiry = $stmt->fetch();
if (!$enquiry) { setFlash('error','Enquiry not found'); header('Location: /admin/enquiries.php'); exit; }

// Mark as read
if ($enquiry['status'] === 'new') {
    db()->prepare("UPDATE enquiries SET status='read',updated_at=NOW() WHERE id=?")->execute([$id]);
    $enquiry['status'] = 'read';
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfVerify()===false) {
    $status = $_POST['status'] ?? '';
    $notes  = $_POST['admin_notes'] ?? '';
    db()->prepare("UPDATE enquiries SET status=?,admin_notes=?,updated_at=NOW() WHERE id=?")
        ->execute([$status, $notes, $id]);
    setFlash('success','Enquiry updated.');
    header("Location: /admin/enquiry-detail.php?id=$id"); exit;
}

$pageTitle = 'Enquiry — ' . htmlspecialchars($enquiry['name']);
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div style="margin-bottom:20px"><a href="/admin/enquiries.php" style="color:var(--text3);font-size:13px">← Back to Enquiries</a></div>

<div style="display:grid;grid-template-columns:1.5fr 1fr;gap:20px">
  <div>
    <div class="card" style="margin-bottom:16px">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px">
        <div><div style="font-size:20px;font-weight:800;color:#fff"><?=htmlspecialchars($enquiry['name'])?></div><div style="font-size:13px;color:var(--text2);margin-top:3px"><?=htmlspecialchars($enquiry['email'])?> <?=$enquiry['phone']?' · '.htmlspecialchars($enquiry['phone']):'%'?></div></div>
        <?=badge($enquiry['status'])?>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:18px">
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Company</div><div style="color:#fff"><?=htmlspecialchars($enquiry['company']??'—')?></div></div>
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Service</div><div style="color:#fff"><?=htmlspecialchars($enquiry['service']??'—')?></div></div>
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Budget</div><div style="color:#fff"><?=htmlspecialchars($enquiry['budget']??'—')?></div></div>
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Timeline</div><div style="color:#fff"><?=htmlspecialchars($enquiry['timeline']??'—')?></div></div>
        <div><div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:4px">Received</div><div style="color:#fff"><?=timeAgo($enquiry['created_at'])?></div></div>
      </div>
      <div style="background:rgba(0,0,0,.3);border:1px solid var(--border);border-radius:8px;padding:16px">
        <div style="font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:8px">Message</div>
        <div style="font-size:14px;color:var(--text);line-height:1.7"><?=nl2br(htmlspecialchars($enquiry['message']))?></div>
      </div>
    </div>

    <!-- Quick reply buttons -->
    <div style="display:flex;gap:10px">
      <a href="mailto:<?=htmlspecialchars($enquiry['email'])?>?subject=Re: Your CypherX Enquiry&body=Hi <?=htmlspecialchars($enquiry['name'])?>,%0A%0AThank you for reaching out to CypherX.%0A%0A" class="btn btn-primary">✉ Reply via Email</a>
      <?php if($enquiry['phone']): ?>
      <a href="https://wa.me/<?=preg_replace('/\D/','',$enquiry['phone'])?>?text=Hi+<?=urlencode($enquiry['name'])?>%2C+thank+you+for+contacting+CypherX." target="_blank" class="btn btn-success">💬 WhatsApp</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Admin actions -->
  <div class="card">
    <div class="card-title">Update Status</div>
    <form method="POST">
        <?=csrfField()?>
      <div class="fg"><label>Status</label>
        <select name="status">
          <?php foreach(['new'=>'New','read'=>'Read','replied'=>'Replied','converted'=>'Converted','archived'=>'Archived'] as $v=>$l): ?>
            <option value="<?=$v?>" <?=$enquiry['status']===$v?'selected':''?>><?=$l?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fg"><label>Admin Notes</label>
        <textarea name="admin_notes" rows="5" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%"><?=htmlspecialchars($enquiry['admin_notes']??'')?></textarea>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Save Changes</button>
    </form>

    <?php if($enquiry['status']!=='converted'): ?>
    <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border)">
      <div class="card-title">Convert to Project</div>
      <p style="font-size:12px;color:var(--text3);margin-bottom:12px">Turn this enquiry into an active project for <?=htmlspecialchars($enquiry['name'])?>.</p>
      <a href="/admin/projects.php?new=1" class="btn btn-outline" style="width:100%;justify-content:center">+ Create Project</a>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
