<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client=requireClient(); $pageTitle='Send Message';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $msg=trim($_POST['message']??'');
    if($msg){
        db()->prepare("INSERT INTO enquiries (name,email,phone,company,service,budget,timeline,message,status) VALUES (?,?,?,?,?,?,?,?,'read')")->execute([$client['name'],$client['email'],$client['phone']??'',$client['company']??'',$_POST['service']??'',$_POST['budget']??'',$_POST['timeline']??'',$msg]);
        setFlash('success','Message sent! We will get back to you within 24 hours.');
        header('Location: /portal/'); exit;
    }
}
require __DIR__ . '/../../views/portal/_layout.php';
?>
<div class="page-hdr"><div><div class="page-hdr-title">Send a Message</div><div class="page-hdr-sub">Request a service or ask a question</div></div></div>
<div class="card" style="max-width:600px">
  <form method="POST">
        <?=csrfField()?>
    <div class="fg"><label>Service Needed</label><select name="service"><option value="">General enquiry</option><option>IT Projects &amp; Solutions</option><option>Web Development</option><option>Crypto &amp; P2P Trading</option><option>Data &amp; Computer Forensics</option><option>AI &amp; New Technologies</option><option>Database Management</option></select></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="fg"><label>Budget</label><select name="budget"><option value="">Select</option><option>Under KES 20,000</option><option>KES 20,000–50,000</option><option>KES 50,000–150,000</option><option>KES 150,000+</option></select></div>
      <div class="fg"><label>Timeline</label><select name="timeline"><option value="">Select</option><option>ASAP</option><option>Within a month</option><option>1–3 months</option><option>No rush</option></select></div>
    </div>
    <div class="fg"><label>Message</label><textarea name="message" rows="5" style="background:rgba(0,0,0,.4);border:1px solid var(--border);border-radius:7px;padding:9px 12px;color:var(--text);font-family:inherit;font-size:13px;outline:none;resize:vertical;width:100%" placeholder="Describe what you need..." required></textarea></div>
    <button type="submit" class="btn btn-primary">Send Message</button>
  </form>
</div>
<?php require __DIR__ . '/../../views/portal/_footer.php'; ?>
