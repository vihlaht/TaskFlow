<?php
require '../includes/auth.php';
require_role('student');
$uid=$_SESSION['uid'];
$title='Assignments';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $aid=(int)$_POST['aid'];
    $c=trim($_POST['content']);
    $q=$pdo->prepare('SELECT a.title,a.deadline,a.instructor_id,s.status submission_status FROM assignments a JOIN tasks t ON t.assignment_id=a.id AND t.student_id=? LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=t.student_id WHERE a.id=?');
    $q->execute([$uid,$aid]);
    $a=$q->fetch();
    $fp=$a&&($a['submission_status']??'')!=='Accepted'?save_file($_FILES['file']??[],'submissions'):null;
    if(!$a) flash('error','Assignment not found.');
    elseif(($a['submission_status']??'')==='Accepted') flash('info','This assignment has already been accepted.');
    elseif($fp===false) flash('error','File not allowed or too big (max 10 MB: pdf, doc, ppt, xls, txt, png, jpg, zip).');
    elseif($c===''&&!$fp) flash('error','Write an answer or attach a file first.');
    else {
        $x=$pdo->prepare('SELECT id,file_path FROM submissions WHERE assignment_id=? AND student_id=?');
        $x->execute([$aid,$uid]);
        $old=$x->fetch();
        $lateCheck=$pdo->prepare('SELECT (CURDATE()>?)'); $lateCheck->execute([$a['deadline']]); $late=(int)$lateCheck->fetchColumn();
        $pdo->beginTransaction();
        if($old) {
            $id=(int)$old['id'];
            $pdo->prepare("UPDATE submissions SET content=?,file_path=COALESCE(?,file_path),status='Submitted',feedback=NULL,score=NULL,submitted_at=NOW(),submitted_late=? WHERE id=?")->execute([$c,$fp,$late,$id]);
            $attemptFile=$fp?:$old['file_path'];
        } else {
            $pdo->prepare('INSERT INTO submissions(assignment_id,student_id,content,file_path,submitted_late) VALUES(?,?,?,?,?)')->execute([$aid,$uid,$c,$fp,$late]);
            $id=(int)$pdo->lastInsertId(); $attemptFile=$fp;
        }
        $n=$pdo->prepare('SELECT COALESCE(MAX(attempt_no),0)+1 FROM submission_attempts WHERE submission_id=?'); $n->execute([$id]); $attemptNo=(int)$n->fetchColumn();
        $pdo->prepare("INSERT INTO submission_attempts(submission_id,attempt_no,content,file_path,submitted_late,status) VALUES(?,?,?,?,?,'Submitted')")->execute([$id,$attemptNo,$c,$attemptFile,$late]);
        $pdo->commit();
        $pdo->prepare("UPDATE tasks SET status='In Progress' WHERE assignment_id=? AND student_id=? AND status<>'Completed'")->execute([$aid,$uid]);
        $pdo->prepare('INSERT INTO notifications(user_id,message,category,link) VALUES(?,?,?,?)')->execute([$a['instructor_id'],mb_substr($_SESSION['name'].' submitted '.$a['title'],0,255),'assignment','instructor/submissions.php?assignment='.$aid]);
        flash('success','Submitted!');
    }
    header('Location: assignments.php');
    exit;
}
$q=$pdo->prepare("SELECT a.*,u.full_name teacher,sb.name subject,s.id submission_id,s.status sstatus,s.feedback,s.content mine,s.file_path mine_file,s.submitted_at,s.submitted_late,s.score FROM tasks t JOIN assignments a ON a.id=t.assignment_id JOIN users u ON u.id=a.instructor_id LEFT JOIN subjects sb ON sb.id=a.subject_id LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=t.student_id WHERE t.student_id=? ORDER BY a.deadline");
$q->execute([$uid]);
$rows=$q->fetchAll();
$histories=[];
$submissionIds=array_values(array_filter(array_map('intval',array_column($rows,'submission_id'))));
if($submissionIds) {
    $marks=implode(',',array_fill(0,count($submissionIds),'?'));
    $hq=$pdo->prepare("SELECT * FROM submission_attempts WHERE submission_id IN ($marks) ORDER BY submission_id,attempt_no DESC");
    $hq->execute($submissionIds);
    foreach($hq->fetchAll() as $attempt) $histories[$attempt['submission_id']][]=$attempt;
}
include '../includes/header.php';
foreach($rows as $r):
?>
<div class="cardx mb-3" id="assignment-<?= (int)$r['id'] ?>"><div class="d-flex justify-content-between"><strong><?= e($r['title']) ?></strong><span class="badge bg-<?= $r['sstatus']==='Accepted'?'success':($r['sstatus']==='Needs Revision'?'warning':($r['sstatus']?'info':'secondary')) ?>"><?= e($r['sstatus']?:'Not submitted') ?></span></div>
<small class="text-muted"><?= e($r['subject']) ?> · <?= e($r['teacher']) ?> · Due <?= e($r['deadline']) ?> · <?= e($r['priority']) ?> priority</small>
<?php if($r['submitted_at']): ?><div class="small mt-2">Last submitted <?= e($r['submitted_at']) ?> · <span class="badge bg-<?= $r['submitted_late']?'danger':'success' ?>"><?= $r['submitted_late']?'Late':'On time' ?></span><?php if($r['score']!==null): ?> · Score <?= e($r['score']) ?>/100<?php endif; ?></div><?php endif; ?>
<p class="mt-2" style="white-space:pre-wrap"><?= e($r['description']) ?></p>
<?php if($r['file_path']): ?><a class="btn btn-sm btn-outline-secondary mb-2" target="_blank" href="<?= BASE ?>/file.php?type=assignment&amp;id=<?= (int)$r['id'] ?>"><i class="fa fa-paperclip"></i> Instructor's file</a><?php endif; ?>
<?php if($r['feedback']): ?><div class="alert alert-light border">Feedback: <?= e($r['feedback']) ?></div><?php endif; ?>
<?php if(!empty($histories[$r['submission_id']])): ?><details class="submission-history mb-3"><summary>My submission history (<?= count($histories[$r['submission_id']]) ?> attempt<?= count($histories[$r['submission_id']])===1?'':'s' ?>)</summary><div class="history-list"><?php foreach($histories[$r['submission_id']] as $h): ?><div class="history-item"><div><strong>Attempt <?= (int)$h['attempt_no'] ?></strong> <small class="text-muted"><?= e($h['submitted_at']) ?></small> <span class="badge bg-<?= $h['submitted_late']?'danger':'success' ?>"><?= $h['submitted_late']?'Late':'On time' ?></span> <span class="badge bg-<?= $h['status']==='Accepted'?'success':($h['status']==='Needs Revision'?'warning':'info') ?>"><?= e($h['status']) ?></span></div><?php if($h['score']!==null): ?><small>Score: <?= e($h['score']) ?>/100</small><?php endif; ?><?php if($h['feedback']): ?><p class="mb-1 small">Feedback: <?= e($h['feedback']) ?></p><?php endif; ?><?php if($h['file_path']): ?><a class="small" target="_blank" href="<?= BASE ?>/file.php?type=attempt&amp;id=<?= (int)$h['id'] ?>">Open submitted file</a><?php endif; ?></div><?php endforeach; ?></div></details><?php endif; ?>
<?php if($r['sstatus']!=='Accepted'): ?><form method="post" enctype="multipart/form-data"><input type="hidden" name="aid" value="<?= $r['id'] ?>"><textarea class="form-control mb-2" name="content" rows="3" placeholder="Type your answer or paste a link to your work"><?= e($r['mine']) ?></textarea>
<?php if($r['mine_file']): ?><small class="d-block mb-1"><a target="_blank" href="<?= BASE ?>/file.php?type=submission&amp;id=<?= (int)$r['submission_id'] ?>">Your attached file</a></small><?php endif; ?>
<input class="form-control mb-2" type="file" name="file"><button class="btn btn-tf"><?= $r['sstatus']?'Resubmit':'Submit' ?></button></form><?php endif; ?></div>
<?php
endforeach;
if(!$rows) echo '<div class="cardx text-muted">No assignments from instructors yet.</div>';
include '../includes/footer.php';
?>
