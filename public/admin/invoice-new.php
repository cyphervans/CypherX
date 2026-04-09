<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
$admin = requireAdmin();
$pageTitle = 'New Invoice';

// Load clients and projects
$clients  = db()->query("SELECT id,name,email,company FROM users WHERE role='client' AND is_active=TRUE ORDER BY name")->fetchAll();
$projects = db()->query("SELECT id,title,client_id FROM projects WHERE status NOT IN ('cancelled','completed') ORDER BY title")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfVerify()===false) {
    $projectId = $_POST['project_id'] ?? '';
    $clientId  = $_POST['client_id']  ?? '';
    $dueDate   = $_POST['due_date']   ?? '';
    $notes     = $_POST['notes']      ?? '';
    $taxRate   = (float)($_POST['tax_rate'] ?? 16);

    // Parse line items
    $descriptions = $_POST['desc']   ?? [];
    $amounts      = $_POST['amount'] ?? [];
    $lineItems    = [];
    $subtotal     = 0;

    foreach ($descriptions as $i => $desc) {
        if (trim($desc) && isset($amounts[$i]) && (float)$amounts[$i] > 0) {
            $amount      = (float)$amounts[$i];
            $subtotal   += $amount;
            $lineItems[] = ['description' => trim($desc), 'amount' => $amount];
        }
    }

    if (!$projectId || !$clientId || !$dueDate || empty($lineItems)) {
        setFlash('error', 'Please fill all required fields and add at least one line item.');
    } else {
        $tax   = round($subtotal * ($taxRate / 100), 2);
        $total = $subtotal + $tax;

        // Generate invoice number
        $count = (int)db()->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
        $num   = 'CX-INV-' . date('Y') . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);

        $stmt = db()->prepare("
            INSERT INTO invoices
                (project_id,client_id,invoice_number,status,subtotal_kes,
                 tax_rate,tax_kes,total_kes,paid_kes,due_date,notes,line_items)
            VALUES (?,?,?,'draft',?,?,?,?,0,?,?,?)
            RETURNING id
        ");
        $stmt->execute([
            $projectId, $clientId, $num, $subtotal,
            $taxRate, $tax, $total, $dueDate,
            $notes ?: null, json_encode($lineItems)
        ]);
        $id = $stmt->fetchColumn();

        setFlash('success', "Invoice $num created successfully.");
        header("Location: /admin/invoice-detail.php?id=$id");
        exit;
    }
}

require __DIR__ . '/../../views/admin/_layout.php';
?>

<div style="margin-bottom:20px"><a href="/admin/invoices.php" style="color:var(--text3);font-size:13px">← Back to Invoices</a></div>

<div style="display:grid;grid-template-columns:1.8fr 1fr;gap:20px">
  <form method="POST" id="invoiceForm">
        <?=csrfField()?>
  <div>
    <div class="card" style="margin-bottom:16px">
      <div class="card-title">Invoice Details</div>
        <div class="form-grid">
          <div class="fg"><label>Client <span style="color:var(--red)">*</span></label>
            <select name="client_id" id="clientSelect" required onchange="filterProjects()">
              <option value="">Select client</option>
              <?php foreach($clients as $c): ?>
                <option value="<?=$c['id']?>" data-name="<?=htmlspecialchars($c['name'])?>"><?=htmlspecialchars($c['name'])?> <?=$c['company']?'— '.htmlspecialchars($c['company']):''?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="fg"><label>Project <span style="color:var(--red)">*</span></label>
            <select name="project_id" id="projectSelect" required>
              <option value="">Select project</option>
              <?php foreach($projects as $p): ?>
                <option value="<?=$p['id']?>" data-client="<?=$p['client_id']?>"><?=htmlspecialchars($p['title'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="fg"><label>Due Date <span style="color:var(--red)">*</span></label>
            <input type="date" name="due_date" value="<?=date('Y-m-d', strtotime('+14 days'))?>" required/>
          </div>
          <div class="fg"><label>VAT Rate (%)</label>
            <input type="number" name="tax_rate" value="16" min="0" max="100" step="0.1"/>
          </div>
        </div>
      </div>

    <!-- Line items -->
    <div class="card" style="margin-bottom:16px">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <div class="card-title" style="margin:0">Line Items</div>
        <button type="button" onclick="addLine()" class="btn btn-outline btn-sm">+ Add Line</button>
      </div>
      <div id="lineItems">
        <div class="line-item" style="display:grid;grid-template-columns:1fr 140px 36px;gap:10px;margin-bottom:10px;align-items:start">
          <div class="fg" style="margin:0"><label>Description</label><input type="text" name="desc[]" placeholder="e.g. Website Design & Development" required style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;width:100%"/></div>
          <div class="fg" style="margin:0"><label>Amount (KES)</label><input type="number" name="amount[]" placeholder="0.00" min="0" step="0.01" oninput="updateTotals()" required style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;width:100%"/></div>
          <div style="padding-top:22px"><button type="button" onclick="removeLine(this)" style="background:rgba(226,75,74,.15);border:1px solid rgba(226,75,74,.25);color:var(--red);border-radius:6px;padding:8px 10px;cursor:pointer;font-size:14px">×</button></div>
        </div>
      </div>

      <!-- Totals -->
      <div style="border-top:1px solid var(--border);margin-top:16px;padding-top:14px">
        <div style="display:flex;justify-content:space-between;margin-bottom:8px"><span style="color:var(--text3)">Subtotal</span><span id="subtotal" style="color:#fff;font-weight:600">KES 0.00</span></div>
        <div style="display:flex;justify-content:space-between;margin-bottom:8px"><span style="color:var(--text3)">VAT (16%)</span><span id="tax" style="color:#fff;font-weight:600">KES 0.00</span></div>
        <div style="display:flex;justify-content:space-between;padding-top:10px;border-top:1px solid var(--border)"><span style="font-size:16px;font-weight:700;color:#fff">Total</span><span id="total" style="font-size:20px;font-weight:800;color:#fff;letter-spacing:-.5px">KES 0.00</span></div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Notes (Optional)</div>
      <textarea name="notes" form="invoiceForm" rows="3" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%" placeholder="Payment terms, bank details, or any additional notes..."></textarea>
    </div>
  </div>

  <!-- Right column -->
  <div>
    <div class="card" style="margin-bottom:14px">
      <div class="card-title">Create Invoice</div>
      <p style="font-size:12px;color:var(--text3);margin-bottom:16px">Invoice will be created as <strong style="color:#fff">Draft</strong>. You can change the status to Sent once ready.</p>
      <button type="submit" form="invoiceForm" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">Create Invoice</button>
      <a href="/admin/invoices.php" class="btn btn-outline" style="width:100%;justify-content:center;margin-top:8px">Cancel</a>
    </div>

    <div class="card">
      <div class="card-title">Quick Guide</div>
      <div style="display:flex;flex-direction:column;gap:10px;font-size:12px;color:var(--text3)">
        <div>1. Select the client and their project</div>
        <div>2. Set the due date</div>
        <div>3. Add line items with descriptions and amounts</div>
        <div>4. VAT is calculated automatically at 16%</div>
        <div>5. Click Create — then change status to Sent to notify client</div>
      </div>
    </div>
  </div>
</div>

<script>
const allProjects = <?php echo json_encode($projects); ?>;

// Filter projects by selected client
function filterProjects() {
    const clientId = document.getElementById('clientSelect').value;
    const sel = document.getElementById('projectSelect');
    sel.innerHTML = '<option value="">Select project</option>';
    allProjects.forEach(p => {
        if (!clientId || p.client_id === clientId) {
            const o = document.createElement('option');
            o.value = p.id; o.textContent = p.title;
            sel.appendChild(o);
        }
    });
}

// Add new line item
function addLine() {
    const div = document.createElement('div');
    div.className = 'line-item';
    div.style.cssText = 'display:grid;grid-template-columns:1fr 140px 36px;gap:10px;margin-bottom:10px;align-items:start';
    div.innerHTML = `
        <div class="fg" style="margin:0"><label>Description</label><input type="text" name="desc[]" placeholder="Service description" required style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;width:100%"/></div>
        <div class="fg" style="margin:0"><label>Amount (KES)</label><input type="number" name="amount[]" placeholder="0.00" min="0" step="0.01" oninput="updateTotals()" required style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;width:100%"/></div>
        <div style="padding-top:22px"><button type="button" onclick="removeLine(this)" style="background:rgba(226,75,74,.15);border:1px solid rgba(226,75,74,.25);color:var(--red);border-radius:6px;padding:8px 10px;cursor:pointer;font-size:14px">×</button></div>
    `;
    document.getElementById('lineItems').appendChild(div);
}

// Remove line item
function removeLine(btn) {
    const items = document.querySelectorAll('.line-item');
    if (items.length > 1) { btn.closest('.line-item').remove(); updateTotals(); }
}

// Update totals
function updateTotals() {
    const amounts = document.querySelectorAll('input[name="amount[]"]');
    const taxRate = parseFloat(document.querySelector('input[name="tax_rate"]').value) || 16;
    let subtotal  = 0;
    amounts.forEach(a => subtotal += parseFloat(a.value) || 0);
    const tax   = subtotal * (taxRate / 100);
    const total = subtotal + tax;
    const fmt   = n => 'KES ' + n.toLocaleString('en-KE', {minimumFractionDigits:2});
    document.getElementById('subtotal').textContent = fmt(subtotal);
    document.getElementById('tax').textContent      = fmt(tax);
    document.getElementById('total').textContent    = fmt(total);
}

// Update totals when tax rate changes
document.querySelector('input[name="tax_rate"]').addEventListener('input', updateTotals);
</script>

  </form>
<?php require __DIR__ . '/../../views/admin/_footer.php'; ?>
