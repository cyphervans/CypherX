<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin = requireAdmin();
$pageTitle = 'New Blog Post';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfVerify()===false) {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $excerpt = trim($_POST['excerpt'] ?? '');
    $category= trim($_POST['category'] ?? '');
    $tags    = trim($_POST['tags'] ?? '');
    $status  = $_POST['status'] ?? 'draft';
    $featured= isset($_POST['is_featured']) ? true : false;

    if ($title && $content) {
        // Make slug
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = trim(preg_replace('/[\s-]+/', '-', $slug), '-');

        // Check unique slug
        $chk = db()->prepare("SELECT COUNT(*) FROM blog_posts WHERE slug LIKE ?");
        $chk->execute([$slug.'%']);
        $c = (int)$chk->fetchColumn();
        if ($c > 0) $slug .= '-' . ($c + 1);

        // Parse tags
        $tagsArr = array_map('trim', explode(',', $tags));
        $tagsSQL = '{'.implode(',', array_map(fn($t) => '"'.str_replace('"','',$t).'"', $tagsArr)).'}';

        $pub = $status === 'published' ? date('Y-m-d H:i:s') : null;
        $rt  = max(1, (int)ceil(str_word_count(strip_tags($content)) / 200));

        $stmt = db()->prepare("INSERT INTO blog_posts
            (author_id,title,slug,excerpt,content,category,tags,status,is_featured,read_time_mins,published_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?) RETURNING id");
        $stmt->execute([$admin['id'],$title,$slug,$excerpt,$content,$category,$tagsSQL,$status,$featured,$rt,$pub]);
        $id = $stmt->fetchColumn();

        setFlash('success', 'Post ' . ($status === 'published' ? 'published' : 'saved as draft') . ' successfully.');
        header("Location: /admin/blog.php");
        exit;
    }
    setFlash('error', 'Title and content are required.');
}

require __DIR__ . '/../../views/admin/_layout.php';
?>
<div style="margin-bottom:20px"><a href="/admin/blog.php" style="color:var(--text3);font-size:13px">← Back to Blog</a></div>

<div style="display:grid;grid-template-columns:1.8fr 1fr;gap:20px">
  <div>
    <div class="card">
      <div class="card-title">Post Content</div>
      <form method="POST" id="postForm">
        <?=csrfField()?>
        <div class="fg"><label>Title</label>
          <input type="text" name="title" placeholder="Post title..." required style="font-size:16px;font-weight:600"/>
        </div>
        <div class="fg"><label>Excerpt</label>
          <textarea name="excerpt" rows="2" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%" placeholder="Short description shown in blog listing..."></textarea>
        </div>
        <div class="fg"><label>Content</label>
          <textarea name="content" rows="18" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%;font-family:monospace" placeholder="Write your post content here. HTML is supported." required></textarea>
        </div>
      </form>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:14px">
    <div class="card">
      <div class="card-title">Publish</div>
      <div class="fg"><label>Status</label>
        <select name="status" form="postForm">
          <option value="draft">Draft</option>
          <option value="published">Published</option>
        </select>
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" form="postForm" class="btn btn-primary" style="flex:1">Save Post</button>
        <button type="submit" form="postForm" onclick="document.querySelector('[name=status]').value='published'" class="btn btn-success" style="flex:1">Publish</button>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Post Details</div>
      <div class="fg"><label>Category</label>
        <select name="category" form="postForm">
          <option value="">Select category</option>
          <option>Automation</option>
          <option>Web Development</option>
          <option>Cybersecurity</option>
          <option>AI & Machine Learning</option>
          <option>Crypto & Blockchain</option>
          <option>Database Management</option>
          <option>IT Infrastructure</option>
          <option>Case Studies</option>
          <option>Company News</option>
        </select>
      </div>
      <div class="fg"><label>Tags (comma separated)</label>
        <input type="text" name="tags" form="postForm" placeholder="Python, macOS, Automation"/>
      </div>
      <div style="display:flex;align-items:center;gap:8px;margin-top:4px">
        <input type="checkbox" name="is_featured" form="postForm" id="featured" style="width:auto"/>
        <label for="featured" style="font-size:13px;color:var(--text2);text-transform:none;letter-spacing:0">Feature this post</label>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
