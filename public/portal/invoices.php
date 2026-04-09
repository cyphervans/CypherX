<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client=requireClient(); $pageTitle='Invoices'; $cid=$client['id'];
$invoices=db()->prepare("SELECT i.*,p.title AS project_title FROM invoices i JOIN projects p ON p.id=i.project_id WHERE i.client_id=? ORDER BY i.created_at DESC");
$invoices->execute([$cid]); $invoices=$invoices->fetchAll();
require __DIR__ . '/../../views/portal/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">My Invoices</div><div class="page-hdr-sub"><?=count($invoices)?> total</div></div></div>
<?php if($invoices): ?>
<div style="display:flex;flex-direction:column;gap:14px">
<?php foreach($invoices as $inv): ?>
<div class="card" style="<?=in_array($inv['status'],['sent','overdue'])?'border-color:var(--accent-border)':''?>">
  <div style="display:grid;grid-template-columns:1fr auto;gap:20px;align-items:start">
    <div><div style="display:flex;align-items:center;gap:10px;margin-bottom:5px"><span style="font-size:16px;font-weight:700;color:#fff"><?=$inv['invoice_number']?></span><?=badge($inv['status'])?></div><div style="font-size:13px;color:var(--text2);margin-bottom:3px"><?=htmlspecialchars($inv['project_title'])?></div><div style="font-size:11px;color:var(--text3)">Due: <?=$inv['due_date']?date('d M Y',strtotime($inv['due_date'])):'—'?><?=$inv['paid_at']?' · Paid: '.date('d M Y',strtotime($inv['paid_at'])):''?></div></div>
    <div style="text-align:right"><div style="font-size:22px;font-weight:800;color:#fff;letter-spacing:-1px"><?=kes((float)$inv['total_kes'])?></div><div style="font-size:11px;color:var(--text3);margin-top:3px">Incl. VAT <?=$inv['tax_rate']?>%</div></div>
  </div>
  <?php $items=json_decode($inv['line_items'],true); if($items): ?>
  <div style="margin:14px 0;background:rgba(0,0,0,.3);border-radius:8px;overflow:hidden">
    <table style="width:100%;border-collapse:collapse"><thead><tr><th style="text-align:left;padding:8px 12px;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text3);border-bottom:1px solid var(--border)">Description</th><th style="text-align:right;padding:8px 12px;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text3);border-bottom:1px solid var(--border)">Amount</th></tr></thead>
    <tbody><?php foreach($items as $item): ?><tr><td style="padding:9px 12px;font-size:13px;color:var(--text2)"><?=htmlspecialchars($item['description'])?></td><td style="padding:9px 12px;font-size:13px;color:#fff;font-weight:600;text-align:right"><?=kes((float)$item['amount'])?></td></tr><?php endforeach; ?></tbody></table>
  </div>
  <?php endif; ?>
  <div style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid var(--border)">
    <div style="font-size:12px;color:var(--text3)">Subtotal: <?=kes((float)$inv['subtotal_kes'])?> + VAT: <?=kes((float)$inv['tax_kes'])?></div>
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <?php if(in_array($inv['status'],['sent','overdue'])): ?><button onclick="openMpesa('<?=$inv['id']?>','<?=$inv['invoice_number']?>',<?=$inv['total_kes']?>)" class="btn btn-primary">📱 Pay <?=kes((float)$inv['total_kes'])?> via M-Pesa</button>
    <?php elseif($inv['status']==='paid'): ?><span style="color:var(--green);font-size:13px;font-weight:600">✓ Paid <?=$inv['paid_at']?date('d M Y',strtotime($inv['paid_at'])):''?></span><?php endif; ?>
    <a href="/portal/invoice-pdf.php?id=<?=$inv['id']?>" target="_blank" class="btn btn-outline btn-sm">👁 View PDF</a>
    <a href="/portal/invoice-pdf.php?id=<?=$inv['id']?>&download=1" class="btn btn-outline btn-sm">⬇ PDF</a>
    </div>
    <a href="/portal/invoice-pdf.php?id=<?=$inv['id']?>" target="_blank" class="btn btn-outline btn-sm">👁 View PDF</a>
    <a href="/portal/invoice-pdf.php?id=<?=$inv['id']?>&download=1" class="btn btn-outline btn-sm">⬇ PDF</a>
    </div>
  </div>
</div>
<?php endforeach; ?>
</div>
<?php else: ?><div class="empty-state"><p>No invoices yet</p></div><?php endif; ?>

<div id="mpesaModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);backdrop-filter:blur(8px);z-index:1000;align-items:center;justify-content:center">
  <div style="background:#161616;border:1px solid rgba(42,125,225,.3);border-radius:20px;padding:36px;width:100%;max-width:420px;position:relative">
    <div style="position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,#2A7DE1,transparent);border-radius:20px 20px 0 0"></div>
    <h2 style="font-size:18px;font-weight:800;color:#fff;margin-bottom:4px">Pay via M-Pesa</h2>
    <p id="mpesaDesc" style="font-size:13px;color:#9a8f85;margin-bottom:20px"></p>
    <div style="background:rgba(42,125,225,.08);border:1px solid rgba(42,125,225,.2);border-radius:10px;padding:14px;margin-bottom:18px"><div style="font-size:11px;color:#9a8f85;margin-bottom:4px">Amount to pay</div><div id="mpesaAmount" style="font-size:26px;font-weight:800;color:#fff;letter-spacing:-1px"></div></div>
    <div id="s1"><div class="fg"><label>M-Pesa Phone Number</label><input type="tel" id="mpesaPhone" placeholder="07XXXXXXXX" value="<?=htmlspecialchars($client['phone']??'')?>"/></div><p style="font-size:12px;color:#9a8f85;margin-bottom:16px">Enter your Safaricom number to receive the STK Push prompt.</p><div style="display:flex;gap:10px"><button onclick="closeMpesa()" class="btn btn-outline" style="flex:1">Cancel</button><button onclick="initiateMpesa()" id="payBtn" class="btn btn-primary" style="flex:2">Send STK Push</button></div></div>
    <div id="s2" style="display:none;text-align:center;padding:10px 0"><div style="font-size:40px;margin-bottom:12px">📱</div><h3 style="color:#fff;margin-bottom:8px">Check your phone</h3><p style="font-size:13px;color:#9a8f85;margin-bottom:18px">STK Push sent to <strong id="confirmedPhone" style="color:#fff"></strong>. Enter your M-Pesa PIN.</p><div style="background:rgba(42,125,225,.08);border:1px solid rgba(42,125,225,.2);border-radius:8px;padding:12px;margin-bottom:18px;font-size:12px;color:#9a8f85">⏱ Waiting for confirmation...</div><button onclick="closeMpesa()" class="btn btn-outline" style="width:100%">Close (tracked automatically)</button></div>
    <div id="s3" style="display:none;text-align:center;padding:10px 0"><div style="font-size:40px;margin-bottom:12px">✅</div><h3 style="color:var(--green);margin-bottom:8px">Payment Confirmed!</h3><p style="font-size:13px;color:#9a8f85;margin-bottom:18px">Your payment has been received. Thank you!</p><button onclick="location.reload()" class="btn btn-success" style="width:100%">Refresh Page</button></div>
  </div>
</div>
<script>
let cid='',pi=null;
function openMpesa(id,num,amt){cid=id;document.getElementById('mpesaDesc').textContent='Invoice '+num;document.getElementById('mpesaAmount').textContent='KES '+parseFloat(amt).toLocaleString('en-KE',{minimumFractionDigits:2});document.getElementById('s1').style.display='block';document.getElementById('s2').style.display='none';document.getElementById('s3').style.display='none';document.getElementById('mpesaModal').style.display='flex';}
function closeMpesa(){document.getElementById('mpesaModal').style.display='none';if(pi)clearInterval(pi);}
function initiateMpesa(){
    const phone=document.getElementById('mpesaPhone').value.trim();
    if(!phone||phone.length<9){alert('Please enter a valid phone number');return;}
    const btn=document.getElementById('payBtn');btn.textContent='Sending...';btn.disabled=true;
    fetch('/portal/mpesa-init.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({invoice_id:cid,phone:phone})})
    .then(r=>r.json()).then(d=>{
        if(d.success){document.getElementById('confirmedPhone').textContent=phone;document.getElementById('s1').style.display='none';document.getElementById('s2').style.display='block';pi=setInterval(()=>checkPay(d.checkout_id),5000);}
        else{alert(d.message||'Failed.');btn.textContent='Send STK Push';btn.disabled=false;}
    }).catch(()=>{alert('Connection error.');btn.textContent='Send STK Push';btn.disabled=false;});
}
function checkPay(id){fetch('/portal/mpesa-status.php?checkout_id='+id).then(r=>r.json()).then(d=>{if(d.status==='completed'){clearInterval(pi);document.getElementById('s2').style.display='none';document.getElementById('s3').style.display='block';if(d.payment_id){setTimeout(()=>{window.location.href='/portal/receipt.php?payment_id='+d.payment_id;},2000);}}});}
document.getElementById('mpesaModal').addEventListener('click',function(e){if(e.target===this)closeMpesa();});
</script>
<?php require __DIR__ . '/../../views/portal/_footer.php'; ?>
