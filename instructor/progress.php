<?php
require '../includes/auth.php';
require_role('instructor');
$uid=$_SESSION['uid'];
$title='Progress Monitoring';
require_once '../includes/instr_data.php';
$studentRows=instructor_students($pdo,$uid,$_GET['q']??'');
$assignRows=instructor_assignments($pdo,$uid);
include '../includes/header.php';
?>
<div class="row g-3"><div class="col-lg-6"><div class="cardx"><h6>Completed vs overdue per student</h6><canvas id="ch"></canvas></div></div>
<div class="col-lg-6"><div class="cardx"><h6>Per assignment</h6><table class="table align-middle"><thead><tr><th>Assignment</th><th>Submitted</th><th>Done</th><th>Overdue</th></tr></thead><tbody>
<?php foreach($assignRows as $r): ?><tr><td><?= e($r['title']) ?><small class="d-block text-muted">Due <?= e($r['deadline']) ?></small></td><td><?= $r['subs'] ?>/<?= $r['total'] ?></td><td><?= $r['done'] ?></td><td><?= $r['overdue'] ?></td></tr><?php
endforeach;
if(!$assignRows) echo '<tr><td colspan="4" class="text-muted">No assignments yet.</td></tr>';
?></tbody></table></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>new Chart(document.getElementById('ch'),{type:'bar',data:{labels:<?= json_encode(array_column($studentRows,'full_name')) ?>,datasets:[{label:'Completed',data:<?= json_encode(array_map('intval',array_column($studentRows,'done'))) ?>,backgroundColor:'#604477'},{label:'Overdue',data:<?= json_encode(array_map('intval',array_column($studentRows,'overdue'))) ?>,backgroundColor:'#e08fb4'}]},options:{scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});</script>
<?php include '../includes/footer.php'; ?>
