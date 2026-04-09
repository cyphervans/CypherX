<?php
define('PORTAL_ROOT', dirname(__DIR__, 2));
require PORTAL_ROOT . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(PORTAL_ROOT);
$dotenv->load();
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

if (!empty($_SESSION['client_id'])) { header('Location: /portal/'); exit; }

function db(): PDO {
    static $pdo=null;
    if($pdo===null){$dsn=sprintf('pgsql:host=%s;port=%s;dbname=%s',$_ENV['DB_HOST'],$_ENV['DB_PORT'],$_ENV['DB_DATABASE']);$pdo=new PDO($dsn,$_ENV['DB_USERNAME'],$_ENV['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
    return $pdo;
}

// Brute force protection — max 5 attempts per 15 minutes
$ip      = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$lockKey = 'portal_attempts_' . md5($ip);
$attempts= $_SESSION[$lockKey] ?? ['count'=>0,'first'=>time()];
if (time() - $attempts['first'] > 900) $attempts = ['count'=>0,'first'=>time()];
$locked  = $attempts['count'] >= 5;
$error   = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && !$locked) {
    $email=trim($_POST['email']??''); $password=$_POST['password']??'';
    if ($email && $password) {
        $stmt=db()->prepare("SELECT id,name,password_hash FROM users WHERE email=? AND is_active=TRUE");
        $stmt->execute([strtolower($email)]); $user=$stmt->fetch();
        if ($user && password_verify($password,$user['password_hash'])) {
            $_SESSION['client_id']=$user['id'];
            $_SESSION[$lockKey]=['count'=>0,'first'=>time()];
            db()->prepare("UPDATE users SET last_login_at=NOW() WHERE id=?")->execute([$user['id']]);
            header('Location: /portal/'); exit;
        }
        $attempts['count']++;
        $_SESSION[$lockKey]=$attempts;
        $remaining = 5 - $attempts['count'];
        $error = $remaining > 0 ? "Invalid email or password. $remaining attempt(s) remaining." : 'Too many failed attempts. Please wait 15 minutes.';
        $locked = $attempts['count'] >= 5;
    } else { $error='Please enter your email and password.'; }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Client Login — CypherX Portal</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#080808;color:#e8e2da;min-height:100vh;display:grid;grid-template-columns:1fr 1fr;-webkit-font-smoothing:antialiased}
.left{background:linear-gradient(160deg,#0f0f0f,#080808);padding:60px;display:flex;flex-direction:column;justify-content:space-between;border-right:1px solid rgba(255,255,255,.07);position:relative;overflow:hidden}
.left::before{content:'';position:absolute;inset:0;background-image:repeating-linear-gradient(-55deg,transparent 0,transparent 40px,rgba(42,125,225,.012) 40px,rgba(42,125,225,.012) 41px);pointer-events:none}
.orb{position:absolute;width:500px;height:500px;background:radial-gradient(circle,#0d2d5e,transparent 65%);bottom:-200px;right:-200px;border-radius:50%;filter:blur(100px);opacity:.25}
.left-title{font-size:clamp(22px,3vw,30px);font-weight:800;color:#fff;letter-spacing:-1px;line-height:1.25;margin:36px 0 12px}
.left-title em{font-style:normal;color:#2A7DE1}
.left-sub{font-size:14px;color:#9a8f85;line-height:1.75;margin-bottom:28px}
.feature{display:flex;align-items:center;gap:12px;padding:12px 14px;background:rgba(42,125,225,.07);border:1px solid rgba(42,125,225,.18);border-radius:10px;margin-bottom:8px}
.feat-icon{width:32px;height:32px;background:rgba(42,125,225,.15);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0}
.feat-title{font-size:13px;font-weight:600;color:#fff}.feat-sub{font-size:11px;color:#9a8f85}
.right{display:flex;align-items:center;justify-content:center;padding:60px 40px}
.form-card{width:100%;max-width:370px}
.logo{display:flex;align-items:center;gap:10px;margin-bottom:30px}
.logo-text{font-weight:700;font-size:18px;color:#fff;letter-spacing:-.3px}.logo-text span{color:#2A7DE1}
h1{font-size:21px;font-weight:800;color:#fff;letter-spacing:-.5px;margin-bottom:5px}
.sub{font-size:13px;color:#9a8f85;margin-bottom:24px}
.error{background:rgba(226,75,74,.12);border:1px solid rgba(226,75,74,.25);color:#e24b4a;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:16px}
.warning{background:rgba(245,166,35,.12);border:1px solid rgba(245,166,35,.25);color:#f5a623;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:16px}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:13px}
.fg label{font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#524840}
.fg input{background:rgba(0,0,0,.4);border:1px solid rgba(255,255,255,.07);border-radius:8px;padding:10px 14px;color:#e8e2da;font-family:inherit;font-size:13.5px;outline:none;width:100%;transition:all .2s}
.fg input:focus{border-color:#2A7DE1;background:rgba(42,125,225,.04);box-shadow:0 0 0 3px rgba(42,125,225,.1)}
.fg input:disabled{opacity:.5}
.btn{width:100%;padding:12px;background:#2A7DE1;color:#fff;border:none;border-radius:8px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:4px}
.btn:hover:not(:disabled){background:#4E9AFF}
.btn:disabled{opacity:.5;cursor:not-allowed}
.links{display:flex;justify-content:space-between;margin-top:16px;font-size:12px;color:#524840}
.links a{color:#2A7DE1;text-decoration:none}
@media(max-width:700px){body{grid-template-columns:1fr}.left{display:none}}
</style></head><body>
<div class="left">
  <div class="orb"></div>
  <a href="/" style="display:inline-flex;align-items:center;gap:9px;text-decoration:none;position:relative;z-index:1">
    <svg width="30" height="35" viewBox="0 0 64 74" fill="none"><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" fill="#2A7DE1" opacity="0.18"/><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" stroke="#2A7DE1" stroke-width="2.8" stroke-linejoin="round"/><polygon points="32,14 50,24 50,50 32,60 14,50 14,24" stroke="#2A7DE1" stroke-width="0.9" stroke-linejoin="round" opacity="0.45"/><text x="32" y="38" text-anchor="middle" dominant-baseline="central" font-family="Inter,sans-serif" font-size="19" font-weight="800" fill="#ffffff" letter-spacing="-0.8">CX</text></svg>
    <span style="font-weight:700;font-size:17px;color:#fff">Cypher<span style="color:#2A7DE1">X</span></span>
  </a>
  <div style="position:relative;z-index:1">
    <div class="left-title">Your project portal.<br/><em>Everything in one place.</em></div>
    <p class="left-sub">Track projects, pay invoices via M-Pesa, and download deliverables from your CypherX client portal.</p>
    <div class="feature"><div class="feat-icon">📊</div><div><div class="feat-title">Live project tracking</div><div class="feat-sub">Real-time progress updates</div></div></div>
    <div class="feature"><div class="feat-icon">📄</div><div><div class="feat-title">Invoices &amp; M-Pesa payments</div><div class="feat-sub">Pay securely via STK Push</div></div></div>
    <div class="feature"><div class="feat-icon">📁</div><div><div class="feat-title">Files &amp; deliverables</div><div class="feat-sub">Download project documents</div></div></div>
  </div>
  <p style="font-size:12px;color:#524840;position:relative;z-index:1">© 2025 CypherX · Nairobi, Kenya</p>
</div>
<div class="right">
  <div class="form-card">
    <div class="logo">
      <svg width="30" height="35" viewBox="0 0 64 74" fill="none"><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" fill="#2A7DE1" opacity="0.18"/><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" stroke="#2A7DE1" stroke-width="2.8" stroke-linejoin="round"/><polygon points="32,14 50,24 50,50 32,60 14,50 14,24" stroke="#2A7DE1" stroke-width="0.9" stroke-linejoin="round" opacity="0.45"/><text x="32" y="38" text-anchor="middle" dominant-baseline="central" font-family="Inter,sans-serif" font-size="19" font-weight="800" fill="#ffffff" letter-spacing="-0.8">CX</text></svg>
      <span class="logo-text">Cypher<span>X</span></span>
    </div>
    <h1>Client Portal</h1>
    <p class="sub">Sign in to view your projects and invoices</p>
    <?php if($locked): ?>
      <div class="warning">⚠ Too many failed attempts. Please wait 15 minutes.</div>
    <?php elseif($error): ?>
      <div class="error"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="fg"><label>Email</label><input type="email" name="email" placeholder="your@email.com" value="<?=htmlspecialchars($_POST['email']??'')?>" <?=$locked?'disabled':''?> autofocus required/></div>
      <div class="fg"><label>Password</label><input type="password" name="password" placeholder="Your password" <?=$locked?'disabled':''?> required/></div>
      <button type="submit" class="btn" <?=$locked?'disabled':''?>>Sign In</button>
    </form>
    <div class="links"><a href="/">← Back to website</a><a href="/forgot-password.php">Forgot password?</a><a href="/signup.html">Create account</a></div>
  </div>
</div>
</body></html>
