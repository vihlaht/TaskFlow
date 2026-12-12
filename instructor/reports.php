<?php
require '../includes/auth.php';
require_role('instructor');
$uid=$_SESSION['uid'];
$title='Reports';
require_once '../includes/instr_data.php';
$validDate=fn($v)=>preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$v)&&checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4))?$v:'';
$filters=['subject'=>(int)($_GET['subject']??0),'class'=>(int)($_GET['class']??0),'from'=>$validDate($_GET['from']??''),'to'=>$validDate($_GET['to']??'')];
if($filters['from']&&$filters['to']&&$filters['from']>$filters['to']) [$filters['from'],$filters['to']]=[$filters['to'],$filters['from']];
$search=trim($_GET['q']??'');
$studentRows=instructor_students($pdo,$uid,$search,$filters);
$assignRows=instructor_assignments($pdo,$uid,$filters);
$sub=$pdo->prepare('SELECT id,code,name FROM subjects WHERE instructor_id=? ORDER BY code'); $sub->execute([$uid]); $subjects=$sub->fetchAll();
$cl=$pdo->prepare('SELECT id,name,section FROM classes WHERE instructor_id=? ORDER BY name,section'); $cl->execute([$uid]); $classes=$cl->fetchAll();
if(($_GET['format']??'')==='csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="taskflow-instructor-report-'.date('Y-m-d').'.csv"');
    $out=fopen('php://output','w');
    fputcsv($out,['Report type','Student / Assignment','Student ID','Class','Subject','Deadline','Tasks','Completed','Overdue','Submissions','Submission rate (%)','On-time attempts','Late attempts','Accepted','Progress (%)']);
    foreach($studentRows as $r) fputcsv($out,['Student progress',$r['full_name'],$r['student_no'],'','','',(int)$r['total'],(int)$r['done'],(int)$r['overdue'],(int)$r['submitted'],'',(int)$r['on_time'],(int)$r['late'],'',pct($r['done'],$r['total'])]);
    foreach($assignRows as $r) fputcsv($out,['Assignment',$r['title'],'',trim(($r['class_name']??'').' '.($r['section']??'')),trim(($r['subject_code']??'').' '.($r['subject_name']??'')),$r['deadline'],(int)$r['total'],(int)$r['done'],(int)$r['overdue'],(int)$r['subs'],$r['total']?round($r['subs']*100/$r['total'],1):0,(int)$r['on_time'],(int)$r['late'],(int)$r['accepted'],'']);
    fclose($out); exit;
}
include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><span class="text-muted">Prepared by <?= e($_SESSION['name']) ?> · <?= date('M j, Y g:i A') ?></span><div class="d-flex gap-2"><a class="btn btn-outline-secondary no-print" href="?<?= e(http_build_query(array_merge($_GET,['format'=>'csv']))) ?>"><i class="fa fa-file-csv"></i> Export CSV</a><button class="btn btn-tf no-print" onclick="window.print()"><i class="fa fa-file-pdf"></i> Print / Save PDF</button></div></div>
<div class="cardx mb-3"><form class="row g-2 align-items-end">
<div class="col-md-3"><label class="form-label small fw-bold" for="report-search">Student</label><input id="report-search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Search name"></div>
<div class="col-md-2"><label class="form-label small fw-bold" for="report-subject">Subject</label><select id="report-subject" class="form-select" name="subject"><option value="0">All subjects</option><?php foreach($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $filters['subject']===(int)$s['id']?'selected':'' ?>><?= e($s['code'].' · '.$s['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><label class="form-label small fw-bold" for="report-class">Class</label><select id="report-class" class="form-select" name="class"><option value="0">All classes</option><?php foreach($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $filters['class']===(int)$c['id']?'selected':'' ?>><?= e($c['name'].' · '.$c['section']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><label class="form-label small fw-bold" for="report-from">Deadline from</label><input id="report-from" class="form-control" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
<div class="col-md-2"><label class="form-label small fw-bold" for="report-to">Deadline to</label><input id="report-to" class="form-control" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
<div class="col-auto"><button class="btn btn-tf">Apply filters</button> <a class="btn btn-outline-secondary" href="reports.php">Clear</a></div></form></div>
<div class="cardx mb-3"><h6>Individual student progress</h6><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Student</th><th>ID</th><th>Tasks</th><th>Completed</th><th>Overdue</th><th>Submitted</th><th>On-time attempts</th><th>Late attempts</th><th>Progress</th></tr></thead><tbody>
<?php foreach($studentRows as $r): $p=pct($r['done'],$r['total']); ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['student_no']) ?></td><td><?= (int)$r['total'] ?></td><td><?= (int)$r['done'] ?></td><td><?= (int)$r['overdue'] ?></td><td><?= (int)$r['submitted'] ?></td><td><?= (int)$r['on_time'] ?></td><td><?= (int)$r['late'] ?></td><td><?= $p ?>%</td></tr><?php endforeach; if(!$studentRows) echo '<tr><td colspan="9" class="text-muted">No students match these filters.</td></tr>'; ?>
</tbody></table></div></div>
<div class="cardx"><h6>Assignment submission report</h6><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Assignment</th><th>Class / Subject</th><th>Deadline</th><th>Submitted</th><th>Rate</th><th>On-time attempts</th><th>Late attempts</th><th>Accepted</th><th>Overdue</th></tr></thead><tbody>
<?php foreach($assignRows as $r): $rate=$r['total']?round($r['subs']*100/$r['total']):0; ?><tr><td><?= e($r['title']) ?></td><td><?= e(trim(($r['class_name']??'').($r['section']?' · '.$r['section']:'').' '.($r['subject_code']??'').' '.($r['subject_name']??''))?:'—') ?></td><td><?= e($r['deadline']) ?></td><td><?= (int)$r['subs'] ?>/<?= (int)$r['total'] ?></td><td><?= $rate ?>%</td><td><?= (int)$r['on_time'] ?></td><td><?= (int)$r['late'] ?></td><td><?= (int)$r['accepted'] ?></td><td><?= (int)$r['overdue'] ?></td></tr><?php endforeach; if(!$assignRows) echo '<tr><td colspan="9" class="text-muted">No assignments match these filters.</td></tr>'; ?>
</tbody></table></div></div>
<?php include '../includes/footer.php'; ?>
