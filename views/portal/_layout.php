<?php $flash=getFlash(); ?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?=htmlspecialchars($pageTitle??'Portal')?> — CypherX Client Portal</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
:root{--black:#080808;--black2:#0f0f0f;--black3:#161616;--black4:#1e1e1e;--accent:#2A7DE1;--accent2:#4E9AFF;--accent-dim:rgba(42,125,225,.10);--accent-border:rgba(42,125,225,.22);--text:#e8e2da;--text2:#9a8f85;--text3:#524840;--border:rgba(255,255,255,.07);--green:#4caf7d;--red:#e24b4a;--amber:#f5a623;--r:10px}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:var(--black);color:var(--text);display:grid;grid-template-columns:220px 1fr;min-height:100vh;font-size:13.5px;-webkit-font-smoothing:antialiased}
::-webkit-scrollbar{width:4px}::-webkit-scrollbar-track{background:var(--black)}::-webkit-scrollbar-thumb{background:var(--accent);border-radius:4px}
a{color:inherit;text-decoration:none}
.sidebar{background:var(--black2);border-right:1px solid var(--border);display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto}
.sidebar-logo{padding:20px 18px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:9px}
.sidebar-logo-text{font-weight:700;font-size:16px;color:#fff;letter-spacing:-.3px}.sidebar-logo-text span{color:var(--accent)}
.portal-tag{font-size:9px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--text3);margin-left:4px}
.sidebar-nav{padding:14px 10px;flex:1}
.nav-section{font-size:9px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text3);padding:12px 8px 5px}
.nav-item{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:8px;font-size:13px;font-weight:500;color:var(--text2);transition:all .15s;margin-bottom:2px}
.nav-item:hover{background:rgba(255,255,255,.04);color:var(--text)}
.nav-item.active{background:var(--accent-dim);color:var(--accent);border:1px solid var(--accent-border)}
.nav-item svg{width:15px;height:15px;flex-shrink:0;opacity:.7}.nav-item.active svg{opacity:1}
.sidebar-footer{padding:14px 10px;border-top:1px solid var(--border)}
.client-pill{display:flex;align-items:center;gap:9px;padding:10px;border-radius:9px;background:rgba(255,255,255,.03)}
.client-av{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#1a4a8a,var(--accent));display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0}
.client-name{font-size:12px;font-weight:600;color:#fff;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.client-company{font-size:10px;color:var(--text3)}
.logout-btn{margin-left:auto;font-size:10px;color:var(--text3);padding:3px 7px;border:1px solid var(--border);border-radius:5px;background:transparent;cursor:pointer;font-family:inherit;transition:all .2s;white-space:nowrap}
.logout-btn:hover{border-color:var(--red);color:var(--red)}
.main{display:flex;flex-direction:column;min-height:100vh}
.topbar{background:rgba(8,8,8,.95);backdrop-filter:blur(20px);border-bottom:1px solid var(--border);padding:0 26px;height:56px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.topbar-title{font-size:15px;font-weight:700;color:#fff;letter-spacing:-.3px}
.topbar-sub{font-size:11px;color:var(--text3);margin-top:1px}
.content{padding:26px;flex:1}
.card{background:var(--black3);border:1px solid var(--border);border-radius:var(--r);padding:22px}
.card-title{font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text3);margin-bottom:14px}
.stats-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:22px}
.stat-card{background:var(--black3);border:1px solid var(--border);border-radius:var(--r);padding:18px;transition:border-color .2s}
.stat-card:hover{border-color:var(--accent-border)}
.stat-label{font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3);margin-bottom:7px}
.stat-value{font-size:24px;font-weight:800;color:#fff;letter-spacing:-1px;line-height:1}
.stat-sub{font-size:11px;color:var(--text3);margin-top:4px}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse}
thead th{text-align:left;padding:8px 12px;font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text3);border-bottom:1px solid var(--border);white-space:nowrap}
tbody td{padding:11px 12px;border-bottom:1px solid rgba(255,255,255,.04);font-size:13px;color:var(--text2);vertical-align:middle}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:rgba(255,255,255,.02)}
td.bold{color:#fff;font-weight:600}
.btn{display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;border:none;font-family:inherit;transition:all .2s;text-decoration:none}
.btn-primary{background:var(--accent);color:#fff}.btn-primary:hover{background:var(--accent2)}
.btn-outline{background:transparent;color:var(--text2);border:1px solid var(--border)}.btn-outline:hover{border-color:var(--accent);color:var(--accent)}
.btn-success{background:rgba(76,175,125,.15);color:var(--green);border:1px solid rgba(76,175,125,.25)}
.btn-sm{padding:5px 12px;font-size:11px}
.flash{padding:11px 15px;border-radius:8px;font-size:13px;font-weight:500;margin-bottom:18px}
.flash-success{background:rgba(76,175,125,.12);border:1px solid rgba(76,175,125,.25);color:var(--green)}
.flash-error{background:rgba(226,75,74,.12);border:1px solid rgba(226,75,74,.25);color:var(--red)}
.flash-info{background:var(--accent-dim);border:1px solid var(--accent-border);color:var(--accent)}
.page-hdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px}
.page-hdr-title{font-size:20px;font-weight:800;color:#fff;letter-spacing:-.5px}
.page-hdr-sub{font-size:13px;color:var(--text2);margin-top:2px}
.empty-state{text-align:center;padding:50px 20px;color:var(--text3)}
.empty-state p{font-size:14px}
.progress-bar{height:6px;background:rgba(255,255,255,.08);border-radius:3px;overflow:hidden;margin-top:8px}
.progress-fill{height:100%;background:linear-gradient(90deg,var(--accent),var(--accent2));border-radius:3px}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:13px}
.fg label{font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;color:var(--text3)}
.fg input,.fg select{background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;width:100%;transition:all .2s}
.fg input:focus,.fg select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(42,125,225,.1)}
@media(max-width:800px){body{grid-template-columns:1fr}.sidebar{display:none}.stats-grid{grid-template-columns:1fr 1fr}}
</style></head><body>
<aside class="sidebar">
  <div class="sidebar-logo">
    <svg width="28" height="33" viewBox="0 0 64 74" fill="none"><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" fill="#2A7DE1" opacity="0.18"/><polygon points="32,3 59,18 59,56 32,71 5,56 5,18" stroke="#2A7DE1" stroke-width="2.8" stroke-linejoin="round"/><polygon points="32,14 50,24 50,50 32,60 14,50 14,24" stroke="#2A7DE1" stroke-width="0.9" stroke-linejoin="round" opacity="0.45"/><text x="32" y="38" text-anchor="middle" dominant-baseline="central" font-family="Inter,sans-serif" font-size="19" font-weight="800" fill="#ffffff" letter-spacing="-0.8">CX</text></svg>
    <div><div class="sidebar-logo-text">Cypher<span>X</span></div><div class="portal-tag">Client Portal</div></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">My Account</div>
    <a href="/portal/" class="nav-item <?=basename($_SERVER['PHP_SELF'])==='index.php'?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Overview</a>
    <a href="/portal/projects.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'project')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>My Projects</a>
    <a href="/portal/invoices.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'invoice')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>Invoices</a>
    <a href="/portal/files.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'files')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>Files &amp; Docs</a>
    <div class="nav-section">Support</div>
    <a href="/portal/profile.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'profile')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>My Profile</a>
    <a href="/portal/message.php" class="nav-item <?=str_contains($_SERVER['PHP_SELF'],'message')?'active':''?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>Send Message</a>
    <a href="/" target="_blank" class="nav-item">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>Visit Website</a>
  </nav>
  <div class="sidebar-footer">
    <div class="client-pill">
      <div class="client-av"><?=strtoupper(substr($client['name'],0,2))?></div>
      <div style="overflow:hidden;flex:1"><div class="client-name"><?=htmlspecialchars($client['name'])?></div><div class="client-company"><?=htmlspecialchars($client['company']??'Client')?></div></div>
      <form method="POST" action="/portal/logout.php"><button type="submit" class="logout-btn">Out</button></form>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div><div class="topbar-title"><?=htmlspecialchars($pageTitle??'Overview')?></div><div class="topbar-sub">Welcome back, <?=htmlspecialchars(explode(' ',$client['name'])[0])?></div></div>
    <a href="/portal/invoices.php" class="btn btn-primary btn-sm">Pay Invoice</a>
  </div>
  <div class="content">
<?php if($flash): ?><div class="flash flash-<?=$flash['type']?>"><?=htmlspecialchars($flash['msg'])?></div><?php endif; ?>
