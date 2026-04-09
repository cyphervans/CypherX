<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client=requireClient();
header('Content-Type: application/json');
$checkoutId=$_GET['checkout_id']??'';
if(!$checkoutId){echo json_encode(['status'=>'unknown']);exit;}
$stmt=db()->prepare("SELECT id,status,mpesa_receipt,amount_kes,invoice_id,created_at FROM payments WHERE mpesa_checkout_id=? AND client_id=?");
$stmt->execute([$checkoutId,$client['id']]); $p=$stmt->fetch();
if(!$p){echo json_encode(['status'=>'not_found']);exit;}
if($p['status']==='completed'){echo json_encode(['status'=>'completed','receipt'=>$p['mpesa_receipt']]);exit;}
if($p['status']==='failed'){echo json_encode(['status'=>'failed']);exit;}

function confirmPayment(string $checkoutId, array $p, array $client, string $receipt): void {
    db()->prepare("UPDATE payments SET status='completed',mpesa_receipt=?,confirmed_at=NOW(),updated_at=NOW() WHERE mpesa_checkout_id=?")->execute([$receipt,$checkoutId]);
    db()->prepare("UPDATE invoices SET paid_kes=paid_kes+?,updated_at=NOW() WHERE id=?")->execute([$p['amount_kes'],$p['invoice_id']]);
    $inv=db()->prepare("SELECT id,invoice_number,total_kes,paid_kes FROM invoices WHERE id=?"); $inv->execute([$p['invoice_id']]); $invData=$inv->fetch();
    if((float)$invData['paid_kes']>=(float)$invData['total_kes']) db()->prepare("UPDATE invoices SET status='paid',paid_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$p['invoice_id']]);

    // Send email notifications
    try {
        define('PORTAL_ROOT', dirname(__DIR__, 2));
        require_once PORTAL_ROOT.'/src/Services/MailService.php';
        $mailer = new \CypherX\Services\MailService();
        $mailer->paymentReceived(
            ['amount_kes'=>$p['amount_kes'],'mpesa_receipt'=>$receipt],
            $invData,
            $client
        );
    } catch (\Exception $e) {
        error_log('Payment email failed: '.$e->getMessage());
    }
}

if(str_starts_with($checkoutId,'DEV_')){
    $age=time()-strtotime($p['created_at']);
    if($age>=10){
        $receipt='DEV'.strtoupper(substr(uniqid(),-8));
        confirmPayment($checkoutId,$p,$client,$receipt);
        echo json_encode(['status'=>'completed','receipt'=>$receipt,'payment_id'=>$p['id'],'dev_mode'=>true]);exit;
    }
}
echo json_encode(['status'=>'pending']);
