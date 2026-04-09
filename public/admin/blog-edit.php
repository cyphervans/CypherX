<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $id=$_GET['id']??'';
if(!$id){header('Location: /admin/blog.php');exit;}
$stmt=db()->prepare("SELECT * FROM blog_posts WHERE id=?"); $stmt->execute([$id]); $post=$stmt->fetch();
if(!$post){setFlash('error','Post not found');header('Location: /admin/blog.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $title=trim($_POST['title']??''); $content=trim($_POST['content']??'');
    if($title&&$content){
        $tags=trim($_POST['tags']??'');
        $tagsArr=array_filter(array_map('trim',explode(',',$tags)));
        $tagsSQL='{'.implode(',',array_map(fn($t)=>'"'.str_replace('"','',$t).'"',$tagsArr)).'}';
        $rt=max(1,(int)ceil(str_word_count(strip_tags($content))/200));
        $pub=$post['published_at']; $status=$_POST['status']??'draft';
        if($status==='published'&&!$pub) $pub=date('Y-m-d H:i:s');
        db()->prepare("UPDATE blog_posts SET title=?,excerpt=?,content=?,category=?,tags=?,status=?,is_featured=?,read_time_mins=?,published_at=?,updated_at=NOW() WHERE id=?")
            ->execute([$title,trim($_POST['excerpt']??''),$content,$_POST['category']??'',$tagsSQL,$status,isset($_POST['is_featured']),$rt,$pub,$id]);
        setFlash('success','Post updated.'); header('Location: /admin/blog.php'); exit;
    }
    setFlash('error','Title and content required.');
}
$currentTags=str_replace('"','',trim($post['tags'],'{}'));
$pageTitle='Edit: '.$post['title'];
require __DIR__ . '/../../views/admin/_layout.php';
?>
<div style="margin-bottom:20px"><a href="/admin/blog.php" style="color:var(--text3);font-size:13px">← Back to Blog</a></div>
<div style="display:grid;grid-template-columns:1.8fr 1fr;gap:20px">
  <div class="card">
    <div class="card-title">Edit Post</div>
    <form method="POST" id="ef">
        <?=csrfField()?>
      <div class="fg"><label>Title</label><input type="text" name="title" value="<?=htmlspecialchars($post['title'])?>" required style="font-size:16px;font-weight:600"/></div>
      <div style="font-size:11px;color:var(--text3);margin-bottom:12px">Slug: /<?=htmlspecialchars($post['slug'])?></div>
      <div class="fg"><label>Excerpt</label><textarea name="excerpt" rows="2" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%"><?=htmlspecialchars($post['excerpt']??'')?></textarea></div>
      <div class="fg"><label>Content</label><textarea name="content" rows="18" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%;font-family:monospace" required><?=htmlspecialchars($post['content'])?></textarea></div>
    </form>
  </div>
  <div style="display:flex;flex-direction:column;gap:14px">
    <div class="card">
      <div class="card-title">Publish</div>
      <div class="fg"><label>Status</label><select name="status" form="ef"><?php foreach(['draft'=>'Draft','published'=>'Published','archived'=>'Archived'] as $v=>$l): ?><option value="<?=$v?>" <?=$post['status']===$v?'selected':''?>><?=$l?></option><?php endforeach; ?></select></div>
      <?php if($post['published_at']): ?><div style="font-size:11px;color:var(--text3);margin-bottom:12px">Published: <?=date('d M Y H:i',strtotime($post['published_at']))?></div><?php endif; ?>
      <button type="submit" form="ef" class="btn btn-primary" style="width:100%">Update Post</button>
    </div>
    <div class="card">
      <div class="card-title">Details</div>
      <div class="fg"><label>Category</label><select name="category" form="ef"><option value="">Select</option><?php foreach(['Automation','Web Development','Cybersecurity','AI & Machine Learning','Crypto & Blockchain','Database Management','IT Infrastructure','Case Studies','Company News'] as $cat): ?><option <?=$post['category']===$cat?'selected':''?>><?=$cat?></option><?php endforeach; ?></select></div>
      <div class="fg"><label>Tags</label><input type="text" name="tags" form="ef" value="<?=htmlspecialchars($currentTags)?>" placeholder="PHP, PostgreSQL"/></div>
      <div style="display:flex;align-items:center;gap:8px;margin-top:4px"><input type="checkbox" name="is_featured" form="ef" id="feat" <?=$post['is_featured']?'checked':''?> style="width:auto"/><label for="feat" style="font-size:13px;color:var(--text2);text-transform:none;letter-spacing:0">Featured</label></div>
    </div>
    <div class="card">
      <div class="card-title">Stats</div>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px"><span style="color:var(--text3)">Views</span><span style="color:#fff;font-weight:600"><?=number_format($post['views'])?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--text3)">Read time</span><span style="color:#fff"><?=$post['read_time_mins']?> min</span></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
