<?php $flash=getFlash(); ?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?=htmlspecialchars($pageTitle??'Dashboard')?> — CypherX Admin</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
:root{--black:#080808;--black2:#0f0f0f;--black3:#161616;--black4:#1e1e1e;--accent:#2A7DE1;--accent2:#4E9AFF;--accent-dim:rgba(42,125,225,.10);--accent-border:rgba(42,125,225,.22);--text:#e8e2da;--text2:#9a8f85;--text3:#524840;--border:rgba(255,255,255,.07);--green:#4caf7d;--red:#e24b4a;--amber:#f5a623;--r:10px}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:var(--black);color:var(--text);display:grid;grid-template-columns:240px 1fr;min-height:100vh;font-size:13.5px;-webkit-font-smoothing:antialiased}
::-webkit-scrollbar{width:4px}::-webkit-scrollbar-track{background:var(--black)}::-webkit-scrollbar-thumb{background:var(--accent);border-radius:4px}
a{color:inherit;text-decoration:none}
.sidebar{background:var(--black2);border-right:1px solid var(--border);display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto}
.sidebar-logo{padding:22px 20px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.sidebar-logo-text{font-weight:700;font-size:17px;color:#fff;letter-spacing:-.3px}.sidebar-logo-text span{color:var(--accent)}
.sidebar-nav{padding:16px 12px;flex:1}
.nav-section{font-size:9.5px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text3);padding:14px 8px 6px;margin-top:4px}
.nav-item{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:8px;font-size:13px;font-weight:500;color:var(--text2);transition:all .15s;cursor:pointer;margin-bottom:2px}
.nav-item:hover{background:rgba(255,255,255,.04);color:var(--text)}
.nav-item.active{background:var(--accent-dim);color:var(--accent);border:1px solid var(--accent-border)}
.nav-item svg{width:16px;height:16px;flex-shrink:0;opacity:.7}.nav-item.active svg{opacity:1}
.nav-badge{margin-left:auto;background:var(--accent);color:#fff;font-size:10px;font-weight:700;padding:1px 7px;border-radius:10px}
.sidebar-footer{padding:14px 12px;border-top:1px solid var(--border)}
.admin-pill{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:8px;background:rgba(255,255,255,.03)}
.admin-av{width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#1a4a8a,var(--accent));display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#fff;flex-shrink:0}
.admin-name{font-size:12px;font-weight:600;color:#fff}.admin-role{font-size:10px;color:var(--text3)}
.logout-btn{margin-left:auto;font-size:10.5px;color:var(--text3);padding:4px 8px;border:1px solid var(--border);border-radius:5px;transition:all .2s;cursor:pointer;background:transparent;font-family:inherit}
.logout-btn:hover{border-color:var(--red);color:var(--red)}
.main{display:flex;flex-direction:column;overflow-x:hidden;min-height:100vh}
.topbar{background:rgba(8,8,8,.95);backdrop-filter:blur(20px);border-bottom:1px solid var(--border);padding:0 28px;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.topbar-title{font-size:16px;font-weight:700;color:#fff;letter-spacing:-.3px}
.topbar-actions{display:flex;align-items:center;gap:10px}
.content{padding:28px;flex:1}
.card{background:var(--black3);border:1px solid var(--border);border-radius:var(--r);padding:22px}
.card-title{font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text3);margin-bottom:14px}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px}
.stat-card{background:var(--black3);border:1px solid var(--border);border-radius:var(--r);padding:20px;transition:border-color .2s}
.stat-card:hover{border-color:var(--accent-border)}
.stat-label{font-size:10.5px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:8px}
.stat-value{font-size:28px;font-weight:800;color:#fff;letter-spacing:-1.5px;line-height:1}
.stat-value b{color:var(--accent)}.stat-sub{font-size:11px;color:var(--text3);margin-top:5px}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse}
thead th{text-align:left;padding:9px 14px;font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text3);border-bottom:1px solid var(--border);white-space:nowrap}
tbody td{padding:12px 14px;border-bottom:1px solid rgba(255,255,255,.04);font-size:13px;color:var(--text2);vertical-align:middle}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:rgba(255,255,255,.02);color:var(--text)}
td.bold{color:#fff;font-weight:600}
.btn{display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;border:none;font-family:inherit;transition:all .2s;text-decoration:none}
.btn-primary{background:var(--accent);color:#fff}.btn-primary:hover{background:var(--accent2)}
.btn-outline{background:transparent;color:var(--text2);border:1px solid var(--border)}.btn-outline:hover{border-color:var(--accent);color:var(--accent)}
.btn-danger{background:rgba(226,75,74,.15);color:var(--red);border:1px solid rgba(226,75,74,.25)}.btn-danger:hover{background:rgba(226,75,74,.25)}
.btn-success{background:rgba(76,175,125,.15);color:var(--green);border:1px solid rgba(76,175,125,.25)}
.btn-sm{padding:5px 12px;font-size:11px}
.flash{padding:12px 16px;border-radius:8px;font-size:13px;font-weight:500;margin-bottom:20px}
.flash-success{background:rgba(76,175,125,.12);border:1px solid rgba(76,175,125,.25);color:var(--green)}
.flash-error{background:rgba(226,75,74,.12);border:1px solid rgba(226,75,74,.25);color:var(--red)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.fg{display:flex;flex-direction:column;gap:5px}
.fg label{font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3)}
.fg input,.fg select,.fg textarea{background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%;transition:all .2s}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:var(--accent);background:rgba(42,125,225,.04);box-shadow:0 0 0 3px rgba(42,125,225,.1)}
.fg select option{background:#1e1e1e}.fg-full{grid-column:1/-1}
.page-hdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
.page-hdr-title{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.5px}
.page-hdr-sub{font-size:13px;color:var(--text2);margin-top:3px}
.empty-state{text-align:center;padding:60px 20px;color:var(--text3)}
.empty-state p{font-size:14px}
.progress-bar{height:5px;background:rgba(255,255,255,.08);border-radius:3px;overflow:hidden}
.progress-fill{height:100%;background:var(--accent);border-radius:3px}
.pagination{display:flex;gap:6px;margin-top:20px;justify-content:flex-end}
.page-btn{padding:5px 12px;border-radius:6px;font-size:12px;font-weight:500;border:1px solid var(--border);color:var(--text2);background:transparent;cursor:pointer;font-family:inherit;transition:all .2s}
.page-btn:hover,.page-btn.active{background:var(--accent-dim);border-color:var(--accent-border);color:var(--accent)}
@media(max-width:900px){body{grid-template-columns:1fr}.sidebar{display:none}.stats-grid{grid-template-columns:1fr 1fr}}
</style></head><body>
<aside class="sidebar">
  <div class="sidebar-logo">
    <svg width="30" height="35" viewBox="0 0 64 74" fill="none"><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" fill="#2A7DE1" opacity="0.18"/><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" stroke="#2A7DE1" stroke-width="2.8" stroke-linejoin="round"/><polygon points="32,14 50,24 50,50 32,60 14,50 14,24" stroke="#2A7DE1" stroke-width="0.9" stroke-linejoin="round" opacity="0.45"/><text x="32" y="38" text-anchor="middle" dominant-baseline="central" font-family="Inter,sans-serif" font-size="19" font-weight="800" fill="#ffffff" letter-spacing="-0.8">CX</text></svg>
    <span class="sidebar-logo-text">Cypher<span>X</span> <span style="font-size:10px;color:var(--text3);font-weight:400">Admin</span></span>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a href="/admin/" class="nav-item <?=basename($_SERVER['PHP_SELF'])==='index.php'?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      Dashboard
    </a>
    <div class="nav-section">Operations</div>
    <a href="/admin/enquiries.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'enquir')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
      Enquiries
      <?php $n=db()->query("SELECT COUNT(*) FROM enquiries WHERE status='new'")->fetchColumn(); if($n>0) echo "<span class='nav-badge'>$n</span>"; ?>
    </a>
    <a href="/admin/projects.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'project')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
      Projects
    </a>
    <a href="/admin/invoices.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'invoice')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
      Invoices
    </a>
    <a href="/admin/clients.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'client')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
      Clients
    </a>
    <div class="nav-section">Content</div>
    <a href="/admin/blog.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'blog')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
      Blog
    </a>
    <a href="/admin/files.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'files')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
      Files
    </a>
    <div class="nav-section">Site</div>
    <a href="/" target="_blank" class="nav-item">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
      View Website
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="admin-pill">
      <div class="admin-av"><?=strtoupper(substr($admin['name'],0,2))?></div>
      <div><div class="admin-name"><?=htmlspecialchars(explode(' ',$admin['name'])[0])?></div><div class="admin-role">Administrator</div></div>
      <form method="POST" action="/admin/logout.php" style="margin-left:auto"><button type="submit" class="logout-btn">Out</button></form>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div class="topbar-title"><?=htmlspecialchars($pageTitle??'Dashboard')?></div>
    <div class="topbar-actions">
      <?php $n=db()->query("SELECT COUNT(*) FROM enquiries WHERE status='new'")->fetchColumn(); ?>
      <a href="/admin/enquiries.php" class="btn btn-outline btn-sm"><?=$n>0?"🔔 $n new":"Enquiries"?></a>
      <a href="/admin/projects.php?new=1" class="btn btn-primary btn-sm">+ New Project</a>
    </div>
  </div>
  <div class="content">
<?php if($flash): ?><div class="flash flash-<?=$flash['type']?>"><?=htmlspecialchars($flash['msg'])?></div><?php endif; ?>
