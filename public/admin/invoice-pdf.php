<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
requireAdmin();

$id = $_GET['id'] ?? '';
if (!$id) { header('Location: /admin/invoices.php'); exit; }

$stmt = db()->prepare("
    SELECT i.*, p.title AS project_title,
           u.name AS client_name, u.email AS client_email,
           u.phone AS client_phone, u.company AS client_company
    FROM invoices i
    JOIN projects p ON p.id = i.project_id
    JOIN users u ON u.id = i.client_id
    WHERE i.id = ?
");
$stmt->execute([$id]);
$invoice = $stmt->fetch();
if (!$invoice) { header('Location: /admin/invoices.php'); exit; }

$lineItems = json_decode($invoice['line_items'], true) ?? [];

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$dompdf = new Dompdf\Dompdf();
$dompdf->getOptions()->setChroot(dirname(__DIR__, 2));

$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"/>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size: 13px; color: #1a1a2e; background: #fff; }
.page { padding: 40px; }
.header { display: table; width: 100%; margin-bottom: 36px; border-bottom: 3px solid #2A7DE1; padding-bottom: 20px; }
.header-left { display: table-cell; vertical-align: top; }
.header-right { display: table-cell; vertical-align: top; text-align: right; }
.company-name { font-size: 26px; font-weight: bold; color: #1a1a2e; letter-spacing: -0.5px; }
.company-name span { color: #2A7DE1; }
.company-sub { font-size: 11px; color: #666; margin-top: 3px; }
.invoice-label { font-size: 28px; font-weight: bold; color: #2A7DE1; }
.invoice-num { font-size: 14px; color: #333; margin-top: 4px; font-weight: bold; }
.badge { display: inline-block; padding: 3px 12px; border-radius: 4px; font-size: 10px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
.badge-draft { background: #f0f0f0; color: #666; }
.badge-sent { background: #e8f0fe; color: #2A7DE1; }
.badge-paid { background: #e8f8f0; color: #2e7d52; }
.badge-overdue { background: #fde8e8; color: #c0392b; }
.section { display: table; width: 100%; margin-bottom: 28px; }
.bill-to { display: table-cell; width: 50%; vertical-align: top; }
.invoice-info { display: table-cell; width: 50%; vertical-align: top; text-align: right; }
.label { font-size: 9px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #999; margin-bottom: 6px; }
.client-name { font-size: 16px; font-weight: bold; color: #1a1a2e; margin-bottom: 3px; }
.client-detail { font-size: 12px; color: #555; line-height: 1.6; }
.info-row { margin-bottom: 6px; }
.info-key { font-size: 11px; color: #999; }
.info-val { font-size: 12px; color: #333; font-weight: bold; }
.project-box { background: #f0f5ff; border-left: 3px solid #2A7DE1; padding: 10px 14px; margin-bottom: 24px; border-radius: 0 4px 4px 0; }
.project-label { font-size: 9px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #2A7DE1; margin-bottom: 3px; }
.project-title { font-size: 13px; font-weight: bold; color: #1a1a2e; }
table.items { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
table.items th { background: #2A7DE1; color: #fff; padding: 10px 14px; text-align: left; font-size: 10px; letter-spacing: 1px; text-transform: uppercase; }
table.items th:last-child { text-align: right; }
table.items td { padding: 11px 14px; border-bottom: 1px solid #eee; font-size: 13px; color: #333; }
table.items td:last-child { text-align: right; font-weight: bold; color: #1a1a2e; }
table.items tr:last-child td { border-bottom: none; }
.totals { width: 260px; margin-left: auto; }
.totals-row { display: table; width: 100%; padding: 7px 0; border-bottom: 1px solid #eee; }
.totals-label { display: table-cell; color: #666; font-size: 12px; }
.totals-value { display: table-cell; text-align: right; font-weight: bold; color: #1a1a2e; font-size: 12px; }
.totals-total { display: table; width: 100%; padding: 12px 0 0; margin-top: 4px; }
.totals-total .totals-label { font-size: 15px; font-weight: bold; color: #1a1a2e; }
.totals-total .totals-value { font-size: 20px; font-weight: bold; color: #2A7DE1; }
.paid-stamp { text-align: center; margin: 20px 0; }
.paid-stamp span { display: inline-block; border: 3px solid #2e7d52; color: #2e7d52; font-size: 24px; font-weight: bold; padding: 6px 24px; border-radius: 6px; transform: rotate(-5deg); letter-spacing: 3px; opacity: 0.7; }
.notes { background: #f9f9f9; border: 1px solid #eee; border-radius: 6px; padding: 14px; margin-top: 20px; }
.notes-label { font-size: 9px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #999; margin-bottom: 6px; }
.notes-text { font-size: 12px; color: #555; line-height: 1.6; }
.footer { margin-top: 40px; padding-top: 16px; border-top: 1px solid #eee; text-align: center; font-size: 10px; color: #999; line-height: 1.8; }
</style></head><body><div class="page">';

// Header
$statusClass = 'badge-' . $invoice['status'];
$html .= '
<div class="header">
  <div class="header-left">
    <div class="company-name">Cypher<span>X</span></div>
    <div class="company-sub">IT Solutions &amp; Services · Nairobi, Kenya</div>
    <div class="company-sub">cyphervans@gmail.com · +254115824300</div>
  </div>
  <div class="header-right">
    <div class="invoice-label">INVOICE</div>
    <div class="invoice-num">' . htmlspecialchars($invoice['invoice_number']) . '</div>
    <div style="margin-top:8px"><span class="badge ' . $statusClass . '">' . strtoupper($invoice['status']) . '</span></div>
  </div>
</div>';

// Bill to + Invoice info
$html .= '
<div class="section">
  <div class="bill-to">
    <div class="label">Bill To</div>
    <div class="client-name">' . htmlspecialchars($invoice['client_name']) . '</div>
    <div class="client-detail">' . ($invoice['client_company'] ? htmlspecialchars($invoice['client_company']) . '<br/>' : '') . '
    ' . htmlspecialchars($invoice['client_email']) . '<br/>
    ' . htmlspecialchars($invoice['client_phone'] ?? '') . '</div>
  </div>
  <div class="invoice-info">
    <div class="info-row"><div class="info-key">Issue Date</div><div class="info-val">' . date('d M Y', strtotime($invoice['created_at'])) . '</div></div>
    <div class="info-row"><div class="info-key">Due Date</div><div class="info-val" style="color:' . (strtotime($invoice['due_date']) < time() && $invoice['status'] !== 'paid' ? '#c0392b' : '#333') . '">' . ($invoice['due_date'] ? date('d M Y', strtotime($invoice['due_date'])) : '—') . '</div></div>
    ' . ($invoice['paid_at'] ? '<div class="info-row"><div class="info-key">Paid On</div><div class="info-val" style="color:#2e7d52">' . date('d M Y', strtotime($invoice['paid_at'])) . '</div></div>' : '') . '
  </div>
</div>';

// Project
$html .= '
<div class="project-box">
  <div class="project-label">For Project</div>
  <div class="project-title">' . htmlspecialchars($invoice['project_title']) . '</div>
</div>';

// Line items
$html .= '<table class="items"><thead><tr><th>Description</th><th>Amount</th></tr></thead><tbody>';
foreach ($lineItems as $item) {
    $html .= '<tr><td>' . htmlspecialchars($item['description']) . '</td><td>KES ' . number_format((float)$item['amount'], 2) . '</td></tr>';
}
$html .= '</tbody></table>';

// Totals
$html .= '
<div class="totals">
  <div class="totals-row"><div class="totals-label">Subtotal</div><div class="totals-value">KES ' . number_format((float)$invoice['subtotal_kes'], 2) . '</div></div>
  <div class="totals-row"><div class="totals-label">VAT (' . $invoice['tax_rate'] . '%)</div><div class="totals-value">KES ' . number_format((float)$invoice['tax_kes'], 2) . '</div></div>
  <div class="totals-total"><div class="totals-label">Total</div><div class="totals-value">KES ' . number_format((float)$invoice['total_kes'], 2) . '</div></div>
</div>';

// Paid stamp
if ($invoice['status'] === 'paid') {
    $html .= '<div class="paid-stamp"><span>PAID</span></div>';
}

// Notes
if ($invoice['notes']) {
    $html .= '<div class="notes"><div class="notes-label">Notes</div><div class="notes-text">' . nl2br(htmlspecialchars($invoice['notes'])) . '</div></div>';
}

// Footer
$html .= '
<div class="footer">
  Thank you for your business!<br/>
  CypherX IT Solutions · cyphervans@gmail.com · +254115824300 · Nairobi, Kenya<br/>
  Payment via M-Pesa · Bank Transfer · or through your Client Portal
</div>';

$html .= '</div></body></html>';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'CypherX-' . $invoice['invoice_number'] . '.pdf';
$dompdf->stream($filename, ['Attachment' => isset($_GET['download'])]);
