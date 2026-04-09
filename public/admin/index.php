<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin=requireAdmin(); $pageTitle='Dashboard';
$stats=['projects_active'=>db()->query("SELECT COUNT(*) FROM projects WHERE status='active'")->fetchColumn(),
    'projects_total'=>db()->query("SELECT COUNT(*) FROM projects")->fetchColumn(),
    'invoices_unpaid'=>db()->query("SELECT COALESCE(SUM(total_kes-paid_kes),0) FROM invoices WHERE status IN ('sent','overdue')")->fetchColumn(),
    'enquiries_new'=>db()->query("SELECT COUNT(*) FROM enquiries WHERE status='new'")->fetchColumn(),
    'clients_total'=>db()->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn(),
    'revenue_month'=>db()->query("SELECT COALESCE(SUM(amount_kes),0) FROM payments WHERE status='completed' AND created_at>=date_trunc('month',NOW())")->fetchColumn(),
    'blog_published'=>db()->query("SELECT COUNT(*) FROM blog_posts WHERE status='published'")->fetchColumn(),
    'files_total'=>db()->query("SELECT COUNT(*) FROM files")->fetchColumn()];
$activeProjects=db()->query("SELECT p.id,p.title,p.status,p.progress,p.due_date,u.name AS client_name FROM projects p JOIN users u ON u.id=p.client_id WHERE p.status IN ('active','review','scoping') ORDER BY p.due_date ASC LIMIT 5")->fetchAll();
$recentInvoices=db()->query("SELECT i.id,i.invoice_number,i.status,i.total_kes,i.due_date,u.name AS client_name FROM invoices i JOIN users u ON u.id=i.client_id ORDER BY i.created_at DESC LIMIT 5")->fetchAll();
$recentEnquiries=db()->query("SELECT id,name,email,service,status,created_at FROM enquiries ORDER BY created_at DESC LIMIT 6")->fetchAll();
// Chart data — revenue last 6 months
$revenueData = db()->query("
    SELECT TO_CHAR(DATE_TRUNC('month',confirmed_at),'Mon') AS month,
           COALESCE(SUM(amount_kes),0) AS total
    FROM payments
    WHERE status='completed' AND confirmed_at >= NOW() - INTERVAL '6 months'
    GROUP BY DATE_TRUNC('month',confirmed_at)
    ORDER BY DATE_TRUNC('month',confirmed_at)
")->fetchAll();

// Project status breakdown
$projectStatus = db()->query("
    SELECT status, COUNT(*) AS count FROM projects GROUP BY status ORDER BY count DESC
")->fetchAll();

// Enquiries last 7 days
$enquiryTrend = db()->query("
    SELECT TO_CHAR(DATE_TRUNC('day',created_at),'DD Mon') AS day,
           COUNT(*) AS count
    FROM enquiries
    WHERE created_at >= NOW() - INTERVAL '7 days'
    GROUP BY DATE_TRUNC('day',created_at)
    ORDER BY DATE_TRUNC('day',created_at)
")->fetchAll();

require __DIR__ . '/../../views/admin/_layout.php';
?>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Active Projects</div><div class="stat-value"><?=$stats['projects_active']?><b style="font-size:14px">/<?=$stats['projects_total']?></b></div><div class="stat-sub">Total projects</div></div>
  <div class="stat-card"><div class="stat-label">Outstanding</div><div class="stat-value" style="font-size:20px;color:var(--amber)"><?=kes((float)$stats['invoices_unpaid'])?></div><div class="stat-sub">Unpaid invoices</div></div>
  <div class="stat-card"><div class="stat-label">New Enquiries</div><div class="stat-value" style="<?=$stats['enquiries_new']>0?'color:var(--accent)':''?>"><?=$stats['enquiries_new']?></div><div class="stat-sub"><?=$stats['clients_total']?> total clients</div></div>
  <div class="stat-card"><div class="stat-label">Revenue This Month</div><div class="stat-value" style="font-size:18px;color:var(--green)"><?=kes((float)$stats['revenue_month'])?></div><div class="stat-sub"><?=$stats['blog_published']?> posts · <?=$stats['files_total']?> files</div></div>
</div>
<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:20px;margin-bottom:20px">
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px"><div class="card-title" style="margin:0">Active Projects</div><a href="/admin/projects.php" class="btn btn-outline btn-sm">View All</a></div>
    <?php if($activeProjects): ?>
    <div class="table-wrap"><table><thead><tr><th>Project</th><th>Client</th><th>Progress</th><th>Due</th></tr></thead><tbody>
    <?php foreach($activeProjects as $p): ?>
    <tr>
      <td><a href="/admin/project-detail.php?id=<?=$p['id']?>" class="bold" style="color:#fff"><?=htmlspecialchars($p['title'])?></a><br><small><?=badge($p['status'])?></small></td>
      <td><?=htmlspecialchars($p['client_name'])?></td>
      <td style="min-width:100px"><div style="display:flex;align-items:center;gap:8px"><div class="progress-bar" style="flex:1"><div class="progress-fill" style="width:<?=$p['progress']?>%"></div></div><span style="font-size:11px;color:var(--text3)"><?=$p['progress']?>%</span></div></td>
      <td style="font-size:12px;color:<?=strtotime($p['due_date']??'2099-01-01')<time()?'var(--red)':'var(--text3)'?>"><?=$p['due_date']?date('d M',strtotime($p['due_date'])):'—'?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><div class="empty-state"><p>No active projects</p></div><?php endif; ?>
  </div>
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px"><div class="card-title" style="margin:0">Recent Invoices</div><a href="/admin/invoices.php" class="btn btn-outline btn-sm">View All</a></div>
    <?php if($recentInvoices): ?>
    <div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Amount</th><th>Status</th></tr></thead><tbody>
    <?php foreach($recentInvoices as $inv): ?>
    <tr>
      <td><a href="/admin/invoice-detail.php?id=<?=$inv['id']?>" style="color:#fff;font-weight:600"><?=$inv['invoice_number']?></a><br><small style="color:var(--text3)"><?=htmlspecialchars($inv['client_name'])?></small></td>
      <td style="font-weight:600;color:#fff"><?=kes((float)$inv['total_kes'])?></td>
      <td><?=badge($inv['status'])?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><div class="empty-state"><p>No invoices yet</p></div><?php endif; ?>
  </div>
</div>
<div class="card">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px"><div class="card-title" style="margin:0">Recent Enquiries</div><a href="/admin/enquiries.php" class="btn btn-outline btn-sm">View All</a></div>
  <?php if($recentEnquiries): ?>
  <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Service</th><th>Status</th><th>Received</th><th></th></tr></thead><tbody>
  <?php foreach($recentEnquiries as $e): ?>
  <tr>
    <td class="bold"><?=htmlspecialchars($e['name'])?></td>
    <td><?=htmlspecialchars($e['email'])?></td>
    <td style="color:var(--text2)"><?=htmlspecialchars($e['service']??'—')?></td>
    <td><?=badge($e['status'])?></td>
    <td style="font-size:11px;color:var(--text3)"><?=timeAgo($e['created_at'])?></td>
    <td><a href="/admin/enquiry-detail.php?id=<?=$e['id']?>" class="btn btn-outline btn-sm">View</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php else: ?><div class="empty-state"><p>No enquiries yet</p></div><?php endif; ?>
</div>
<!-- Charts section -->
<div style="display:grid;grid-template-columns:1.5fr 1fr;gap:20px;margin-top:20px">
  <!-- Revenue chart -->
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
      <div class="card-title" style="margin:0">Revenue (Last 6 Months)</div>
      <span style="font-size:11px;color:var(--text3)">M-Pesa payments</span>
    </div>
    <canvas id="revenueChart" height="180"></canvas>
  </div>

  <!-- Project status donut -->
  <div class="card">
    <div class="card-title">Projects by Status</div>
    <canvas id="statusChart" height="180"></canvas>
    <div id="statusLegend" style="margin-top:14px;display:flex;flex-wrap:wrap;gap:8px"></div>
  </div>
</div>

<!-- Enquiry trend -->
<div class="card" style="margin-top:20px">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
    <div class="card-title" style="margin:0">Enquiries — Last 7 Days</div>
  </div>
  <canvas id="enquiryChart" height="100"></canvas>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
Chart.defaults.color = '#9a8f85';
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';
Chart.defaults.font.family = 'Inter, sans-serif';

// Revenue chart
const revenueData = <?php echo json_encode($revenueData); ?>;
new Chart(document.getElementById('revenueChart'), {
  type: 'bar',
  data: {
    labels: revenueData.map(r => r.month),
    datasets: [{
      label: 'Revenue (KES)',
      data: revenueData.map(r => parseFloat(r.total)),
      backgroundColor: 'rgba(42,125,225,0.25)',
      borderColor: '#2A7DE1',
      borderWidth: 2,
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: {
        beginAtZero: true,
        ticks: { callback: v => 'KES ' + v.toLocaleString() }
      }
    }
  }
});

// Project status donut
const statusData = <?php echo json_encode($projectStatus); ?>;
const statusColors = {
  active:'#4caf7d', completed:'#2A7DE1', scoping:'#f5a623',
  proposed:'#9a8f85', on_hold:'#524840', cancelled:'#e24b4a', review:'#f5a623'
};
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: statusData.map(s => s.status),
    datasets: [{
      data: statusData.map(s => parseInt(s.count)),
      backgroundColor: statusData.map(s => statusColors[s.status] || '#524840'),
      borderWidth: 0,
      hoverOffset: 6,
    }]
  },
  options: {
    responsive: true,
    cutout: '70%',
    plugins: { legend: { display: false } }
  }
});

// Status legend
const legend = document.getElementById('statusLegend');
statusData.forEach(s => {
  const color = statusColors[s.status] || '#524840';
  legend.innerHTML += `<div style="display:flex;align-items:center;gap:5px;font-size:11px;color:var(--text2)"><span style="width:8px;height:8px;border-radius:50%;background:${color};flex-shrink:0;display:inline-block"></span>${s.status} (${s.count})</div>`;
});

// Enquiry trend line chart
const enquiryData = <?php echo json_encode($enquiryTrend); ?>;
new Chart(document.getElementById('enquiryChart'), {
  type: 'line',
  data: {
    labels: enquiryData.map(e => e.day),
    datasets: [{
      label: 'Enquiries',
      data: enquiryData.map(e => parseInt(e.count)),
      borderColor: '#4caf7d',
      backgroundColor: 'rgba(76,175,125,0.08)',
      borderWidth: 2,
      tension: 0.4,
      fill: true,
      pointBackgroundColor: '#4caf7d',
      pointRadius: 4,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 } }
    }
  }
});
</script>

<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
