<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client=requireClient();
header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD']!=='POST'){echo json_encode(['success'=>false,'message'=>'Method not allowed']);exit;}
$body=json_decode(file_get_contents('php://input'),true);
$invoiceId=$body['invoice_id']??''; $phone=trim($body['phone']??'');
if(!$invoiceId||!$phone){echo json_encode(['success'=>false,'message'=>'Required fields missing']);exit;}
$stmt=db()->prepare("SELECT i.*,p.title AS pt FROM invoices i JOIN projects p ON p.id=i.project_id WHERE i.id=? AND i.client_id=?");
$stmt->execute([$invoiceId,$client['id']]); $invoice=$stmt->fetch();
if(!$invoice){echo json_encode(['success'=>false,'message'=>'Invoice not found']);exit;}
if(!in_array($invoice['status'],['sent','overdue'])){echo json_encode(['success'=>false,'message'=>'Invoice cannot be paid now']);exit;}
$amount=(float)$invoice['total_kes']-(float)$invoice['paid_kes'];
if($amount<=0){echo json_encode(['success'=>false,'message'=>'Already paid']);exit;}
$isDev=empty($_ENV['MPESA_CONSUMER_KEY'])||$_ENV['MPESA_CONSUMER_KEY']==='YOUR_CONSUMER_KEY';
if($isDev){
    $checkoutId='DEV_'.uniqid();
    db()->prepare("INSERT INTO payments (invoice_id,client_id,amount_kes,method,status,mpesa_checkout_id,mpesa_phone) VALUES (?,?,?,'mpesa','pending',?,?)")->execute([$invoiceId,$client['id'],$amount,$checkoutId,$phone]);
    echo json_encode(['success'=>true,'checkout_id'=>$checkoutId,'dev_mode'=>true]);exit;
}
require dirname(__DIR__,2).'/src/Services/MpesaService.php';
$mpesa=new \CypherX\Services\MpesaService(); $result=$mpesa->stkPush($phone,$amount,$invoice['invoice_number']);
if($result['success']){
    db()->prepare("INSERT INTO payments (invoice_id,client_id,amount_kes,method,status,mpesa_checkout_id,mpesa_phone) VALUES (?,?,?,'mpesa','pending',?,?)")->execute([$invoiceId,$client['id'],$amount,$result['checkout_id'],$phone]);
    echo json_encode(['success'=>true,'checkout_id'=>$result['checkout_id']]);
} else { echo json_encode(['success'=>false,'message'=>$result['message']]); }
