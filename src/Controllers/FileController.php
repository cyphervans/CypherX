<?php
namespace CypherX\Controllers;
use CypherX\Config\{Database, Response};
use CypherX\Middleware\AuthMiddleware;

class FileController
{
    private static array $allowed=[
        'application/pdf','application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/jpeg','image/png','image/gif','image/webp',
        'text/plain','application/zip',
    ];

    public static function upload(): void
    {
        $user=AuthMiddleware::handle();
        if(empty($_FILES['file'])) Response::error('No file uploaded',422);
        $f=$_FILES['file']; $max=(int)($_ENV['UPLOAD_MAX_SIZE']??10485760);
        if($f['error']!==UPLOAD_ERR_OK) Response::error('Upload error: '.$f['error'],422);
        if($f['size']>$max) Response::error('File too large. Max '.($max/1048576).'MB',422);
        $fi=finfo_open(FILEINFO_MIME_TYPE); $mime=finfo_file($fi,$f['tmp_name']); finfo_close($fi);
        if(!in_array($mime,self::$allowed)) Response::error('File type not allowed: '.$mime,422);
        $cat=$_POST['category']??'document';
        $sub=match($cat){'image'=>'images','invoice'=>'invoices',default=>'documents'};
        $dir=dirname(__DIR__,3).'/uploads/'.$sub;
        if(!is_dir($dir)) mkdir($dir,0755,true);
        $ext=pathinfo($f['name'],PATHINFO_EXTENSION);
        $stored=uniqid('cx_',true).'.'.strtolower($ext);
        $path='uploads/'.$sub.'/'.$stored;
        if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$stored)) Response::error('Failed to save file',500);
        $stmt=Database::connection()->prepare("INSERT INTO files
            (project_id,uploaded_by,original_name,stored_name,file_path,mime_type,size_bytes,category,is_client_visible)
            VALUES (?,?,?,?,?,?,?,?,?) RETURNING id");
        $stmt->execute([$_POST['project_id']??null,$user['user_id'],$f['name'],$stored,$path,$mime,$f['size'],$cat,$_POST['is_client_visible']??true]);
        Response::success(['id'=>$stmt->fetchColumn(),'original_name'=>$f['name'],'mime_type'=>$mime,'size_bytes'=>$f['size']],'File uploaded',201);
    }

    public static function index(): void
    {
        $user=AuthMiddleware::handle(); $db=Database::connection(); $pid=$_GET['project_id']??'';
        if($user['role']==='admin'){
            $where=$pid?"WHERE f.project_id=:pid":''; $params=$pid?[':pid'=>$pid]:[];
        } else {
            $where="WHERE f.is_client_visible=TRUE AND p.client_id=:cid".($pid?" AND f.project_id=:pid":'');
            $params=[':cid'=>$user['user_id']]; if($pid) $params[':pid']=$pid;
        }
        $stmt=$db->prepare("SELECT f.id,f.original_name,f.mime_type,f.size_bytes,f.category,f.download_count,f.created_at,p.title AS project_title
            FROM files f LEFT JOIN projects p ON p.id=f.project_id $where ORDER BY f.created_at DESC");
        $stmt->execute($params);
        Response::success(['files'=>$stmt->fetchAll()]);
    }

    public static function download(string $id): void
    {
        $user=AuthMiddleware::handle(); $db=Database::connection();
        $stmt=$db->prepare("SELECT f.*,p.client_id FROM files f LEFT JOIN projects p ON p.id=f.project_id WHERE f.id=?");
        $stmt->execute([$id]); $file=$stmt->fetch();
        if(!$file) Response::error('File not found',404);
        if($user['role']==='client'&&(!$file['is_client_visible']||$file['client_id']!==$user['user_id'])) Response::error('File not found',404);
        $full=dirname(__DIR__,3).'/'.$file['file_path'];
        if(!file_exists($full)) Response::error('File not found on server',404);
        $db->prepare("UPDATE files SET download_count=download_count+1 WHERE id=?")->execute([$id]);
        header('Content-Type: '.$file['mime_type']);
        header('Content-Disposition: attachment; filename="'.$file['original_name'].'"');
        header('Content-Length: '.$file['size_bytes']);
        readfile($full); exit;
    }

    public static function destroy(string $id): void
    {
        AuthMiddleware::handle('admin'); $db=Database::connection();
        $stmt=$db->prepare("SELECT file_path FROM files WHERE id=?"); $stmt->execute([$id]); $file=$stmt->fetch();
        if(!$file) Response::error('File not found',404);
        $full=dirname(__DIR__,3).'/'.$file['file_path'];
        if(file_exists($full)) unlink($full);
        $db->prepare("DELETE FROM files WHERE id=?")->execute([$id]);
        Response::success(null,'File deleted');
    }
}
