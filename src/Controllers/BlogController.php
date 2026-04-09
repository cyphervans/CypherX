<?php
namespace CypherX\Controllers;
use CypherX\Config\{Database, Response};
use CypherX\Middleware\AuthMiddleware;

class BlogController
{
    public static function index(): void
    {
        $page=max(1,(int)($_GET['page']??1)); $limit=9; $offset=($page-1)*$limit;
        $cat=$_GET['category']??''; $tag=$_GET['tag']??'';
        $where=["status='published'"]; $params=[];
        if($cat){ $where[]='category=:cat'; $params[':cat']=$cat; }
        if($tag){ $where[]=':tag=ANY(tags)'; $params[':tag']=$tag; }
        $w='WHERE '.implode(' AND ',$where); $db=Database::connection();
        $total=$db->prepare("SELECT COUNT(*) FROM blog_posts $w"); $total->execute($params); $count=(int)$total->fetchColumn();
        $stmt=$db->prepare("SELECT id,title,slug,excerpt,cover_image,category,tags,read_time_mins,views,published_at,is_featured FROM blog_posts $w ORDER BY is_featured DESC,published_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        Response::success(['posts'=>$stmt->fetchAll(),'total'=>$count,'page'=>$page,'last_page'=>ceil($count/$limit)]);
    }

    public static function show(string $slug): void
    {
        $db=Database::connection();
        $stmt=$db->prepare("SELECT bp.*,u.name AS author_name FROM blog_posts bp JOIN users u ON u.id=bp.author_id WHERE bp.slug=? AND bp.status='published'");
        $stmt->execute([$slug]); $post=$stmt->fetch();
        if(!$post) Response::error('Post not found',404);
        $db->prepare("UPDATE blog_posts SET views=views+1 WHERE id=?")->execute([$post['id']]); $post['views']++;
        Response::success(['post'=>$post]);
    }

    public static function adminIndex(): void
    {
        AuthMiddleware::handle('admin'); $page=max(1,(int)($_GET['page']??1)); $limit=15; $offset=($page-1)*$limit;
        $status=$_GET['status']??''; $where=$status?"WHERE status=:status":''; $params=$status?[':status'=>$status]:[];
        $db=Database::connection(); $total=$db->prepare("SELECT COUNT(*) FROM blog_posts $where"); $total->execute($params); $count=(int)$total->fetchColumn();
        $stmt=$db->prepare("SELECT id,title,slug,category,tags,status,is_featured,views,read_time_mins,published_at,created_at FROM blog_posts $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        Response::success(['posts'=>$stmt->fetchAll(),'total'=>$count,'page'=>$page,'last_page'=>ceil($count/$limit)]);
    }

    public static function store(): void
    {
        $user=AuthMiddleware::handle('admin'); $body=self::json(); $errors=[];
        if(empty($body['title'])) $errors['title']='Title required';
        if(empty($body['content'])) $errors['content']='Content required';
        if($errors) Response::error('Validation failed',422,$errors);
        $slug=self::makeSlug($body['title']); $db=Database::connection();
        $chk=$db->prepare("SELECT COUNT(*) FROM blog_posts WHERE slug LIKE ?"); $chk->execute([$slug.'%']);
        $c=(int)$chk->fetchColumn(); if($c>0) $slug.='-'.($c+1);
        $tags=$body['tags']??[]; if(is_string($tags)) $tags=array_map('trim',explode(',',$tags));
        $tagsSQL='{'.implode(',',array_map(fn($t)=>'"'.str_replace('"','',$t).'"',$tags)).'}';
        $pub=($body['status']??'draft')==='published'?date('Y-m-d H:i:s'):null;
        $stmt=$db->prepare("INSERT INTO blog_posts (author_id,title,slug,excerpt,content,cover_image,category,tags,status,is_featured,read_time_mins,published_at)
            VALUES (:aid,:title,:slug,:excerpt,:content,:cover,:cat,:tags,:status,:feat,:rt,:pub) RETURNING id,slug");
        $stmt->execute([':aid'=>$user['user_id'],':title'=>trim($body['title']),':slug'=>$slug,
            ':excerpt'=>$body['excerpt']??null,':content'=>$body['content'],':cover'=>$body['cover_image']??null,
            ':cat'=>$body['category']??null,':tags'=>$tagsSQL,':status'=>$body['status']??'draft',
            ':feat'=>$body['is_featured']??false,':rt'=>$body['read_time_mins']??max(1,(int)ceil(str_word_count(strip_tags($body['content']))/200)),
            ':pub'=>$pub]);
        $row=$stmt->fetch();
        Response::success(['id'=>$row['id'],'slug'=>$row['slug']],'Post created',201);
    }

    public static function update(string $id): void
    {
        AuthMiddleware::handle('admin'); $body=self::json();
        $allowed=['title','excerpt','content','cover_image','category','status','is_featured','read_time_mins','published_at'];
        $fields=[]; $params=[];
        foreach($allowed as $f){ if(array_key_exists($f,$body)){ $fields[]="$f=:$f"; $params[":$f"]=$body[$f]; } }
        if(isset($body['tags'])){
            $tags=is_string($body['tags'])?array_map('trim',explode(',',$body['tags'])):$body['tags'];
            $fields[]='tags=:tags'; $params[':tags']='{'.implode(',',array_map(fn($t)=>'"'.str_replace('"','',$t).'"',$tags)).'}';
        }
        if(($body['status']??'')==='published'){
            $chk=Database::connection()->prepare("SELECT published_at FROM blog_posts WHERE id=?"); $chk->execute([$id]);
            if(!$chk->fetchColumn()){ $fields[]='published_at=:pub'; $params[':pub']=date('Y-m-d H:i:s'); }
        }
        if(empty($fields)) Response::error('No valid fields',422);
        $fields[]='updated_at=NOW()'; $params[':id']=$id;
        Database::connection()->prepare("UPDATE blog_posts SET ".implode(',',$fields)." WHERE id=:id")->execute($params);
        Response::success(null,'Post updated');
    }

    public static function destroy(string $id): void
    {
        AuthMiddleware::handle('admin');
        Database::connection()->prepare("DELETE FROM blog_posts WHERE id=?")->execute([$id]);
        Response::success(null,'Post deleted');
    }

    private static function makeSlug(string $t): string
    {
        $s=strtolower(trim($t)); $s=preg_replace('/[^a-z0-9\s-]/','', $s);
        return trim(preg_replace('/[\s-]+/','-',$s),'-');
    }

    private static function json(): array
    {
        $data=json_decode(file_get_contents('php://input'),true);
        if(!is_array($data)) Response::error('Invalid JSON',400);
        return $data;
    }
}
