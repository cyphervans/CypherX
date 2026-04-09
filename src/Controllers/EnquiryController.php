<?php
namespace CypherX\Controllers;
use CypherX\Config\{Database, Response};
use CypherX\Middleware\AuthMiddleware;
use CypherX\Services\MailService;

class EnquiryController
{
    public static function store(): void
    {
        $body = self::json();
        $errors = [];
        if (empty($body['name']))    $errors['name']    = 'Name is required';
        if (empty($body['email']))   $errors['email']   = 'Email is required';
        if (empty($body['message'])) $errors['message'] = 'Message is required';
        if (!empty($body['email']) && !filter_var($body['email'], FILTER_VALIDATE_EMAIL))
            $errors['email'] = 'Invalid email';
        if ($errors) Response::error('Validation failed', 422, $errors);

        $stmt = Database::connection()->prepare("
            INSERT INTO enquiries (name,email,phone,company,service,budget,timeline,message)
            VALUES (:name,:email,:phone,:company,:service,:budget,:timeline,:message)
            RETURNING id,created_at");
        $stmt->execute([
            ':name'=>trim($body['name']),':email'=>strtolower(trim($body['email'])),
            ':phone'=>$body['phone']??null,':company'=>$body['company']??null,
            ':service'=>$body['service']??null,':budget'=>$body['budget']??null,
            ':timeline'=>$body['timeline']??null,':message'=>trim($body['message']),
        ]);
        $row = $stmt->fetch();

        // Send email notification to admin
        try {
            $mailer = new MailService();
            $mailer->newEnquiry([
                'name'    => trim($body['name']),
                'email'   => strtolower(trim($body['email'])),
                'phone'   => $body['phone'] ?? null,
                'company' => $body['company'] ?? null,
                'service' => $body['service'] ?? null,
                'budget'  => $body['budget'] ?? null,
                'message' => trim($body['message']),
            ]);
        } catch (\Exception $e) {
            error_log('Enquiry email failed: ' . $e->getMessage());
        }

        Response::success(['id'=>$row['id'],'created_at'=>$row['created_at']],
            'Enquiry received. We will get back to you within 24 hours.', 201);
    }

    public static function index(): void
    {
        AuthMiddleware::handle('admin');
        $status=$_GET['status']??''; $page=max(1,(int)($_GET['page']??1));
        $limit=20; $offset=($page-1)*$limit;
        $where=$status?"WHERE status=:status":''; $params=$status?[':status'=>$status]:[];
        $db=Database::connection();
        $total=$db->prepare("SELECT COUNT(*) FROM enquiries $where");
        $total->execute($params); $count=(int)$total->fetchColumn();
        $stmt=$db->prepare("SELECT id,name,email,phone,company,service,budget,timeline,
            message,status,admin_notes,replied_at,created_at FROM enquiries $where
            ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        Response::success(['enquiries'=>$stmt->fetchAll(),'total'=>$count,'page'=>$page,
            'last_page'=>ceil($count/$limit)]);
    }

    public static function show(string $id): void
    {
        AuthMiddleware::handle('admin');
        $stmt=Database::connection()->prepare("SELECT * FROM enquiries WHERE id=?");
        $stmt->execute([$id]); $row=$stmt->fetch();
        if(!$row) Response::error('Enquiry not found',404);
        if($row['status']==='new'){
            Database::connection()->prepare("UPDATE enquiries SET status='read',updated_at=NOW() WHERE id=?")->execute([$id]);
            $row['status']='read';
        }
        Response::success(['enquiry'=>$row]);
    }

    public static function update(string $id): void
    {
        AuthMiddleware::handle('admin'); $body=self::json();
        $fields=[]; $params=[]; $allowed=['status','admin_notes','replied_at'];
        foreach($allowed as $f){ if(array_key_exists($f,$body)){ $fields[]="$f=:$f"; $params[":$f"]=$body[$f]; } }
        if(empty($fields)) Response::error('No valid fields',422);
        $fields[]='updated_at=NOW()'; $params[':id']=$id;
        Database::connection()->prepare("UPDATE enquiries SET ".implode(',',$fields)." WHERE id=:id")->execute($params);
        Response::success(null,'Enquiry updated');
    }

    private static function json(): array
    {
        $data=json_decode(file_get_contents('php://input'),true);
        if(!is_array($data)) Response::error('Invalid JSON',400);
        return $data;
    }
}
