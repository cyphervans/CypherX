<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client = requireClient();
$pageTitle = 'My Profile';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfVerify()===false) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name    = trim($_POST['name'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $company = trim($_POST['company'] ?? '');

        if (!$name) {
            $error = 'Name is required.';
        } else {
            db()->prepare("UPDATE users SET name=?,phone=?,company=?,updated_at=NOW() WHERE id=?")
                ->execute([$name, $phone ?: null, $company ?: null, $client['id']]);
            $success = 'Profile updated successfully.';
            $client['name']    = $name;
            $client['phone']   = $phone;
            $client['company'] = $company;
        }
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = db()->prepare("SELECT password_hash FROM users WHERE id=?");
        $stmt->execute([$client['id']]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            db()->prepare("UPDATE users SET password_hash=?,updated_at=NOW() WHERE id=?")
                ->execute([password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]), $client['id']]);
            $success = 'Password changed successfully.';
        }
    }
}

require __DIR__ . '/../../views/portal/_layout.php';
?>

<div class="page-hdr">
  <div><div class="page-hdr-title">My Profile</div><div class="page-hdr-sub">Manage your account details</div></div>
</div>

<?php if($success): ?><div class="flash flash-success"><?=htmlspecialchars($success)?></div><?php endif; ?>
<?php if($error): ?><div class="flash flash-error"><?=htmlspecialchars($error)?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px">
  <!-- Profile info -->
  <div class="card">
    <div class="card-title">Personal Information</div>
    <div style="text-align:center;padding:10px 0 20px">
      <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#1a4a8a,var(--accent));display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;color:#fff;margin:0 auto 12px"><?=strtoupper(substr($client['name'],0,2))?></div>
      <div style="font-size:16px;font-weight:700;color:#fff"><?=htmlspecialchars($client['name'])?></div>
      <div style="font-size:12px;color:var(--text3);margin-top:3px"><?=htmlspecialchars($client['email'])?></div>
    </div>
    <form method="POST">
        <?=csrfField()?>
      <input type="hidden" name="action" value="update_profile"/>
      <div class="fg"><label>Full Name</label>
        <input type="text" name="name" value="<?=htmlspecialchars($client['name'])?>" required/>
      </div>
      <div class="fg"><label>Phone / WhatsApp</label>
        <input type="tel" name="phone" value="<?=htmlspecialchars($client['phone']??'')?>" placeholder="+254 700 000 000"/>
      </div>
      <div class="fg"><label>Company / Organisation</label>
        <input type="text" name="company" value="<?=htmlspecialchars($client['company']??'')?>" placeholder="Optional"/>
      </div>
      <div class="fg"><label>Email Address</label>
        <input type="email" value="<?=htmlspecialchars($client['email'])?>" disabled style="opacity:.5;cursor:not-allowed"/>
        <small style="color:var(--text3);font-size:11px">Email cannot be changed. Contact support if needed.</small>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Save Changes</button>
    </form>
  </div>

  <!-- Change password -->
  <div class="card">
    <div class="card-title">Change Password</div>
    <p style="font-size:13px;color:var(--text2);margin-bottom:20px">Choose a strong password with at least 8 characters.</p>
    <form method="POST">
        <?=csrfField()?>
      <input type="hidden" name="action" value="change_password"/>
      <div class="fg"><label>Current Password</label>
        <input type="password" name="current_password" required/>
      </div>
      <div class="fg"><label>New Password</label>
        <input type="password" name="new_password" placeholder="Min. 8 characters" required/>
      </div>
      <div class="fg"><label>Confirm New Password</label>
        <input type="password" name="confirm_password" required/>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Change Password</button>
    </form>

    <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border)">
      <div class="card-title">Account Info</div>
      <div style="display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Member since</span><span style="color:#fff"><?=date('d M Y',strtotime($client['created_at']??'now'))?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Account status</span><span style="color:var(--green);font-weight:600">Active</span></div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../views/portal/_footer.php'; ?>
