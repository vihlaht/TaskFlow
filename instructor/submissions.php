<?php
require '../includes/auth.php';
require_role('instructor');
$uid=$_SESSION['uid'];
$title='Submissions';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $returnStatus=in_array($_POST['return_status']??'', ['Submitted','Needs Revision','Accepted'], true)?$_POST['return_status']:'';
    $returnAssignment=(int)($_POST['return_assignment']??0);
    $returnClass=(int)($_POST['return_class']??0);
    $returnSubject=(string)($_POST['return_subject']??'');
    $st=($_POST['status']??'')==='Accepted'?'Accepted':'Needs Revision';
    $scoreRaw=trim($_POST['score']??'');
    $score=$scoreRaw===''?null:(is_numeric($scoreRaw)?(float)$scoreRaw:-1);
    if($score!==null&&($score<0||$score>100)) { flash('error','Score must be between 0 and 100.'); header('Location: submissions.php'); exit; }
    $id=(int)($_POST['id']??0);
    $q=$pdo->prepare('SELECT s.*,a.title,a.instructor_id FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE s.id=?');
    $q->execute([$id]);
    $s=$q->fetch();
    if($s && (int)$s['instructor_id']===$uid) {
        $feedback=trim($_POST['feedback']??'');
        $pdo->prepare('UPDATE submissions SET status=?,feedback=?,score=? WHERE id=?')->execute([$st,$feedback,$score,$id]);
        $pdo->prepare("UPDATE submission_attempts SET status=?,feedback=?,score=?,reviewed_by=?,reviewed_at=NOW() WHERE submission_id=? ORDER BY attempt_no DESC LIMIT 1")->execute([$st,$feedback,$score,$uid,$id]);
        $pdo->prepare('UPDATE tasks SET status=? WHERE assignment_id=? AND student_id=?')->execute([$st==='Accepted'?'Completed':'In Progress',$s['assignment_id'],$s['student_id']]);
        $pdo->prepare('INSERT INTO notifications(user_id,message,category,link) VALUES(?,?,?,?)')->execute([$s['student_id'],"{$s['title']}: $st".($feedback?' - '.$feedback:''),'feedback','student/assignments.php?assignment='.$s['assignment_id'].'#assignment-'.$s['assignment_id']]);
        flash('success','Review saved.');
    }
    $return=[];
    if($returnStatus!=='') $return['status']=$returnStatus;
    if($returnAssignment>0) $return['assignment']=$returnAssignment;
    if($returnClass>0) $return['class']=$returnClass;
    if($returnSubject!=='') $return['subject']=$returnSubject;
    header('Location: submissions.php'.($return?'?'.http_build_query($return):''));
    exit;
}
$status=$_GET['status']??'';
$assignment=(int)($_GET['assignment']??0);
$classId=(int)($_GET['class']??0);
$subjectValue=(string)($_GET['subject']??'');
if($subjectValue!=='none'&&(!ctype_digit($subjectValue)||(int)$subjectValue<1)) $subjectValue='';
$subjectId=$subjectValue==='none'?-1:(ctype_digit($subjectValue)?(int)$subjectValue:0);
$where=['a.instructor_id=?'];
$params=[$uid];
if(in_array($status,['Submitted','Needs Revision','Accepted'],true)) { $where[]='s.status=?'; $params[]=$status; }
if($assignment) { $where[]='a.id=?'; $params[]=$assignment; }
if($classId) { $where[]='a.class_id=?'; $params[]=$classId; }
if($subjectId>0) { $where[]='a.subject_id=?'; $params[]=$subjectId; }
elseif($subjectId<0) $where[]='a.subject_id IS NULL';
$q=$pdo->prepare('SELECT s.*,a.id assignment_id,a.title,a.class_id,a.subject_id,c.name class_name,c.section class_section,sb.code subject_code,sb.name subject_name,u.full_name,st.student_no,st.program,st.year_level,st.section student_section FROM submissions s JOIN assignments a ON a.id=s.assignment_id JOIN users u ON u.id=s.student_id LEFT JOIN students st ON st.user_id=u.id LEFT JOIN classes c ON c.id=a.class_id LEFT JOIN subjects sb ON sb.id=a.subject_id WHERE '.implode(' AND ',$where)." ORDER BY COALESCE(sb.code,''),COALESCE(sb.name,''),a.title,CASE WHEN s.status='Submitted' THEN 0 WHEN s.status='Needs Revision' THEN 1 ELSE 2 END,s.submitted_at DESC");
$q->execute($params);
$rows=$q->fetchAll();
$histories=[];
if($rows) {
    $ids=array_map('intval',array_column($rows,'id'));
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $hq=$pdo->prepare("SELECT * FROM submission_attempts WHERE submission_id IN ($marks) ORDER BY submission_id,attempt_no DESC");
    $hq->execute($ids);
    foreach($hq->fetchAll() as $attempt) $histories[$attempt['submission_id']][]=$attempt;
}
$subjectGroups=[];
foreach($rows as $r) {
    $subjectId=(int)($r['subject_id']??0);
    $key=$subjectId?:0;
    if(!isset($subjectGroups[$key])) {
        $subjectLabel=trim((string)($r['subject_code']??''));
        $subjectName=trim((string)($r['subject_name']??''));
        if($subjectName!=='') $subjectLabel.=($subjectLabel!==''?' · ':'').$subjectName;
        if($subjectLabel==='') $subjectLabel='Unassigned subject';
        $subjectGroups[$key]=['label'=>$subjectLabel,'assignments'=>[],'count'=>0];
    }
    $assignmentKey=(int)$r['assignment_id'];
    if(!isset($subjectGroups[$key]['assignments'][$assignmentKey])) {
        $subjectGroups[$key]['assignments'][$assignmentKey]=['title'=>$r['title'],'class_name'=>$r['class_name'],'class_section'=>$r['class_section'],'rows'=>[]];
    }
    $subjectGroups[$key]['assignments'][$assignmentKey]['rows'][]=$r;
    $subjectGroups[$key]['count']++;
}
$as=$pdo->prepare('SELECT id,title FROM assignments WHERE instructor_id=? ORDER BY deadline DESC');
$as->execute([$uid]);
$assignments=$as->fetchAll();
$cl=$pdo->prepare('SELECT id,name,section FROM classes WHERE instructor_id=? ORDER BY name,section');
$cl->execute([$uid]);
$classes=$cl->fetchAll();
include '../includes/header.php';
?>
<div class="cardx mb-3"><form class="row g-2 align-items-end">
<div class="col-md-4"><label class="form-label small fw-bold" for="review-assignment">Assignment</label><select id="review-assignment" class="form-select" name="assignment"><option value="">All assignments</option><?php foreach($assignments as $a): ?><option value="<?= (int)$a['id'] ?>" <?= $assignment===(int)$a['id']?'selected':'' ?>><?= e($a['title']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label small fw-bold" for="review-class">Class / section</label><select id="review-class" class="form-select" name="class"><option value="">All classes</option><?php foreach($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $classId===(int)$c['id']?'selected':'' ?>><?= e($c['name'].' · '.$c['section']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label small fw-bold" for="review-status">Status</label><select id="review-status" class="form-select" name="status"><option value="">All statuses</option><?php foreach(['Submitted','Needs Revision','Accepted'] as $o): ?><option value="<?= e($o) ?>" <?= $status===$o?'selected':'' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
<?php if($subjectValue!==''): ?><input type="hidden" name="subject" value="<?= e($subjectValue) ?>"><?php endif; ?>
<div class="col-auto"><button class="btn btn-tf">Filter</button> <a class="btn btn-outline-secondary" href="<?= $subjectValue!==''?'submissions.php?subject='.rawurlencode($subjectValue):'submissions.php' ?>">Clear</a></div></form></div>
<?php if($subjectValue===''): ?>
<div class="submission-folders">
<?php foreach($subjectGroups as $groupKey=>$subjectGroup): $folderValue=(int)$groupKey===0?'none':(string)$groupKey; ?>
<a class="subject-folder-link" href="submissions.php?subject=<?= e($folderValue) ?>"><span class="subject-folder-main"><span class="subject-folder-icon"><i class="fa fa-folder"></i></span><span><strong><?= e($subjectGroup['label']) ?></strong><small><?= count($subjectGroup['assignments']) ?> assignment<?= count($subjectGroup['assignments'])===1?'':'s' ?></small></span></span><span class="badge-role"><?= (int)$subjectGroup['count'] ?> submission<?= $subjectGroup['count']===1?'':'s' ?></span></a>
<?php endforeach; ?>
</div>
<?php else: $subjectKey=$subjectId>0?$subjectId:0; $subjectGroup=$subjectGroups[$subjectKey]??null; ?>
<div class="subject-folder-view-head"><a class="btn btn-outline-secondary btn-sm" href="submissions.php"><i class="fa fa-arrow-left me-1"></i> All subjects</a><div><strong><i class="fa fa-folder-open me-2"></i><?= e($subjectGroup['label']??($subjectId<0?'Unassigned subject':'Subject submissions')) ?></strong><?php if($subjectGroup): ?><small><?= (int)$subjectGroup['count'] ?> submission<?= $subjectGroup['count']===1?'':'s' ?></small><?php endif; ?></div></div>
<?php if($subjectGroup): ?><div class="submission-subject-body">
<?php foreach($subjectGroup['assignments'] as $assignmentGroup): ?>
<details class="submission-assignment mb-2"><summary><span><i class="fa fa-folder me-2"></i><strong><?= e($assignmentGroup['title']) ?></strong><small class="d-block text-muted ms-4"><?php if($assignmentGroup['class_name']): ?><?= e($assignmentGroup['class_name'].' · Section '.$assignmentGroup['class_section']) ?><?php else: ?>Individual assignment<?php endif; ?></small></span><span class="small text-muted"><?= count($assignmentGroup['rows']) ?> submission<?= count($assignmentGroup['rows'])===1?'':'s' ?></span></summary>
<div class="submission-assignment-body">
<?php foreach($assignmentGroup['rows'] as $r): $history=$histories[$r['id']]??[]; $fileName=$r['file_path']?basename($r['file_path']):''; ?>
<details class="submission-file mb-2" id="submission-<?= (int)$r['id'] ?>"><summary><span><i class="fa <?= $fileName?'fa-file-arrow-up':'fa-file-lines' ?> me-2"></i><strong><?= e($r['full_name']) ?></strong><small class="d-block text-muted ms-4"><?= e($r['student_no']??'No student ID') ?> · Submitted <?= e($r['submitted_at']) ?> · <?= $r['submitted_late']?'<span class="text-danger">Late</span>':'On time' ?></small></span><span class="badge bg-<?= $r['status']==='Accepted'?'success':($r['status']==='Needs Revision'?'warning':'info') ?>"><?= e($r['status']) ?></span></summary>
<div class="submission-file-body"><div class="small text-muted mb-2">Student section: <?= e($r['student_section']?:'Not set') ?><?php if($r['score']!==null): ?> · Score <?= e($r['score']) ?>/100<?php endif; ?></div>
<?php if($r['content']): ?><div class="submission-content mb-3"><?= nl2br(e($r['content'])) ?></div><?php else: ?><p class="text-muted small">No text was included.</p><?php endif; ?>
<?php if($fileName): ?><a href="<?= BASE ?>/file.php?type=submission&amp;id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary mb-3"><i class="fa fa-paperclip"></i> Open <?= e($fileName) ?></a><?php endif; ?>
<?php if($history): ?><details class="submission-history mb-3"><summary>Attempt history (<?= count($history) ?>)</summary><div class="history-list"><?php foreach($history as $h): ?><div class="history-item"><div><strong>Attempt <?= (int)$h['attempt_no'] ?></strong> <small class="text-muted"><?= e($h['submitted_at']) ?></small> <span class="badge bg-<?= $h['submitted_late']?'danger':'success' ?>"><?= $h['submitted_late']?'Late':'On time' ?></span></div><?php if($h['score']!==null): ?><small>Score: <?= e($h['score']) ?>/100</small><?php endif; ?><?php if($h['feedback']): ?><p class="mb-1 small">Feedback: <?= e($h['feedback']) ?></p><?php endif; ?><?php if($h['content']): ?><div class="submission-content small mb-2"><?= nl2br(e($h['content'])) ?></div><?php endif; ?><?php if($h['file_path']): ?><a class="small" target="_blank" rel="noopener" href="<?= BASE ?>/file.php?type=attempt&amp;id=<?= (int)$h['id'] ?>">Open <?= e(basename($h['file_path'])) ?></a><?php endif; ?></div><?php endforeach; ?></div></details><?php endif; ?>
<form method="post" class="row g-2 align-items-end"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_status" value="<?= e($status) ?>"><input type="hidden" name="return_assignment" value="<?= $assignment ?>"><input type="hidden" name="return_class" value="<?= $classId ?>"><input type="hidden" name="return_subject" value="<?= e($subjectValue) ?>"><div class="col-md-5"><label class="form-label small" for="feedback-<?= (int)$r['id'] ?>">Feedback</label><input class="form-control" id="feedback-<?= (int)$r['id'] ?>" name="feedback" placeholder="Feedback / remarks" value="<?= e($r['feedback']) ?>"></div><div class="col-md-3"><label class="form-label small" for="score-<?= (int)$r['id'] ?>">Score / 100</label><input class="form-control" id="score-<?= (int)$r['id'] ?>" type="number" min="0" max="100" step="0.01" name="score" placeholder="Optional" value="<?= e($r['score']??'') ?>"></div><div class="col-auto"><button name="status" value="Accepted" class="btn btn-success">Accept</button> <button name="status" value="Needs Revision" class="btn btn-warning">Needs revision</button></div></form>
</div></details>
<?php endforeach; ?>
</div></details>
<?php endforeach; ?>
</div><?php else: ?><div class="cardx text-muted">No submissions for this subject match the selected filters.</div><?php endif; ?>
<?php endif; ?>
<?php if(!$rows&&$subjectValue==='') echo '<div class="cardx text-muted">No submissions match these filters. Try clearing one or more filters.</div>'; ?>
<?php include '../includes/footer.php'; ?>
