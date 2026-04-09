<?php
define('PORTAL_ROOT', dirname(__DIR__, 3));
require PORTAL_ROOT.'/vendor/autoload.php';
$dotenv=Dotenv\Dotenv::createImmutable(PORTAL_ROOT); $dotenv->load();
function db():PDO{static $pdo=null;if($pdo===null){$dsn=sprintf('pgsql:host=%s;port=%s;dbname=%s',$_ENV['DB_HOST'],$_ENV['DB_PORT'],$_ENV['DB_DATABASE']);$pdo=new PDO($dsn,$_ENV['DB_USERNAME'],$_ENV['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}return $pdo;}
$raw=file_get_contents('php://input');
file_put_contents(PORTAL_ROOT.'/logs/mpesa_callbacks.log',date('c').' '.$raw."\n",FILE_APPEND);
$data=json_decode($raw,true); if(!$data){http_response_code(400);exit;}
$body=$data['Body']['stkCallback']??null; if(!$body){http_response_code(400);exit;}
$checkoutId=$body['CheckoutRequestID']??''; $resultCode=$body['ResultCode']??-1;
$items=$body['CallbackMetadata']['Item']??[];
$meta=[]; foreach($items as $item) $meta[$item['Name']]=$item['Value']??null;
$receipt=$meta['MpesaReceiptNumber']??null; $amount=(float)($meta['Amount']??0);
if($resultCode==0&&$checkoutId){
    $stmt=db()->prepare("SELECT id,invoice_id,amount_kes FROM payments WHERE mpesa_checkout_id=?"); $stmt->execute([$checkoutId]); $payment=$stmt->fetch();
    if($payment){
        db()->prepare("UPDATE payments SET status='completed',mpesa_receipt=?,mpesa_raw=?,confirmed_at=NOW(),updated_at=NOW() WHERE mpesa_checkout_id=?")->execute([$receipt,$raw,$checkoutId]);
        db()->prepare("UPDATE invoices SET paid_kes=paid_kes+?,updated_at=NOW() WHERE id=?")->execute([$amount?:$payment['amount_kes'],$payment['invoice_id']]);
        $inv=db()->prepare("SELECT total_kes,paid_kes FROM invoices WHERE id=?"); $inv->execute([$payment['invoice_id']]); $invData=$inv->fetch();
        if($invData&&(float)$invData['paid_kes']>=(float)$invData['total_kes']) db()->prepare("UPDATE invoices SET status='paid',paid_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$payment['invoice_id']]);
    }
} elseif($checkoutId){
    db()->prepare("UPDATE payments SET status='failed',mpesa_raw=?,updated_at=NOW() WHERE mpesa_checkout_id=?")->execute([$raw,$checkoutId]);
}
http_response_code(200);
echo json_encode(['ResultCode'=>0,'ResultDesc'=>'Accepted']);
