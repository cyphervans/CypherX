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

// CSRF protection
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrfVerify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
    }
}
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '"/>';
}
function db(): PDO {
    static $pdo=null;
    if($pdo===null){$dsn=sprintf('pgsql:host=%s;port=%s;dbname=%s',$_ENV['DB_HOST'],$_ENV['DB_PORT'],$_ENV['DB_DATABASE']);$pdo=new PDO($dsn,$_ENV['DB_USERNAME'],$_ENV['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
    return $pdo;
}
function requireClient(): array {
    if(empty($_SESSION['client_id'])){header('Location: /portal/login.php');exit;}
    $stmt=db()->prepare("SELECT id,name,email,phone,company,avatar_url FROM users WHERE id=? AND is_active=TRUE");
    $stmt->execute([$_SESSION['client_id']]); $client=$stmt->fetch();
    if(!$client){session_destroy();header('Location: /portal/login.php');exit;}
    return $client;
}
function setFlash(string $type,string $msg):void{$_SESSION['flash']=['type'=>$type,'msg'=>$msg];}
function getFlash():?array{$f=$_SESSION['flash']??null;unset($_SESSION['flash']);return $f;}
function kes(float $a):string{return 'KES '.number_format($a,2);}
function timeAgo(string $d):string{$diff=time()-strtotime($d);if($diff<60)return 'just now';if($diff<3600)return floor($diff/60).'m ago';if($diff<86400)return floor($diff/3600).'h ago';return date('d M Y',strtotime($d));}
function badge(string $s):string{$m=['active'=>'#4caf7d','scoping'=>'#f5a623','proposed'=>'#2A7DE1','on_hold'=>'#9a8f85','review'=>'#f5a623','completed'=>'#4caf7d','cancelled'=>'#e24b4a','draft'=>'#9a8f85','sent'=>'#2A7DE1','paid'=>'#4caf7d','overdue'=>'#e24b4a','pending'=>'#f5a623','failed'=>'#e24b4a'];$c=$m[strtolower($s)]??'#9a8f85';return "<span style='padding:2px 10px;border-radius:4px;font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;background:{$c}22;color:{$c};border:1px solid {$c}44'>{$s}</span>";}
