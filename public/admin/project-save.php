<?php
require __DIR__ . '/../../views/admin/_bootstrap.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /admin/projects.php'); exit; }
foreach (['client_id','title','service_type'] as $f) {
    if (empty($_POST[$f])) { setFlash('error',"Missing: $f"); header('Location: /admin/projects.php?new=1'); exit; }
}
try {
    $stmt = db()->prepare("INSERT INTO projects (client_id,title,description,service_type,status,priority,budget_kes,start_date,due_date)
        VALUES (:cid,:title,:desc,:stype,:status,:priority,:budget,:sdate,:ddate) RETURNING id");
    $stmt->execute([':cid'=>$_POST['client_id'],':title'=>trim($_POST['title']),':desc'=>trim($_POST['description']??''),
        ':stype'=>$_POST['service_type'],':status'=>$_POST['status']??'scoping',':priority'=>$_POST['priority']??'normal',
        ':budget'=>!empty($_POST['budget_kes'])?(float)$_POST['budget_kes']:null,
        ':sdate'=>!empty($_POST['start_date'])?$_POST['start_date']:null,
        ':ddate'=>!empty($_POST['due_date'])?$_POST['due_date']:null]);
    $id = $stmt->fetchColumn();
    setFlash('success','Project created.');
    header("Location: /admin/projects.php");
} catch(Exception $e) {
    setFlash('error','Error: '.$e->getMessage());
    header('Location: /admin/projects.php?new=1');
}
exit;
