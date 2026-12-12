<?php
require '../includes/auth.php';
require_role('admin');
$title='Reports & Analytics';
$c=counts($pdo);
$st=$pdo->query("SELECT u.full_name,s.student_no,COUNT(t.id) total,COALESCE(SUM(t.status='Completed'),0) done,COALESCE(SUM(t.status<>'Completed' AND t.due_date<CURDATE()),0) overdue FROM users u JOIN students s ON s.user_id=u.id LEFT JOIN tasks t ON t.student_id=u.id WHERE u.role='student' GROUP BY u.id,u.full_name,s.student_no ORDER BY u.full_name")->fetchAll();
$od=$pdo->query("SELECT t.title,t.due_date,su.full_name student,ins.full_name instructor FROM tasks t JOIN users su ON su.id=t.student_id LEFT JOIN assignments a ON a.id=t.assignment_id LEFT JOIN users ins ON ins.id=a.instructor_id WHERE t.status<>'Completed' AND t.due_date<CURDATE() ORDER BY t.due_date LIMIT 200")->fetchAll();
include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><span class="text-muted">Generated <?= date('M j, Y g:i A') ?></span><button class="btn btn-tf no-print" onclick="window.print()"><i class="fa fa-file-pdf"></i> Export PDF</button></div>
<div class="row g-3 mb-3"><?php foreach([['Total',$c['total']],['Completed',$c['done']],['Pending',$c['pending']],['Overdue',$c['overdue']]] as [$l,$v]): ?><div class="col-6 col-lg-3"><div class="cardx stat"><h2><?= (int)$v ?></h2><span><?= $l ?></span></div></div><?php endforeach; ?></div>
<div class="row g-3"><div class="col-lg-4"><div class="cardx"><canvas id="ch"></canvas></div></div>
<div class="col-lg-8"><div class="cardx"><h6>Student progress report</h6><table class="table align-middle"><thead><tr><th>Student</th><th>ID</th><th>Done</th><th>Overdue</th><th>Progress</th></tr></thead><tbody>
<?php foreach($st as $r): $p=pct($r['done'],$r['total']); ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['student_no']) ?></td><td><?= $r['done'] ?>/<?= $r['total'] ?></td><td><?= $r['overdue'] ?></td><td><div class="bar"><i style="width:<?= $p ?>%"></i></div><small><?= $p ?>%</small></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="cardx mt-3"><h6>Overdue task report</h6><table class="table"><thead><tr><th>Task</th><th>Student</th><th>Instructor</th><th>Was due</th></tr></thead><tbody>
<?php foreach($od as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['student']) ?></td><td><?= e($r['instructor']?:'Personal') ?></td><td><?= e($r['due_date']) ?></td></tr><?php
endforeach;
if(!$od) echo '<tr><td colspan="4" class="text-muted">No overdue tasks.</td></tr>';
?></tbody></table></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>new Chart(document.getElementById('ch'),{type:'doughnut',data:{labels:['Completed','Pending','Overdue'],datasets:[{data:[<?= (int)$c['done'] ?>,<?= (int)$c['pending'] ?>,<?= (int)$c['overdue'] ?>],backgroundColor:['#604477','#B99BD9','#E9DDF8']}]}});</script>
<?php include '../includes/footer.php'; ?>
