<?php
define('ADMIN_ROOT', dirname(__DIR__, 2));
require ADMIN_ROOT . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(ADMIN_ROOT);
$dotenv->load();
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

if (!empty($_SESSION['admin_id'])) { header('Location: /admin/'); exit; }

function db(): PDO {
    static $pdo=null;
    if($pdo===null){$dsn=sprintf('pgsql:host=%s;port=%s;dbname=%s',$_ENV['DB_HOST'],$_ENV['DB_PORT'],$_ENV['DB_DATABASE']);$pdo=new PDO($dsn,$_ENV['DB_USERNAME'],$_ENV['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
    return $pdo;
}

// Brute force protection — max 5 attempts per 15 minutes
$ip       = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$lockKey  = 'login_attempts_' . md5($ip);
$attempts = $_SESSION[$lockKey] ?? ['count'=>0,'first'=>time()];

// Reset window after 15 minutes
if (time() - $attempts['first'] > 900) {
    $attempts = ['count'=>0,'first'=>time()];
}

$locked = $attempts['count'] >= 5;
$error  = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && !$locked) {
    $email=trim($_POST['email']??''); $password=$_POST['password']??'';
    if ($email && $password) {
        $stmt=db()->prepare("SELECT id,name,password_hash FROM users WHERE email=? AND role='admin' AND is_active=TRUE");
        $stmt->execute([strtolower($email)]); $user=$stmt->fetch();
        if ($user && password_verify($password,$user['password_hash'])) {
            $_SESSION['admin_id']=$user['id'];
            $_SESSION[$lockKey]=['count'=>0,'first'=>time()];
            db()->prepare("UPDATE users SET last_login_at=NOW() WHERE id=?")->execute([$user['id']]);
            header('Location: /admin/'); exit;
        }
        $attempts['count']++;
        $_SESSION[$lockKey] = $attempts;
        $remaining = 5 - $attempts['count'];
        $error = $remaining > 0 ? "Invalid email or password. $remaining attempt(s) remaining." : 'Too many failed attempts. Please wait 15 minutes.';
        $locked = $attempts['count'] >= 5;
    } else { $error='Please enter email and password.'; }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Admin Login — CypherX</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#080808;color:#e8e2da;min-height:100vh;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
body::before{content:'';position:fixed;inset:0;background-image:repeating-linear-gradient(-55deg,transparent 0,transparent 40px,rgba(42,125,225,.012) 40px,rgba(42,125,225,.012) 41px);pointer-events:none}
.orb{position:fixed;width:600px;height:600px;background:radial-gradient(circle,#0d2d5e,transparent 65%);top:-200px;right:-200px;border-radius:50%;filter:blur(100px);opacity:.2;pointer-events:none}
.card{background:#161616;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:44px;width:100%;max-width:400px;position:relative;z-index:1;box-shadow:0 40px 80px rgba(0,0,0,.5)}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,#2A7DE1,transparent);border-radius:16px 16px 0 0}
.logo{display:flex;align-items:center;gap:10px;margin-bottom:32px}
.logo-text{font-weight:700;font-size:18px;color:#fff;letter-spacing:-.3px}.logo-text span{color:#2A7DE1}
h1{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.5px;margin-bottom:6px}
.sub{font-size:13.5px;color:#9a8f85;margin-bottom:28px}
.error{background:rgba(226,75,74,.12);border:1px solid rgba(226,75,74,.25);color:#e24b4a;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:18px}
.warning{background:rgba(245,166,35,.12);border:1px solid rgba(245,166,35,.25);color:#f5a623;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:18px}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:14px}
.fg label{font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:#524840}
.fg input{background:rgba(0,0,0,.4);border:1px solid rgba(255,255,255,.07);border-radius:8px;padding:10px 14px;color:#e8e2da;font-family:inherit;font-size:13.5px;outline:none;width:100%;transition:all .2s}
.fg input:focus{border-color:#2A7DE1;background:rgba(42,125,225,.04);box-shadow:0 0 0 3px rgba(42,125,225,.1)}
.fg input:disabled{opacity:.5;cursor:not-allowed}
.btn{width:100%;padding:12px;background:#2A7DE1;color:#fff;border:none;border-radius:8px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:6px}
.btn:hover:not(:disabled){background:#4E9AFF}
.btn:disabled{opacity:.5;cursor:not-allowed}
.back{text-align:center;margin-top:20px;font-size:12.5px;color:#524840}
.back a{color:#2A7DE1;text-decoration:none}
</style></head><body>
<div class="orb"></div>
<div class="card">
  <div class="logo">
    <svg width="32" height="37" viewBox="0 0 64 74" fill="none"><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" fill="#2A7DE1" opacity="0.18"/><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" stroke="#2A7DE1" stroke-width="2.8" stroke-linejoin="round"/><polygon points="32,14 50,24 50,50 32,60 14,50 14,24" stroke="#2A7DE1" stroke-width="0.9" stroke-linejoin="round" opacity="0.45"/><text x="32" y="38" text-anchor="middle" dominant-baseline="central" font-family="Inter,sans-serif" font-size="19" font-weight="800" fill="#ffffff" letter-spacing="-0.8">CX</text></svg>
    <span class="logo-text">Cypher<span>X</span></span>
  </div>
  <h1>Admin Login</h1>
  <p class="sub">Sign in to manage your CypherX dashboard</p>
  <?php if($locked): ?>
    <div class="warning">⚠ Too many failed attempts. Please wait 15 minutes before trying again.</div>
  <?php elseif($error): ?>
    <div class="error"><?=htmlspecialchars($error)?></div>
  <?php endif; ?>
  <form method="POST">
    <div class="fg"><label>Email</label><input type="email" name="email" placeholder="cyphervans@gmail.com" value="<?=htmlspecialchars($_POST['email']??'')?>" <?=$locked?'disabled':''?> autofocus required/></div>
    <div class="fg"><label>Password</label><input type="password" name="password" placeholder="Your password" <?=$locked?'disabled':''?> required/></div>
    <button type="submit" class="btn" <?=$locked?'disabled':''?>>Sign In to Dashboard</button>
  </form>
  <div class="back"><a href="/">← Back to website</a></div>
</div>
</body></html>
