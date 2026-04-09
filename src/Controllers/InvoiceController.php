<?php
namespace CypherX\Controllers;
use CypherX\Config\{Database, Response};
use CypherX\Middleware\AuthMiddleware;

class InvoiceController
{
    public static function index(): void
    {
        $user=AuthMiddleware::handle(); $db=Database::connection();
        $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
        if($user['role']==='admin'){
            $status=$_GET['status']??''; $where=$status?"WHERE i.status=:status":''; $params=$status?[':status'=>$status]:[];
        } else { $where="WHERE i.client_id=:cid"; $params=[':cid'=>$user['user_id']]; }
        $total=$db->prepare("SELECT COUNT(*) FROM invoices i $where"); $total->execute($params); $count=(int)$total->fetchColumn();
        $stmt=$db->prepare("SELECT i.id,i.invoice_number,i.status,i.subtotal_kes,i.tax_kes,i.total_kes,
            i.paid_kes,i.due_date,i.sent_at,i.paid_at,i.created_at,p.title AS project_title,u.name AS client_name
            FROM invoices i JOIN projects p ON p.id=i.project_id JOIN users u ON u.id=i.client_id
            $where ORDER BY i.created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        Response::success(['invoices'=>$stmt->fetchAll(),'total'=>$count,'page'=>$page,'last_page'=>ceil($count/$limit)]);
    }

    public static function show(string $id): void
    {
        $user=AuthMiddleware::handle();
        $stmt=Database::connection()->prepare("SELECT i.*,p.title AS project_title,
            u.name AS client_name,u.email AS client_email,u.phone AS client_phone,u.company AS client_company
            FROM invoices i JOIN projects p ON p.id=i.project_id JOIN users u ON u.id=i.client_id WHERE i.id=?");
        $stmt->execute([$id]); $invoice=$stmt->fetch();
        if(!$invoice) Response::error('Invoice not found',404);
        if($user['role']==='client'&&$invoice['client_id']!==$user['user_id']) Response::error('Invoice not found',404);
        $pay=Database::connection()->prepare("SELECT id,amount_kes,method,status,mpesa_receipt,reference,confirmed_at,created_at FROM payments WHERE invoice_id=? ORDER BY created_at DESC");
        $pay->execute([$id]); $invoice['payments']=$pay->fetchAll();
        Response::success(['invoice'=>$invoice]);
    }

    public static function store(): void
    {
        AuthMiddleware::handle('admin'); $body=self::json(); $errors=[];
        if(empty($body['project_id'])) $errors['project_id']='Project required';
        if(empty($body['client_id']))  $errors['client_id']='Client required';
        if(empty($body['due_date']))   $errors['due_date']='Due date required';
        if(empty($body['line_items'])) $errors['line_items']='Line items required';
        if($errors) Response::error('Validation failed',422,$errors);
        $items=$body['line_items']; $subtotal=array_sum(array_column($items,'amount'));
        $taxRate=$body['tax_rate']??16.00; $tax=round($subtotal*($taxRate/100),2); $total=$subtotal+$tax;
        $db=Database::connection();
        $c=(int)$db->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
        $num='CX-INV-'.date('Y').'-'.str_pad($c+1,4,'0',STR_PAD_LEFT);
        $stmt=$db->prepare("INSERT INTO invoices
            (project_id,client_id,invoice_number,status,subtotal_kes,tax_rate,tax_kes,total_kes,paid_kes,due_date,notes,line_items)
            VALUES (:pid,:cid,:num,'draft',:sub,:tr,:tax,:total,0,:due,:notes,:items) RETURNING id");
        $stmt->execute([':pid'=>$body['project_id'],':cid'=>$body['client_id'],':num'=>$num,
            ':sub'=>$subtotal,':tr'=>$taxRate,':tax'=>$tax,':total'=>$total,
            ':due'=>$body['due_date'],':notes'=>$body['notes']??null,':items'=>json_encode($items)]);
        Response::success(['id'=>$stmt->fetchColumn(),'invoice_number'=>$num],'Invoice created',201);
    }

    public static function update(string $id): void
    {
        AuthMiddleware::handle('admin'); $body=self::json();
        $allowed=['status','due_date','notes','sent_at','paid_at']; $fields=[]; $params=[];
        foreach($allowed as $f){ if(array_key_exists($f,$body)){ $fields[]="$f=:$f"; $params[":$f"]=$body[$f]; } }
        if(empty($fields)) Response::error('No valid fields',422);
        $fields[]='updated_at=NOW()'; $params[':id']=$id;
        Database::connection()->prepare("UPDATE invoices SET ".implode(',',$fields)." WHERE id=:id")->execute($params);
        Response::success(null,'Invoice updated');
    }

    private static function json(): array
    {
        $data=json_decode(file_get_contents('php://input'),true);
        if(!is_array($data)) Response::error('Invalid JSON',400);
        return $data;
    }
}
