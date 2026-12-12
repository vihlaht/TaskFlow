<?php
require '../includes/auth.php';
require_role('student');
$uid=$_SESSION['uid'];
$title='My Progress';
$c=counts($pdo,'t.student_id=?',[$uid]);
$p=pct($c['done'],$c['total']);
$q=$pdo->prepare("SELECT COALESCE(sb.name,'Personal') name,COUNT(*) total,SUM(t.status='Completed') done FROM tasks t LEFT JOIN subjects sb ON sb.id=t.subject_id WHERE t.student_id=? GROUP BY COALESCE(sb.name,'Personal')");
$q->execute([$uid]);
$bySubject=$q->fetchAll();
include '../includes/header.php';
?>
<div class="row g-3"><div class="col-lg-4"><div class="cardx text-center"><h1 style="font-size:3.5rem;color:var(--dp)"><?= $p ?>%</h1><p class="mb-2">of your tasks are completed</p><div class="bar mx-auto"><i style="width:<?= $p ?>%"></i></div>
<p class="mt-3 mb-0 small text-muted"><?= (int)$c['done'] ?> completed · <?= (int)$c['pending'] ?> pending · <?= (int)$c['overdue'] ?> overdue</p></div>
<div class="cardx mt-3"><canvas id="ch"></canvas></div></div>
<div class="col-lg-8"><div class="cardx"><h6>Progress by subject</h6>
<?php foreach($bySubject as $r): $sp=pct($r['done'],$r['total']); ?><div class="mb-3"><div class="d-flex justify-content-between"><span><?= e($r['name']) ?></span><small><?= (int)$r['done'] ?>/<?= (int)$r['total'] ?> · <?= $sp ?>%</small></div><div class="bar"><i style="width:<?= $sp ?>%"></i></div></div><?php
endforeach;
if(!$bySubject) echo '<p class="text-muted mb-0">No tasks yet.</p>';
?>
<?php if($c['overdue']): ?><div class="alert alert-light border mt-3 mb-0">You have <?= (int)$c['overdue'] ?> overdue task(s). Finishing these first will raise your progress fastest.</div><?php endif; ?></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>new Chart(document.getElementById('ch'),{type:'doughnut',data:{labels:['Completed','Pending','Overdue'],datasets:[{data:[<?= (int)$c['done'] ?>,<?= (int)$c['pending'] ?>,<?= (int)$c['overdue'] ?>],backgroundColor:['#604477','#B99BD9','#E9DDF8']}]}});</script>
<?php include '../includes/footer.php'; ?>
