<?php
require '../includes/auth.php';
require_role('student');
require_once '../includes/holiday_api.php';
$uid=$_SESSION['uid'];
$title='Calendar';
$m=preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$_GET['m']??'')?$_GET['m']:date('Y-m');
$first=strtotime("$m-01");
$days=(int)date('t',$first);
$pad=(int)date('w',$first);
$q=$pdo->prepare("SELECT title,due_date,status FROM tasks WHERE student_id=? AND due_date BETWEEN ? AND ? ORDER BY due_date");
$q->execute([$uid,"$m-01","$m-$days"]);
$by=[];
foreach($q->fetchAll() as $t) $by[(int)substr($t['due_date'],8,2)][]=$t;
$holidayResult=taskflow_public_holidays((int)substr($m,0,4));
$holidays=[];
foreach($holidayResult['items'] as $holiday) if(substr($holiday['date'],0,7)===$m) $holidays[(int)substr($holiday['date'],8,2)][]=$holiday;
$prev=date('Y-m',strtotime('-1 month',$first));
$next=date('Y-m',strtotime('+1 month',$first));
$today=date('Y-m-d');
include '../includes/header.php';
?>
<div class="cardx"><div class="d-flex justify-content-between align-items-center mb-3"><a class="btn btn-outline-secondary btn-sm" href="?m=<?= $prev ?>"><i class="fa fa-chevron-left"></i></a><h5 class="m-0"><?= date('F Y',$first) ?></h5><a class="btn btn-outline-secondary btn-sm" href="?m=<?= $next ?>"><i class="fa fa-chevron-right"></i></a></div>
<div class="table-responsive d-none d-md-block"><table class="table table-bordered cal mb-2"><thead><tr><?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d) echo "<th>$d</th>"; ?></tr></thead><tbody>
<?php
$cell=0;
echo '<tr>';
for($i=0;$i<$pad;$i++) {
    echo '<td class="muted"></td>';
    $cell++;
}
for($d=1;$d<=$days;$d++) {
    $ds=sprintf('%s-%02d',$m,$d);
    echo '<td class="'.($ds===$today?'today':'').'"><div class="dn">'.$d.'</div>';
    foreach($holidays[$d]??[] as $holiday) echo '<div class="ev holiday" title="Philippine public holiday">'.e($holiday['name']).'</div>';
    foreach($by[$d]??[] as $t) {
        $cls=$t['status']==='Completed'?'ok':($ds<$today?'late':((strtotime($ds)-strtotime($today))<=3*86400?'soon':''));
        echo '<div class="ev '.$cls.'" title="'.e($t['title']).'">'.e($t['title']).'</div>';
    }
    echo '</td>';
    $cell++;
    if($cell%7===0&&$d<$days) echo '</tr><tr>';
}
while($cell%7!==0) {
    echo '<td class="muted"></td>';
    $cell++;
}
echo '</tr>';
?></tbody></table></div>
<div class="mobile-agenda d-md-none">
<?php $hasEvents=false; for($d=1;$d<=$days;$d++): if(empty($by[$d])&&empty($holidays[$d])) continue; $hasEvents=true; $ds=sprintf('%s-%02d',$m,$d); ?>
<section class="agenda-day"><div class="agenda-date"><strong><?= date('D',strtotime($ds)) ?></strong><span><?= date('M j',strtotime($ds)) ?></span><?php if($ds===$today): ?><span class="badge bg-primary">Today</span><?php endif; ?></div><div class="agenda-events">
<?php foreach($holidays[$d]??[] as $holiday): ?><div class="agenda-event holiday"><i class="fa fa-flag"></i><span><?= e($holiday['name']) ?></span><small>Public holiday</small></div><?php endforeach; ?>
<?php foreach($by[$d]??[] as $t): $cls=$t['status']==='Completed'?'ok':($ds<$today?'late':((strtotime($ds)-strtotime($today))<=3*86400?'soon':'')); ?><div class="agenda-event <?= $cls ?>"><i class="fa <?= $t['status']==='Completed'?'fa-circle-check':'fa-calendar-day' ?>"></i><span><?= e($t['title']) ?></span><small><?= e($t['status']) ?></small></div><?php endforeach; ?>
</div></section><?php endfor; if(!$hasEvents): ?><div class="notification-empty"><span class="ic"><i class="fa fa-calendar-check"></i></span><strong>No deadlines this month</strong><span class="text-muted">Tasks with due dates will appear here.</span></div><?php endif; ?>
</div>
<small><span class="ev ok d-inline-block">Done</span> <span class="ev soon d-inline-block">Due within 3 days</span> <span class="ev late d-inline-block">Overdue</span> <span class="ev holiday d-inline-block">Philippine public holiday</span> <span class="d-block text-muted mt-2">Holiday data from Nager.Date API<?php if(!$holidayResult['available']): ?> · API unavailable; showing saved data when available<?php endif; ?></span></small></div>
<?php include '../includes/footer.php'; ?>
