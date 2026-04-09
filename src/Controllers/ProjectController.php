<?php
namespace CypherX\Controllers;
use CypherX\Config\{Database, Response};
use CypherX\Middleware\AuthMiddleware;

class ProjectController
{
    public static function index(): void
    {
        $user=AuthMiddleware::handle(); $db=Database::connection();
        $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
        if($user['role']==='admin'){
            $status=$_GET['status']??''; $where=$status?"WHERE p.status=:status":'';
            $params=$status?[':status'=>$status]:[];
        } else {
            $where="WHERE p.client_id=:cid AND p.client_visible=TRUE";
            $params=[':cid'=>$user['user_id']];
        }
        $total=$db->prepare("SELECT COUNT(*) FROM projects p $where");
        $total->execute($params); $count=(int)$total->fetchColumn();
        $stmt=$db->prepare("SELECT p.id,p.title,p.service_type,p.status,p.priority,
            p.budget_kes,p.paid_kes,p.start_date,p.due_date,p.progress,p.created_at,
            u.name AS client_name,u.email AS client_email
            FROM projects p JOIN users u ON u.id=p.client_id $where
            ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        Response::success(['projects'=>$stmt->fetchAll(),'total'=>$count,'page'=>$page,'last_page'=>ceil($count/$limit)]);
    }

    public static function show(string $id): void
    {
        $user=AuthMiddleware::handle(); $db=Database::connection();
        $stmt=$db->prepare("SELECT p.*,u.name AS client_name,u.email AS client_email,u.phone AS client_phone
            FROM projects p JOIN users u ON u.id=p.client_id WHERE p.id=?");
        $stmt->execute([$id]); $project=$stmt->fetch();
        if(!$project) Response::error('Project not found',404);
        if($user['role']==='client'&&($project['client_id']!==$user['user_id']||!$project['client_visible']))
            Response::error('Project not found',404);
        $upd=$db->prepare("SELECT pu.id,pu.message,pu.progress,pu.is_client_visible,pu.created_at,u.name AS author_name
            FROM project_updates pu JOIN users u ON u.id=pu.author_id WHERE pu.project_id=?
            ".($user['role']==='client'?"AND pu.is_client_visible=TRUE":"")." ORDER BY pu.created_at DESC");
        $upd->execute([$id]); $project['updates']=$upd->fetchAll();
        $files=$db->prepare("SELECT f.id,f.original_name,f.mime_type,f.size_bytes,f.category,f.download_count,f.created_at
            FROM files f WHERE f.project_id=? ".($user['role']==='client'?"AND f.is_client_visible=TRUE":"")." ORDER BY f.created_at DESC");
        $files->execute([$id]); $project['files']=$files->fetchAll();
        Response::success(['project'=>$project]);
    }

    public static function store(): void
    {
        AuthMiddleware::handle('admin'); $body=self::json(); $errors=[];
        if(empty($body['client_id'])) $errors['client_id']='Client required';
        if(empty($body['title'])) $errors['title']='Title required';
        if(empty($body['service_type'])) $errors['service_type']='Service type required';
        if($errors) Response::error('Validation failed',422,$errors);
        $stmt=Database::connection()->prepare("INSERT INTO projects
            (client_id,enquiry_id,title,description,service_type,status,priority,budget_kes,start_date,due_date,admin_notes)
            VALUES (:cid,:eid,:title,:desc,:stype,:status,:priority,:budget,:sdate,:ddate,:notes) RETURNING id");
        $stmt->execute([':cid'=>$body['client_id'],':eid'=>$body['enquiry_id']??null,
            ':title'=>trim($body['title']),':desc'=>$body['description']??null,
            ':stype'=>$body['service_type'],':status'=>$body['status']??'scoping',
            ':priority'=>$body['priority']??'normal',':budget'=>$body['budget_kes']??null,
            ':sdate'=>$body['start_date']??null,':ddate'=>$body['due_date']??null,':notes'=>$body['admin_notes']??null]);
        Response::success(['id'=>$stmt->fetchColumn()],'Project created',201);
    }

    public static function update(string $id): void
    {
        AuthMiddleware::handle('admin'); $body=self::json();
        $allowed=['title','description','service_type','status','priority','budget_kes',
            'start_date','due_date','progress','admin_notes','client_visible','completed_at'];
        $fields=[]; $params=[];
        foreach($allowed as $f){ if(array_key_exists($f,$body)){ $fields[]="$f=:$f"; $params[":$f"]=$body[$f]; } }
        if(empty($fields)) Response::error('No valid fields',422);
        $fields[]='updated_at=NOW()'; $params[':id']=$id;
        Database::connection()->prepare("UPDATE projects SET ".implode(',',$fields)." WHERE id=:id")->execute($params);
        Response::success(null,'Project updated');
    }

    public static function addUpdate(string $id): void
    {
        $user=AuthMiddleware::handle('admin'); $body=self::json();
        if(empty($body['message'])) Response::error('Message required',422);
        Database::connection()->prepare("INSERT INTO project_updates
            (project_id,author_id,message,progress,is_client_visible) VALUES (?,?,?,?,?)")
            ->execute([$id,$user['user_id'],trim($body['message']),$body['progress']??null,$body['is_client_visible']??true]);
        if(isset($body['progress']))
            Database::connection()->prepare("UPDATE projects SET progress=?,updated_at=NOW() WHERE id=?")->execute([$body['progress'],$id]);
        Response::success(null,'Update added',201);
    }

    private static function json(): array
    {
        $data=json_decode(file_get_contents('php://input'),true);
        if(!is_array($data)) Response::error('Invalid JSON',400);
        return $data;
    }
}
