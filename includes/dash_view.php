<?php
/**
 * @var PDO $pdo
 * @var string $title
 * @var array $c
 * @var array $extra
 * @var array $rows
 * @var string $listTitle
 */
// expects $c (counts), $extra, $rows (a,b), $listTitle
include __DIR__.'/header.php';
$ic=['Total Tasks'=>['fa-list-check',''],'Completed'=>['fa-circle-check','g'],'Pending'=>['fa-hourglass-half','a'],'Overdue'=>['fa-triangle-exclamation','r'],'Students'=>['fa-user-graduate',''],'Instructors'=>['fa-chalkboard-user',''],'Due Soon'=>['fa-calendar-day','a'],'Needs Attention'=>['fa-bell','r'],'Pending Reviews'=>['fa-inbox','a'],'Inactive Accounts'=>['fa-user-slash','r'],'Total Users'=>['fa-users','']];
$cards=array_merge([['Total Tasks',$c['total']],['Completed',$c['done']],['Pending',$c['pending']],['Overdue',$c['overdue']]],$extra);
$col=count($cards)>4?'col-6 col-lg-4':'col-6 col-lg-3';
?>
<div class="row g-3 mb-4"><?php foreach($cards as [$l,$v]): [$i,$k]=$ic[$l]??['fa-circle','']; ?><div class="<?= $col ?>"><div class="stat2"><div class="ic <?= $k ?>"><i class="fa <?= $i ?>"></i></div><div><h2><?= (int)$v ?></h2><span><?= e($l) ?></span></div></div></div><?php endforeach; ?></div>
<div class="row g-3"><div class="col-lg-5"><div class="cardx"><h6 class="mb-3">Task progress</h6><canvas id="ch" role="img" aria-label="Task progress: <?= (int)$c['done'] ?> completed, <?= (int)$c['pending'] ?> pending, <?= (int)$c['overdue'] ?> overdue"></canvas><div class="small text-muted mt-2">Completed <?= pct($c['done'],$c['total']) ?>% of tracked tasks</div></div></div>
<div class="col-lg-7"><div class="cardx"><h6 class="mb-2"><?= e($listTitle) ?></h6><?php foreach($rows as $r): ?><div class="rowi"><span class="av"><i class="fa fa-bolt"></i></span><span class="flex-grow-1"><?= e($r['a']) ?></span><small class="text-muted"><?= e($r['b']) ?></small></div><?php
endforeach;
if(!$rows) echo '<p class="text-muted mb-0">Nothing yet.</p>';
?></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>new Chart(document.getElementById('ch'),{type:'doughnut',data:{labels:['Completed','Pending','Overdue'],datasets:[{data:[<?= (int)$c['done'] ?>,<?= (int)$c['pending'] ?>,<?= (int)$c['overdue'] ?>],backgroundColor:['#604477','#B99BD9','#f08a99'],borderWidth:0}]},options:{cutout:'68%',plugins:{legend:{position:'bottom'}}}});</script>
<?php include __DIR__.'/footer.php';
