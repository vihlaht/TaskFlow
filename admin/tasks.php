<?php
require '../includes/auth.php';
require_role('admin');
$title='Manage Tasks';
$w=['1=1'];
$p=[];
foreach(['student'=>'t.student_id','instructor'=>'a.instructor_id','subject'=>'t.subject_id'] as $k=>$col) if(!empty($_GET[$k])) {
    $w[]="$col=?";
    $p[]=(int)$_GET[$k];
}
$st=$_GET['status']??'';
if($st==='Overdue') $w[]="t.status<>'Completed' AND t.due_date<CURDATE()";
elseif(in_array($st,['Not Started','In Progress','Completed'])) {
    $w[]='t.status=?';
    $p[]=$st;
}
if(!empty($_GET['from'])) {
    $w[]='t.due_date>=?';
    $p[]=$_GET['from'];
}
if(!empty($_GET['to'])) {
    $w[]='t.due_date<=?';
    $p[]=$_GET['to'];
}
$q=$pdo->prepare("SELECT t.*,su.full_name student,ins.full_name instructor,sb.name subject FROM tasks t JOIN users su ON su.id=t.student_id LEFT JOIN assignments a ON a.id=t.assignment_id LEFT JOIN users ins ON ins.id=a.instructor_id LEFT JOIN subjects sb ON sb.id=t.subject_id WHERE ".implode(' AND ',$w)." ORDER BY t.due_date LIMIT 300");
$q->execute($p);
$rows=$q->fetchAll();
$opt=function($sql,$k) use($pdo) {
    foreach($pdo->query($sql)->fetchAll() as $r) echo '<option value="'.$r['id'].'"'.(($_GET[$k]??'')==$r['id']?' selected':'').'>'.e($r['n']).'</option>';
};
include '../includes/header.php';
?>
<div class="cardx mb-3"><form class="row g-2">
<div class="col-md-3"><select class="form-select" name="student"><option value="">All students</option><?php $opt("SELECT id,full_name n FROM users WHERE role='student' ORDER BY full_name",'student'); ?></select></div>
<div class="col-md-3"><select class="form-select" name="instructor"><option value="">All instructors</option><?php $opt("SELECT id,full_name n FROM users WHERE role='instructor' ORDER BY full_name",'instructor'); ?></select></div>
<div class="col-md-2"><select class="form-select" name="subject"><option value="">All subjects</option><?php $opt("SELECT id,name n FROM subjects ORDER BY name",'subject'); ?></select></div>
<div class="col-md-2"><select class="form-select" name="status"><option value="">Any status</option><?php foreach(['Not Started','In Progress','Completed','Overdue'] as $o) echo "<option ".($st==$o?'selected':'').">$o</option>"; ?></select></div>
<div class="col-md-1"><input class="form-control" type="date" name="from" value="<?= e($_GET['from']??'') ?>" title="Due from"></div><div class="col-md-1"><input class="form-control" type="date" name="to" value="<?= e($_GET['to']??'') ?>" title="Due to"></div>
<div class="col-12"><button class="btn btn-tf btn-sm">Filter</button> <a class="btn btn-link btn-sm" href="tasks.php">Clear</a></div></form></div>
<div class="cardx"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Task</th><th>Student</th><th>Instructor</th><th>Subject</th><th>Due</th><th>Status</th></tr></thead><tbody>
<?php foreach($rows as $t): $od=$t['status']!=='Completed'&&$t['due_date']<date('Y-m-d'); ?><tr><td><?= e($t['title']) ?></td><td><?= e($t['student']) ?></td><td><?= e($t['instructor']?:'Personal') ?></td><td><?= e($t['subject']) ?></td><td><?= e($t['due_date']) ?></td>
<td><span class="badge bg-<?= $od?'danger':($t['status']==='Completed'?'success':'secondary') ?>"><?= $od?'Overdue':e($t['status']) ?></span></td></tr>
<?php
endforeach;
if(!$rows) echo '<tr><td colspan="6" class="text-muted">No tasks match.</td></tr>';
?></tbody></table></div></div>
<?php include '../includes/footer.php'; ?>
