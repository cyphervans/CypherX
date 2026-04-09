<?php
define('ROOT', '/Users/mac/Sites/cypherx');
require ROOT . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(ROOT);
$dotenv->load();
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

function db(): PDO {
    static $pdo=null;
    if($pdo===null){$dsn=sprintf('pgsql:host=%s;port=%s;dbname=%s',$_ENV['DB_HOST'],$_ENV['DB_PORT'],$_ENV['DB_DATABASE']);$pdo=new PDO($dsn,$_ENV['DB_USERNAME'],$_ENV['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
    return $pdo;
}

$token   = $_GET['token'] ?? '';
$error   = '';
$success = false;
$valid   = false;
$user    = null;

if ($token) {
    $stmt = db()->prepare("
        SELECT s.user_id, s.expires_at, u.name, u.email
        FROM sessions s JOIN users u ON u.id=s.user_id
        WHERE s.token_hash=? AND s.ip_address='password_reset' AND s.expires_at>NOW()
    ");
    $stmt->execute([hash('sha256',$token)]);
    $row = $stmt->fetch();
    if ($row) { $valid = true; $user = $row; }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && $valid) {
    $pw  = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    if (strlen($pw) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pw !== $pw2) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost'=>12]);
        db()->prepare("UPDATE users SET password_hash=?,updated_at=NOW() WHERE id=?")->execute([$hash,$user['user_id']]);
        db()->prepare("DELETE FROM sessions WHERE token_hash=?")->execute([hash('sha256',$token)]);
        $success = true;
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Reset Password — CypherX</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#080808;color:#e8e2da;min-height:100vh;display:flex;align-items:center;justify-content:center;-webkit-font-smoothing:antialiased}
.card{background:#161616;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:44px;width:100%;max-width:420px;position:relative;box-shadow:0 40px 80px rgba(0,0,0,.5)}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,#2A7DE1,transparent);border-radius:16px 16px 0 0}
.logo{display:flex;align-items:center;gap:10px;margin-bottom:32px}
.logo-text{font-weight:700;font-size:18px;color:#fff}.logo-text span{color:#2A7DE1}
h1{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.5px;margin-bottom:6px}
.sub{font-size:13.5px;color:#9a8f85;margin-bottom:28px}
.error{background:rgba(226,75,74,.12);border:1px solid rgba(226,75,74,.25);color:#e24b4a;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:18px}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:14px}
.fg label{font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#524840}
.fg input{background:rgba(0,0,0,.4);border:1px solid rgba(255,255,255,.07);border-radius:8px;padding:10px 14px;color:#e8e2da;font-family:inherit;font-size:13.5px;outline:none;width:100%;transition:all .2s}
.fg input:focus{border-color:#2A7DE1;background:rgba(42,125,225,.04);box-shadow:0 0 0 3px rgba(42,125,225,.1)}
.btn{width:100%;padding:12px;background:#2A7DE1;color:#fff;border:none;border-radius:8px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:6px}
.btn:hover{background:#4E9AFF}
.links{text-align:center;margin-top:20px;font-size:12.5px;color:#524840}
.links a{color:#2A7DE1;text-decoration:none}
</style></head><body>
<div class="card">
  <div class="logo">
    <svg width="32" height="37" viewBox="0 0 64 74" fill="none"><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" fill="#2A7DE1" opacity="0.18"/><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" stroke="#2A7DE1" stroke-width="2.8" stroke-linejoin="round"/><polygon points="32,14 50,24 50,50 32,60 14,50 14,24" stroke="#2A7DE1" stroke-width="0.9" stroke-linejoin="round" opacity="0.45"/><text x="32" y="38" text-anchor="middle" dominant-baseline="central" font-family="Inter,sans-serif" font-size="19" font-weight="800" fill="#ffffff" letter-spacing="-0.8">CX</text></svg>
    <span class="logo-text">Cypher<span>X</span></span>
  </div>
  <?php if($success): ?>
    <div style="text-align:center;padding:20px 0">
      <div style="font-size:48px;margin-bottom:16px">✅</div>
      <h1 style="margin-bottom:10px">Password Updated!</h1>
      <p style="color:#9a8f85;font-size:14px;margin-bottom:24px">Your password has been reset successfully. You can now log in with your new password.</p>
      <a href="/portal/login.php" style="display:inline-block;padding:12px 24px;background:#2A7DE1;color:#fff;text-decoration:none;border-radius:8px;font-weight:600">Go to Login</a>
    </div>
  <?php elseif(!$valid): ?>
    <div style="text-align:center;padding:20px 0">
      <div style="font-size:48px;margin-bottom:16px">⚠️</div>
      <h1 style="margin-bottom:10px">Link Expired</h1>
      <p style="color:#9a8f85;font-size:14px;margin-bottom:24px">This password reset link is invalid or has expired. Please request a new one.</p>
      <a href="/forgot-password.php" style="display:inline-block;padding:12px 24px;background:#2A7DE1;color:#fff;text-decoration:none;border-radius:8px;font-weight:600">Request New Link</a>
    </div>
  <?php else: ?>
    <h1>Set New Password</h1>
    <p class="sub">Hi <?=htmlspecialchars($user['name'])?>, create a new password for your account</p>
    <?php if($error): ?><div class="error"><?=htmlspecialchars($error)?></div><?php endif; ?>
    <form method="POST">
      <div class="fg"><label>New Password</label>
        <input type="password" name="password" placeholder="Min. 8 characters" autofocus required/>
      </div>
      <div class="fg"><label>Confirm Password</label>
        <input type="password" name="password2" placeholder="Repeat your password" required/>
      </div>
      <button type="submit" class="btn">Update Password</button>
    </form>
    <div class="links"><a href="/login.html">← Back to login</a></div>
  <?php endif; ?>
</div>
</body></html>
